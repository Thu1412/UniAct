<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lecture;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use App\Imports\GiangVienImport;
use Illuminate\Support\Facades\Auth;
use App\Exports\GiangVienExport;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\Department;
use App\Models\Faculty;
class GiangVienController extends Controller
{
    public function createAccounts()
    {
        try {
            // Lọc theo trường của user + có email + chưa có user
            $user = Auth::user();

            $lecturesWithoutAccount = Lecture::where('university_id', $user->university_id)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->whereDoesntHave('user')
                ->get();

            $createdCount = 0;
            $skippedNoEmail = 0;
            $skippedExistingEmail = 0;

            foreach ($lecturesWithoutAccount as $lecture) {
                if (empty($lecture->email)) {
                    $skippedNoEmail++;
                    Log::warning("⚠️ Lecture ID {$lecture->id} không có email, bỏ qua.");
                    continue;
                }

                try {
                    // Nếu email đã tồn tại thì bỏ qua
                    if (User::where('email', $lecture->email)->exists()) {
                        $skippedExistingEmail++;
                        continue;
                    }

                    User::create([
                        'name'          => $lecture->full_name,
                        'email'         => $lecture->email,
                        'password_hash' => Hash::make('12345678'),
                        'role'          => 'giangvien',
                        'lecture_id'    => $lecture->id,
                        'university_id' => $lecture->university_id,
                        'user_type'     => 'giangvien',
                    ]);
                    $createdCount++;
                } catch (\Exception $inner) {
                    Log::error("❌ Lỗi tạo tài khoản cho lecture ID {$lecture->id}, email {$lecture->email}: " 
                        . $inner->getMessage(), ['trace' => $inner->getTraceAsString()]);
                }
            }

            Log::info("✅ Auto tạo tài khoản giảng viên hoàn tất. Số tài khoản mới: $createdCount");

            $msg = "Đã tạo $createdCount tài khoản (mật khẩu mặc định: 12345678).";
            if ($createdCount == 0) {
                $msg .= " Không có tài khoản nào được tạo vì tất cả giảng viên đủ điều kiện đã có tài khoản hoặc thiếu email.";
            }

            return response()->json([
                'success' => true,
                'created' => $createdCount,
                'message' => $msg,
                'debug'   => [
                    'total_candidates'      => $lecturesWithoutAccount->count(),
                    'skipped_no_email'      => $skippedNoEmail,
                    'skipped_existing_email'=> $skippedExistingEmail,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error("❌ Lỗi createAccounts toàn cục: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi auto tạo tài khoản.'
            ], 500);
        }
    }

    // ✅ HÀM MỚI: tạo tài khoản theo danh sách chọn trong modal
    public function createAccountsManual(Request $request)
    {
        $ids = $request->input('lecturer_ids', []);

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Không có giảng viên nào được chọn.'
            ]);
        }

        $lectures = Lecture::whereIn('id', $ids)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereDoesntHave('user') // chỉ lấy giảng viên chưa có tài khoản
            ->get();

        if ($lectures->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tất cả giảng viên được chọn đã có tài khoản hoặc không có email hợp lệ.'
            ]);
        }

        $createdCount = 0;
        $skippedExistingEmail = 0;

        foreach ($lectures as $lecture) {
            try {
                if (User::where('email', $lecture->email)->exists()) {
                    $skippedExistingEmail++;
                    continue;
                }

                User::create([
                    'name'          => $lecture->full_name,
                    'email'         => $lecture->email,
                    'password_hash' => Hash::make('12345678'), // mật khẩu mặc định
                    'role'          => 'giangvien',
                    'lecture_id'    => $lecture->id,
                    'university_id' => $lecture->university_id,
                    'user_type'     => 'lecturer',
                ]);

                $createdCount++;
            } catch (\Exception $e) {
                Log::error("❌ Lỗi tạo tài khoản (manual) cho lecture ID {$lecture->id}: " . $e->getMessage());
            }
        }

        $msg = "Đã tạo $createdCount tài khoản (mật khẩu: 12345678).";
        if ($createdCount == 0) {
            $msg .= " Không có tài khoản nào được tạo vì tất cả giảng viên được chọn đã có tài khoản hoặc email trùng.";
        }

        return response()->json([
            'success' => true,
            'created' => $createdCount,
            'message' => $msg,
            'debug'   => [
                'total_selected'       => count($ids),
                'eligible_lecturers'   => $lectures->count(),
                'skipped_existing_email'=> $skippedExistingEmail,
            ]
        ]);
    }

    public function index(Request $request)
{
    $user = Auth::user();

    $facultyId = $request->get('faculty_id'); // ✅ nhận từ dropdown

    // ✅ Query giảng viên theo trường + (nếu có) theo khoa
    $lecturesQuery = Lecture::with(['department.faculty', 'status'])
        ->where('university_id', $user->university_id);

    if (!empty($facultyId)) {
        $lecturesQuery->whereHas('department', function ($q) use ($facultyId) {
            $q->where('faculty_id', $facultyId);
        });
    }

    $lectures = $lecturesQuery
        ->orderBy('created_at', 'asc')
        ->paginate(10)
        ->appends($request->query()); // ✅ giữ query khi chuyển trang

    // ✅ danh sách khoa của trường
    $faculties = Faculty::where('university_id', $user->university_id)
        ->orderBy('faculty_name')
        ->get();

    // Lấy danh sách bộ môn thuộc trường
    $departments = Department::whereHas('faculty', function ($query) use ($user) {
        $query->where('university_id', $user->university_id);
    })->get();

    // ✅ danh sách giảng viên chưa có tài khoản (modal)
    $lecturersCanCreateAccount = Lecture::where('university_id', $user->university_id)
        ->whereNotNull('email')
        ->where('email', '!=', '')
        ->whereDoesntHave('user')
        ->orderBy('full_name')
        ->get();

    return view('admin.giangvien.index', compact(
        'lectures',
        'departments',
        'lecturersCanCreateAccount',
        'faculties',
        'facultyId'
    ));
}

    /**
     * Thêm hoặc sửa giảng viên (form tay).
     */
    public function store(Request $request)
    {
        $request->validate([
            'lecturer_code' => 'required|string|max:50',
            'full_name'     => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'phone'         => 'required|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'status_id'     => 'required|in:8,9,10',
        ]);

        if (empty($request->id)) {
            // Thêm mới
            Lecture::create([
                'lecturer_code' => $request->lecturer_code,
                'full_name'     => $request->full_name,
                'email'         => $request->email,
                'phone'         => $request->phone,
                'degree'        => $request->degree,
                'major'         => $request->major,
                'department_id' => $request->department_id,
                'university_id' => auth()->user()->university_id,
                'status_id'     => $request->status_id,
            ]);
            $message = 'Thêm giảng viên thành công!';
        } else {
            // Cập nhật
            $lecture = Lecture::findOrFail($request->id);
            $lecture->update([
                'lecturer_code' => $request->lecturer_code,
                'full_name'     => $request->full_name,
                'email'         => $request->email,
                'phone'         => $request->phone,
                'degree'        => $request->degree,
                'major'         => $request->major,
                'department_id' => $request->department_id,
                'status_id'     => $request->status_id,
            ]);
            $message = 'Cập nhật giảng viên thành công!';
        }

        // Trả về redirect thay vì JSON
        return redirect()->route('admin.giangvien.index')->with('success', $message);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'lecturer_code' => 'required|string|max:50',
            'full_name'     => 'required|string|max:255',
            'email'         => 'required|email|max:255',
            'phone'         => 'required|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'status_id'     => 'required|in:8,9,10',
        ]);

        $lecture = Lecture::findOrFail($id);

        $lecture->update([
            'lecturer_code' => $request->lecturer_code,
            'full_name'     => $request->full_name,
            'email'         => $request->email,
            'phone'         => $request->phone,
            'degree'        => $request->degree,
            'major'         => $request->major,
            'department_id' => $request->department_id,
            'status_id'     => $request->status_id,
        ]);

        return redirect()
            ->route('admin.giangvien.index')
            ->with('success', 'Cập nhật giảng viên thành công!');
    }

    public function destroy($id)
    {
        Log::info("📌 Bắt đầu xóa giảng viên ID: " . $id);

        try {
            $lecture = Lecture::findOrFail($id);
            $lecture->delete();

            Log::info("✅ Xóa thành công giảng viên ID: " . $id);

            return redirect()
                ->route('admin.giangvien.index')
                ->with('success', 'Xóa giảng viên thành công');
        } catch (\Exception $e) {
            Log::error("❌ Lỗi khi xóa giảng viên ID: $id. Chi tiết: " . $e->getMessage());
            return back()->with('error', 'Có lỗi xảy ra khi xóa giảng viên.');
        }
    }

    public function destroyMultiple(Request $request)
    {
        $ids = $request->input('ids', []);

        Log::info("📌 Bắt đầu xóa giảng viên ID(s):", $ids);

        if (empty($ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Không có ID nào được chọn!'
            ], 400);
        }

        try {
            $lectures = Lecture::with(['roles', 'teachingDuties', 'examProctorings', 'workloads', 'meetings'])
                ->whereIn('id', $ids)
                ->get();

            if ($lectures->isEmpty()) {
                Log::warning("⚠️ Không tìm thấy giảng viên nào với ID(s): " . implode(',', $ids));
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy giảng viên nào với ID đã chọn!'
                ], 404);
            }

            foreach ($lectures as $lecture) {
                $lecture->roles()->detach();
                $lecture->teachingDuties()->delete();
                $lecture->examProctorings()->delete();
                $lecture->workloads()->delete();
                $lecture->meetings()->detach();
                $lecture->delete();
            }

            Log::info("✅ Đã xóa giảng viên ID(s):", $ids);

            return response()->json([
                'success' => true,
                'message' => 'Đã xóa giảng viên thành công'
            ]);
        } catch (\Exception $e) {
            Log::error('❌ Lỗi destroyMultiple: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'ids'   => $ids
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Có lỗi khi xóa: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateCode()
    {
        $allCodes = Lecture::pluck('lecturer_code')->toArray();

        $num = 1;
        do {
            $code = 'LEC' . str_pad($num, 2, '0', STR_PAD_LEFT);
            $num++;
        } while(in_array($code, $allCodes));

        return response()->json([
            'success' => true,
            'code' => $code
        ]);
    }

    public function import(Request $request)
    {
        Log::info("📥 Bắt đầu import giảng viên...");

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);
        Log::info("✅ File hợp lệ: " . $request->file('file')->getClientOriginalName());

        $user = auth()->user();
        Log::info("👤 User import", [
            'id' => $user->id,
            'faculty_id' => $user->faculty_id,
            'university_id' => $user->university_id
        ]);

        if (!$user->university_id) {
            Log::warning("⚠️ User chưa được gán university_id");
            return back()->withErrors([
                'error' => 'User chưa có university_id. Vui lòng cập nhật thông tin user.'
            ]);
        }

        $import = new GiangVienImport($user->faculty_id, $user->university_id);

        try {
            Excel::import($import, $request->file('file'));
            Log::info("✅ Import Excel hoàn tất (không ném exception)");
        } catch (\Throwable $e) {
            Log::error("❌ Lỗi khi import: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors(['error' => 'Có lỗi khi import: ' . $e->getMessage()]);
        }

        $errors = $import->getErrors();
        if (!is_array($errors)) $errors = [];

        Log::info("📊 Kết quả import", ['total_errors' => count($errors)]);
        return back()->with([
            'success' => 'Thêm danh sách giảng viên hoàn tất!',
            'errors'  => $errors
        ]);
    }

    public function export()
    {
        $user = auth()->user();
        return Excel::download(new GiangVienExport($user->university_id), 'dsgiangvien.xlsx');
    }
}
