<?php

namespace App\Http\Controllers\TruongKhoa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\EducationProgram;
use App\Models\Faculty;
use App\Models\Course;
use App\Models\Department;
use App\Models\Semester;
use App\Models\CourseSemester;
use App\Models\LectureRole;

class ChuongTrinhHocPhanController extends Controller
{
    protected string $configKey = 'education_systems';

    /**
     * Lấy danh sách faculty_id mà giảng viên này đang giữ vai trò (Trưởng khoa)
     */
    protected function getFacultyIdsForTruongKhoa($user)
    {
        if (!$user || !$user->lecture_id) {
            return collect();
        }

        return LectureRole::where('lecture_id', $user->lecture_id)
            ->whereNotNull('faculty_id')
            ->pluck('faculty_id')
            ->unique();
    }

    /**
     * Lấy list hệ đào tạo của trường user
     */
    protected function getEducationSystemsForUser($user)
    {
        $systems = config($this->configKey) ?? [];

        return collect($systems)
            ->filter(fn($sys) =>
                isset($sys['university_id']) &&
                (int) $sys['university_id'] === (int) $user->university_id
            )
            ->values();
    }

    // ===================== 1. CHƯƠNG TRÌNH ĐÀO TẠO (LIST) ===================== //
    public function chuongtrinh(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Các khoa mà user này là Trưởng khoa
        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);

        $educationSystems = $this->getEducationSystemsForUser($user);

        if ($facultyIds->isEmpty()) {
            $programs        = collect();
            $faculties       = collect();
            $cohorts         = collect();
            $selectedCohort  = null;
            $search          = null;

            return view('truongkhoa.chuongtrinhhocphan.chuongtrinh', compact(
                'programs',
                'faculties',
                'educationSystems',
                'cohorts',
                'selectedCohort',
                'search'
            ));
        }

        // Lấy danh sách khóa (cohort_code) trong các khoa mà trưởng khoa quản lý
        $cohorts = EducationProgram::whereIn('faculty_id', $facultyIds)
            ->whereNotNull('cohort_code')
            ->select('cohort_code')
            ->distinct()
            ->orderBy('cohort_code')
            ->pluck('cohort_code');

        $selectedCohort = $request->get('cohort');
        $search         = $request->get('q');

        $query = EducationProgram::with('faculty')
            ->whereIn('faculty_id', $facultyIds);

        if ($selectedCohort) {
            $query->where('cohort_code', $selectedCohort);
        }

        if ($search) {
            $q = trim($search);
            $query->where(function ($sub) use ($q) {
                $sub->where('program_code', 'like', "%{$q}%")
                    ->orWhere('program_name', 'like', "%{$q}%")
                    ->orWhere('cohort_code', 'like', "%{$q}%");
            });
        }

        $programs = $query
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Các khoa mà trưởng khoa này quản lý
        $faculties = Faculty::whereIn('id', $facultyIds)->get();

        return view('truongkhoa.chuongtrinhhocphan.chuongtrinh', compact(
            'programs',
            'faculties',
            'educationSystems',
            'cohorts',
            'selectedCohort',
            'search'
        ));
    }

    /**
     * Trưởng khoa thêm / sửa CTĐT trong phạm vi khoa mình
     * Route name: truongkhoa.chuongtrinhhocphan.store (POST)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);
        if ($facultyIds->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Bạn không được gán làm Trưởng khoa nào'], 403);
        }

        // Nếu 1 trưởng khoa quản lý nhiều khoa -> anh muốn cho chọn khoa thì phải mở combo,
        // còn hiện tại view đang disable nên mặc định lấy khoa đầu tiên.
        $facultyId = $facultyIds->first();

        $educationSystems = $this->getEducationSystemsForUser($user);
        $validCodes       = $educationSystems->pluck('code')->toArray();

        $request->validate([
            'education_system_code' => 'required|string|in:' . implode(',', $validCodes),
            'program_code'          => 'required|string|max:100|unique:education_programs,program_code,' . ($request->id ?? 'NULL') . ',id',
            'program_name'          => 'required|string|max:250',
            'cohort_code'           => 'required|string|max:50',
            'intake_year'           => 'nullable|integer|min:2000|max:2100',
        ]);

        $educationSystemName = $educationSystems
            ->firstWhere('code', $request->education_system_code)['name'] ?? '';

        if ($request->id) {
            // Update — chỉ được update CTĐT thuộc khoa mình
            $program = EducationProgram::where('id', $request->id)
                ->whereIn('faculty_id', $facultyIds)
                ->firstOrFail();

            $program->update([
                'program_code'          => $request->program_code,
                'program_name'          => $request->program_name,
                'cohort_code'           => $request->cohort_code,
                'intake_year'           => $request->intake_year,
                'faculty_id'            => $program->faculty_id, // giữ nguyên khoa
                'education_system_code' => $request->education_system_code,
                'education_system_name' => $educationSystemName,
            ]);
        } else {
            // Create — auto gán faculty_id theo khoa của Trưởng khoa
            $program = EducationProgram::create([
                'program_code'          => $request->program_code,
                'program_name'          => $request->program_name,
                'cohort_code'           => $request->cohort_code,
                'intake_year'           => $request->intake_year,
                'faculty_id'            => $facultyId,
                'education_system_code' => $request->education_system_code,
                'education_system_name' => $educationSystemName,
            ]);
        }

        return response()->json([
            'success' => true,
            'program' => $program
        ]);
    }

    /**
     * Trưởng khoa xóa nhiều CTĐT trong phạm vi khoa mình
     * Route name: truongkhoa.chuongtrinhhocphan.destroyMultiple (POST)
     */
    public function destroyMultiple(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);
        if ($facultyIds->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Bạn không có khoa để thao tác'], 403);
        }

        $ids = $request->ids ?? [];

        // Chỉ xóa CTĐT thuộc các khoa mà trưởng khoa quản lý
        EducationProgram::whereIn('id', $ids)
            ->whereIn('faculty_id', $facultyIds)
            ->delete();

        return response()->json(['success' => true]);
    }

    // ===================== 2. HỌC PHẦN (LIST) ===================== //
    public function hocphan()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);

        if ($facultyIds->isEmpty()) {
            $courses     = collect();
            $programs    = collect();
            $departments = collect();
            $semesters   = collect();
            $cohorts     = collect();

            return view('truongkhoa.chuongtrinhhocphan.hocphan', compact(
                'courses',
                'programs',
                'departments',
                'semesters',
                'cohorts'
            ));
        }

        $universityId = $user->university_id;

        // Học phần thuộc các CTĐT của khoa mà Trưởng khoa quản lý
        $courses = Course::with([
                'educationProgram.faculty.university',
                'department',
                'courseSemesters.semester.academicYear'
            ])
            ->whereHas('educationProgram.faculty', function ($q) use ($facultyIds, $universityId) {
                $q->whereIn('id', $facultyIds)
                  ->where('university_id', $universityId);
            })
            ->orderBy('id', 'asc')
            ->paginate(10);

        // CTĐT thuộc khoa của Trưởng khoa
        $programs = EducationProgram::whereIn('faculty_id', $facultyIds)->get();

        // Bộ môn trong các khoa đó
        $departments = Department::whereIn('faculty_id', $facultyIds)->get();

        // Học kỳ thuộc trường của user
        $semesters = Semester::with('academicYear')
            ->whereHas('academicYear', function ($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->get();

        // Danh sách Khóa (cohort_code) để filter
        $cohorts = EducationProgram::whereIn('faculty_id', $facultyIds)
            ->whereNotNull('cohort_code')
            ->select('cohort_code')
            ->distinct()
            ->orderBy('cohort_code')
            ->get();

        return view('truongkhoa.chuongtrinhhocphan.hocphan', compact(
            'courses',
            'programs',
            'departments',
            'semesters',
            'cohorts'
        ));
    }

    /**
     * Trưởng khoa thêm / sửa học phần trong phạm vi khoa mình
     * URL: POST /truongkhoa/hocphan
     *      PUT  /truongkhoa/hocphan/{id}
     */
    public function storeHocPhan(Request $request, $id = null)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);
        if ($facultyIds->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Bạn không có khoa để thao tác'], 403);
        }

        $request->validate([
            'course_code'          => 'required|string|max:50',
            'course_name'          => 'required|string|max:255',
            'credit'               => 'required|numeric|min:0',
            'theory_credits'       => 'nullable|integer|min:0',
            'practice_credits'     => 'nullable|integer|min:0',
            'education_program_id' => 'required|exists:education_programs,id',
            'department_id'        => 'nullable|exists:departments,id',
            'semester_id'          => 'required|exists:semesters,id',
        ]);

        // Đảm bảo CTĐT được chọn thuộc khoa của Trưởng khoa
        $program = EducationProgram::where('id', $request->education_program_id)
            ->whereIn('faculty_id', $facultyIds)
            ->first();

        if (!$program) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền gán học phần vào CTĐT này'
            ], 403);
        }

        $course_code = strtoupper($request->course_code);

        $exists = Course::whereRaw('UPPER(course_code) = ?', [$course_code])
            ->when($id, fn($q) => $q->where('id', '!=', $id))
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Mã học phần đã tồn tại'], 422);
        }

        // Tạo / Cập nhật
        $course = Course::updateOrCreate(
            ['id' => $id],
            [
                'course_code'          => $course_code,
                'course_name'          => $request->course_name,
                'credit'               => $request->credit,
                'theory_credits'       => $request->theory_credits,
                'practice_credits'     => $request->practice_credits,
                'education_program_id' => $program->id,
                'department_id'        => $request->department_id,
                'course_group_id'      => $request->course_group_id ?? null,
                'course_group'         => $request->course_group ?? null,
                'semester_id'          => $request->semester_id,
                'created_by'           => Auth::id(),
                'updated_by'           => Auth::id(),
            ]
        );

        // Gắn vào bảng course_semesters
        $semester = Semester::find($request->semester_id);
        if ($semester) {
            CourseSemester::updateOrCreate(
                [
                    'course_id'        => $course->id,
                    'semester_id'      => $semester->id,
                    'academic_year_id' => $semester->academic_year_id
                ],
                ['status' => 'open']
            );
        }

        return response()->json(['success' => true, 'course' => $course]);
    }

    /**
     * Trưởng khoa xóa nhiều học phần trong khoa của mình
     * Route name: truongkhoa.hocphan.destroyMultiple (DELETE)
     */
    public function destroyMultipleHocPhan(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $facultyIds = $this->getFacultyIdsForTruongKhoa($user);
        if ($facultyIds->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Bạn không có khoa để thao tác'], 403);
        }

        $ids = $request->ids ?? [];

        // Chỉ cho phép xóa các course thuộc CTĐT trong khoa của trưởng khoa
        $coursesQuery = Course::whereIn('id', $ids)
            ->whereHas('educationProgram', function ($q) use ($facultyIds) {
                $q->whereIn('faculty_id', $facultyIds);
            });

        // Không xóa những course đã có kỳ thi
        $blocked = (clone $coursesQuery)
            ->whereHas('exams')
            ->pluck('course_code');

        if ($blocked->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa các học phần đã có kỳ thi: ' . $blocked->implode(', ')
            ], 422);
        }

        $coursesQuery->delete();

        return response()->json(['success' => true]);
    }
}
