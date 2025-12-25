<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    // Override hàm này để sử dụng view tùy chỉnh của bạn
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password'); // ← file bạn tạo bên ngoài
    }
}
