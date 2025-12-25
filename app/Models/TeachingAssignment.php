<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    protected $fillable = [
        'lecture_id',
        'course_semester_id',
        'academic_year_id',
        'semester_id',
        'theory_groups',
        'practice_groups',
        'total_periods',
        'dean_status',
        'dean_note',
        'note',
    ];

    public function lecture()
    {
        return $this->belongsTo(Lecture::class);
    }

    public function courseSemester()
    {
        return $this->belongsTo(CourseSemester::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function teachingDuty()
    {
        return $this->hasOne(TeachingDuty::class);
    }
}
