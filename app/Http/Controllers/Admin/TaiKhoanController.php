<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\Models\User;

class TaiKhoanController extends Controller
{
    public function index()
    {
        $current = Auth::user();
        if (!$current) {
            return redirect()->route('login');
        }

        // Trưởng khoa
        $truongkhoaUsers = User::where('university_id', $current->university_id)
            ->where('role', 'truongkhoa')
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'truongkhoa_page'); // pageName riêng

        // Trưởng bộ môn
        $truongbomonUsers = User::where('university_id', $current->university_id)
            ->where('role', 'truongbomon')
            ->orderBy('created_at', 'desc')
            ->paginate(10, ['*'], 'truongbomon_page'); // pageName riêng

        // Giảng viên
        $giangvienUsers = User::where('university_id', $current->university_id)
            ->where('role', 'giangvien')
            ->orderBy('created_at', 'desc')
            ->paginate(5, ['*'], 'giangvien_page'); // pageName riêng

        return view('admin.taikhoan.index', compact(
            'truongkhoaUsers',
            'truongbomonUsers',
            'giangvienUsers'
        ));
    }

    public function update(Request $request, $id)
    {
        $current = Auth::user();
        if (!$current) return redirect()->route('login');

        $user = User::where('id', $id)
            ->where('university_id', $current->university_id)
            ->firstOrFail();

        $request->validate([
            'role'      => 'required|in:truongkhoa,truongbomon,giangvien',
            'name'      => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email,' . $user->id,
            'user_type' => 'required|string|max:50',
            'status_id' => 'required|integer|in:0,1',
            'lecture_id'=> 'nullable|integer',
            'password'  => 'nullable|string|min:6',
        ]);

        $user->role       = $request->role;
        $user->lecture_id = $request->lecture_id ?: null;
        $user->name       = $request->name;
        $user->email      = $request->email;
        $user->user_type  = $request->user_type;
        $user->status_id  = (int) $request->status_id;

        if ($request->filled('password')) {
            // nếu cột DB là "password" thì sửa lại dòng này
            $user->password_hash = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('admin.taikhoan.index')
            ->with('success', 'Cập nhật tài khoản thành công!');
    }

    public function destroy($id)
    {
        $current = Auth::user();
        if (!$current) return redirect()->route('login');

        $user = User::where('id', $id)
            ->where('university_id', $current->university_id)
            ->firstOrFail();

        $user->delete();

        return redirect()->route('admin.taikhoan.index')
            ->with('success', 'Đã xóa tài khoản!');
    }
}
