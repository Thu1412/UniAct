<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cookie;
class LoginController extends Controller
{
    // Hiển thị form login
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
{
    $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    // ✅ checkbox remember
    $remember = $request->boolean('remember');
    if ($remember) {
    Cookie::queue('remember_email', $request->email, 60 * 24 * 30); // 30 ngày
    } else {
        Cookie::queue(Cookie::forget('remember_email'));
    }
    // Lấy user đang active
    $user = User::where('email', $request->email)
        ->where('status_id', 1)
        ->first();

    // Check user + mật khẩu (đang dùng cột password_hash)
    if (!$user || !Hash::check($request->password, $user->password_hash)) {
        return back()
            ->withErrors(['email' => 'Email hoặc mật khẩu không đúng'])
            ->withInput($request->only('email', 'remember'));
    }

    // Kiểm tra trạng thái trường nếu user thuộc trường
    if ($user->university && in_array($user->university->status_id, [3], true)) {
        return back()
            ->withErrors(['email' => 'Tài khoản trường này đang ngừng hoạt động.'])
            ->withInput($request->only('email', 'remember'));
    }

    // ✅ Login + Remember Me
    Auth::login($user, $remember);

    // (khuyến nghị) chống session fixation
    $request->session()->regenerate();

    // Redirect theo user_type
    return match ($user->user_type) {
        'superadmin' => redirect()->route('superadmin.dashboard'),
        'admin'      => redirect()->route('admin.dashboard'),
        'truongkhoa' => redirect()->route('truongkhoa.dashboard'),
        'truongbomon'=> redirect()->route('truongbomon.dashboard'),
        'giangvien'  => redirect()->route('giangvien.dashboard'),
        default      => tap(Auth::logout(), function () use ($request) {
                            $request->session()->invalidate();
                            $request->session()->regenerateToken();
                        }) && redirect()->route('login')
                            ->withErrors(['email' => 'Loại tài khoản không hợp lệ']),
    };
}

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
