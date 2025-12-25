<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $fillable = [
        'course_id',
        'academic_year_id',
        'semester_id',
        'exam_code',
        'exam_name',
        'exam_type',
        'exam_batch',
        'exam_form',
        'notes',
        'exam_start',
        'exam_end',
        'room_id',
        'expected_students',
        'required_proctors',
        'status_id',
    ];

    protected $casts = [
        'exam_start' => 'datetime',
        'exam_end'   => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Phòng thi
     */
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Học kỳ
     */
    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    /**
     * Năm học
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function status()
    {
        return $this->belongsTo(StatusCode::class, 'status_id');
    }
}
