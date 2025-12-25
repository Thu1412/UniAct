<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Import đúng các model Eloquent trong project của anh
use App\Models\Faculty;
use App\Models\Department;
use App\Models\StatusCode;
use App\Models\Lecture;  

class BaoCaoController extends Controller
{
    /**
     * Báo cáo phân công chi tiết (kiểu Excel)
     * Route: GET /admin/baocao/phancongchitiet
     */
    public function phancongchitiet(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $universityId = $user->university_id;

        /* ================== 1. Load danh mục cơ bản ================== */

        // Khoa thuộc trường của user
        $faculties = Faculty::where('university_id', $universityId)
            ->orderBy('faculty_name')
            ->get();

        // Bộ môn thuộc các khoa đó
        $departments = Department::with('faculty')
            ->whereIn('faculty_id', $faculties->pluck('id'))
            ->orderBy('department_name')
            ->get();

        // Trạng thái (nếu dùng bảng statuses chung)
        $statuses = StatusCode::all();

        // Giảng viên của trường
        $lectures = Lecture::with(['department', 'faculty'])
            ->where('university_id', $universityId)
            ->orderBy('full_name')
            ->get();

        $heads = Lecture::with(['department', 'faculty'])
    ->where('university_id', $universityId)
    ->whereHas('roles', function ($q) {
        $q->where('role_name', 'Trưởng bộ môn');
    })
    ->get();



        /* ================== 2. Query phân công (TeachingDuty) ================== */
        // Giả định các bảng:
        // teaching_duties (td), lectures (l), courses (c),
        // academic_years (y), semesters (s)
        //
        // Tên cột anh kiểm tra lại migration:
        //  - td.lecture_id
        //  - td.course_id
        //  - td.academic_year_id
        //  - td.semester_id
        //  - td.class_group
        //  - td.hours
        //  - td.notes
        //  - l.lecturer_code, l.full_name, l.university_id
        //  - c.course_code, c.course_name
        //  - y.year_code
        //  - s.order_number (thứ tự học kỳ 1,2,3,...)

        $rawAssignments = DB::table('teaching_duties as td')
            ->join('lectures as l', 'l.id', '=', 'td.lecture_id')
            ->join('courses as c', 'c.id', '=', 'td.course_id')
            ->join('academic_years as y', 'y.id', '=', 'td.academic_year_id')
            ->join('semesters as s', 's.id', '=', 'td.semester_id')
            ->where('l.university_id', $universityId)
            // nếu muốn filter theo năm / kỳ thì thêm where từ $request (optional)
            // ->where('y.id', $request->input('year_id'))
            // ->where('s.id', $request->input('semester_id'))
            ->select([
                'l.lecturer_code',
                'l.full_name',
                'td.class_group',              // = khối lớp / lớp
                'c.course_code',
                'c.course_name',
                'td.hours',
                'y.year_code',
                's.order_number as semester_order',
                'td.notes',
                // nếu bảng td có cột riêng: so_nhom, so_tiet_ly_thuyet, so_tiet_thuc_hanh,
                // anh thêm vào select luôn rồi map bên dưới
            ])
            ->orderBy('l.full_name')
            ->orderBy('c.course_code')
            ->get();

        /* ================== 3. Map data về đúng format Blade ================== */

        $assignments = $rawAssignments->map(function ($row) {
            return [
                'ma_gv'             => $row->lecturer_code,
                'ho_ten'            => $row->full_name,
                'khoi_lop'          => $row->class_group,           // khối lớp
                'ma_mon'            => $row->course_code,
                'ten_mon'           => $row->course_name,
                'hoc_phan_cot_loi'  => '',                         // nếu có cột thì map vào
                'so_tiet_ly_thuyet' => 0,                          // nếu có cột trong DB thì thay
                'so_tiet_thuc_hanh' => 0,                          // nếu có cột trong DB thì thay
                'hoc_ky'            => $row->semester_order,       // s.order_number
                'so_nhom'           => 1,                          // nếu DB có thì map cột real
                'so_gio'            => $row->hours,                // td.hours
                'mon_thuoc_ct'      => '',                         // nếu join EducationProgram thì thêm
                'ghi_chu'           => $row->notes,
                'is_highlight'      => false,                      // có thể set rule highlight nếu muốn
            ];
        });

        /* ================== 4. Trả ra view Blade ================== */

        // View chính là file Blade anh gửi ở trên, ví dụ:
        // resources/views/admin/baocao/phancongchitiet.blade.php
        return view('admin.baocao.phancongchitiet', compact(
            'departments',
            'faculties',
            'statuses',
            'lectures',
            'heads',
            'assignments'
        ));
    }
}
