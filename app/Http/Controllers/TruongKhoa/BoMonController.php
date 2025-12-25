<?php

namespace App\Http\Controllers\TruongKhoa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\LectureRole;
use Illuminate\Support\Facades\Auth;

class BoMonController extends Controller
{
    /**
     * Hiển thị danh sách bộ môn và trưởng bộ môn của khoa mà user là trưởng khoa
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $lecture = $user->lecture; // Giảng viên đang đăng nhập

        // Lấy faculty_id từ department của user
        $facultyId = $lecture->department->faculty_id ?? null;

        // Danh sách bộ môn thuộc khoa
        if (!$facultyId) {
            $departments = Department::whereNull('id')->paginate(10);
            $truongBoMon = collect(); // tập rỗng
        } else {
            $departments = Department::with('faculty.university')
                ->where('faculty_id', $facultyId)
                ->when($request->search, fn($q, $s) => $q->where('department_name', 'like', "%$s%"))
                ->paginate(10);

            // Lấy danh sách trưởng bộ môn (lecture_roles có role = 'truongbomon')
            $truongBoMon = LectureRole::with(['lecture', 'department'])
            ->where('role_id', 2) // giả sử role_id = 2 là trưởng bộ môn
            ->whereHas('department', fn($q) => $q->where('faculty_id', $facultyId))
            ->when($request->search_tbm, function($q, $s) {
                $q->whereHas('lecture', function($sub) use ($s) {
                    $sub->where('full_name', 'like', "%$s%")
                        ->orWhere('email', 'like', "%$s%");
                });
            })
            ->get();

        }
        

        return view('truongkhoa.bomon.index', compact('departments', 'truongBoMon'));
    }
}
