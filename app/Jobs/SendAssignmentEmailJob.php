<?php

namespace App\Jobs;

use App\Models\ExamProctoring;
use App\Models\Lecture;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAssignmentEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $examProctoring;
    protected $lecture;

    public function __construct(ExamProctoring $examProctoring, Lecture $lecture)
    {
        $this->examProctoring = $examProctoring;
        $this->lecture = $lecture;
    }

    public function handle()
    {
        try {
            // Giả sử bạn có method trong Controller hoặc Service gửi email
            \App\Http\Controllers\YourController::sendAssignmentEmail($this->examProctoring, $this->lecture);
        } catch (\Exception $e) {
            Log::error('Lỗi gửi email trong Queue cho giảng viên ' 
                . $this->lecture->id . ': ' . $e->getMessage());
        }
    }
}
