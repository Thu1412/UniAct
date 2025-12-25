<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamProctoring;
use App\Mail\ExamNotification;
use Illuminate\Support\Facades\Mail;

class DebugMailController extends Controller
{
    public function previewProctoring($id)
    {
        $p = ExamProctoring::with('exam.course','lecture','exam.room')->findOrFail($id);
        $subject = "Preview phân công";
        $body = ["Preview mail phân công cho " . ($p->lecture->full_name ?? '')];
        return new ExamNotification($subject, $body, $p->exam, 'assign');
    }
}
