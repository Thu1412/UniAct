<?php

namespace App\Observers;

use App\Models\Exam;
use App\Models\ExamProctoring;

class ExamProctoringObserver
{
    public function creating(ExamProctoring $proctoring)
    {
        $this->fillExamData($proctoring);
    }

    public function updating(ExamProctoring $proctoring)
    {
        $this->fillExamData($proctoring);
    }

    protected function fillExamData(ExamProctoring $proctoring)
    {
        if (!$proctoring->exam_id) {
            return;
        }

        $exam = Exam::find($proctoring->exam_id);
        if (!$exam) {
            return;
        }

        // Tự động gán thông tin từ Exam sang ExamProctoring
        $proctoring->exam_start = $exam->exam_start;
        $proctoring->exam_end = $exam->exam_end;
        $proctoring->expected_students = $exam->expected_students ?? 0;
        $proctoring->room_id = $proctoring->room_id ?? $exam->room_id;

        // Nếu trong table exam có các trường như exam_name, exam_type, exam_form, bạn ghi tiếp:
        $proctoring->exam_name = $exam->exam_name ?? null;
        $proctoring->exam_type = $exam->exam_type ?? null;
        $proctoring->exam_form = $exam->exam_form ?? null;
    }
}
