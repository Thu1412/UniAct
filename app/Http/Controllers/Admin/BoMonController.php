<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Department;
use App\Models\LectureRole;
use App\Models\Lecture;
use App\Models\Role;
use App\Models\Faculty;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BoMonController extends Controller
{
    public function index(Request $request)
{
    $user = Auth::user();
    $universityId = $user->university_id;

    // filter khoa/viện
    $facultyFilterId = $request->get('faculty_id'); // nullable

    // Lấy danh sách khoa
    $faculties = Faculty::where('university_id', $universityId)
        ->orderBy('faculty_name')
        ->get();

    // Lấy danh sách bộ môn có join khoa + filter
    $departmentsQuery = Department::with('faculty')
        ->whereHas('faculty', fn($q) => $q->where('university_id', $universityId))
        ->join('faculties', 'departments.faculty_id', '=', 'faculties.id')
        ->select('departments.*')
        ->orderBy('faculties.faculty_name', 'asc');

    if (!empty($facultyFilterId)) {
        $departmentsQuery->where('departments.faculty_id', $facultyFilterId);
    }

    $departments = $departmentsQuery
        ->paginate(10)
        ->appends($request->query()); // ✅ giữ query khi qua trang

    // ===== phần còn lại giữ nguyên như code anh/chị =====
    $roleTbmId = Role::where('id', '2')->value('id');
    $roleTkkId = Role::where('id', '1')->value('id');

    $departmentsWithHead = LectureRole::where('role_id', $roleTbmId)
        ->whereNull('end_date')
        ->pluck('department_id')
        ->toArray();

    $availableDepartments = Department::whereNotIn('id', $departmentsWithHead)
        ->whereHas('faculty', fn($q) => $q->where('university_id', $universityId))
        ->get();

    $excludeLectureIds = LectureRole::whereIn('role_id', [$roleTbmId, $roleTkkId])
        ->whereNull('end_date')
        ->pluck('lecture_id')
        ->toArray();

    $lectures = Lecture::where('university_id', $universityId)
    ->whereIn('department_id', $availableDepartments->pluck('id')) // <-- nếu Lecture.department_id = Department.id thì OK

        ->whereNotIn('id', $excludeLectureIds)
        ->orderBy('full_name')
        ->get();

    $truongBoMon = LectureRole::with(['lecture', 'department.faculty', 'faculty'])
        ->where('role_id', $roleTbmId)
        ->whereHas('lecture', fn($q) => $q->where('university_id', $universityId))
        ->orderByDesc('start_date')
        ->paginate(10)
        ->appends($request->query()); // ✅ giữ query khi qua trang

    return view('admin.bomon.index', compact(
        'departments',
        'faculties',
        'truongBoMon',
        'lectures',
        'facultyFilterId' // ✅ truyền ra Blade để select giữ giá trị
    ));
}

    /* ===================== AUTO RANDOM CODE (NEW) ===================== */

    private function generateRandomDepartmentCode(): string
    {
        // VD: AB001, QK104...
        $letters = strtoupper(Str::random(2));
        $numbers = str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);
        return $letters . $numbers;
    }

    // API cho nút Auto bên Blade
    public function randomDepartmentCode(Request $request)
    {
        // (Tuỳ anh/chị) Nếu muốn unique theo từng trường thì dùng $universityId
        // $universityId = Auth::user()->university_id;

        for ($i = 0; $i < 30; $i++) {
            $code = $this->generateRandomDepartmentCode();

            $exists = Department::where('department_code', $code)->exists();

            if (!$exists) {
                return response()->json(['success' => true, 'code' => $code]);
            }
        }

        return response()->json([
            'success' => false,
            'message' => 'Không tạo được mã ngẫu nhiên (thử lại).'
        ], 500);
    }

    /* ===================== BỘ MÔN ===================== */

    public function destroyMultiple(Request $request)
{
    $user = Auth::user();
    $universityId = $user->university_id;

    $ids = $request->input('ids', []);

    if (!empty($ids)) {
        Department::whereIn('id', $ids)
            ->whereHas('faculty', fn($q) => $q->where('university_id', $universityId))
            ->update(['status_id' => 2]);
    }

    return response()->json(['success' => true, 'message' => 'Đã vô hiệu hóa các bộ môn đã chọn.']);
}


    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'faculty_id'       => 'required|exists:faculties,id',
            'department_name'  => 'required|string|max:255',
            'department_code'  => 'nullable|string|max:50', // để trống -> auto random
            'status_id'        => 'required|in:1,2',
            'id'               => 'nullable|integer',
        ]);

        // Check faculty thuộc đúng university
        $faculty = Faculty::where('id', $request->faculty_id)
            ->where('university_id', $user->university_id)
            ->firstOrFail();

        // Check trùng tên bộ môn trong cùng khoa
        $existsName = Department::where('faculty_id', $faculty->id)
            ->where('department_name', $request->department_name)
            ->when($request->id, fn($q) => $q->where('id', '!=', $request->id))
            ->exists();

        if ($existsName) {
            return response()->json([
                'success' => false,
                'message' => 'Tên bộ môn đã tồn tại trong khoa!'
            ]);
        }

        // ===== CREATE =====
        if (empty($request->id)) {
            try {
                DB::transaction(function () use ($request, $faculty) {

                    $code = trim((string)($request->department_code ?? ''));

                    // Nếu user không nhập mã -> random
                    if ($code === '') {
                        for ($i = 0; $i < 30; $i++) {
                            $tmp = $this->generateRandomDepartmentCode();
                            if (!Department::where('department_code', $tmp)->exists()) {
                                $code = $tmp;
                                break;
                            }
                        }
                    }

                    if ($code === '') {
                        throw new \RuntimeException("Không tạo được mã bộ môn ngẫu nhiên.");
                    }

                    // Check unique code
                    $codeExists = Department::where('department_code', $code)->exists();
                    if ($codeExists) {
                        throw new \RuntimeException("Mã bộ môn đã tồn tại: {$code}");
                    }

                    Department::create([
                        'department_code' => $code,
                        'department_name' => $request->department_name,
                        'faculty_id'      => $faculty->id,
                        'status_id'       => $request->status_id,
                    ]);
                });

                return response()->json(['success' => true, 'message' => 'Thêm bộ môn thành công!']);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        $department = Department::where('id', $request->id)
    ->whereHas('faculty', fn($q) => $q->where('university_id', $user->university_id))
    ->firstOrFail();

        // Nếu sửa mà bỏ trống code -> giữ code cũ
        $code = trim((string)($request->department_code ?? ''));
        if ($code === '') $code = $department->department_code;

        $codeExists = Department::where('department_code', $code)
            ->where('id', '!=', $department->id)
            ->exists();

        if ($codeExists) {
            return response()->json(['success' => false, 'message' => 'Mã bộ môn đã tồn tại!']);
        }

        $department->update([
            'department_code' => $code,
            'department_name' => $request->department_name,
            'faculty_id'      => $faculty->id,
            'status_id'       => $request->status_id,
        ]);

        return response()->json(['success' => true, 'message' => 'Cập nhật bộ môn thành công!']);
    }

    public function destroy($id)
{
    $user = Auth::user();
    $universityId = $user->university_id;

    $dep = Department::where('id', $id)
        ->whereHas('faculty', fn($q) => $q->where('university_id', $universityId))
        ->firstOrFail();

    $dep->update(['status_id' => 2]);

    return response()->json(['success' => true, 'message' => 'Đã vô hiệu hóa bộ môn.']);
}

    /* ===================== TRƯỞNG BỘ MÔN ===================== */

    public function destroyTruongBoMon($id)
    {
        $roleTbmId = 2;
        $lr = LectureRole::where('id', $id)->where('role_id', $roleTbmId)->first();

        if ($lr) {
            $lectureId = $lr->lecture_id;
            $lr->delete();

            // Kiểm tra giảng viên này còn role nào không
            $stillHasRole = LectureRole::where('lecture_id', $lectureId)
                ->whereNull('end_date')
                ->exists();

            if (!$stillHasRole) {
                \App\Models\User::where('lecture_id', $lectureId)
                    ->update([
                        'role' => 'giangvien',
                        'user_type' => 'giangvien',
                    ]);
            }
        }

        return response()->json(['success' => true]);
    }

    public function storeTruongBoMon(Request $request)
    {
        $user = Auth::user();
        $universityId = $user->university_id;

        $validated = $request->validate([
            'lecture_id'     => 'required|exists:lectures,id',
            'department_id'  => 'nullable|exists:departments,id',
            'faculty_id'     => 'nullable|exists:faculties,id',
            'status_id'      => 'nullable|in:11,12',
            'id'             => 'nullable|integer',
        ]);

        $roleTbmId = 2;
        $roleTkkId = 1;

        $lecture = Lecture::findOrFail($request->lecture_id);
        if ($lecture->university_id != $universityId) {
            return response()->json(['success' => false, 'message' => 'Giảng viên không thuộc trường của bạn.']);
        }

        $departmentId = $request->department_id ?: $lecture->department_id;
        $department = Department::with('faculty')->findOrFail($departmentId);
        if ($department->faculty->university_id != $universityId) {
            return response()->json(['success' => false, 'message' => 'Bộ môn không thuộc trường của bạn.']);
        }
        if ((int)$department->status_id === 2) {
            return response()->json(['success' => false, 'message' => 'Bộ môn đang Không hoạt động, không thể gán Trưởng Bộ Môn.']);
        }
        $facultyId = $request->faculty_id ?: $department->faculty_id;

        // Không cho giảng viên đang là Trưởng Khoa làm Trưởng Bộ Môn
        $isTruongKhoa = LectureRole::where('lecture_id', $lecture->id)
            ->where('role_id', $roleTkkId)
            ->whereNull('end_date')
            ->exists();

        if ($isTruongKhoa) {
            return response()->json(['success' => false, 'message' => 'Giảng viên này đang là Trưởng Khoa.']);
        }

        // Kiểm tra bộ môn đã có Trưởng Bộ Môn khác chưa
        $existing = LectureRole::where('role_id', $roleTbmId)
            ->where('department_id', $departmentId)
            ->whereNull('end_date')
            ->first();

        if ($existing && (!$request->id || (int)$request->id !== (int)$existing->id)) {
            return response()->json(['success' => false, 'message' => 'Bộ môn này đã có Trưởng Bộ Môn.']);
        }

        $data = [
            'lecture_id'    => $lecture->id,
            'role_id'       => $roleTbmId,
            'faculty_id'    => $facultyId,
            'department_id' => $departmentId,
            'status_id'     => $request->status_id ?? 12,
            'start_date'    => now(),
        ];

        if ($request->filled('id')) {
            $lectureRole = LectureRole::find($request->id);
            if (!$lectureRole) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy Trưởng Bộ Môn.']);
            }
            $lectureRole->update($data);
        } else {
            $lectureRole = LectureRole::create($data);
        }

        // ===== Xử lý bảng users theo status_id =====
        $userModel = \App\Models\User::where('lecture_id', $lecture->id)->first();
        if ((int)$lectureRole->status_id === 11) {
            if (!$userModel) {
                \App\Models\User::create([
                    'university_id' => $universityId,
                    'lecture_id'    => $lecture->id,
                    'role'          => 'truongbomon',
                    'user_type'     => 'truongbomon',
                    'name'          => $lecture->full_name,
                    'email'         => $lecture->email,
                    'password_hash' => bcrypt('123456'),
                    'status_id'     => 1,
                ]);
            } else {
                $userModel->update([
                    'role' => 'truongbomon',
                    'user_type' => 'truongbomon',
                ]);
            }
        } elseif ((int)$lectureRole->status_id === 12) {
            if ($userModel) {
                $userModel->update([
                    'role' => 'giangvien',
                    'user_type' => 'giangvien',
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Lưu Trưởng Bộ Môn thành công.']);
    }

    public function getTruongBoMon($id)
    {
        $user = Auth::user();
        $universityId = $user->university_id;

        $roleTbmId = Role::where('id', '2')->value('id');

        $tbm = LectureRole::with(['lecture', 'department.faculty', 'faculty'])
            ->where('id', $id)
            ->where('role_id', $roleTbmId)
            ->firstOrFail();

        if ($tbm->lecture->university_id != $universityId) {
            return response()->json(['success' => false, 'message' => 'Không có quyền truy cập.'], 403);
        }

        return response()->json(['success' => true, 'data' => $tbm]);
    }

    public function destroyMultipleTruongBoMon(Request $request)
    {
        $ids = $request->input('ids', []);
        $roleTbmId = 2;

        if (!empty($ids)) {
            $lectureRoles = LectureRole::whereIn('id', $ids)
                ->where('role_id', $roleTbmId)
                ->get();

            foreach ($lectureRoles as $lr) {
                $lectureId = $lr->lecture_id;
                $lr->delete();

                $stillHasRole = LectureRole::where('lecture_id', $lectureId)
                    ->whereNull('end_date')
                    ->exists();

                if (!$stillHasRole) {
                    \App\Models\User::where('lecture_id', $lectureId)
                        ->update(['role' => 'giangvien', 'user_type' => 'giangvien']);
                }
            }
        }

        return response()->json(['success' => true]);
    }
}
