<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    // Hiển thị hồ sơ
    public function show()
    {
        $user = Auth::user();
        return view('profile.show', compact('user'));
    }

    // Cập nhật hồ sơ
    public function update(Request $request)
{
    $user = Auth::user();

    $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|max:255|unique:users,email,' . $user->id,
        'avatar' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048',
    ];

    // Nếu lần đầu hoặc người dùng nhập password, bắt buộc xác nhận
    if ($user->is_first_login || $request->filled('password')) {
        $rules['password'] = 'required|string|min:8|confirmed';
    }

    $request->validate($rules);

    // cập nhật thông tin cơ bản
    $user->name = $request->name;
    $user->email = $request->email;

    // cập nhật mật khẩu nếu có nhập
    if ($request->filled('password')) {
    $user->password_hash = Hash::make($request->password);

    // Nếu là lần đầu login thì đánh dấu đã đổi mật khẩu
    if ($user->is_first_login) {
        $user->is_first_login = 0;
    }
}

    // cập nhật avatar nếu có upload
    if ($request->hasFile('avatar')) {
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }
        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = $path;
    }

    $user->save();

    return redirect()->route('profile.show')->with('success', 'Cập nhật hồ sơ thành công!');
}

}
