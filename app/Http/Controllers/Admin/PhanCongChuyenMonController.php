<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Department;
use App\Models\Lecture;
use App\Models\CourseSemester;
use App\Models\Course;
use App\Models\TeachingAssignment;

class PhanCongChuyenMonController extends Controller
{
    /**
     * Màn hình phân công chuyên môn:
     * - Chọn Năm học, Học kỳ, Bộ môn
     * - Hiển thị các môn (course_semesters + courses)
     * - Gán giảng viên + số nhóm LT/TH
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        // ====== Filter ======
        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');
        $selectedDeptId     = $request->input('department_id');

        // Năm học thuộc trường
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->get();

        // Học kỳ (nếu chọn năm thì lọc theo năm)
        $semesters = Semester::when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->orderBy('order_number')
            ->get();

        // Bộ môn thuộc trường
        $departments = Department::whereHas('faculty', function ($q) use ($user) {
                $q->where('university_id', $user->university_id);
            })
            ->orderBy('department_name')
            ->get();

        // Nếu chưa chọn đủ filter thì chưa load danh sách môn
        $courseSemesters = collect();
        $lecturers       = collect();
        $assignments     = collect();

        if ($selectedYearId && $selectedSemesterId && $selectedDeptId) {
            // Danh sách môn mở theo năm học + học kỳ + bộ môn
            $courseSemesters = CourseSemester::with(['course', 'academicYear', 'semester'])
                ->where('academic_year_id', $selectedYearId)
                ->where('semester_id', $selectedSemesterId)
                ->whereHas('course', function ($q) use ($selectedDeptId) {
                    $q->where('department_id', $selectedDeptId);
                })
                ->orderByDesc('id')
                ->get();

            // Giảng viên trong bộ môn đó
            $lecturers = Lecture::where('department_id', $selectedDeptId)
                ->where('university_id', $user->university_id)
                ->orderBy('full_name')
                ->get();

            // Load sẵn phân công hiện có
            $assignments = TeachingAssignment::with('lecture')
                ->where('academic_year_id', $selectedYearId)
                ->where('semester_id', $selectedSemesterId)
                ->whereIn('course_semester_id', $courseSemesters->pluck('id'))
                ->get()
                ->keyBy('course_semester_id'); // key theo course_semester_id cho dễ lookup
        }

        return view('admin.phancongchuyenmon.index', compact(
            'academicYears',
            'semesters',
            'departments',
            'selectedYearId',
            'selectedSemesterId',
            'selectedDeptId',
            'courseSemesters',
            'lecturers',
            'assignments'
        ));
    }

    public function save(Request $request)
{
    $user = Auth::user();
    if (!$user) abort(401);

    $items = $request->input('items', []);

    if (empty($items)) {
        return back()->with('error', 'Không có dữ liệu để lưu.');
    }

    $errors   = [];
    $warnings = [];

    foreach ($items as $row) {
        $courseSemesterId = $row['course_semester_id'] ?? null;
        $lectureId        = $row['lecture_id'] ?? null;
        $yearId           = $row['academic_year_id'] ?? null;
        $semesterId       = $row['semester_id'] ?? null;

        $theoryGroups     = (int)($row['theory_groups'] ?? 0);
        $practiceGroups   = (int)($row['practice_groups'] ?? 0);

        // Nếu không có giảng viên và không có nhóm nào -> bỏ qua
        if (!$courseSemesterId || (!$lectureId && $theoryGroups == 0 && $practiceGroups == 0)) {
            continue;
        }

        // Validate
        $courseSemester = CourseSemester::with('course')->find($courseSemesterId);
        $lecture        = $lectureId ? Lecture::find($lectureId) : null;

        if (!$courseSemester) {
            $errors[] = "Môn có ID course_semester={$courseSemesterId} không tồn tại.";
            continue;
        }
        if ($lectureId && !$lecture) {
            $errors[] = "Giảng viên ID={$lectureId} không tồn tại.";
            continue;
        }

        $course = $courseSemester->course;
        if (!$course) {
            $errors[] = "Course_semester ID={$courseSemesterId} không có môn học đi kèm.";
            continue;
        }

        // ====== Tính số tiết ======
        $theoryCredits   = (int)($course->theory_credits ?? 0);
        $practiceCredits = (int)($course->practice_credits ?? 0);

        $totalPeriods = $theoryCredits * 15 * $theoryGroups
                      + $practiceCredits * 30 * $practiceGroups;

        // Nếu không gán GV thì xóa phân công cũ
        if (!$lectureId) {
            TeachingAssignment::where('course_semester_id', $courseSemesterId)->delete();
            continue;
        }

        // ====== Check không vượt định mức 600 tiết/năm ======
        $maxHours = $lecture->max_standard_hours ?? 600;

        // Lấy bản ghi cũ (nếu có) để trừ ra
        $assignment = TeachingAssignment::where('course_semester_id', $courseSemesterId)
            ->where('lecture_id', $lectureId)
            ->first();

        $oldPeriods = $assignment ? (int)$assignment->total_periods : 0;

        $currentTotal = TeachingAssignment::where('lecture_id', $lectureId)
            ->where('academic_year_id', $yearId)
            ->sum('total_periods');

        $newTotalIfSaved = $currentTotal - $oldPeriods + $totalPeriods;

        if ($newTotalIfSaved > $maxHours) {
            $warnings[] = "Giảng viên {$lecture->full_name} sẽ vượt định mức ({$maxHours} tiết) nếu gán thêm môn {$course->course_name}.";
            continue;
        }

        // ====== Lưu / cập nhật (AUTO APPROVED DO ADMIN) ======
        if (!$assignment) {
            $assignment = new TeachingAssignment();
            $assignment->lecture_id         = $lectureId;
            $assignment->course_semester_id = $courseSemesterId;
        }

        $assignment->academic_year_id = $yearId ?: $courseSemester->academic_year_id;
        $assignment->semester_id      = $semesterId ?: $courseSemester->semester_id;
        $assignment->theory_groups    = $theoryGroups;
        $assignment->practice_groups  = $practiceGroups;
        $assignment->total_periods    = $totalPeriods;

        // 👇 Quan trọng: Admin lưu là coi như Trưởng khoa đã duyệt
        $assignment->dean_status = 'approved';
        $assignment->dean_note   = 'Phân công do Admin tạo, tự động duyệt.';

        $assignment->save();
    }

    $msg = 'Đã lưu phân công chuyên môn (tự động duyệt).';
    if (!empty($warnings)) {
        $msg .= ' Một số dòng bị bỏ qua do vượt định mức.';
    }

    return back()->with([
        'success'  => $msg,
        'warnings' => $warnings,
        'errors'   => $errors,
    ]);
}
}

