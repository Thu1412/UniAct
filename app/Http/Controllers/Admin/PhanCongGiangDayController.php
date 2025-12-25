<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeachingDuty;
use App\Models\Course;
use App\Models\Lecture;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhanCongGiangDayController extends Controller
{
    /**
     * Kiểm tra xung đột phòng (buổi học & kỳ thi).
     */
    private function hasRoomConflict(int $roomId, $start, $end): bool
    {
        // Xung đột với kỳ thi trong phòng
        $examConflict = \App\Models\Exam::where('room_id', $roomId)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('exam_start', [$start, $end])
                    ->orWhereBetween('exam_end', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('exam_start', '<=', $start)
                            ->where('exam_end', '>=', $end);
                    });
            })
            ->exists();

        if ($examConflict) {
            return true;
        }

        // Xung đột với buổi giảng dạy khác trong phòng
        $teachConflict = TeachingDuty::where('room_id', $roomId)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start, $end])
                    ->orWhereBetween('end_time', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('start_time', '<=', $start)
                            ->where('end_time', '>=', $end);
                    });
            })
            ->exists();

        return $teachConflict;
    }

    /**
     * Kiểm tra xung đột lịch giảng dạy / coi thi của giảng viên.
     */
    private function hasLectureConflict(int $lectureId, $start, $end): bool
    {
        // Trùng buổi giảng dạy
        $teachConflict = TeachingDuty::where('lecture_id', $lectureId)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start, $end])
                    ->orWhereBetween('end_time', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('start_time', '<=', $start)
                            ->where('end_time', '>=', $end);
                    });
            })
            ->exists();

        if ($teachConflict) {
            return true;
        }

        // Trùng giờ coi thi (giảng viên đang làm giám thị)
        $proctorConflict = \App\Models\ExamLecture::join('exam_proctorings', 'exam_lectures.exam_proctoring_id', '=', 'exam_proctorings.id')
            ->join('exams', 'exam_proctorings.exam_id', '=', 'exams.id')
            ->where('exam_lectures.lecture_id', $lectureId)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('exams.exam_start', [$start, $end])
                    ->orWhereBetween('exams.exam_end', [$start, $end])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->where('exams.exam_start', '<=', $start)
                            ->where('exams.exam_end', '>=', $end);
                    });
            })
            ->exists();

        return $proctorConflict;
    }

    /**
     * Danh sách phân công giảng dạy hiện tại.
     */
    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Năm học & học kỳ hiện tại (mới nhất theo trường)
        $currentYear = AcademicYear::where('university_id', $user->university_id ?? null)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->first();

        $currentSemester = null;
        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number')
                ->orderBy('id')
                ->first();
        }

        // Nếu chưa cấu hình năm học / học kỳ => trả rỗng
        if (!$currentYear || !$currentSemester) {
            $assignments = collect();
            $stats = [
                'total_assignments'      => 0,
                'pending_assignments'    => 0,
                'approved_assignments'   => 0,
                'completed_assignments'  => 0,
                'total_hours'            => 0,
            ];

            return view('admin.phanconggiangday.index', [
                'assignments'     => $assignments,
                'stats'           => $stats,
                'currentYear'     => $currentYear,
                'currentSemester' => $currentSemester,
            ]);
        }

        // Danh sách phân công giảng dạy theo năm học & học kỳ hiện tại
        $assignments = TeachingDuty::with([
                'lecture.department',
                'course.department',
                'room',
                'academicYear',
                'semester',
            ])
            ->where('academic_year_id', $currentYear->id)
            ->where('semester_id', $currentSemester->id)
            ->orderBy('start_time')
            ->paginate(20);

        // Thống kê tổng quan
        $stats = [
            'total_assignments' => $assignments->total(),
            'pending_assignments' => TeachingDuty::where('status', 'pending')
                ->where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->count(),
            'approved_assignments' => TeachingDuty::where('status', 'approved')
                ->where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->count(),
            'completed_assignments' => TeachingDuty::where('status', 'completed')
                ->where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->count(),
            'total_hours' => TeachingDuty::where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->where('status', 'approved')
                ->sum('hours'),
        ];

        return view('admin.phanconggiangday.index', compact('assignments', 'stats', 'currentYear', 'currentSemester'));
    }

    /**
     * Tự động phân công giảng dạy:
     * - Gán giảng viên / phòng còn thiếu
     * - Tránh trùng phòng với kỳ thi, trùng giờ coi thi & trùng lịch dạy của GV
     */
    public function autoAssign(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $count       = max(0, (int)($request->input('count', 0)));
        $scope       = $request->input('scope', 'selected');
        $selectedIds = collect($request->input('selected_ids', []))
            ->map(fn($v) => (int)$v)
            ->filter()
            ->values();

        $currentYear = AcademicYear::where('university_id', $user->university_id ?? null)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->first();

        $currentSemester = null;
        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number')
                ->orderBy('id')
                ->first();
        }

        if (!$currentYear || !$currentSemester) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa cấu hình năm học / học kỳ hiện tại.',
            ]);
        }

        $query = TeachingDuty::with(['course.department', 'lecture', 'room'])
            ->where('academic_year_id', $currentYear->id)
            ->where('semester_id', $currentSemester->id)
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where(function ($q) {
                $q->whereNull('lecture_id')->orWhereNull('room_id');
            })
            ->orderBy('start_time');

        if ($scope === 'selected' && $selectedIds->isNotEmpty()) {
            $query->whereIn('id', $selectedIds);
        }
        if ($count > 0) {
            $query->limit($count);
        }

        $duties = $query->get();
        if ($duties->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Không có bản ghi giảng dạy nào cần tự động phân công.',
            ]);
        }

        $assigned  = 0;
        $skipped   = 0;
        $rooms     = Room::where('status', 'active')->get();
        $lecturers = Lecture::where('status_id', 1)->get();

        foreach ($duties as $duty) {
            $start = $duty->start_time;
            $end   = $duty->end_time;

            // Gán phòng nếu thiếu
            if (!$duty->room_id) {
                $room = $rooms->first(function ($r) use ($start, $end) {
                    return !$this->hasRoomConflict($r->id, $start, $end);
                });
                if ($room) {
                    $duty->room_id = $room->id;
                }
            }

            // Gán giảng viên nếu thiếu
            if (!$duty->lecture_id) {
                $candidates = $lecturers;

                // Ưu tiên giảng viên cùng bộ môn với học phần (nếu có)
                if ($duty->course && $duty->course->department_id) {
                    $deptId    = $duty->course->department_id;
                    $candidates = $lecturers->sortByDesc(fn($lec) => $lec->department_id == $deptId ? 1 : 0);
                }

                $lec = $candidates->first(function ($lec) use ($start, $end) {
                    return !$this->hasLectureConflict($lec->id, $start, $end);
                });

                if ($lec) {
                    $duty->lecture_id = $lec->id;
                }
            }

            // Đủ điều kiện để lưu
            if ($duty->room_id && $duty->lecture_id) {
                // Admin tự auto assign thì coi như approved luôn
                if (!$duty->status || $duty->status === 'pending') {
                    $duty->status = 'approved';
                }
                $duty->save();
                $assigned++;
            } else {
                $skipped++;
            }
        }

        $msg = "Đã tự động phân công cho $assigned lịch giảng dạy.";
        if ($skipped > 0) {
            $msg .= " Bỏ qua $skipped lịch chưa tìm được phòng/giảng viên phù hợp.";
        }

        return response()->json(['success' => true, 'message' => $msg]);
    }

    /**
     * Form tạo phân công giảng dạy.
     */
    public function create()
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $courses = Course::with('department')->get();
        $lecturers = Lecture::with('department')
            ->where('status_id', 1)
            ->get();
        $rooms = Room::where('status', 'active')->get();

        $currentYear = AcademicYear::where('university_id', $user->university_id ?? null)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->first();

        $currentSemester = null;
        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number')
                ->orderBy('id')
                ->first();
        }

        return view('admin.phanconggiangday.create', compact(
            'courses',
            'lecturers',
            'rooms',
            'currentYear',
            'currentSemester'
        ));
    }

    /**
     * Lưu phân công giảng dạy mới.
     */
    public function store(Request $request)
    {
        $request->validate([
            'lecture_id'       => 'required|exists:lectures,id',
            'course_id'        => 'required|exists:courses,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id'      => 'required|exists:semesters,id',
            'hours'            => 'required|numeric|min:1',
            'room_id'          => 'nullable|exists:rooms,id',
            'start_time'       => 'required|date',
            'end_time'         => 'required|date|after:start_time',
            'notes'            => 'nullable|string|max:500',
        ]);

        try {
            // Check xung đột lịch dạy
            $conflict = TeachingDuty::where('lecture_id', $request->lecture_id)
                ->where(function ($query) use ($request) {
                    $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                        ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                        ->orWhere(function ($q) use ($request) {
                            $q->where('start_time', '<=', $request->start_time)
                                ->where('end_time', '>=', $request->end_time);
                        });
                })
                ->exists();

            if ($conflict) {
                return back()->with('error', 'Giảng viên đã có lịch dạy trong khoảng thời gian này!')
                    ->withInput();
            }

            TeachingDuty::create([
                'lecture_id'       => $request->lecture_id,
                'course_id'        => $request->course_id,
                'academic_year_id' => $request->academic_year_id,
                'semester_id'      => $request->semester_id,
                'hours'            => $request->hours,
                'room_id'          => $request->room_id,
                'start_time'       => $request->start_time,
                'end_time'         => $request->end_time,
                'notes'            => $request->notes,
                // Admin trường tạo trực tiếp -> coi như đã duyệt
                'status'           => 'approved',
            ]);

            return redirect()
                ->route('admin.phanconggiangday.index')
                ->with('success', 'Tạo phân công giảng dạy thành công!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Chi tiết một phân công giảng dạy.
     */
    public function show($id)
    {
        $assignment = TeachingDuty::with([
                'lecture.department',
                'course.department',
                'room',
                'academicYear',
                'semester',
            ])
            ->findOrFail($id);

        return view('admin.phanconggiangday.show', compact('assignment'));
    }

    /**
     * Form sửa phân công giảng dạy.
     */
    public function edit($id)
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $assignment = TeachingDuty::findOrFail($id);
        $courses    = Course::with('department')->get();
        $lecturers  = Lecture::with('department')
            ->where('status_id', 1)
            ->get();
        $rooms = Room::where('status', 'active')->get();

        $currentYear = AcademicYear::where('university_id', $user->university_id ?? null)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->first();

        $currentSemester = null;
        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number')
                ->orderBy('id')
                ->first();
        }

        return view('admin.phanconggiangday.edit', compact(
            'assignment',
            'courses',
            'lecturers',
            'rooms',
            'currentYear',
            'currentSemester'
        ));
    }

    /**
     * Cập nhật phân công giảng dạy.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'lecture_id' => 'required|exists:lectures,id',
            'course_id'  => 'required|exists:courses,id',
            'hours'      => 'required|numeric|min:1',
            'room_id'    => 'nullable|exists:rooms,id',
            'start_time' => 'required|date',
            'end_time'   => 'required|date|after:start_time',
            'notes'      => 'nullable|string|max:500',
        ]);

        try {
            $assignment = TeachingDuty::findOrFail($id);

            // Check xung đột lịch dạy (loại trừ chính nó)
            $conflict = TeachingDuty::where('lecture_id', $request->lecture_id)
                ->where('id', '!=', $id)
                ->where(function ($query) use ($request) {
                    $query->whereBetween('start_time', [$request->start_time, $request->end_time])
                        ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                        ->orWhere(function ($q) use ($request) {
                            $q->where('start_time', '<=', $request->start_time)
                                ->where('end_time', '>=', $request->end_time);
                        });
                })
                ->exists();

            if ($conflict) {
                return back()->with('error', 'Giảng viên đã có lịch dạy trong khoảng thời gian này!')
                    ->withInput();
            }

            $assignment->update([
                'lecture_id' => $request->lecture_id,
                'course_id'  => $request->course_id,
                'hours'      => $request->hours,
                'room_id'    => $request->room_id,
                'start_time' => $request->start_time,
                'end_time'   => $request->end_time,
                'notes'      => $request->notes,
            ]);

            return redirect()
                ->route('admin.phanconggiangday.index')
                ->with('success', 'Cập nhật phân công giảng dạy thành công!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Xoá phân công giảng dạy.
     */
    public function destroy($id)
    {
        try {
            $assignment = TeachingDuty::findOrFail($id);
            $assignment->delete();

            return redirect()
                ->route('admin.phanconggiangday.index')
                ->with('success', 'Xóa phân công giảng dạy thành công!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Duyệt phân công (nếu sau này có màn hình duyệt riêng).
     */
    public function approve($id)
    {
        try {
            $assignment = TeachingDuty::findOrFail($id);
            $assignment->update(['status' => 'approved']);

            return back()->with('success', 'Duyệt phân công giảng dạy thành công!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Từ chối phân công.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            $assignment = TeachingDuty::findOrFail($id);

            $oldNotes = $assignment->notes ?? '';
            $newNotes = trim($oldNotes . "\nLý do từ chối: " . $request->rejection_reason);

            $assignment->update([
                'status' => 'rejected',
                'notes'  => $newNotes,
            ]);

            return back()->with('success', 'Từ chối phân công giảng dạy thành công!');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * API: tổng số giờ của giảng viên trong 1 học kỳ (đã approved).
     */
    public function getLecturerWorkload($lecturerId, $semesterId)
    {
        $totalHours = TeachingDuty::where('lecture_id', $lecturerId)
            ->where('semester_id', $semesterId)
            ->where('status', 'approved')
            ->sum('hours');

        return response()->json(['total_hours' => $totalHours]);
    }

    /**
 * 5. Trưởng khoa tính lại khối lượng công việc giảng viên trong khoa
 * - Nếu có academic_year_id + semester_id  => chỉ tính cho năm + học kỳ đó
 * - Nếu chỉ có academic_year_id            => tính cho TẤT CẢ học kỳ của năm đó
 * - Nếu không truyền gì                    => tính cho TẤT CẢ năm học + TẤT CẢ học kỳ của khoa
 *
 * Route: truongkhoa.workloads.recompute (POST)
 */
public function recomputeWorkloads(Request $request)
{
    $user = Auth::user();
    if (!$user || $user->role !== 'truongkhoa') {
        abort(403, 'Bạn không có quyền thực hiện thao tác này.');
    }

    $universityId = $user->university_id;
    $facultyId    = $this->getCurrentFacultyId($user);

    if (!$facultyId) {
        return Redirect::back()->with('error', 'Không xác định được khoa của tài khoản Trưởng khoa.');
    }

    // Các bộ môn thuộc khoa
    $departments    = Department::where('faculty_id', $facultyId)->get();
    $departmentIds  = $departments->pluck('id');

    // Tất cả giảng viên thuộc các bộ môn trong khoa
    $lecturers = Lecture::where('university_id', $universityId)
        ->whereIn('department_id', $departmentIds)
        ->get();

    if ($lecturers->isEmpty()) {
        return Redirect::back()->with('error', 'Khoa chưa có giảng viên nào, không thể tính khối lượng.');
    }

    $lectureIds = $lecturers->pluck('id');

    // ====== Lấy filter từ request (nếu có) ======
    $selectedYearId     = $request->input('academic_year_id');
    $selectedSemesterId = $request->input('semester_id');

    // ====== Build query TeachingDuty theo phạm vi ======
    $dutiesQuery = TeachingDuty::whereIn('lecture_id', $lectureIds)
        ->where('status', 'approved'); // chỉ tính những lịch dạy đã duyệt

    // Nếu có chọn năm học => lọc theo năm
    if ($selectedYearId) {
        $dutiesQuery->where('academic_year_id', $selectedYearId);
    }

    // Nếu có chọn học kỳ => lọc theo học kỳ
    if ($selectedSemesterId) {
        $dutiesQuery->where('semester_id', $selectedSemesterId);
    }

    // Group theo giảng viên + năm học + học kỳ, SUM(hours)
    $dutiesAgg = $dutiesQuery
        ->selectRaw('lecture_id, academic_year_id, semester_id, SUM(hours) as teaching_hours')
        ->groupBy('lecture_id', 'academic_year_id', 'semester_id')
        ->get();

    if ($dutiesAgg->isEmpty()) {
        return Redirect::back()->with('warning', 'Không tìm thấy giờ giảng dạy phù hợp để tính khối lượng (theo phạm vi đang chọn).');
    }

    $updated = 0;

    foreach ($dutiesAgg as $row) {
        $teachingHours = (float) $row->teaching_hours;
        $examHours     = 0; // TODO: sau này anh cộng thêm giờ coi thi
        $otherHours    = 0; // TODO: và giờ nhiệm vụ khác nếu có
        $standardHours = $teachingHours + $examHours + $otherHours;

        // Ghi / cập nhật vào workloads
        Workload::updateOrCreate(
            [
                'lecture_id'       => $row->lecture_id,
                'academic_year_id' => $row->academic_year_id,
                'semester_id'      => $row->semester_id,
            ],
            [
                'teaching_hours'        => $teachingHours,
                'exam_proctoring_hours' => $examHours,
                'other_duty_hours'      => $otherHours,
                'standard_hours'        => $standardHours,
            ]
        );

        $updated++;
    }

    // ====== Tạo message phù hợp với kiểu chạy ======
    if ($selectedYearId && $selectedSemesterId) {
        $msg = "Đã tính khối lượng cho {$updated} (giảng viên - năm học - học kỳ) trong khoa cho năm ID={$selectedYearId}, học kỳ ID={$selectedSemesterId}.";
    } elseif ($selectedYearId && !$selectedSemesterId) {
        $year = AcademicYear::find($selectedYearId);
        $msg  = "Đã tính khối lượng cho {$updated} (giảng viên - năm học - học kỳ) trong khoa cho TẤT CẢ học kỳ của năm học "
              . ($year?->year_code ?? "ID={$selectedYearId}") . ".";
    } else {
        $msg = "Đã tính khối lượng cho {$updated} (giảng viên - năm học - học kỳ) trong khoa trên TOÀN BỘ các năm học và học kỳ.";
    }

    return Redirect::back()->with('success', $msg);
}

    public function statistics()
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $currentYear = AcademicYear::where('university_id', $user->university_id ?? null)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->first();

        $currentSemester = null;
        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number')
                ->orderBy('id')
                ->first();
        }

        if (!$currentYear || !$currentSemester) {
            return response()->json([
                'total_assignments'        => 0,
                'assignments_by_status'    => [],
                'total_hours_by_department'=> [],
                'most_active_lecturers'    => [],
            ]);
        }

        $stats = [
            'total_assignments' => TeachingDuty::where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->count(),

            'assignments_by_status' => TeachingDuty::where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get(),

            'total_hours_by_department' => TeachingDuty::where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->where('status', 'approved')
                ->join('lectures', 'teaching_duties.lecture_id', '=', 'lectures.id')
                ->join('departments', 'lectures.department_id', '=', 'departments.id')
                ->selectRaw('departments.department_name as department_name, SUM(teaching_duties.hours) as total_hours')
                ->groupBy('departments.department_name')
                ->get(),

            'most_active_lecturers' => TeachingDuty::where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->where('status', 'approved')
                ->join('lectures', 'teaching_duties.lecture_id', '=', 'lectures.id')
                ->selectRaw('lectures.id, lectures.full_name, SUM(teaching_duties.hours) as total_hours')
                ->groupBy('lectures.id', 'lectures.full_name')
                ->orderByDesc('total_hours')
                ->limit(10)
                ->get(),
        ];

        return response()->json($stats);
    }
}
