<?php

namespace App\Http\Controllers\GiangVien;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Models
use App\Models\Course;
use App\Models\Lecture;
use App\Models\TeachingDuty;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\CourseSemester; // bảng lần mở học phần

class ThongTinHocPhan extends Controller
{
    /**
     * 📌 Danh sách học phần giảng viên phụ trách
     */
    public function dshocphan(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        // Lấy giảng viên từ user
        $lecture = Lecture::find($user->lecture_id);

        if (!$lecture) {
            return view('giangvien.thongtinmonhoc.dshocphan', [
                'courses'          => collect(),
                'academicYears'    => collect(),
                'semesters'        => collect(),
                'selectedYearId'   => null,
                'selectedSemesterId' => null,
            ]);
        }

        // Dropdown
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $semesters = Semester::orderBy('order_number')->get();

        $selectedYearId     = $request->academic_year_id;
        $selectedSemesterId = $request->semester_id;

        // Lấy danh sách nhiệm vụ giảng dạy
        $dutiesQuery = TeachingDuty::with(['course'])
            ->where('lecture_id', $lecture->id);

        if ($selectedYearId) {
            $dutiesQuery->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $dutiesQuery->where('semester_id', $selectedSemesterId);
        }

        $duties = $dutiesQuery->get();

        // Lấy danh sách Course (unique)
        $courses = $duties
            ->pluck('course')
            ->filter()
            ->unique('id')
            ->values();

        return view('giangvien.thongtinmonhoc.dshocphan', [
            'courses'            => $courses,
            'academicYears'      => $academicYears,
            'semesters'          => $semesters,
            'selectedYearId'     => $selectedYearId,
            'selectedSemesterId' => $selectedSemesterId,
        ]);
    }

    /**
     * 📌 Chi tiết học phần – giới hạn chỉ giảng viên dạy mới xem được
     */
    public function chitiethocphan(Request $request, $courseId)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        // Lấy giảng viên
        $lectureId = $user->lecture_id;

        // Check: giảng viên này có dạy học phần này không?
        $hasDuty = TeachingDuty::where('lecture_id', $lectureId)
            ->where('course_id', $courseId)
            ->exists();

        if (!$hasDuty) {
            abort(403, 'Bạn không có quyền xem học phần này.');
        }

        // Lấy thông tin học phần
        $course = Course::with(['department', 'educationProgram'])
            ->findOrFail($courseId);

        // Danh sách năm học
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $selectedYearId = $request->academic_year_id;

        // Lần mở học phần
        $openingsQuery = CourseSemester::with(['academicYear', 'semester'])
            ->where('course_id', $course->id);

        if ($selectedYearId) {
            $openingsQuery->where('academic_year_id', $selectedYearId);
        }

        $courseOpenings = $openingsQuery->get();

        return view('giangvien.thongtinmonhoc.chitiethocphan', [
            'course'         => $course,
            'courseOpenings' => $courseOpenings,
            'academicYears'  => $academicYears,
            'selectedYearId' => $selectedYearId,
        ]);
    }

    /**
     * 📊 Tiến độ học phần
     */
    public function tiendohocphan(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $lecture = Lecture::find($user->lecture_id);
        if (!$lecture) {
            return view('giangvien.capnhattiendo.tiendohocphan', [
                'duties'             => collect(),
                'academicYears'      => collect(),
                'semesters'          => collect(),
                'courses'            => collect(),
                'selectedYearId'     => null,
                'selectedSemesterId' => null,
                'selectedCourseId'   => null,
                'totalSessions'      => 0,
                'totalHours'         => 0,
            ]);
        }

        // 📌 Dropdown năm học
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $selectedYearId     = $request->academic_year_id;
        $selectedSemesterId = $request->semester_id;
        $selectedCourseId   = $request->course_id;

        // 📌 Học kỳ CHỈ theo năm đã chọn
        $semestersQuery = Semester::query()->orderBy('order_number');
        if ($selectedYearId) {
            $semestersQuery->where('academic_year_id', $selectedYearId);
        }
        $semesters = $semestersQuery->get();

        // 📌 Nhiệm vụ giảng dạy
        $query = TeachingDuty::with(['course', 'room', 'academicYear', 'semester'])
            ->where('lecture_id', $lecture->id);

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }

        if ($selectedCourseId) {
            $query->where('course_id', $selectedCourseId);
        }

        $duties = $query
            ->orderBy('duty_date')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        // 📌 Dropdown học phần
        $courseOptions = TeachingDuty::with('course')
            ->where('lecture_id', $lecture->id)
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->when($selectedSemesterId, function ($q) use ($selectedSemesterId) {
                $q->where('semester_id', $selectedSemesterId);
            })
            ->get()
            ->pluck('course')
            ->filter()
            ->unique('id')
            ->values();

        // 📌 Thống kê
        $totalSessions = $duties->total();
        $totalHours    = $duties->sum('hours');

        return view('giangvien.capnhattiendo.tiendohocphan', [
            'duties'             => $duties,
            'academicYears'      => $academicYears,
            'semesters'          => $semesters,
            'courses'            => $courseOptions,
            'selectedYearId'     => $selectedYearId,
            'selectedSemesterId' => $selectedSemesterId,
            'selectedCourseId'   => $selectedCourseId,
            'totalSessions'      => $totalSessions,
            'totalHours'         => $totalHours,
        ]);
    }

    /**
     * 📘 Hoạt động chuyên môn
     */
    public function hoatdongchuyenmon(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $lecture = Lecture::find($user->lecture_id);
        if (!$lecture) {
            return view('giangvien.capnhattiendoGV.hoatdongchuyenmon', [
                'duties'             => collect(),
                'academicYears'      => collect(),
                'semesters'          => collect(),
                'selectedYearId'     => null,
                'selectedSemesterId' => null,
                'selectedType'       => null,
                'totalActivities'    => 0,
                'totalHours'         => 0,
            ]);
        }

        // Dropdown năm học & học kỳ (ở đây cho hiển thị tất, chưa lọc theo năm)
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $semesters = Semester::orderBy('order_number')->get();

        $selectedYearId     = $request->academic_year_id;
        $selectedSemesterId = $request->semester_id;
        $selectedType       = $request->duty_type;
        $keyword            = trim($request->q ?? '');

        // Base query: loại trừ buổi dạy chính (duty_type = 'lecture')
        $query = TeachingDuty::with(['course', 'room', 'academicYear', 'semester'])
            ->where('lecture_id', $lecture->id)
            ->where(function ($q) {
                $q->whereNull('duty_type')
                  ->orWhere('duty_type', '!=', 'lecture');
            });

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }

        if ($selectedType) {
            $query->where('duty_type', $selectedType);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('class_group', 'like', "%{$keyword}%")
                  ->orWhere('venue', 'like', "%{$keyword}%")
                  ->orWhere('notes', 'like', "%{$keyword}%")
                  ->orWhereHas('course', function ($sub) use ($keyword) {
                      $sub->where('course_name', 'like', "%{$keyword}%")
                          ->orWhere('course_code', 'like', "%{$keyword}%");
                  });
            });
        }

        $duties = $query
            ->orderBy('duty_date')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        $totalActivities = $duties->total();
        $totalHours      = $duties->sum('hours');

        return view('giangvien.capnhattiendoGV.hoatdongchuyenmon', [
            'duties'             => $duties,
            'academicYears'      => $academicYears,
            'semesters'          => $semesters,
            'selectedYearId'     => $selectedYearId,
            'selectedSemesterId' => $selectedSemesterId,
            'selectedType'       => $selectedType,
            'totalActivities'    => $totalActivities,
            'totalHours'         => $totalHours,
        ]);
    }
}
