<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeachingDuty extends Model
{
    protected $fillable = [
        'teaching_assignment_id',

        'duty_type',
        'hours',
        'class_group',
        'venue',
        'duty_date',
        'notes',

        'start_time',
        'end_time',

        // CHỈ NÊN GIỮ 1 TRONG 2:
        // Nếu dùng bảng statuses -> giữ status_id, bỏ status
        'status_id',

        'lecture_id',
        'course_id',
        'academic_year_id',
        'semester_id',
        'room_id',
    ];

    protected $casts = [
        'duty_date'  => 'date',
        'start_time' => 'datetime:H:i',
        'end_time'   => 'datetime:H:i',
        'hours'      => 'float',
    ];

    public function lecture(): BelongsTo
    {
        return $this->belongsTo(Lecture::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    // đặt tên rõ ràng hơn (không bắt buộc)
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class, 'teaching_assignment_id');
    }

    public function status(): BelongsTo
{
    return $this->belongsTo(StatusCode::class, 'status_id');
}
}
