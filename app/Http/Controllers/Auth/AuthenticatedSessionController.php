<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Providers\RouteServiceProvider;

class AuthenticatedSessionController extends Controller
{
    /**
     * Hiển thị form đăng nhập.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Xử lý khi người dùng đăng nhập.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Nếu bạn có cột user_type_id trong users
        switch ($user->user_type_id) {
            case 'UT1': // Admin
                return redirect()->route('admin.dashboard');
            case 'UT2': // Lecturer
                return redirect()->route('teacher.dashboard');
            case 'UT3': // Student
                return redirect()->route('student.dashboard');
            default:
                return redirect(RouteServiceProvider::HOME);
        }
    }

    /**
     * Đăng xuất người dùng.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
