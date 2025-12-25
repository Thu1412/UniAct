<?php

namespace App\Http\Controllers\TruongKhoa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

// Models
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\Course;
use App\Models\CourseSemester;
use App\Models\TeachingAssignment;
use App\Models\Room;
use App\Models\Workload;
use App\Models\StatusCode;

class PhanCongKhoiLuongController extends Controller
{
    /**
     * Lấy năm học & học kỳ hiện tại theo TRƯỜNG
     */
    private function getCurrentYearAndSemester(int $universityId): array
    {
        $currentYear = AcademicYear::where('university_id', $universityId)
            ->orderBy('id', 'desc')
            ->first();

        $currentSemester = null;

        if ($currentYear) {
            $currentSemester = Semester::where('academic_year_id', $currentYear->id)
                ->orderBy('order_number', 'desc')
                ->first();
        }

        return [$currentYear, $currentSemester];
    }

    /**
     * Lấy khoa hiện tại của user trưởng khoa (lecture -> department -> faculty)
     */
    private function getCurrentFacultyId($user): ?int
    {
        $lecture = $user->lecture;

        if ($lecture && $lecture->department) {
            return $lecture->department->faculty_id;
        }

        // Nếu sau này anh dùng lecture_roles thì xử lý thêm ở đây
        return null;
    }

    /**
     * 1. Phân công giảng dạy (tổng hợp) cho TRƯỞNG KHOA
     * Route: truongkhoa.phancongkhoiluong.phanconggiangday
     * Có filter năm học / học kỳ (GET: academic_year_id, semester_id)
     */
    public function phanconggiangday(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        $universityId = $user->university_id;

        // Lấy khoa hiện tại của trưởng khoa
        $facultyId = $this->getCurrentFacultyId($user);
        if (!$facultyId) {
            abort(403, 'Không xác định được khoa của tài khoản Trưởng khoa.');
        }

        // Năm học & học kỳ hiện tại (để hiển thị "hiện tại" trên UI)
        [$currentYear, $currentSemester] = $this->getCurrentYearAndSemester($universityId);

        // Danh sách tất cả năm học của trường (cho filter)
        $academicYears = AcademicYear::where('university_id', $universityId)
            ->orderBy('start_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Lấy năm học được chọn từ request (nếu không chọn thì dùng currentYear)
        $selectedYearId = $request->input('academic_year_id');
        if (!$selectedYearId && $currentYear) {
            $selectedYearId = $currentYear->id;
        }

        // Danh sách học kỳ theo năm học được chọn
        $semesters = collect();
        if ($selectedYearId) {
            $semesters = Semester::where('academic_year_id', $selectedYearId)
                ->orderBy('order_number')
                ->get();
        }

        // Lấy học kỳ được chọn từ request (nếu không chọn thì dùng currentSemester nếu cùng năm)
        $selectedSemesterId = $request->input('semester_id');
        if (
            !$selectedSemesterId &&
            $currentSemester &&
            (int)$selectedYearId === (int)$currentSemester->academic_year_id
        ) {
            $selectedSemesterId = $currentSemester->id;
        }

        // Danh sách bộ môn thuộc khoa
        $departments = Department::where('faculty_id', $facultyId)
            ->orderBy('department_name')
            ->get();

        $departmentIds = $departments->pluck('id');

        // Tất cả phân công giảng dạy trong các bộ môn của khoa, lọc theo năm học / học kỳ được chọn
        $assignments = TeachingAssignment::with([
                'lecture.department',
                'courseSemester.course' => function ($q) {
                    $q->with(['department', 'educationProgram']);
                },
                'academicYear',
                'semester',
            ])
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->when($selectedSemesterId, function ($q) use ($selectedSemesterId) {
                $q->where('semester_id', $selectedSemesterId);
            })
            ->whereHas('courseSemester.course.department', function ($q) use ($departmentIds) {
                $q->whereIn('id', $departmentIds);
            })
            ->orderBy('lecture_id')
            ->get();

        // Gom theo bộ môn để view hiển thị
        $groupedByDepartment = $assignments->groupBy(function ($item) {
            return optional(optional($item->courseSemester)->course->department)->id;
        });

        // Phòng học active trong trường (dùng sau nếu cần)
        $activeStatusId = StatusCode::where('name', 'active')->value('id');

        $rooms = Room::where('university_id', $universityId)
            ->when($activeStatusId, function ($q) use ($activeStatusId) {
                $q->where('status_id', $activeStatusId);
            })
            ->orderBy('name')
            ->get();

        return view('truongkhoa.phancongkhoiluong.phanconggiangday', compact(
            'currentYear',
            'currentSemester',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId',
            'departments',
            'groupedByDepartment',
            'rooms'
        ));
    }

    /**
     * 2. Khối lượng công việc giảng viên trong KHOA
     * Route: truongkhoa.phancongkhoiluong.khoiluongcongviec
     * Có filter theo năm học / học kỳ
     */
    public function khoiluongcongviec(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        $universityId = $user->university_id;

        $facultyId = $this->getCurrentFacultyId($user);
        if (!$facultyId) {
            abort(403, 'Không xác định được khoa của tài khoản Trưởng khoa.');
        }

        // Năm học & học kỳ hiện tại
        [$currentYear, $currentSemester] = $this->getCurrentYearAndSemester($universityId);

        // Danh sách năm học
        $academicYears = AcademicYear::where('university_id', $universityId)
            ->orderBy('start_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Năm học được chọn
        $selectedYearId = $request->input('academic_year_id');
        if (!$selectedYearId && $currentYear) {
            $selectedYearId = $currentYear->id;
        }

        // Danh sách học kỳ theo năm học được chọn
        $semesters = collect();
        if ($selectedYearId) {
            $semesters = Semester::where('academic_year_id', $selectedYearId)
                ->orderBy('order_number')
                ->get();
        }

        // Học kỳ được chọn
        $selectedSemesterId = $request->input('semester_id');
        if (
            !$selectedSemesterId &&
            $currentSemester &&
            (int)$selectedYearId === (int)$currentSemester->academic_year_id
        ) {
            $selectedSemesterId = $currentSemester->id;
        }

        // Lấy object năm học / học kỳ đang chọn để show trên UI
        $selectedYear = null;
        if ($selectedYearId) {
            $selectedYear = $academicYears->firstWhere('id', (int)$selectedYearId);
        }

        $selectedSemester = null;
        if ($selectedSemesterId && $semesters->isNotEmpty()) {
            $selectedSemester = $semesters->firstWhere('id', (int)$selectedSemesterId);
        }

        // Các bộ môn thuộc khoa
        $departments = Department::where('faculty_id', $facultyId)->get();
        $departmentIds = $departments->pluck('id');

        // Workload của tất cả giảng viên thuộc các bộ môn
        $workloads = Workload::with(['lecture.department'])
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->when($selectedSemesterId, function ($q) use ($selectedSemesterId) {
                $q->where('semester_id', $selectedSemesterId);
            })
            ->whereHas('lecture', function ($q) use ($departmentIds) {
                $q->whereIn('department_id', $departmentIds);
            })
            ->orderByDesc('standard_hours')
            ->get();

        $groupedByDepartment = $workloads->groupBy(function ($item) {
            return optional($item->lecture->department)->id;
        });

        return view('truongkhoa.phancongkhoiluong.khoiluongcongviec', compact(
            'currentYear',
            'currentSemester',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId',
            'selectedYear',
            'selectedSemester',
            'departments',
            'workloads',
            'groupedByDepartment'
        ));
    }

    /**
     * 3. Trưởng khoa DUYỆT 1 phân công
     * Route: truongkhoa.assignments.approve
     */
    public function approveAssignment(TeachingAssignment $assignment, Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền thực hiện thao tác này.');
        }

        // (Tuỳ chọn) Kiểm tra phân công này có thuộc khoa của TK không
        $facultyId = $this->getCurrentFacultyId($user);
        if ($facultyId) {
            $assignmentFacultyId = optional(optional($assignment->courseSemester)->course->department)->faculty_id;
            if ($assignmentFacultyId && $assignmentFacultyId != $facultyId) {
                abort(403, 'Phân công này không thuộc khoa của bạn.');
            }
        }

        $assignment->dean_status = 'approved';
        // Nếu có form ghi chú dean_note gửi lên thì lấy, không thì giữ nguyên
        if ($request->filled('dean_note')) {
            $assignment->dean_note = $request->input('dean_note');
        }
        $assignment->save();

        return Redirect::back()->with('success', 'Đã duyệt phân công giảng dạy.');
    }

    /**
     * 4. Trưởng khoa TỪ CHỐI 1 phân công
     * Route: truongkhoa.assignments.reject
     */
    public function rejectAssignment(TeachingAssignment $assignment, Request $request)
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền thực hiện thao tác này.');
        }

        $facultyId = $this->getCurrentFacultyId($user);
        if ($facultyId) {
            $assignmentFacultyId = optional(optional($assignment->courseSemester)->course->department)->faculty_id;
            if ($assignmentFacultyId && $assignmentFacultyId != $facultyId) {
                abort(403, 'Phân công này không thuộc khoa của bạn.');
            }
        }

        $assignment->dean_status = 'rejected';
        if ($request->filled('dean_note')) {
            $assignment->dean_note = $request->input('dean_note');
        }
        $assignment->save();

        return Redirect::back()->with('success', 'Đã TỪ CHỐI phân công giảng dạy.');
    }
    /**
 * 5. Trưởng khoa tính lại khối lượng công việc giảng viên trong khoa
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

    // Lấy năm học / học kỳ được chọn từ form (nút "Cập nhật khối lượng")
    $selectedYearId     = $request->input('academic_year_id');
    $selectedSemesterId = $request->input('semester_id');

    if (!$selectedYearId || !$selectedSemesterId) {
        return Redirect::back()->with('error', 'Vui lòng chọn Năm học và Học kỳ trước khi tính khối lượng.');
    }

    // Các bộ môn thuộc khoa
    $departments = Department::where('faculty_id', $facultyId)->get();
    $departmentIds = $departments->pluck('id');

    // Tất cả giảng viên thuộc các bộ môn trong khoa
    $lecturers = Lecture::whereIn('department_id', $departmentIds)
        ->where('university_id', $universityId)
        ->get();

    $updated  = 0;
    $deleted  = 0;

    foreach ($lecturers as $lecture) {
        // ===== 1. Giờ giảng dạy (từ TeachingDuty) =====
        $teachingHours = TeachingDuty::where('lecture_id', $lecture->id)
            ->where('academic_year_id', $selectedYearId)
            ->where('semester_id', $selectedSemesterId)
            // nếu anh có cột status (approved/pending) thì lọc thêm:
            ->where('status', 'approved')
            ->sum('hours');

        // ===== 2. Giờ coi thi / nhiệm vụ khác (tạm để 0, sau này anh bổ sung thêm logic) =====
        $examHours  = 0;
        $otherHours = 0;

        $standardHours = $teachingHours + $examHours + $otherHours;

        // Nếu hoàn toàn không có giờ nào => xoá workload cũ (nếu có) cho sạch
        if ($standardHours <= 0) {
            $deleted += Workload::where('lecture_id', $lecture->id)
                ->where('academic_year_id', $selectedYearId)
                ->where('semester_id', $selectedSemesterId)
                ->delete();
            continue;
        }

        // ===== 3. Ghi vào bảng workloads (updateOrCreate) =====
        Workload::updateOrCreate(
            [
                'lecture_id'       => $lecture->id,
                'academic_year_id' => $selectedYearId,
                'semester_id'      => $selectedSemesterId,
            ],
            [
                'teaching_hours'         => $teachingHours,
                'exam_proctoring_hours'  => $examHours,
                'other_duty_hours'       => $otherHours,
                'standard_hours'         => $standardHours,
                // notes anh có thể giữ nguyên hoặc set null
            ]
        );

        $updated++;
    }

    $msg = "Đã tính lại khối lượng cho {$updated} giảng viên trong khoa.";
    if ($deleted > 0) {
        $msg .= " Đã xoá {$deleted} bản ghi workload không còn giờ nào.";
    }

    return Redirect::back()->with('success', $msg);
}

}
