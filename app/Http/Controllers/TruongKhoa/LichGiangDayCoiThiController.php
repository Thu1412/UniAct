<?php

namespace App\Http\Controllers\TruongKhoa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Models
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Exam;
use App\Models\Room;
use App\Models\TeachingDuty;
use App\Models\ExamProctoring;

class LichGiangDayCoiThiController extends Controller
{
    /**
     * Hiển thị lịch thi theo khoa cho Trưởng khoa
     * Route name: truongkhoa.lichthicoithi.lichthi
     */
    public function lichthi(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        // ======== Xác định khoa của Trưởng khoa ========
        // Giả định: User -> lecture -> department -> faculty
        $lecture    = $user->lecture ?? null;
        $department = $lecture?->department ?? null;
        $faculty    = $department?->faculty ?? null;
        $facultyId  = $faculty?->id;

        // ======== Năm học ========
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->get();

        $academicYearId = $request->input('academic_year_id')
            ?: ($academicYears->first()?->id);

        // ======== Học kỳ ========
        $semesters = collect();
        if ($academicYearId) {
            $semesters = Semester::where('academic_year_id', $academicYearId)
                ->orderBy('order_number')
                ->get();
        }

        $semesterId = $request->input('semester_id');

        // ======== Query lịch thi (bảng exams) ========
        $query = Exam::query()
            ->with([
                'course.department.faculty',
                'room',
                'academicYear',
                'semester',
                'status'
            ]);

        // Chỉ lấy môn thuộc khoa của Trưởng khoa
        if ($facultyId) {
            $query->whereHas('course.department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        // Lọc năm học
        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        // Lọc học kỳ
        if ($semesterId) {
            $query->where('semester_id', $semesterId);
        }

        // Lọc loại kỳ thi
        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->exam_type);
        }

        // Lọc hình thức thi
        if ($request->filled('exam_form')) {
            $query->where('exam_form', $request->exam_form);
        }

        // Lọc phòng thi
        if ($request->filled('room_id')) {
            $query->where('room_id', $request->room_id);
        }

        // Lọc theo khoảng ngày
        if ($request->filled('date_from')) {
            $query->whereDate('exam_start', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('exam_start', '<=', $request->date_to);
        }

        $query->orderBy('exam_start');

        $exams = $query->paginate(20)->withQueryString();

        // ======== Thống kê nhanh ========
        $totalExams    = $exams->total();                            // tổng bản ghi (tất cả trang)
        $totalStudents = $exams->sum('expected_students');           // chỉ trên trang hiện tại
        $totalRooms    = $exams->pluck('room_id')->filter()->unique()->count();

        // Danh sách phòng để filter
        $rooms = Room::where('university_id', $user->university_id)
            ->orderBy('name')
            ->get();

        return view('truongkhoa.lichgiangdaycoithi.lichthitheokhoa', [
            'user'           => $user,
            'faculty'        => $faculty,
            'academicYears'  => $academicYears,
            'academicYearId' => $academicYearId,
            'semesters'      => $semesters,
            'semesterId'     => $semesterId,
            'rooms'          => $rooms,
            'exams'          => $exams,
            'totalExams'     => $totalExams,
            'totalStudents'  => $totalStudents,
            'totalRooms'     => $totalRooms,
        ]);
    }

    /**
     * Lịch giảng dạy theo khoa cho Trưởng khoa
     * Route name: truongkhoa.lichgiangdaycoithi.lichgiangday
     */
    public function lichgiangday(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role !== 'truongkhoa') {
            abort(403, 'Bạn không có quyền truy cập chức năng này.');
        }

        // ======== Xác định khoa của Trưởng khoa ========
        $lecture    = $user->lecture ?? null;
        $department = $lecture?->department ?? null;
        $faculty    = $department?->faculty ?? null;
        $facultyId  = $faculty?->id;

        // ======== Năm học ========
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->get();

        $academicYearId = $request->input('academic_year_id')
            ?: ($academicYears->first()?->id);

        // ======== Học kỳ ========
        $semesters = collect();
        if ($academicYearId) {
            $semesters = Semester::where('academic_year_id', $academicYearId)
                ->orderBy('order_number')
                ->get();
        }

        $semesterId = $request->input('semester_id');

        // ======== Query lịch giảng dạy (bảng teaching_duties) ========
        $query = TeachingDuty::query()
            ->with([
                'course.department.faculty',
                'room',
                'lecture.department',
                'status',
                'academicYear',
                'semester',
            ]);

        // Chỉ lấy nhiệm vụ của giảng viên thuộc khoa Trưởng khoa
        if ($facultyId) {
            $query->whereHas('lecture.department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });
        }

        // Lọc năm học
        if ($academicYearId) {
            $query->where('academic_year_id', $academicYearId);
        }

        // Lọc học kỳ
        if ($semesterId) {
            $query->where('semester_id', $semesterId);
        }

        // Lọc loại nhiệm vụ (duty_type)
        if ($request->filled('duty_type')) {
            $type = $request->duty_type;
            $query->where('duty_type', 'LIKE', '%' . $type . '%');
        }

        // Lọc môn học theo tên / mã
        if ($request->filled('course_keyword')) {
            $kw = trim($request->course_keyword);
            $query->whereHas('course', function ($q) use ($kw) {
                $q->where('course_name', 'LIKE', '%' . $kw . '%')
                  ->orWhere('course_code', 'LIKE', '%' . $kw . '%');
            });
        }

        // Lọc phòng học
        if ($request->filled('room_id')) {
            $query->where('room_id', $request->room_id);
        }

        // Lọc trạng thái
        if ($request->filled('status')) {
            $status = trim($request->status);
            $query->where(function ($q) use ($status) {
                $q->where('status', 'LIKE', '%' . $status . '%')
                  ->orWhereHas('status', function ($qs) use ($status) {
                      $qs->where('name', 'LIKE', '%' . $status . '%');
                  });
            });
        }

        // Lọc theo khoảng ngày dạy
        if ($request->filled('date_from')) {
            $query->whereDate('duty_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('duty_date', '<=', $request->date_to);
        }

        // Sắp xếp theo ngày + giờ bắt đầu
        $query->orderBy('duty_date')->orderBy('start_time');

        $duties = $query->paginate(20)->withQueryString();

        // ======== Thống kê nhanh ========
        $totalDuties   = $duties->total();                            // tổng số buổi dạy
        $totalHours    = $duties->sum('hours');                        // chỉ tính trên trang hiện tại
        $totalLectures = $duties->pluck('lecture_id')->filter()->unique()->count();

        // Danh sách phòng để filter
        $rooms = Room::where('university_id', $user->university_id)
            ->orderBy('name')
            ->get();

        return view('truongkhoa.lichgiangdaycoithi.lichgiangday', [
            'user'           => $user,
            'faculty'        => $faculty,

            'academicYears'  => $academicYears,
            'academicYearId' => $academicYearId,
            'semesters'      => $semesters,
            'semesterId'     => $semesterId,

            'rooms'          => $rooms,
            'duties'         => $duties,

            'totalDuties'    => $totalDuties,
            'totalHours'     => $totalHours,
            'totalLectures'  => $totalLectures,
        ]);
    }

    public function giangviencoithi(Request $request)
    {
        // Nếu logic giống lịch thi theo khoa thì tái sử dụng
        return $this->lichthi($request);
    }

    /**
     * Lịch giảng dạy & coi thi cá nhân của Trưởng khoa (nếu có đi dạy)
     * Route name: truongkhoa.lichgiangdaycoithi.lichcanhan
     */
    public function lichCaNhan(Request $request)
    {
        $user = Auth::user();

        // Nếu tài khoản không gắn với giảng viên nào thì báo luôn
        if (!$user || !$user->lecture_id) {
            return view('truongkhoa.lichgiangdaycoithi.lichcanhan', [
                'myDuties'           => collect(),
                'myProctorings'      => collect(),
                'academicYears'      => collect(),
                'semesters'          => collect(),
                'selectedYearId'     => null,
                'selectedSemesterId' => null,
                'message'            => 'Tài khoản Trưởng khoa này chưa gắn với giảng viên nên không có lịch dạy / coi thi cá nhân.',
            ]);
        }

        $lectureId = $user->lecture_id;

        // Lấy danh sách năm học để filter
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Chọn năm học: từ request hoặc mặc định mới nhất
        $academicYearId = $request->input('academic_year_id')
            ?: ($academicYears->first()?->id);

        // Lấy danh sách học kỳ theo năm học được chọn
        $semesters = collect();
        if ($academicYearId) {
            $semesters = Semester::where('academic_year_id', $academicYearId)
                ->orderBy('order_number')
                ->get();
        }

        $semesterId = $request->input('semester_id');

        // ========== Query lịch giảng dạy cá nhân ==========
        $dutiesQuery = TeachingDuty::with(['course', 'room', 'academicYear', 'semester'])
            ->where('lecture_id', $lectureId);

        if ($academicYearId) {
            $dutiesQuery->where('academic_year_id', $academicYearId);
        }
        if ($semesterId) {
            $dutiesQuery->where('semester_id', $semesterId);
        }

        $myDuties = $dutiesQuery
            ->orderBy('duty_date')
            ->orderBy('start_time')
            ->get();

        // ========== Query lịch coi thi cá nhân ==========
        $proctorQuery = ExamProctoring::with(['room', 'exam.academicYear', 'exam.semester'])
            ->where('lecture_id', $lectureId);

        // Lọc theo năm học qua bảng exams
        if ($academicYearId) {
            $proctorQuery->whereHas('exam', function ($q) use ($academicYearId) {
                $q->where('academic_year_id', $academicYearId);
            });
        }

        // Lọc theo học kỳ qua bảng exams
        if ($semesterId) {
            $proctorQuery->whereHas('exam', function ($q) use ($semesterId) {
                $q->where('semester_id', $semesterId);
            });
        }

        $myProctorings = $proctorQuery
            ->orderBy('exam_start')
            ->get();

        return view('truongkhoa.lichgiangdaycoithi.lichcanhan', [
            'myDuties'           => $myDuties,
            'myProctorings'      => $myProctorings,
            'academicYears'      => $academicYears,
            'semesters'          => $semesters,
            'selectedYearId'     => $academicYearId,
            'selectedSemesterId' => $semesterId,
            'message'            => null,
        ]);
    }
}
