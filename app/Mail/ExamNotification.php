<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ExamNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $subjectLine;
    public $bodyLines;
    public $exam;
    public $type; // 'assign' | 'swap' | 'cancel'
    public $examStart;
    public $examEnd;
    public $extra;

    public function __construct($subjectLine, $bodyLines, $exam, $type = 'assign', $examStart = null, $examEnd = null, array $extra = [])
    {
        $this->subjectLine = $subjectLine;
        $this->bodyLines   = $bodyLines;
        $this->exam        = $exam;
        $this->type        = $type;
        $this->examStart   = $examStart;
        $this->examEnd     = $examEnd;
        $this->extra       = $extra;
    }

    public function build()
    {
        $mail = $this->subject($this->subjectLine)
                     ->view('emails.exam_notification');

        // ❗️Chỉ set from mặc định nếu Controller chưa set from
        if (empty($this->from)) {
            $from = config('mail.from');
            if (!empty($from['address'])) {
                $mail->from($from['address'], $from['name'] ?? null);
            }
        }

        // (tuỳ chọn) set reply-to mặc định nếu chưa có
        if (empty($this->replyTo)) {
            $from = config('mail.from');
            if (!empty($from['address'])) {
                $mail->replyTo($from['address'], $from['name'] ?? null);
            }
        }

        return $mail;
    }
}
