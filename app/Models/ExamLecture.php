<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamLecture extends Model
{
    protected $fillable = ['exam_proctoring_id','lecture_id','assignment_type'];

    public function proctoring() {
        return $this->belongsTo(ExamProctoring::class);
    }

    public function lecture() {
        return $this->belongsTo(Lecture::class);
    }
}
