<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Course;
use App\Models\EducationProgram;
use App\Models\Department;
use App\Models\Semester;
use App\Models\AcademicYear;
use App\Models\CourseSemester;

class HocPhanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $universityId = $user->university_id;

        // ✅ Filter params
        $academicYearId = $request->get('academic_year_id');
        $cohortCode     = $request->get('cohort_code');
        $programId      = $request->get('program_id');
        $departmentId   = $request->get('department_id');
        $keyword        = trim((string) $request->get('q'));

        // =========================
        // 1) List năm học theo trường
        // =========================
        $academicYears = AcademicYear::where('university_id', $universityId)
            ->orderBy('start_year', 'desc')
            ->get();

        // auto chọn năm học mới nhất
        if (empty($academicYearId) && $academicYears->count() > 0) {
            $academicYearId = (string) $academicYears->first()->id;
        }

        // =========================
        // 2) List học kỳ theo năm học đang chọn
        // =========================
        $semesters = Semester::whereHas('academicYear', fn($q) => $q->where('university_id', $universityId))
            ->when($academicYearId, fn($q) => $q->where('academic_year_id', $academicYearId))
            ->with('academicYear')
            ->orderBy('academic_year_id', 'desc')
            ->orderBy('order_number', 'asc')
            ->get();

        // =========================
        // 3) Data phụ trợ: cohorts, departments
        // =========================
        $cohorts = EducationProgram::whereHas('faculty.university', fn($q) => $q->where('id', $universityId))
            ->whereNotNull('cohort_code')
            ->select('cohort_code')
            ->distinct()
            ->orderBy('cohort_code')
            ->get();

        $departments = Department::whereHas('faculty.university', fn($q) => $q->where('id', $universityId))
            ->orderBy('department_name')
            ->get();

        // =========================
        // 4) Programs: ✅ lọc theo cohort nếu có chọn
        // =========================
        $programsQuery = EducationProgram::whereHas('faculty.university', fn($q) => $q->where('id', $universityId));

        if (!empty($cohortCode)) {
            $programsQuery->where('cohort_code', $cohortCode);
        }

        $programs = $programsQuery->orderBy('program_name')->get();

        // =========================
        // 5) Validate program_id: phải thuộc trường + (nếu có cohort) phải thuộc cohort đó
        // =========================
        if (!empty($programId)) {
            $programOk = EducationProgram::where('id', $programId)
                ->whereHas('faculty.university', fn($q) => $q->where('id', $universityId))
                ->when(!empty($cohortCode), fn($q) => $q->where('cohort_code', $cohortCode))
                ->exists();

            if (!$programOk) {
                // programId không hợp lệ với cohort/trường => reset để tránh lọc bậy
                $programId = null;
            }
        }

        // =========================
        // 6) Query Courses (template CTĐT)
        // =========================
        $coursesQuery = Course::query()
            ->with([
                'educationProgram.faculty.university',
                'educationProgram',
                'department',

                // ✅ load courseSemesters ưu tiên theo năm học đang chọn
                'courseSemesters' => function ($q) use ($academicYearId) {
                    $q->when($academicYearId, fn($qq) => $qq->where('academic_year_id', $academicYearId))
                      ->orderByDesc('created_at')
                      ->with(['semester.academicYear']);
                },

                // fallback: semester gợi ý trong courses
                'semester.academicYear',
            ])
            ->whereHas('educationProgram.faculty.university', fn($q) => $q->where('id', $universityId));

        // ✅ Filters
        if (!empty($cohortCode)) {
            $coursesQuery->whereHas('educationProgram', fn($q) => $q->where('cohort_code', $cohortCode));
        }
        if (!empty($programId)) {
            $coursesQuery->where('education_program_id', $programId);
        }
        if (!empty($departmentId)) {
            $coursesQuery->where('department_id', $departmentId);
        }
        if (!empty($keyword)) {
            $coursesQuery->where(function ($q) use ($keyword) {
                $q->where('course_code', 'like', "%{$keyword}%")
                  ->orWhere('course_name', 'like', "%{$keyword}%");
            });
        }

        $courses = $coursesQuery->orderBy('id', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.hocphan.index', compact(
            'courses',
            'programs',
            'departments',
            'cohorts',
            'academicYears',
            'semesters',

            'academicYearId',
            'cohortCode',
            'programId',
            'departmentId',
            'keyword'
        ));
    }


    /**
     * Xem theo CTĐT (giữ lại nếu anh/chị đang dùng route cũ)
     */
    public function showCurriculum($programId)
    {
        return redirect()->route('admin.hocphan.index', ['program_id' => $programId]);
    }

    /**
     * ✅ Create/Update Course (JSON)
     * Route name: admin.hocphan.storeCourse
     */
    public function storeCourse(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }
        if ($user->role !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Không có quyền'], 403);
        }

        $request->validate([
            'id'                   => 'nullable|integer|exists:courses,id',
            'course_code'          => 'required|string|max:50',
            'course_name'          => 'required|string|max:255',
            'credit'               => 'nullable|numeric|min:0',
            'theory_credits'       => 'nullable|integer|min:0',
            'practice_credits'     => 'nullable|integer|min:0',
            'education_program_id' => 'required|exists:education_programs,id',
            'department_id'        => 'required|exists:departments,id',
            'semester_id'          => 'nullable|exists:semesters,id', // HK gợi ý (template)
            'course_group_id'      => 'nullable',
            'course_group'         => 'nullable|string|max:255',
        ]);

        // ✅ đảm bảo education_program thuộc đúng trường của admin
        $universityId = $user->university_id;

        $programOk = EducationProgram::where('id', $request->education_program_id)
            ->whereHas('faculty.university', fn($q) => $q->where('id', $universityId))
            ->exists();

        if (!$programOk) {
            return response()->json(['success'=>false,'message'=>'CTĐT không thuộc trường của bạn'], 422);
        }

        $departmentOk = Department::where('id', $request->department_id)
            ->whereHas('faculty.university', fn($q) => $q->where('id', $universityId))
            ->exists();

        if (!$departmentOk) {
            return response()->json(['success'=>false,'message'=>'Bộ môn không thuộc trường của bạn'], 422);
        }

        // Normalize code + check trùng (case-insensitive)
        $courseCode = strtoupper(trim($request->course_code));

        $exists = Course::whereRaw('UPPER(course_code) = ?', [$courseCode])
            ->when($request->id, fn($q) => $q->where('id', '!=', $request->id))
            ->exists();

        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Mã học phần đã tồn tại'], 422);
        }

        $credit = $request->credit;
        $theory = $request->theory_credits;
        $prac   = $request->practice_credits;

        // Auto credit = theory + practice nếu credit null
        if ($credit === null && ($theory !== null || $prac !== null)) {
            $credit = (int)($theory ?? 0) + (int)($prac ?? 0);
        }

        // Nếu update: lấy created_by cũ
        $createdBy = $user->id;
        if ($request->id) {
            $old = Course::select('id','created_by')->find($request->id);
            if ($old && $old->created_by) $createdBy = $old->created_by;
        }

        $course = Course::updateOrCreate(
            ['id' => $request->id],
            [
                'course_code'          => $courseCode,
                'course_name'          => $request->course_name,
                'credit'               => $credit ?? 0,
                'theory_credits'       => $theory,
                'practice_credits'     => $prac,
                'education_program_id' => $request->education_program_id,
                'department_id'        => $request->department_id,
                'course_group_id'      => $request->course_group_id,
                'course_group'         => $request->course_group,
                'semester_id'          => $request->semester_id, // HK gợi ý
                'created_by'           => $createdBy,
                'updated_by'           => $user->id,
            ]
        );

        return response()->json(['success' => true, 'course' => $course]);
    }

    /**
     * ✅ Open bulk course_semesters (JSON)
     * Route: admin.hocphan.openBulk
     */
    public function openBulk(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Chưa đăng nhập'], 401);
        if ($user->role !== 'admin') return response()->json(['success'=>false,'message'=>'Không có quyền'], 403);

        $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'course_ids'  => 'required|array|min:1',
            'course_ids.*'=> 'integer|exists:courses,id',
        ]);

        $universityId = $user->university_id;

        $semester = Semester::with('academicYear')->findOrFail($request->semester_id);
        if (!$semester->academicYear || (int)$semester->academicYear->university_id !== (int)$universityId) {
            return response()->json(['success'=>false,'message'=>'Học kỳ không thuộc trường của bạn'], 422);
        }

        // Chỉ cho mở các course thuộc trường
        $courseIds = Course::whereIn('id', $request->course_ids)
            ->whereHas('educationProgram.faculty.university', fn($q) => $q->where('id', $universityId))
            ->pluck('id')
            ->toArray();

        if (count($courseIds) === 0) {
            return response()->json(['success'=>false,'message'=>'Không có môn hợp lệ để mở'], 422);
        }

        DB::transaction(function () use ($courseIds, $semester) {
            foreach ($courseIds as $courseId) {
                CourseSemester::updateOrCreate(
                    [
                        'course_id'        => $courseId,
                        'semester_id'      => $semester->id,
                        'academic_year_id' => $semester->academic_year_id,
                    ],
                    [
                        'status' => 'open',
                    ]
                );
            }
        });

        return response()->json(['success'=>true,'message'=>'Đã mở học phần cho các môn đã chọn.']);
    }

    /**
     * ✅ Close bulk course_semesters (JSON)
     * Route: admin.hocphan.closeBulk
     */
    public function closeBulk(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Chưa đăng nhập'], 401);
        if ($user->role !== 'admin') return response()->json(['success'=>false,'message'=>'Không có quyền'], 403);

        $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'course_ids'  => 'required|array|min:1',
            'course_ids.*'=> 'integer|exists:courses,id',
        ]);

        $universityId = $user->university_id;

        $semester = Semester::with('academicYear')->findOrFail($request->semester_id);
        if (!$semester->academicYear || (int)$semester->academicYear->university_id !== (int)$universityId) {
            return response()->json(['success'=>false,'message'=>'Học kỳ không thuộc trường của bạn'], 422);
        }

        $courseIds = Course::whereIn('id', $request->course_ids)
            ->whereHas('educationProgram.faculty.university', fn($q) => $q->where('id', $universityId))
            ->pluck('id')
            ->toArray();

        if (count($courseIds) === 0) {
            return response()->json(['success'=>false,'message'=>'Không có môn hợp lệ để đóng'], 422);
        }

        DB::transaction(function () use ($courseIds, $semester) {
            foreach ($courseIds as $courseId) {
                CourseSemester::updateOrCreate(
                    [
                        'course_id'        => $courseId,
                        'semester_id'      => $semester->id,
                        'academic_year_id' => $semester->academic_year_id,
                    ],
                    [
                        'status' => 'closed',
                    ]
                );
            }
        });

        return response()->json(['success'=>true,'message'=>'Đã đóng học phần cho các môn đã chọn.']);
    }

    /**
     * ✅ Mở theo HK gợi ý (courses.semester_id) (JSON)
     * Route: admin.hocphan.openSuggested
     */
    public function openSuggested(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Chưa đăng nhập'], 401);
        if ($user->role !== 'admin') return response()->json(['success'=>false,'message'=>'Không có quyền'], 403);

        $request->validate([
            'semester_id' => 'required|exists:semesters,id',
            'program_id'  => 'nullable|exists:education_programs,id',
        ]);

        $universityId = $user->university_id;

        $semester = Semester::with('academicYear')->findOrFail($request->semester_id);
        if (!$semester->academicYear || (int)$semester->academicYear->university_id !== (int)$universityId) {
            return response()->json(['success'=>false,'message'=>'Học kỳ không thuộc trường của bạn'], 422);
        }

        // Base query: course thuộc trường + hk gợi ý trùng semester đang chọn
        $q = Course::whereHas('educationProgram.faculty.university', fn($qq) => $qq->where('id', $universityId))
            ->where('semester_id', $semester->id);

        // Nếu có program_id thì lọc thêm nhưng vẫn phải thuộc trường
        if ($request->program_id) {
            $programOk = EducationProgram::where('id', $request->program_id)
                ->whereHas('faculty.university', fn($qq) => $qq->where('id', $universityId))
                ->exists();
            if (!$programOk) {
                return response()->json(['success'=>false,'message'=>'CTĐT không thuộc trường của bạn'], 422);
            }
            $q->where('education_program_id', $request->program_id);
        }

        $courseIds = $q->pluck('id')->toArray();

        if (count($courseIds) === 0) {
            return response()->json(['success'=>false,'message'=>'Không có môn nào có HK gợi ý trùng với học kỳ bạn chọn.'], 422);
        }

        DB::transaction(function () use ($courseIds, $semester) {
            foreach ($courseIds as $courseId) {
                CourseSemester::updateOrCreate(
                    [
                        'course_id'        => $courseId,
                        'semester_id'      => $semester->id,
                        'academic_year_id' => $semester->academic_year_id,
                    ],
                    [
                        'status' => 'open',
                    ]
                );
            }
        });

        return response()->json(['success'=>true,'message'=>'Đã mở học phần theo HK gợi ý.', 'count'=>count($courseIds)]);
    }

    /**
     * ✅ Xóa 1 môn (courses)
     */
    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Chưa đăng nhập'], 401);
        if ($user->role !== 'admin') return response()->json(['success'=>false,'message'=>'Không có quyền'], 403);

        $universityId = $user->university_id;

        $course = Course::where('id', $id)
            ->whereHas('educationProgram.faculty.university', fn($q) => $q->where('id', $universityId))
            ->firstOrFail();

        // Đã có kỳ thi thì không cho xóa
        if (method_exists($course, 'exams') && $course->exams()->exists()) {
            return response()->json(['success' => false, 'message' => 'Học phần này đã có kỳ thi, không thể xóa!'], 422);
        }

        // Nếu đã từng mở học phần thì chặn xóa
        if ($course->courseSemesters()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Môn này đã được mở học phần (course_semesters), không thể xóa. Hãy đóng học phần hoặc ngừng sử dụng.',
            ], 422);
        }

        $course->delete();
        return response()->json(['success' => true]);
    }

    /**
     * ✅ Xóa nhiều môn (courses)
     */
    public function destroyMultiple(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Chưa đăng nhập'], 401);
        if ($user->role !== 'admin') return response()->json(['success'=>false,'message'=>'Không có quyền'], 403);

        $ids = $request->ids ?? [];
        if (empty($ids) || !is_array($ids)) {
            return response()->json(['success'=>false,'message'=>'Không có học phần nào được chọn để xóa.'], 422);
        }

        $universityId = $user->university_id;

        // Chỉ xử lý các course thuộc trường
        $validIds = Course::whereIn('id', $ids)
            ->whereHas('educationProgram.faculty.university', fn($q) => $q->where('id', $universityId))
            ->pluck('id')
            ->toArray();

        if (count($validIds) === 0) {
            return response()->json(['success'=>false,'message'=>'Không có môn hợp lệ để xóa'], 422);
        }

        // chặn nếu đã có exams
        $blockedByExam = Course::whereIn('id', $validIds)
            ->whereHas('exams')
            ->pluck('course_code');

        if ($blockedByExam->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa các học phần đã có kỳ thi: ' . $blockedByExam->implode(', '),
            ], 422);
        }

        // chặn nếu đã mở course_semesters
        $blockedByOpen = Course::whereIn('id', $validIds)
            ->whereHas('courseSemesters')
            ->pluck('course_code');

        if ($blockedByOpen->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa các môn đã từng mở học phần: ' . $blockedByOpen->implode(', '),
            ], 422);
        }

        Course::whereIn('id', $validIds)->delete();
        return response()->json(['success' => true]);
    }
}
