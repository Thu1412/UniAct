<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LectureRole extends Model
{
    protected $table = 'lecture_roles';

    // Nếu muốn dùng mass assignment
    protected $fillable = [
        'lecture_id', 'role_id', 'faculty_id', 'department_id', 'status_id', 'start_date', 'end_date'
    ];

    // Quan hệ với Role
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    // Quan hệ với Lecture nếu cần
    public function lecture()
    {
        return $this->belongsTo(Lecture::class, 'lecture_id');
    }

    // Quan hệ với Faculty nếu cần
    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    // Quan hệ với Department nếu cần
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
    // Quan hệ với Status nếu cần
    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');    
    }
}
