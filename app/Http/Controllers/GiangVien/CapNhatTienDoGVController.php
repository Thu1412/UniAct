<?php

namespace App\Http\Controllers\GiangVien;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Models
use App\Models\TeachingDuty;
use App\Models\Lecture;
use App\Models\AcademicYear;
use App\Models\Semester;

class CapNhatTienDoGVController extends Controller
{
    /**
     * 📌 Tiến độ học phần – giảng viên chỉ xem được các học phần mình dạy
     * Route: GET /giangvien/capnhat-tiendo/hoc-phan
     * Name : giangvien.capnhattiendoGV.tiendohocphan
     */
    public function tiendoHocPhan(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Lấy giảng viên gắn với user
        $lecture = Lecture::find($user->lecture_id);

        // Nếu user chưa gắn giảng viên -> trả view rỗng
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

        // ===== Dropdown năm học (theo trường của user) =====
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        // ===== Nhận bộ lọc =====
        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');
        $selectedCourseId   = $request->input('course_id');

        if ($selectedYearId && $selectedSemesterId) {
    $ok = Semester::where('id', $selectedSemesterId)
        ->where('academic_year_id', $selectedYearId)
        ->exists();

    if (!$ok) {
        $selectedSemesterId = null;
        $request->merge(['semester_id' => null]);
    }
}

// dropdown học kỳ: chỉ theo năm đã chọn
$semesters = Semester::query()
    ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
    ->orderBy('order_number')
    ->get();

        // ===== Dropdown học kỳ: chỉ các học kỳ thuộc năm học đã chọn =====
        $semesters = Semester::query()
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->orderBy('order_number')
            ->get();

        // ===== Query base: chỉ các nhiệm vụ của giảng viên hiện tại =====
        $baseQuery = TeachingDuty::with(['course', 'room'])
            ->where('lecture_id', $lecture->id)
            ->when($selectedYearId, function ($q) use ($selectedYearId) {
                $q->where('academic_year_id', $selectedYearId);
            })
            ->when($selectedSemesterId, function ($q) use ($selectedSemesterId) {
                $q->where('semester_id', $selectedSemesterId);
            })
            ->when($selectedCourseId, function ($q) use ($selectedCourseId) {
                $q->where('course_id', $selectedCourseId);
            });

        // ===== Thống kê =====
        $totalSessions = (clone $baseQuery)->count();
        $totalHours    = (clone $baseQuery)->sum('hours');

        // ===== Danh sách duties (phân trang) =====
        $duties = $baseQuery
            ->orderBy('duty_date')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        // ===== Dropdown học phần: chỉ các học phần mà GV có nhiệm vụ (tôn trọng năm/hk) =====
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
    public function hoatDongChuyenMon(Request $request)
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
            'q'                  => null,
            'totalActivities'    => 0,
            'totalHours'         => 0,
        ]);
    }

    // Dropdown năm học
    $academicYears = AcademicYear::where('university_id', $user->university_id)
        ->orderBy('start_year', 'desc')
        ->get();

    // Filter input
    $selectedYearId     = $request->input('academic_year_id');
    $selectedSemesterId = $request->input('semester_id');
    $selectedType       = $request->input('duty_type');
    $q                  = trim((string) $request->input('q'));

    // ✅ Chặn semester không thuộc year
    if ($selectedYearId && $selectedSemesterId) {
        $ok = Semester::where('id', $selectedSemesterId)
            ->where('academic_year_id', $selectedYearId)
            ->exists();

        if (!$ok) {
            $selectedSemesterId = null;
            $request->merge(['semester_id' => null]);
        }
    }

    // ✅ Dropdown học kỳ: chỉ theo năm đã chọn
    $semesters = Semester::query()
        ->when($selectedYearId, fn($qq) => $qq->where('academic_year_id', $selectedYearId))
        ->orderBy('order_number')
        ->get();

    // Query base
    $baseQuery = TeachingDuty::with(['course', 'room'])
        ->where('lecture_id', $lecture->id)
        ->when($selectedYearId, fn($qq) => $qq->where('academic_year_id', $selectedYearId))
        ->when($selectedSemesterId, fn($qq) => $qq->where('semester_id', $selectedSemesterId))
        ->when($selectedType, fn($qq) => $qq->where('duty_type', $selectedType))
        ->when($q, function ($qq) use ($q) {
            $qq->where(function ($w) use ($q) {
                $w->whereHas('course', function ($c) use ($q) {
                        $c->where('course_code', 'like', "%{$q}%")
                          ->orWhere('course_name', 'like', "%{$q}%");
                    })
                    ->orWhere('class_group', 'like', "%{$q}%")
                    ->orWhere('venue', 'like', "%{$q}%")
                    ->orWhere('notes', 'like', "%{$q}%")
                    ->orWhereHas('room', function ($r) use ($q) {
                        $r->where('name', 'like', "%{$q}%");
                    });
            });
        });

    $totalActivities = (clone $baseQuery)->count();
    $totalHours      = (clone $baseQuery)->sum('hours');

    $duties = $baseQuery
        ->orderByDesc('duty_date')
        ->orderByDesc('start_time')
        ->paginate(20)
        ->withQueryString();

    return view('giangvien.capnhattiendoGV.hoatdongchuyenmon', [
        'duties'             => $duties,
        'academicYears'      => $academicYears,
        'semesters'          => $semesters,
        'selectedYearId'     => $selectedYearId,
        'selectedSemesterId' => $selectedSemesterId,
        'selectedType'       => $selectedType,
        'q'                  => $q,
        'totalActivities'    => $totalActivities,
        'totalHours'         => $totalHours,
    ]);
}

}
