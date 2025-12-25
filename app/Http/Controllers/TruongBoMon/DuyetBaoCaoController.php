<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Models
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Lecture;
use App\Models\Department;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Workload;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Room;
use App\Models\StatusCode;
use App\Models\CourseSemester;
use App\Models\TeachingAssignment;

class DuyetBaoCaoController extends Controller
{
    /**
     * Lấy năm học & học kỳ hiện tại (dùng lại nhiều nơi)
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
     * 1. Báo cáo / duyệt biên bản họp chuyên môn
     * Route: truongbomon.duyetbaocao.hopchuyenmon
     */
    public function hopchuyenmon()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Bắt buộc phải là trưởng bộ môn
        if ($user->role !== 'truongbomon') {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn).');
        }

        $departmentId = $lecture->department_id;
        $universityId = $user->university_id;

        // Năm học & học kỳ hiện tại
        [$currentYear, $currentSemester] = $this->getCurrentYearAndSemester($universityId);

        // ID status nếu có cấu hình (optional)
        $pendingId  = StatusCode::where('name', 'pending')->value('id');
        $approvedId = StatusCode::where('name', 'approved')->value('id');

        // Danh sách cuộc họp chuyên môn của bộ môn
        $meetings = Meeting::with(['department', 'status'])
            ->where('department_id', $departmentId)
            ->when($currentYear, function ($q) use ($currentYear) {
                $q->where('academic_year_id', $currentYear->id);
            })
            ->when($currentSemester, function ($q) use ($currentSemester) {
                $q->where('semester_id', $currentSemester->id);
            })
            ->orderBy('meeting_date', 'desc')
            ->get();

        return view('truongbomon.duyetbaocao.hopchuyenmon', compact(
            'currentYear',
            'currentSemester',
            'meetings'
        ));
    }

    
    public function klcongviec()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Lấy thông tin giảng viên gắn với user
        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên cho tài khoản này.');
        }

        $departmentId = $lecture->department_id;
        $universityId = $user->university_id;

        // Năm học & học kỳ hiện tại
        [$currentYear, $currentSemester] = $this->getCurrentYearAndSemester($universityId);

        // Lấy workloads cho TẤT CẢ giảng viên thuộc bộ môn của Trưởng bộ môn,
        // lọc theo năm học + học kỳ hiện tại
        $workloads = Workload::with(['lecture.department'])
            ->when($currentYear, function ($q) use ($currentYear) {
                $q->where('academic_year_id', $currentYear->id);
            })
            ->when($currentSemester, function ($q) use ($currentSemester) {
                $q->where('semester_id', $currentSemester->id);
            })
            ->whereHas('lecture', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->orderByDesc('standard_hours')
            ->get();

        return view('truongbomon.duyetbaocao.klcongviec', compact(
            'currentYear',
            'currentSemester',
            'workloads'
        ));
    }

    /**
     * 3. Báo cáo kết thúc học phần
     * Route: truongbomon.duyetbaocao.bcketthuchocphan
     */
    public function bcketthuchocphan()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Lấy thông tin giảng viên đang login (Trưởng bộ môn)
        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;
        $universityId = $lecture->university_id;

        // Năm học & học kỳ hiện tại
        [$currentYear, $currentSemester] = $this->getCurrentYearAndSemester($universityId);

        if (!$currentYear || !$currentSemester) {
            // Không có cấu hình NH/HK thì báo nhẹ cho user
            return view('truongbomon.duyetbaocao.bcketthuchocphan', [
                'currentYear'     => $currentYear,
                'currentSemester' => $currentSemester,
                'departmentName'  => optional($lecture->department)->department_name ?? 'Chưa xác định',
                'courseReports'   => collect(),
            ]);
        }

        /**
         * 1) Lấy danh sách học phần thuộc bộ môn
         */
        $courses = Course::with('educationProgram', 'department')
            ->where('department_id', $departmentId)
            ->orderBy('course_code')
            ->get();

        $courseIds = $courses->pluck('id')->all();

        if (empty($courseIds)) {
            $courseReports = collect();
        } else {
            /**
             * 2) Lấy các dòng course_semesters tương ứng trong HK/NH hiện tại
             */
            $courseSemesters = CourseSemester::whereIn('course_id', $courseIds)
                ->where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->get();

            // Map course_id => course_semester_id
            $courseSemesterIdByCourseId = $courseSemesters
                ->pluck('id', 'course_id'); // [course_id => course_semester_id]

            $courseSemesterIds = $courseSemesters->pluck('id')->all();

            /**
             * 3) Lấy phân công giảng dạy (teaching_assignments) cho các môn này
             */
            $teachingAssignments = TeachingAssignment::whereIn('course_semester_id', $courseSemesterIds)
                ->get()
                ->groupBy('course_semester_id');

            /**
             * 4) Lấy thông tin kỳ thi (exams) của các môn này trong HK/NH hiện tại
             */
            $exams = Exam::whereIn('course_id', $courseIds)
                ->where('academic_year_id', $currentYear->id)
                ->where('semester_id', $currentSemester->id)
                ->get()
                ->groupBy('course_id');

            /**
             * 5) Map thành danh sách "courseReports" cho view
             */
            $courseReports = $courses->map(function ($course) use (
                $courseSemesterIdByCourseId,
                $teachingAssignments,
                $exams
            ) {
                $courseId = $course->id;
                $courseSemesterId = $courseSemesterIdByCourseId[$courseId] ?? null;

                $tasForCourse = $courseSemesterId
                    ? ($teachingAssignments[$courseSemesterId] ?? collect())
                    : collect();

                $examsForCourse = $exams[$courseId] ?? collect();

                // Tổng số tiết từ total_periods
                $totalPeriods = $tasForCourse->sum('total_periods');

                // Số giảng viên tham gia dạy
                $lecturerCount = $tasForCourse->pluck('lecture_id')->unique()->count();

                // Số kỳ thi & tổng SV dự kiến
                $examCount        = $examsForCourse->count();
                $expectedStudents = $examsForCourse->sum('expected_students');

                // Trạng thái đơn giản (anh có thể chỉnh logic tùy ý)
                if ($examCount === 0) {
                    $status     = 'Chưa tổ chức thi';
                    $statusType = 'warning';
                } elseif ($expectedStudents <= 0) {
                    $status     = 'Chưa có số lượng SV';
                    $statusType = 'secondary';
                } else {
                    $status     = 'Đã tổ chức thi (theo kế hoạch)';
                    $statusType = 'success';
                }

                return (object) [
                    'course'            => $course,
                    'program_name'      => optional($course->educationProgram)->program_name,
                    'total_periods'     => $totalPeriods,
                    'lecturer_count'    => $lecturerCount,
                    'exam_count'        => $examCount,
                    'expected_students' => $expectedStudents,
                    'status'            => $status,
                    'status_type'       => $statusType,
                    'notes'             => null,
                ];
            });
        }

        $departmentName = optional($lecture->department)->department_name ?? 'Chưa xác định';

        return view('truongbomon.duyetbaocao.bcketthuchocphan', compact(
            'currentYear',
            'currentSemester',
            'departmentName',
            'courseReports'
        ));
    }
}
