<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Course;
use App\Models\EducationProgram;
use App\Models\CourseSemester;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\StatusCode;

class QLHocPhanController extends Controller
{
    /**
     * DANH SÁCH HỌC PHẦN TRONG CTĐT
     */
    public function dshocphan(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên');
        }

        $departmentId = $lecture->department_id;
        $universityId = $lecture->university_id;

        $search            = trim($request->input('q', ''));
        $selectedCohort    = $request->input('cohort');
        $selectedProgramId = $request->input('program_id');

        $coursesQuery = Course::with([
                'educationProgram.faculty',
                'courseSemesters.semester.academicYear',
            ])
            ->where('department_id', $departmentId)
            ->whereHas('educationProgram.faculty', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            });

        if ($search) {
            $coursesQuery->where(function ($q) use ($search) {
                $q->where('course_code', 'like', "%{$search}%")
                  ->orWhere('course_name', 'like', "%{$search}%");
            });
        }

        if ($selectedCohort) {
            $coursesQuery->whereHas('educationProgram', function ($q) use ($selectedCohort) {
                $q->where('cohort_code', $selectedCohort);
            });
        }

        if ($selectedProgramId) {
            $coursesQuery->where('education_program_id', $selectedProgramId);
        }

        $courses = $coursesQuery
            ->orderBy('course_code', 'asc')
            ->paginate(20)
            ->withQueryString();

        $cohorts = EducationProgram::whereHas('courses', function ($q) use ($departmentId, $universityId) {
                $q->where('department_id', $departmentId)
                  ->whereHas('educationProgram.faculty', function ($q2) use ($universityId) {
                      $q2->where('university_id', $universityId);
                  });
            })
            ->whereNotNull('cohort_code')
            ->distinct()
            ->orderBy('cohort_code')
            ->pluck('cohort_code');

        $programsQuery = EducationProgram::whereHas('courses', function ($q) use ($departmentId, $universityId) {
                $q->where('department_id', $departmentId)
                  ->whereHas('educationProgram.faculty', function ($q2) use ($universityId) {
                      $q2->where('university_id', $universityId);
                  });
            });

        if ($selectedCohort) {
            $programsQuery->where('cohort_code', $selectedCohort);
        }

        $programs = $programsQuery
            ->orderBy('program_name', 'asc')
            ->get();

        return view('truongbomon.hocphan.dshocphan', [
            'courses'           => $courses,
            'cohorts'           => $cohorts,
            'selectedCohort'    => $selectedCohort,
            'programs'          => $programs,
            'selectedProgramId' => $selectedProgramId,
            'search'            => $search,
        ]);
    }

    /**
     * MỞ HỌC PHẦN THEO NĂM HỌC / HỌC KỲ
     */
    public function mohocphan(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $lecture = $user->lecture;
    if (!$lecture) {
        abort(403, 'Không tìm thấy thông tin giảng viên');
    }

    $departmentId = $lecture->department_id;
    $universityId = $lecture->university_id;

    // ==== filter ====
    $search             = trim($request->input('q', ''));
    $selectedCohort     = $request->input('cohort');
    $selectedProgramId  = $request->input('program_id');
    $selectedYearId     = $request->input('academic_year_id');
    $selectedSemesterId = $request->input('semester_id');

    // ====== COMBOBOX NĂM HỌC / HỌC KỲ ======
    // Năm học: luôn load tất cả
    $academicYears = AcademicYear::orderBy('year_code')->get();

    // Học kỳ: nếu đã chọn năm học thì filter theo academic_year_id
    $semestersQuery = Semester::query();

    if ($selectedYearId) {
        $semestersQuery->where('academic_year_id', $selectedYearId);
    }

    $semesters = $semestersQuery
        ->orderBy('semester_name')
        ->get();

    // ====== Khóa ======
    $cohorts = EducationProgram::whereHas('courses', function ($q) use ($departmentId, $universityId) {
            $q->where('department_id', $departmentId)
              ->whereHas('educationProgram.faculty', function ($q2) use ($universityId) {
                  $q2->where('university_id', $universityId);
              });
        })
        ->whereNotNull('cohort_code')
        ->distinct()
        ->orderBy('cohort_code')
        ->pluck('cohort_code');

    // ====== CTĐT ======
    $programsQuery = EducationProgram::whereHas('courses', function ($q) use ($departmentId, $universityId) {
            $q->where('department_id', $departmentId)
              ->whereHas('educationProgram.faculty', function ($q2) use ($universityId) {
                  $q2->where('university_id', $universityId);
              });
        });

    if ($selectedCohort) {
        $programsQuery->where('cohort_code', $selectedCohort);
    }

    $programs = $programsQuery
        ->orderBy('program_name', 'asc')
        ->get();

    // ====== Danh sách học phần ======
    $coursesQuery = Course::with(['educationProgram'])
        ->where('department_id', $departmentId)
        ->whereHas('educationProgram.faculty', function ($q) use ($universityId) {
            $q->where('university_id', $universityId);
        });

    if ($search) {
        $coursesQuery->where(function ($q) use ($search) {
            $q->where('course_code', 'like', "%{$search}%")
              ->orWhere('course_name', 'like', "%{$search}%");
        });
    }

    if ($selectedCohort) {
        $coursesQuery->whereHas('educationProgram', function ($q) use ($selectedCohort) {
            $q->where('cohort_code', $selectedCohort);
        });
    }

    if ($selectedProgramId) {
        $coursesQuery->where('education_program_id', $selectedProgramId);
    }

    $courses = $coursesQuery
        ->orderBy('course_code')
        ->get();

    // ====== Status codes ======
    $statusOpenId   = StatusCode::where('name', 'Đang được mở')->value('id') ?? 13;
    $statusClosedId = StatusCode::where('name', 'Chưa mở')->value('id') ?? 14;

    $statusCodes = StatusCode::whereIn('id', [$statusOpenId, $statusClosedId])
        ->pluck('name', 'id')
        ->toArray();

    $openedMap       = [];
    $courseStatusMap = [];

    if ($selectedSemesterId && $selectedYearId) {
        $openedCourseSemesters = CourseSemester::where('semester_id', $selectedSemesterId)
            ->where('academic_year_id', $selectedYearId)
            ->whereIn('course_id', $courses->pluck('id'))
            ->get();

        foreach ($openedCourseSemesters as $cs) {
            $courseStatusMap[$cs->course_id] = $cs->status_id;
            if ($cs->status_id == $statusOpenId) {
                $openedMap[$cs->course_id] = true;
            }
        }
    }

    return view('truongbomon.hocphan.mohocphan', [
        'courses'            => $courses,
        'cohorts'            => $cohorts,
        'selectedCohort'     => $selectedCohort,
        'programs'           => $programs,
        'selectedProgramId'  => $selectedProgramId,
        'search'             => $search,
        'academicYears'      => $academicYears,
        'semesters'          => $semesters,
        'selectedYearId'     => $selectedYearId,
        'selectedSemesterId' => $selectedSemesterId,
        'openedMap'          => $openedMap,
        'courseStatusMap'    => $courseStatusMap,
        'statusCodes'        => $statusCodes,
        'statusOpenId'       => $statusOpenId,
        'statusClosedId'     => $statusClosedId,
    ]);
}

    /**
     * LƯU DANH SÁCH HỌC PHẦN ĐƯỢC MỞ TRONG MỘT HỌC KỲ
     */
    public function mohocphanStore(Request $request)
    {
        $request->validate([
            'semester_id'      => 'required|exists:semesters,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'program_id'       => 'nullable|exists:education_programs,id',
            'course_ids'       => 'nullable|array',
        ]);

        $semesterId   = (int) $request->input('semester_id');
        $academicYear = (int) $request->input('academic_year_id');
        $openedIds    = $request->input('course_ids', []);
        $openedIds    = array_map('intval', $openedIds);

        $user    = Auth::user();
        $lecture = $user->lecture;

        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên');
        }

        $departmentId = $lecture->department_id;
        $universityId = $lecture->university_id;

        $selectedCohort    = $request->input('cohort');
        $selectedProgramId = $request->input('program_id');

        // Lấy id status
        $statusOpenId   = StatusCode::where('name', 'Đang được mở')->value('id') ?? 13;
        $statusClosedId = StatusCode::where('name', 'Chưa mở')->value('id') ?? 14;

        // Lấy tất cả course thuộc filter hiện tại
        $coursesQuery = Course::where('department_id', $departmentId)
            ->whereHas('educationProgram.faculty', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            });

        if ($selectedCohort) {
            $coursesQuery->whereHas('educationProgram', function ($q) use ($selectedCohort) {
                $q->where('cohort_code', $selectedCohort);
            });
        }

        if ($selectedProgramId) {
            $coursesQuery->where('education_program_id', $selectedProgramId);
        }

        $allCourses = $coursesQuery->pluck('id')->toArray();

        // Với mỗi course thuộc filter:
        // - Nếu có trong openedIds  -> status_id = Đang được mở
        // - Nếu không               -> status_id = Chưa mở
        foreach ($allCourses as $courseId) {
            $isOpened = in_array($courseId, $openedIds);

            CourseSemester::updateOrCreate(
                [
                    'course_id'       => $courseId,
                    'semester_id'     => $semesterId,
                    'academic_year_id'=> $academicYear,
                ],
                [
                    'status_id'       => $isOpened ? $statusOpenId : $statusClosedId,
                ]
            );
        }

        return back()->with('success', 'Đã cập nhật danh sách học phần được mở cho học kỳ này.');
    }
}
