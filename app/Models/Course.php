<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $table = 'courses';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = true;

    protected $fillable = [
        'course_code',
        'course_name',
        'course_group_id',
        'course_group',
        'credit',
        'theory_credits',      // 🔹 mới
        'practice_credits',    // 🔹 mới
        'education_program_id',
        'department_id',
        'semester_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'credit'           => 'integer',
        'theory_credits'   => 'integer',
        'practice_credits' => 'integer',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function faculty()
    {
        return $this->hasOneThrough(
            Faculty::class,
            Department::class,
            'id',
            'id',
            'department_id',
            'faculty_id'
        );
    }

    public function syllabuses()
    {
        return $this->hasMany(Attachment::class, 'entity_id')
                    ->whereHas('moduleType', function($q){
                        $q->where('name', 'course_syllabus');
                    });
    }

    public function educationProgram()
    {
        return $this->belongsTo(EducationProgram::class, 'education_program_id');
    }

    public function teachingDuties()
    {
        return $this->hasMany(TeachingDuty::class);
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'course_id');
    }

    public function courseSemesters()
    {
        return $this->hasMany(CourseSemester::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function teachingAssignments()
{
    return $this->hasMany(TeachingAssignment::class, 'course_id', 'id'); 
    // nếu anh gắn qua course_semester thì chỉnh lại cho đúng khóa ngoại
}

}
