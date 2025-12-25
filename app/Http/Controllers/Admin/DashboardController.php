<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Faculty;
use App\Models\Lecture;
use App\Models\Room;
use App\Models\Course;
use App\Models\University;
use App\Models\Exam;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use App\Models\AcademicYear;
use App\Models\Semester;

class DashboardController extends Controller
{
    public function dashboard()
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $universityId = $user->university_id;

    // ========== Thông tin trường ==========
    $university = $universityId ? University::find($universityId) : null;
    $universityLogo       = $this->getUniversityLogoSafe($university);
    $universityDescription = $university?->description;

    // Tạo mã ngắn từ email (vd: contact@tdmu.edu.vn -> TDMU)
    $universityCodeShort = null;
    if ($university && $university->email) {
        if (preg_match('/@([^.]+)\./', $university->email, $matches)) {
            $universityCodeShort = strtoupper($matches[1]);
        }
    }

    // ========== Thống kê tổng quan (cards) ==========
    $facultiesQuery  = Faculty::query();
    $lecturesQuery   = Lecture::query();
    $roomsQuery      = Room::query();
    $departmentsQuery = Department::query();
    $coursesQuery    = Course::query();

    if ($universityId) {
        $facultiesQuery->where('university_id', $universityId);
        $lecturesQuery->where('university_id', $universityId);
        $roomsQuery->where('university_id', $universityId);

        $departmentsQuery->whereIn(
            'faculty_id',
            Faculty::where('university_id', $universityId)->pluck('id')
        );

        $coursesQuery->whereIn(
            'department_id',
            Department::whereIn(
                'faculty_id',
                Faculty::where('university_id', $universityId)->pluck('id')
            )->pluck('id')
        );
    }

    $stats = [
        'total_faculties'   => $facultiesQuery->count(),
        'total_departments' => $departmentsQuery->count(),
        'total_lecturers'   => $lecturesQuery->count(),
        'total_rooms'       => $roomsQuery->count(),
        'total_courses'     => $coursesQuery->count(),
        'total_exams'       => $this->getExamCount($universityId),
    ];

    // ========== Dữ liệu thô cho biểu đồ ==========
    // 1. Giảng viên theo Khoa
    $giangVienTheoKhoa = DB::table('lectures as l')
        ->join('departments as d', 'l.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('f.id', 'f.faculty_name', DB::raw('COUNT(l.id) as total'))
        ->groupBy('f.id', 'f.faculty_name')
        ->orderBy('f.faculty_name')
        ->get();

    // 2. Giảng viên theo Bộ môn
    $giangVienTheoBoMon = DB::table('lectures as l')
        ->join('departments as d', 'l.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('d.id', 'd.department_name', DB::raw('COUNT(l.id) as total'))
        ->groupBy('d.id', 'd.department_name')
        ->orderBy('d.department_name')
        ->get();

    // 3. Số kỳ thi theo Năm học
    $kyThiTheoNam = AcademicYear::query()
        ->leftJoin('semesters', 'academic_years.id', '=', 'semesters.academic_year_id')
        ->when($universityId, fn($q) => $q->where('academic_years.university_id', $universityId))
        ->select('academic_years.id', 'academic_years.year_code', DB::raw('COUNT(semesters.id) as total'))
        ->groupBy('academic_years.id', 'academic_years.year_code')
        ->orderBy('academic_years.year_code')
        ->get();

    // 4. Học phần theo Năm học – Học kỳ (stacked column)
    $coursesByYearSemester = DB::table('courses as c')
        ->join('departments as d', 'c.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->join('semesters as s', 'c.semester_id', '=', 's.id')
        ->join('academic_years as ay', 's.academic_year_id', '=', 'ay.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select(
            'ay.year_code',
            's.semester_name',
            DB::raw('COUNT(c.id) as total')
        )
        ->groupBy('ay.year_code', 's.semester_name')
        ->orderBy('ay.year_code')
        ->orderBy('s.semester_name')
        ->get();

    // 5. Học phần theo Học kỳ (pie chart)
    $coursesBySemester = DB::table('courses as c')
        ->join('departments as d', 'c.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->join('semesters as s', 'c.semester_id', '=', 's.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('s.semester_name', DB::raw('COUNT(c.id) as total'))
        ->groupBy('s.semester_name')
        ->orderBy('s.semester_name')
        ->get();

    // 6. Top học phần có nhiều giảng viên phụ trách (tải trọng giảng viên)
    $lecturersAssignedByCourse = DB::table('teaching_duties as td')
        ->join('courses as c', 'td.course_id', '=', 'c.id')
        ->join('departments as d', 'c.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('c.course_name', DB::raw('COUNT(td.lecture_id) as total'))
        ->groupBy('c.id', 'c.course_name')
        ->orderByDesc('total')
        ->limit(10)
        ->get();

    // 7. Giảng viên theo Bộ môn (phục vụ biểu đồ cơ cấu)
    $lecturersByDept = DB::table('lectures as l')
        ->join('departments as d', 'l.department_id', '=', 'd.id')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('d.department_name as department', DB::raw('COUNT(l.id) as total'))
        ->groupBy('d.department_name')
        ->orderBy('d.department_name')
        ->get();

    // 8. Bộ môn theo Khoa
    $departmentsByFaculty = DB::table('departments as d')
        ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
        ->when($universityId, fn($q) => $q->where('f.university_id', $universityId))
        ->select('f.faculty_name as faculty', DB::raw('COUNT(d.id) as total'))
        ->groupBy('f.faculty_name')
        ->orderBy('f.faculty_name')
        ->get();

    // 9. Học kỳ theo Năm học (dựa trên số học phần)
    $semestersByYear = DB::table('academic_years as ay')
        ->join('semesters as s', 's.academic_year_id', '=', 'ay.id')
        ->leftJoin('courses as c', 'c.semester_id', '=', 's.id')
        ->when($universityId, fn($q) => $q->where('ay.university_id', $universityId))
        ->select('ay.year_code', 's.semester_name', DB::raw('COUNT(c.id) as total'))
        ->groupBy('ay.year_code', 's.semester_name')
        ->orderBy('ay.year_code')
        ->orderBy('s.semester_name')
        ->get();

    // 10. Danh sách Học kỳ theo Năm học (phục vụ filter frontend)
    $semestersListByYear = DB::table('academic_years as ay')
        ->leftJoin('semesters as s', 's.academic_year_id', '=', 'ay.id')
        ->when($universityId, fn($q) => $q->where('ay.university_id', $universityId))
        ->select('ay.year_code', 's.semester_name')
        ->orderBy('ay.year_code')
        ->orderBy('s.semester_name')
        ->get();

    // ========== Chuẩn hóa dữ liệu cho chart (labels + data) ==========
    $chartData = [
        'lecturers_by_faculty' => [
            'labels' => $giangVienTheoKhoa->pluck('faculty_name'),
            'data'   => $giangVienTheoKhoa->pluck('total'),
        ],
        'lecturers_by_department' => [
            'labels' => $giangVienTheoBoMon->pluck('department_name'),
            'data'   => $giangVienTheoBoMon->pluck('total'),
        ],
        'departments_by_faculty' => [
            'labels' => $departmentsByFaculty->pluck('faculty'),
            'data'   => $departmentsByFaculty->pluck('total'),
        ],
        'courses_by_semester' => [
            'labels' => $coursesBySemester->pluck('semester_name'),
            'data'   => $coursesBySemester->pluck('total'),
        ],
        'exams_by_year' => [
            'labels' => $kyThiTheoNam->pluck('year_code'),
            'data'   => $kyThiTheoNam->pluck('total'),
        ],
        // coursesByYearSemester & semestersByYear anh có thể dùng trực tiếp
        // để vẽ stacked chart/heatmap ở frontend (giữ dạng collection cho linh hoạt).
    ];

    return view('admin.dashboard', compact(
        'university',
        'user',
        'universityLogo',
        'universityDescription',
        'universityCodeShort',
        'stats',
        // collections raw
        'giangVienTheoKhoa',
        'giangVienTheoBoMon',
        'kyThiTheoNam',
        'coursesByYearSemester',
        'coursesBySemester',
        'lecturersAssignedByCourse',
        'lecturersByDept',
        'departmentsByFaculty',
        'semestersByYear',
        'semestersListByYear',
        // chart data chuẩn hóa
        'chartData'
    ));
}

    public function index()
{
    $user = Auth::user();

    // Nếu muốn thống kê trong cùng 1 trường
    $query = User::query();

    if ($user && $user->university_id) {
        $query->where('university_id', $user->university_id);
    }

    $totalUsers       = $query->count();
    $giangVienCount   = (clone $query)->where('role', 'giangvien')->count();
    $truongKhoaCount  = (clone $query)->where('role', 'truongkhoa')->count();
    $truongBoMonCount = (clone $query)->where('role', 'truongbomon')->count();

    return view('admin.dashboard', compact(
        'totalUsers',
        'giangVienCount',
        'truongKhoaCount',
        'truongBoMonCount'
    ));
}
    private function getUniversityLogoSafe($university)
    {
        if (!$university || !$university->university_name) {
            return asset('logos/default.png');
        }

        if ($university->logo) {
            return asset($university->logo);
        }

        try {
            $apiKey = env('GOOGLE_API_KEY');
            $cseId = env('GOOGLE_CSE_ID');
            $query = urlencode($university->university_name . ' logo');
            $url = "https://www.googleapis.com/customsearch/v1?q={$query}&cx={$cseId}&key={$apiKey}&searchType=image&num=1";

            $response = file_get_contents($url);
            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['items'][0]['link'])) {
                    return $data['items'][0]['link'];
                }
            }
        } catch (\Exception $e) {}

        return asset('logos/default.png');
    }
    
public function update(Request $request, $id)
{
    $university = University::findOrFail($id);
    $university->update($request->only([
        'university_name', 'university_type', 'address', 'phone', 
        'email', 'website', 'fanpage', 'founded_date', 'status_id', 'description'
    ]));
    
    return response()->json(['success' => true]);
}
public function updateUniversity(Request $request, $id)
{
    try {
        $university = University::findOrFail($id);

        $request->validate([
            'university_name' => 'required|string|max:255',
            'university_type' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'fanpage' => 'nullable|string|max:255',
            'founded_date' => 'nullable|date',
            'status_id' => 'nullable|in:1,2,3,4',
            'description' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Upload logo nếu có
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');

            // Giữ nguyên tên file gốc, thêm timestamp để tránh trùng
            $filename = time().'_'.$file->getClientOriginalName();

            // Di chuyển file vào public/logos
            $file->move(public_path('logos'), $filename);

            // Xóa logo cũ nếu có
            if ($university->logo && file_exists(public_path($university->logo))) {
                unlink(public_path($university->logo));
            }

            // Lưu vào DB: logos/filename.png
            $university->logo = 'logos/'.$filename;
        }

        // Cập nhật các trường khác
        $fields = [
            'university_name','university_type','address','phone','email',
            'website','fanpage','founded_date','status_id','description'
        ];
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $university->$field = $request->$field;
            }
        }

        $university->save();

        return response()->json(['success'=>true,'message'=>'Cập nhật thành công!']);
    } catch (\Exception $e) {
        \Log::error('Update University Error: '.$e->getMessage(), ['trace'=>$e->getTraceAsString()]);
        return response()->json(['success'=>false,'message'=>'Có lỗi xảy ra!'],500);
    }
}

public function updateLogo(Request $request, $id)
{
    $request->validate([
        'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'description' => 'nullable|string|max:1000',
    ]);

    $university = University::findOrFail($id);

    if ($request->hasFile('logo')) {
        $file = $request->file('logo');
        $filename = time().'_'.$file->getClientOriginalName();
        $file->move(public_path('logos'), $filename);

        // Xóa file cũ nếu có
        if ($university->logo && file_exists(public_path($university->logo))) {
            unlink(public_path($university->logo));
        }

        $university->logo = 'logos/'.$filename;
    }

    $university->description = $request->description;
    $university->save();

    return redirect()->back()->with('success','Cập nhật thông tin trường thành công!');
}


    public function deleteLogo($id)
    {
        $university = University::findOrFail($id);

        if ($university->logo && Storage::exists(str_replace('storage/', 'public/', $university->logo))) {
            Storage::delete(str_replace('storage/', 'public/', $university->logo));
        }

        $university->logo = null;
        $university->save();

        return redirect()->back()->with('success', 'Xóa logo thành công!');
    }

    private function getExamCount($universityId)
    {
        if (!$universityId) return Exam::count();

        if (Schema::hasColumn('exams', 'university_id')) {
            return Exam::where('university_id', $universityId)->count();
        }

        return DB::table('exams as e')
            ->join('courses as c', 'e.course_id', '=', 'c.id')
            ->join('departments as d', 'c.department_id', '=', 'd.id')
            ->join('faculties as f', 'd.faculty_id', '=', 'f.id')
            ->where('f.university_id', $universityId)
            ->count();
    }
}
