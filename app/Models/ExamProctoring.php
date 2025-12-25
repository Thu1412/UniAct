<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Models
use App\Models\User;
use App\Models\Exam;
use App\Models\Room;
use App\Models\StatusCode;
use App\Models\AcademicYear;
use App\Models\Lecture;
use App\Models\ExamLecture;

class ExamProctoring extends Model
{
    use HasFactory;

    protected $table = 'exam_proctorings';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'exam_id',
        'lecture_id',               // (nếu anh vẫn dùng như "người tạo/đại diện" thì giữ)
        'secretary_user_id',        // ✅ thêm để lưu được

        'assignment_type',
        'status_id',

        'start_time',
        'end_time',
        'exam_start',
        'exam_end',

        'room_id',

        'required_proctors',
        'required_assistants',
        'expected_students',

        'assigned_proctors',
        'assigned_assistants',

        'academic_year_id',         // (anh có relation academicYear thì nên cho fillable luôn nếu có cột)
    ];

    protected $casts = [
        'start_time'  => 'datetime',
        'end_time'    => 'datetime',
        'exam_start'  => 'datetime',
        'exam_end'    => 'datetime',
    ];

    // ===================== RELATIONSHIPS =====================

    public function secretaryUser()
    {
        return $this->belongsTo(User::class, 'secretary_user_id');
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function status()
    {
        return $this->belongsTo(StatusCode::class, 'status_id', 'id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function examLectures()
    {
        return $this->hasMany(ExamLecture::class, 'exam_proctoring_id', 'id');
    }

    /**
     * Danh sách giảng viên được phân công (pivot: exam_lectures)
     * Có trạng thái điểm danh + note + time
     */
    public function lectures()
    {
        return $this->belongsToMany(Lecture::class, 'exam_lectures', 'exam_proctoring_id', 'lecture_id')
            ->withPivot(['assignment_type', 'attendance_status', 'attendance_note', 'attendance_time'])
            ->withTimestamps();
    }

    // ===================== BUSINESS LOGIC =====================

    /**
     * ✅ Check giảng viên có bị trùng lịch coi thi không (check theo pivot exam_lectures)
     * Overlap condition: existing.start < newEnd AND existing.end > newStart
     */
    public static function checkConflict(int $lectureId, $start, $end, ?int $ignoreExamProctoringId = null): bool
    {
        return ExamLecture::query()
            ->where('lecture_id', $lectureId)
            ->whereHas('examProctoring', function ($q) use ($start, $end, $ignoreExamProctoringId) {
                $q->when($ignoreExamProctoringId, fn($qq) => $qq->where('id', '!=', $ignoreExamProctoringId))
                  ->whereHas('exam', function ($qe) use ($start, $end) {
                      $qe->where('exam_start', '<', $end)
                         ->where('exam_end',   '>', $start);
                  });
            })
            ->exists();
    }

    /**
     * Auto assign giảng viên trong cùng bộ môn, đang hoạt động, không trùng lịch
     * (Anh có thể thay logic "needed" tuỳ assignment_type)
     */
    public function autoAssignLecturers(): int
    {
        $exam = $this->exam;
        if (!$exam || !$exam->course) {
            return 0;
        }

        // Ví dụ: giangvien=1, trogiang=2 (anh chỉnh theo nghiệp vụ)
        $needed = ($this->assignment_type === 'giangvien') ? 1 : 2;

        $start = $exam->exam_start;
        $end   = $exam->exam_end;

        // Lấy giảng viên cùng bộ môn và đang hoạt động
        $availableLectures = Lecture::query()
            ->where('department_id', $exam->course->department_id)
            ->where('status_id', 1)
            ->get()
            ->filter(function (Lecture $lecture) use ($start, $end) {
                // ✅ check conflict bằng hàm chuẩn (pivot)
                return !self::checkConflict($lecture->id, $start, $end);
            });

        $assigned = $availableLectures->take($needed);

        foreach ($assigned as $lecture) {
            // tránh attach trùng
            $this->lectures()->syncWithoutDetaching([
                $lecture->id => ['assignment_type' => $this->assignment_type],
            ]);
        }

        return $assigned->count();
    }
}
