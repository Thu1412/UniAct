<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory;

    protected $table = 'meetings';

    // Cho phép insert tất cả cột (tránh lỗi rớt academic_year_id, semester_id)
    protected $guarded = [];

    protected $casts = [
        'meeting_date' => 'datetime',
    ];

    // ===================== Relationships =====================

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function status()
    {
        return $this->belongsTo(StatusCode::class, 'status_id');
    }
}
