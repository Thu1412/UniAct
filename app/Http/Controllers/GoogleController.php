<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

class GoogleController extends Controller
{
    // Điều hướng người dùng đến Google
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    // Xử lý callback từ Google
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Tìm user theo email
            $user = User::where('email', $googleUser->getEmail())->first();

            // Nếu chưa có user thì tạo mới
            if (!$user) {
                $user = User::create([
                    'name'     => $googleUser->getName(),
                    'email'    => $googleUser->getEmail(),
                    'password' => bcrypt('default_password'), // bạn có thể random nếu muốn
                    'avatar'   => $googleUser->getAvatar(),
                    'role_id'  => 2 // hoặc role mặc định bạn muốn
                ]);
            }

            Auth::login($user);

            // Chuyển hướng sau khi đăng nhập
            return redirect()->intended('/admin/dashboard');

        } catch (\Exception $e) {
            return redirect('/login')->with('status', 'Lỗi đăng nhập bằng Google!');
        }
    }
}
