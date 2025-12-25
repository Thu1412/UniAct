<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Lecture;
use App\Models\StatusCode;
use App\Models\TeachingDuty;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Room;

class QLGiangVienController extends Controller
{
    /**
     * Lấy giảng viên đang login (Trưởng bộ môn), nếu không có thì abort 403.
     */
    protected function getCurrentLectureOrAbort()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin Trưởng bộ môn');
        }

        return $lecture;
    }

    public function dsgiangvien()
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $lecture = $user->lecture;
    if (!$lecture) {
        abort(403, 'Không tìm thấy thông tin Trưởng bộ môn');
    }

    $departmentId = $lecture->department_id;

    $lecturers = Lecture::with(['department', 'status'])
        ->where('department_id', $departmentId)
        ->orderBy('full_name')
        ->get();

    // 🟦 Thêm 2 biến này cho view để tránh lỗi
    $currentYear     = AcademicYear::orderBy('id', 'desc')->first();
    $currentSemester = Semester::orderBy('id', 'desc')->first();

    return view('truongbomon.quanlygiangvien.dsgiangvien', compact(
        'lecturers',
        'currentYear',
        'currentSemester'
    ));
}

    /**
     * Màn hình phân công giảng dạy: chờ duyệt & đã duyệt.
     */
    public function phanconggiangday()
    {
        $user    = Auth::user();
        $lecture = optional($user)->lecture;
        if (!$user || !$lecture) {
            return redirect()->route('login');
        }

        $currentYear     = AcademicYear::orderBy('id', 'desc')->first();
        $currentSemester = Semester::orderBy('id', 'desc')->first();

        // Lấy id status pending / approved từ bảng status_codes
        $pendingId  = StatusCode::where('name', 'pending')->value('id');
        $approvedId = StatusCode::where('name', 'approved')->value('id');

        $departmentId = $lecture->department_id;

        // Chờ duyệt
        $pendingAssignments = TeachingDuty::with(['lecture', 'course', 'room', 'academicYear', 'semester', 'status'])
            ->when($pendingId, fn($q) => $q->where('status_id', $pendingId))
            ->when($currentYear, fn($q)    => $q->where('academic_year_id', $currentYear->id))
            ->when($currentSemester, fn($q)=> $q->where('semester_id', $currentSemester->id))
            ->whereHas('lecture', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->get();

        // Đã duyệt
        $approvedAssignments = TeachingDuty::with(['lecture', 'course', 'room', 'academicYear', 'semester', 'status'])
            ->when($approvedId, fn($q) => $q->where('status_id', $approvedId))
            ->when($currentYear, fn($q)    => $q->where('academic_year_id', $currentYear->id))
            ->when($currentSemester, fn($q)=> $q->where('semester_id', $currentSemester->id))
            ->whereHas('lecture', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->get();

        return view('truongbomon.quanlygiangvien.phanconggiangday', compact(
            'pendingAssignments',
            'approvedAssignments',
            'currentYear',
            'currentSemester'
        ));
    }

    /**
     * Duyệt một phân công giảng dạy.
     */
    public function approveAssignment($id)
    {
        try {
            $user    = Auth::user();
            $lecture = optional($user)->lecture;
            if (!$user || !$lecture) {
                return redirect()->route('login');
            }

            $assignment = TeachingDuty::with('lecture')->findOrFail($id);

            // Chỉ được duyệt phân công của giảng viên trong bộ môn mình
            if ($assignment->lecture->department_id != $lecture->department_id) {
                return back()->with('error', 'Bạn không có quyền duyệt phân công này!');
            }

            $approvedId = StatusCode::where('name', 'approved')->value('id');

            $assignment->update(['status_id' => $approvedId]);

            return back()->with('success', 'Duyệt phân công giảng dạy thành công!');
        } catch (\Exception $e) {
            return back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Từ chối một phân công giảng dạy, kèm lý do.
     */
    public function rejectAssignment(Request $request, $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        try {
            $user    = Auth::user();
            $lecture = optional($user)->lecture;
            if (!$user || !$lecture) {
                return redirect()->route('login');
            }

            $assignment = TeachingDuty::with('lecture')->findOrFail($id);

            // Kiểm tra quyền từ chối – vẫn theo bộ môn của Trưởng bộ môn
            if ($assignment->lecture->department_id != $lecture->department_id) {
                return back()->with('error', 'Bạn không có quyền từ chối phân công này!');
            }

            // Lấy id status "rejected" trong bảng status_codes
            $rejectedId = StatusCode::where('name', 'rejected')->value('id');

            // Ghép thêm lý do vào notes (nếu notes null thì cho rỗng)
            $oldNotes = $assignment->notes ?? '';
            $newNotes = trim($oldNotes . "\nLý do từ chối: " . $request->rejection_reason);

            $assignment->update([
                'status_id' => $rejectedId,
                'notes'     => $newNotes,
            ]);

            return back()->with('success', 'Từ chối phân công giảng dạy thành công!');
        } catch (\Exception $e) {
            return back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Theo dõi tiến độ hoàn thành giờ dạy của GV trong bộ môn.
     */
    public function theodoitiendo()
    {
        $user    = Auth::user();
        $lecture = optional($user)->lecture;
        if (!$user || !$lecture) {
            return redirect()->route('login');
        }

        $currentYear     = AcademicYear::orderBy('id', 'desc')->first();
        $currentSemester = Semester::orderBy('id', 'desc')->first();

        $approvedId  = StatusCode::where('name', 'approved')->value('id');
        $completedId = StatusCode::where('name', 'completed')->value('id');

        $departmentId = $lecture->department_id;

        $lecturers = Lecture::with(['department'])
            ->where('department_id', $departmentId)
            ->where('status_id', 1) // đang làm việc
            ->get()
            ->map(function ($lecturer) use ($currentYear, $currentSemester, $approvedId, $completedId) {

                $totalHours = TeachingDuty::where('lecture_id', $lecturer->id)
                    ->when($currentYear, fn($q)    => $q->where('academic_year_id', $currentYear->id))
                    ->when($currentSemester, fn($q)=> $q->where('semester_id', $currentSemester->id))
                    ->when($approvedId, fn($q)     => $q->where('status_id', $approvedId))
                    ->sum('hours');

                $completedHours = TeachingDuty::where('lecture_id', $lecturer->id)
                    ->when($currentYear, fn($q)    => $q->where('academic_year_id', $currentYear->id))
                    ->when($currentSemester, fn($q)=> $q->where('semester_id', $currentSemester->id))
                    ->when($completedId, fn($q)    => $q->where('status_id', $completedId))
                    ->sum('hours');

                $lecturer->total_hours         = $totalHours;
                $lecturer->completed_hours     = $completedHours;
                $lecturer->progress_percentage = $totalHours > 0
                    ? round(($completedHours / $totalHours) * 100, 2)
                    : 0;

                return $lecturer;
            });

        $stats = [
            'total_lecturers'  => $lecturers->count(),
            'total_hours'      => $lecturers->sum('total_hours'),
            'completed_hours'  => $lecturers->sum('completed_hours'),
            'average_progress' => $lecturers->avg('progress_percentage'),
        ];

        return view('truongbomon.quanlygiangvien.theodoitiendo', compact(
            'lecturers',
            'stats',
            'currentYear',
            'currentSemester'
        ));
    }

    /**
     * Đánh dấu một phân công là đã hoàn thành.
     */
    public function markCompleted($id)
    {
        try {
            $user    = Auth::user();
            $lecture = optional($user)->lecture;
            if (!$user || !$lecture) {
                return redirect()->route('login');
            }

            $assignment = TeachingDuty::with('lecture')->findOrFail($id);

            if ($assignment->lecture->department_id != $lecture->department_id) {
                return back()->with('error', 'Bạn không có quyền thực hiện thao tác này!');
            }

            $completedId = StatusCode::where('name', 'completed')->value('id');

            $assignment->update(['status_id' => $completedId]);

            return back()->with('success', 'Đánh dấu hoàn thành phân công thành công!');
        } catch (\Exception $e) {
            return back()->with('error', 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    /**
     * Màn hình định mức giờ chuẩn giảng viên trong bộ môn.
     * Yêu cầu: khi chọn Năm học thì chỉ hiển thị Học kỳ thuộc Năm học đó.
     */
    public function dinhmucGioChuan(Request $request)
    {
        $user    = Auth::user();
        $lecture = optional($user)->lecture;
        if (!$user) {
            return redirect()->route('login');
        }
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;

        // ====== 1. Combobox Năm học ======
        $academicYears = AcademicYear::orderBy('year_code', 'desc')->get();

        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');

        // Nếu chưa chọn năm học thì lấy năm mới nhất
        if (!$selectedYearId && $academicYears->count()) {
            $selectedYearId = $academicYears->first()->id;
        }

        // ====== 2. Lấy danh sách học kỳ CHỈ thuộc năm học đã chọn ======
        $semestersQuery = Semester::query();

        if ($selectedYearId) {
            $semestersQuery->where('academic_year_id', $selectedYearId);
        }

        $semesters = $semestersQuery
            ->orderBy('semester_name')
            ->get();

        // Nếu chưa chọn học kỳ, hoặc học kỳ hiện tại không thuộc năm đang chọn
        if (
            !$selectedSemesterId ||
            $semesters->where('id', $selectedSemesterId)->isEmpty()
        ) {
            $selectedSemesterId = $semesters->first()->id ?? null;
        }

        // ====== 3. Lấy id status approved / completed ======
        $approvedId  = StatusCode::where('name', 'approved')->value('id');
        $completedId = StatusCode::where('name', 'completed')->value('id');

        // ====== 4. Lấy danh sách giảng viên + giờ đã phân công ======
        $lecturers = Lecture::with('department')
            ->where('department_id', $departmentId)
            ->where('status_id', 1) // đang làm việc
            ->orderBy('full_name')
            ->get()
            ->map(function ($gv) use ($selectedYearId, $selectedSemesterId, $approvedId, $completedId) {
                $approvedHours = TeachingDuty::where('lecture_id', $gv->id)
                    ->when($selectedYearId, function ($q) use ($selectedYearId) {
                        $q->where('academic_year_id', $selectedYearId);
                    })
                    ->when($selectedSemesterId, function ($q) use ($selectedSemesterId) {
                        $q->where('semester_id', $selectedSemesterId);
                    })
                    ->when($approvedId || $completedId, function ($q) use ($approvedId, $completedId) {
                        $ids = array_filter([$approvedId, $completedId]);
                        if ($ids) {
                            $q->whereIn('status_id', $ids);
                        }
                    })
                    ->sum('hours');

                $maxStandard = $gv->max_standard_hours ?? 600;
                $remaining   = max(0, $maxStandard - $approvedHours);

                $gv->approved_hours  = $approvedHours;
                $gv->max_standard    = $maxStandard;
                $gv->remaining_hours = $remaining;

                return $gv;
            });

        return view('truongbomon.quanlygiangvien.dinhmucgiochuan', [
            'lecturers'          => $lecturers,
            'academicYears'      => $academicYears,
            'semesters'          => $semesters,          // đã lọc theo năm học
            'selectedYearId'     => $selectedYearId,
            'selectedSemesterId' => $selectedSemesterId,
        ]);
    }

    /**
     * Lưu định mức giờ chuẩn cho GV trong bộ môn.
     */
    public function dinhmucGioChuanUpdate(Request $request)
    {
        $user    = Auth::user();
        $lecture = optional($user)->lecture;
        if (!$user) {
            return redirect()->route('login');
        }
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;

        // Validate: max_standard_hours là mảng [lecture_id => value]
        $request->validate([
            'max_standard_hours'   => 'required|array',
            'max_standard_hours.*' => 'nullable|numeric|min:0|max:2000',
        ], [
            'max_standard_hours.*.numeric' => 'Định mức phải là số.',
            'max_standard_hours.*.min'     => 'Định mức phải >= 0.',
        ]);

        $data = $request->input('max_standard_hours', []);

        foreach ($data as $lectureId => $value) {
            // Chỉ cho phép chỉnh GV trong bộ môn của mình
            $gv = Lecture::where('id', $lectureId)
                ->where('department_id', $departmentId)
                ->first();

            if (!$gv) {
                continue;
            }

            $gv->max_standard_hours = ($value === '' || $value === null)
                ? null
                : (int) $value;

            $gv->save();
        }

        return back()->with('success', 'Đã cập nhật định mức giờ chuẩn cho giảng viên trong bộ môn.');
    }
}
