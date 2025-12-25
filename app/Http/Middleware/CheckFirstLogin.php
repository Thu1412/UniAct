<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckFirstLogin
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->is_first_login) {
            // Chỉ cho phép vào trang đổi mật khẩu
            if (!$request->routeIs('profile.show') && !$request->routeIs('profile.update')) {
                return redirect()->route('profile.show')
                    ->with('warning', 'Bạn cần đổi mật khẩu trước khi sử dụng hệ thống.');
            }
        }

        return $next($request);
    }
}
