<?php

namespace App\Http\Controllers\GiangVien;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\TeachingDuty;
use App\Models\ExamProctoring;
use App\Models\ExamLecture;
use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Support\Facades\Auth;

class ThongTinGiangDayCoiThi extends Controller
{
    /**
     * 🔹 LỊCH GIẢNG DẠY
     */
    public function lichgiangday(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->lecture_id) {
            abort(403, "Không tìm thấy thông tin giảng viên");
        }

        $lectureId = $user->lecture_id;

        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderBy('start_year', 'desc')
            ->get();

        $semesters = Semester::orderBy('order_number')->get();

        $selectedYearId = $request->academic_year_id ?? null;
        $selectedSemesterId = $request->semester_id ?? null;

        $query = TeachingDuty::with(['course', 'room'])
            ->where('lecture_id', $lectureId)
            ->orderBy('duty_date', 'desc');

        if ($selectedYearId) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }

        $teachingDuties = $query->paginate(10);

        return view('giangvien.thongtingiangdaycoithi.lichgiangday', compact(
            'teachingDuties',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId'
        ));
    }
public function lichcoithi(Request $request)
{
    $user = Auth::user();
    if (!$user || !$user->lecture_id) {
        abort(403, "Không tìm thấy thông tin giảng viên");
    }

    $lectureId = $user->lecture_id;

    $examProctorings = ExamProctoring::query()
        ->with(['room', 'exam'])
        // ✅ chỉ lấy các ca thi mà GV này có trong exam_lectures
        ->whereExists(function ($q) use ($lectureId) {
            $q->selectRaw(1)
              ->from('exam_lectures as el')
              ->whereColumn('el.exam_proctoring_id', 'exam_proctorings.id')
              ->where('el.lecture_id', $lectureId);
        })
        // ✅ lấy thêm thông tin điểm danh của CHÍNH GV (subquery)
        ->addSelect([
            'my_assignment_type' => ExamLecture::select('assignment_type')
                ->whereColumn('exam_proctoring_id', 'exam_proctorings.id')
                ->where('lecture_id', $lectureId)
                ->limit(1),

            'my_attendance_status' => ExamLecture::select('attendance_status')
                ->whereColumn('exam_proctoring_id', 'exam_proctorings.id')
                ->where('lecture_id', $lectureId)
                ->limit(1),

            'my_attendance_note' => ExamLecture::select('attendance_note')
                ->whereColumn('exam_proctoring_id', 'exam_proctorings.id')
                ->where('lecture_id', $lectureId)
                ->limit(1),

            'my_attendance_time' => ExamLecture::select('attendance_time')
                ->whereColumn('exam_proctoring_id', 'exam_proctorings.id')
                ->where('lecture_id', $lectureId)
                ->limit(1),
        ])
        ->orderBy('exam_start', 'desc')
        ->paginate(10);

    return view('giangvien.thongtingiangdaycoithi.lichcoithi', compact('examProctorings'));
}



    public function getMyAttendance($examProctoringId)
{
    $user = Auth::user();
    if (!$user || !$user->lecture_id) abort(403);

    $row = ExamLecture::where('exam_proctoring_id', $examProctoringId)
        ->where('lecture_id', $user->lecture_id) // ✅ khóa theo GV đang login
        ->firstOrFail();

    return response()->json([
        'success' => true,
        'data' => [
            'attendance_status' => $row->attendance_status,
            'attendance_note'   => $row->attendance_note,
            'attendance_time'   => $row->attendance_time,
            'assignment_type'   => $row->assignment_type,
        ],
    ]);
}


    public function submitMyAttendance($examProctoringId, Request $request)
{
    $user = Auth::user();
    if (!$user || !$user->lecture_id) abort(403);

    $validated = $request->validate([
        'attendance_status' => 'required|in:pending,in_progress,completed,absent',
        'attendance_note'   => 'nullable|string|max:1000',
    ]);

    $row = ExamLecture::where('exam_proctoring_id', $examProctoringId)
        ->where('lecture_id', $user->lecture_id) // ✅ khóa theo GV đang login
        ->firstOrFail();

    $row->attendance_status = $validated['attendance_status'];
    $row->attendance_note   = $validated['attendance_note'] ?? null;
    $row->attendance_time   = now();
    $row->save();

    return response()->json([
        'success' => true,
        'message' => 'Đã cập nhật điểm danh.',
        'data' => [
            'attendance_status' => $row->attendance_status,
            'attendance_note'   => $row->attendance_note,
            'attendance_time'   => $row->attendance_time,
        ],
    ]);
}

}
