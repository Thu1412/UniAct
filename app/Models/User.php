<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'university_id',
        'status_id',
        'user_type',
        'role',
        'lecture_id', // thêm lecture_id nếu chưa có
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
    'email_verified_at' => 'datetime',
    'last_login_at'     => 'datetime',
    'last_activity_at'  => 'datetime',
];


    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function hasRole(string $roleName): bool
    {
        return $this->role === $roleName;
    }

    public function university()
    {
        return $this->belongsTo(University::class, 'university_id', 'id');
    }

    public function lecture()
    {
        return $this->belongsTo(Lecture::class, 'lecture_id', 'id');
    }
    public function getUniversityCode(): string
{
    if (!$this->email) {
        return 'N/A';
    }

    // Lấy phần giữa '@' và '.edu' hoặc '.'
    $domainPart = explode('@', $this->email)[1] ?? '';
    
    // Lấy phần đầu của domain (trước dấu '.')
    $code = explode('.', $domainPart)[0] ?? '';

    return strtoupper($code); // in hoa
}
    public function roles()
    {
        if ($this->lecture_id) {
            return $this->lecture->roles();
        }

        if ($this->user_type) {
            return collect([(object)['role_name' => $this->user_type]]);
        }

        return collect();
    }

    /**
     * Lấy tên khoa của user hiện tại
     */
    /**
 * Lấy tên khoa của user hiện tại
 */
public function getFacultyName()
{
    if (!$this->lecture) {
        return null;
    }

    $lecture = $this->lecture;

    // Nếu lecture có department, lấy khoa từ đó
    if ($lecture->department?->faculty) {
        return $lecture->department->faculty->faculty_name;
    }

    // Nếu lecture không có department, nhưng có roles (ví dụ trưởng khoa), lấy khoa từ pivot nếu có
    $facultyRole = $lecture->roles()
        ->where('role_name', 'truongkhoa')
        ->first();

    if ($facultyRole?->pivot?->faculty_id) {
        // Lấy tên khoa từ pivot faculty_id
        return \App\Models\Faculty::find($facultyRole->pivot->faculty_id)?->faculty_name;
    }

    // Không có khoa
    return null;
}

}
