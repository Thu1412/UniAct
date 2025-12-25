<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\EducationProgram;
use App\Models\CourseSemester;
use App\Models\Lecture;
use App\Models\TeachingAssignment;
use App\Models\Department;

class PhanCongChuyenMonController extends Controller
{
    public function index(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $universityId = $user->university_id ?? null;

    // Bộ môn & khoa của trưởng bộ môn
    $departmentId = $user->department_id ?? optional($user->lecture)->department_id ?? null;
    $facultyId    = null;

    if ($departmentId) {
        $dept = Department::find($departmentId);
        $facultyId = $dept?->faculty_id;
    }

    // 1. Danh sách năm học theo trường
    $academicYears = AcademicYear::when($universityId, function ($q) use ($universityId) {
            $q->where('university_id', $universityId);
        })
        ->orderBy('start_date', 'desc')
        ->get();

    // 2. Lấy filter từ request
    $selectedAcademicYearId = $request->input('academic_year_id');
    $selectedSemesterId     = $request->input('semester_id');
    $selectedCurriculumId   = $request->input('curriculum_id');

    // 3. Học kỳ của năm học đã chọn
    if ($selectedAcademicYearId) {
        $semesters = Semester::where('academic_year_id', $selectedAcademicYearId)
            ->orderBy('order_number')
            ->get();
    } else {
        $semesters = collect();
    }

    // 4. CTĐT theo khoa của trưởng bộ môn
    $curricula = EducationProgram::when($facultyId, function ($q) use ($facultyId) {
            $q->where('faculty_id', $facultyId);
        })
        ->orderBy('program_name')
        ->get();

    $coursesInProgram = collect();
    $lectures         = collect();
    $existingAssign   = [];

    if ($selectedAcademicYearId && $selectedSemesterId && $selectedCurriculumId) {
        // 5. Lấy tất cả học phần đã mở theo NĂM HỌC + HỌC KỲ + CTĐT
        $coursesInProgram = CourseSemester::with('course')
            ->where('academic_year_id', $selectedAcademicYearId)
            ->where('semester_id', $selectedSemesterId)
            ->whereHas('course', function ($q) use ($selectedCurriculumId) {
                $q->where('education_program_id', $selectedCurriculumId);
            })
            ->orderBy('id')
            ->get();

        // 6. Danh sách giảng viên của bộ môn
        $lectures = Lecture::when($departmentId, function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->when(!$departmentId && $universityId, function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->orderBy('full_name')
            ->get();

        // 7. Phân công hiện tại
        if ($coursesInProgram->count() > 0) {
            $assignments = TeachingAssignment::with('lecture')
                ->where('academic_year_id', $selectedAcademicYearId)
                ->where('semester_id', $selectedSemesterId)
                ->whereIn('course_semester_id', $coursesInProgram->pluck('id'))
                ->get();

            foreach ($assignments as $a) {
                $existingAssign[$a->course_semester_id] = $a;
            }
        }
    }

    return view('truongbomon.phancongchuyenmon.lapphanconggiangday', compact(
        'academicYears',
        'semesters',
        'curricula',
        'selectedAcademicYearId',
        'selectedSemesterId',
        'selectedCurriculumId',
        'coursesInProgram',
        'lectures',
        'existingAssign'
    ));
}


    public function store(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $request->validate([
        'academic_year_id' => 'required|exists:academic_years,id',
        'semester_id'      => 'required|exists:semesters,id',
        'curriculum_id'    => 'required|exists:education_programs,id',
        'assignments'      => 'array',
    ]);

    $academicYearId = (int) $request->input('academic_year_id');
    $semesterId     = (int) $request->input('semester_id');
    $curriculumId   = (int) $request->input('curriculum_id');
    $assignments    = $request->input('assignments', []);

    $warnings = [];

    // Tổng số tiết hiện tại của từng GV trong năm
    $totalHoursByLecture = [];

    $currentTotals = TeachingAssignment::selectRaw('lecture_id, SUM(total_periods) as total_periods')
        ->where('academic_year_id', $academicYearId)
        ->groupBy('lecture_id')
        ->get();

    foreach ($currentTotals as $ct) {
        $totalHoursByLecture[$ct->lecture_id] = (int) $ct->total_periods;
    }

    foreach ($assignments as $row) {
        $courseSemesterId = $row['course_semester_id'] ?? null;
        $lectureId        = $row['lecture_id'] ?? null;

        if (!$courseSemesterId || !$lectureId) {
            continue;
        }

        $courseSemester = CourseSemester::with('course')->find($courseSemesterId);
        if (!$courseSemester || !$courseSemester->course) {
            continue;
        }

        // Xác định trạng thái mở: ưu tiên status_id
        $openStatusIds = [13]; // sửa theo status_codes thật của anh

        $isOpen = false;
        if (!is_null($courseSemester->status_id)) {
            $isOpen = in_array($courseSemester->status_id, $openStatusIds);
        } else {
            $isOpen = ($courseSemester->status === 'open' || $courseSemester->status === null);
        }

        if (!$isOpen) {
            // Không phân công cho học phần đã khóa
            continue;
        }

        $course    = $courseSemester->course;
        $ltCredits = $course->theory_credits   ?? 0;
        $thCredits = $course->practice_credits ?? 0;

        $ltHours   = $ltCredits * 15;
        $thHours   = $thCredits * 30;
        $totalHours = $ltHours + $thHours;

        $theoryGroups   = $ltCredits > 0 ? 1 : 0;
        $practiceGroups = $thCredits > 0 ? 1 : 0;

        if (!isset($totalHoursByLecture[$lectureId])) {
            $totalHoursByLecture[$lectureId] = 0;
        }
        $totalHoursByLecture[$lectureId] += $totalHours;

        // Lấy định mức theo từng GV
        $lecture = Lecture::find($lectureId);
        $maxHours = $lecture?->max_standard_hours ?? 600;

        if ($totalHoursByLecture[$lectureId] > $maxHours) {
            $name = $lecture?->full_name ?? ('ID ' . $lectureId);
            $warnings[] = "Giảng viên {$name} đã vượt {$maxHours} tiết/năm (hiện tại khoảng {$totalHoursByLecture[$lectureId]} tiết).";
        }

        TeachingAssignment::updateOrCreate(
            [
                'lecture_id'        => $lectureId,
                'course_semester_id'=> $courseSemesterId,
            ],
            [
                'theory_groups'     => $theoryGroups,
                'practice_groups'   => $practiceGroups,
                'total_periods'     => $totalHours,
                'academic_year_id'  => $academicYearId,
                'semester_id'       => $semesterId,
                'note'              => null,
            ]
        );
    }

    return redirect()
        ->route('truongbomon.phancongchuyenmon.index', [
            'academic_year_id' => $academicYearId,
            'semester_id'      => $semesterId,
            'curriculum_id'    => $curriculumId,
        ])
        ->with('success', 'Lưu phân công chuyên môn thành công.')
        ->with('warnings', $warnings);
}
public function theodoitiendogiochuan(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $universityId = $user->university_id ?? null;

    // Bộ môn & khoa của trưởng bộ môn
    $departmentId = $user->department_id ?? optional($user->lecture)->department_id ?? null;

    // 1. Danh sách năm học theo trường
    $academicYears = AcademicYear::when($universityId, function ($q) use ($universityId) {
            $q->where('university_id', $universityId);
        })
        ->orderBy('start_date', 'desc')
        ->get();

    // Năm học đang chọn (mặc định là năm mới nhất nếu không chọn)
    $selectedAcademicYearId = $request->input('academic_year_id');
    if (!$selectedAcademicYearId && $academicYears->count() > 0) {
        $selectedAcademicYearId = $academicYears->first()->id;
    }

    // 2. Lấy danh sách giảng viên thuộc bộ môn (hoặc toàn trường nếu không gắn bộ môn)
    $lecturesQuery = Lecture::query();

    if ($departmentId) {
        $lecturesQuery->where('department_id', $departmentId);
    } elseif ($universityId) {
        $lecturesQuery->where('university_id', $universityId);
    }

    $lectures = $lecturesQuery
        ->orderBy('full_name')
        ->get();

    // 3. Lấy tổng số tiết đã phân công cho từng GV trong năm học đã chọn
    $totals = TeachingAssignment::selectRaw('lecture_id, SUM(total_periods) as total_periods')
        ->when($selectedAcademicYearId, function ($q) use ($selectedAcademicYearId) {
            $q->where('academic_year_id', $selectedAcademicYearId);
        })
        ->groupBy('lecture_id')
        ->get()
        ->keyBy('lecture_id');

    // 4. Build dữ liệu tiến độ theo từng giảng viên
    $progressData = $lectures->map(function ($lecture) use ($totals) {
        $assigned = isset($totals[$lecture->id]) ? (int) $totals[$lecture->id]->total_periods : 0;
        $maxHours = $lecture->max_standard_hours ?? 600; // default 600 nếu chưa cấu hình

        $percent = $maxHours > 0 ? round($assigned / $maxHours * 100, 1) : 0;

        // Trạng thái文字
        if ($assigned == 0) {
            $status = 'Chưa phân công';
            $statusType = 'warning';
        } elseif ($assigned < $maxHours) {
            $status = 'Chưa đạt định mức';
            $statusType = 'info';
        } elseif ($assigned == $maxHours) {
            $status = 'Đã đủ giờ chuẩn';
            $statusType = 'success';
        } else {
            $status = 'Vượt giờ chuẩn';
            $statusType = 'danger';
        }

        return [
            'lecture'      => $lecture,
            'assigned'     => $assigned,
            'max_hours'    => $maxHours,
            'percent'      => $percent,
            'status'       => $status,
            'status_type'  => $statusType,
        ];
    });

    return view('truongbomon.phancongchuyenmon.theodoitiendogiochuan', compact(
        'academicYears',
        'selectedAcademicYearId',
        'progressData'
    ));
}

}

