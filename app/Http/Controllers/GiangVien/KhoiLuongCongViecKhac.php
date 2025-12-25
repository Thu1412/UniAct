<?php

namespace App\Http\Controllers\GiangVien;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Workload;
use App\Models\AcademicYear;
use App\Models\Semester;

class KhoiLuongCongViecKhac extends Controller
{
    /**
     * 🔹 1. DANH SÁCH CÔNG VIỆC KHÁC
     * Route: giangvien.khoiluongcongvieckhac.dscongviec
     *
     * Ý tưởng:
     *  - Lấy tất cả dòng trong bảng workloads của GIẢNG VIÊN hiện tại
     *  - Cho phép lọc theo Năm học + Học kỳ
     *  - Hiển thị các cột: teaching_hours, exam_proctoring_hours, other_duty_hours, standard_hours, notes
     */
    public function dscongviec(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->lecture_id) {
            abort(403, 'Không tìm thấy thông tin giảng viên hoặc chưa gán lecture_id cho tài khoản.');
        }

        $lectureId = $user->lecture_id;

        // Danh mục Năm học & Học kỳ để filter
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $semesters = Semester::orderBy('order_number')->get();

        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');

        // Query workloads của chính giảng viên
        $query = Workload::with(['academicYear', 'semester'])
            ->where('lecture_id', $lectureId)
            ->orderByDesc('academic_year_id')
            ->orderByDesc('semester_id');

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }

        $workloads = $query->paginate(10);

        return view('giangvien.khoiluongcongvieckhac.dscongviec', compact(
            'workloads',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId'
        ));
    }

    /**
     * 🔹 2. CẬP NHẬT TRẠNG THÁI / GIỜ CÔNG VIỆC KHÁC
     * Route: giangvien.khoiluongcongvieckhac.capnhattrangthai
     *
     *  - GET: hiện danh sách workloads (giống dscongviec) nhưng có form chỉnh "other_duty_hours" & "notes"
     *  - POST: giảng viên tự khai báo / chỉnh sửa khối lượng công việc khác của mình
     */
    public function capnhattrangthai(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->lecture_id) {
            abort(403, 'Không tìm thấy thông tin giảng viên hoặc chưa gán lecture_id cho tài khoản.');
        }

        $lectureId = $user->lecture_id;

        // Nếu POST => xử lý cập nhật một bản ghi workloads
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'workload_id'      => 'required|exists:workloads,id',
                'other_duty_hours' => 'nullable|numeric|min:0',
                'notes'            => 'nullable|string|max:2000',
            ], [
                'workload_id.required' => 'Thiếu bản ghi khối lượng.',
                'workload_id.exists'   => 'Bản ghi khối lượng không tồn tại.',
                'other_duty_hours.numeric' => 'Số giờ công việc khác phải là số.',
            ]);

            // Đảm bảo chỉ được cập nhật bản ghi của chính mình
            $workload = Workload::where('id', $data['workload_id'])
                ->where('lecture_id', $lectureId)
                ->firstOrFail();

            $workload->other_duty_hours = $data['other_duty_hours'] ?? 0;
            $workload->notes            = $data['notes'] ?? null;
            $workload->save();

            return redirect()
                ->back()
                ->with('success', 'Đã cập nhật khối lượng công việc khác.');
        }

        // GET: hiển thị danh sách để cập nhật
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $semesters = Semester::orderBy('order_number')->get();

        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');

        $query = Workload::with(['academicYear', 'semester'])
            ->where('lecture_id', $lectureId)
            ->orderByDesc('academic_year_id')
            ->orderByDesc('semester_id');

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }

        $workloads = $query->paginate(10);

        return view('giangvien.khoiluongcongvieckhac.capnhattrangthai', compact(
            'workloads',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId'
        ));
    }
}
