<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseSemester extends Model
{
    protected $table = 'course_semesters'; 
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = true; 
    protected $fillable = [
        'course_id',
        'semester_id',
        'academic_year_id', 
        'extra_info',
        'status_id',      
    ];
    public function statusCode()
    {
        return $this->belongsTo(StatusCode::class, 'status_id');
    }
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
    public function teachingAssignments()
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}
