<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Course;
use App\Models\Room;
use App\Models\Exam;
use App\Models\StatusCode;

class DeXuatThiController extends Controller
{
    /**
     * Màn hình danh sách/đề xuất lịch thi
     * Route: truongbomon.dexuathi.dexuatlichthi
     */
    public function dexuatlichthi()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;
        $universityId = $user->university_id;

        // Năm học & học kỳ hiện tại (lấy cái mới nhất giống các chỗ khác)
        $currentYear     = AcademicYear::where('university_id', $universityId)
                                ->orderBy('id', 'desc')->first();
        $currentSemester = Semester::when($currentYear, function ($q) use ($currentYear) {
                                $q->where('academic_year_id', $currentYear->id);
                            })
                            ->orderBy('order_number', 'desc')
                            ->first();

        // Lấy status_id tương ứng 'pending' (nếu có)
        $pendingId  = StatusCode::where('name', 'pending')->value('id');

        // Danh sách kỳ thi đã đề xuất của bộ môn, năm học, học kỳ
        $exams = Exam::with(['course', 'room', 'status'])
            ->whereHas('course', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            })
            ->when($currentYear, function ($q) use ($currentYear) {
                $q->where('academic_year_id', $currentYear->id);
            })
            ->when($currentSemester, function ($q) use ($currentSemester) {
                $q->where('semester_id', $currentSemester->id);
            })
            ->orderBy('exam_start', 'asc')
            ->get();

        // Danh sách học phần thuộc bộ môn (cho combobox)
        $courses = Course::where('department_id', $departmentId)
            ->orderBy('course_code')
            ->get();

        // Danh sách phòng thi thuộc trường, category = 'thi'
        $rooms = Room::where('university_id', $universityId)
            ->where('category', 'thi')
            ->orderBy('name')
            ->get();

        return view('truongbomon.dexuathi.dexuatlichthi', compact(
            'currentYear',
            'currentSemester',
            'exams',
            'courses',
            'rooms'
        ));
    }

    /**
     * Lưu đề xuất kỳ thi mới
     * Route: truongbomon.dexuathi.store (POST)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;

        $request->validate([
            'course_id'          => 'required|exists:courses,id',
            'exam_name'          => 'required|string|max:250',
            'exam_type'          => 'required|string|max:50',
            'exam_form'          => 'required|string|max:100',
            'exam_batch'         => 'nullable|string|max:50',
            'exam_start'         => 'required|date',
            'exam_end'           => 'required|date|after:exam_start',
            'room_id'            => 'nullable|exists:rooms,id',
            'expected_students'  => 'required|integer|min:1',
            'notes'              => 'nullable|string',
            'academic_year_id'   => 'nullable|exists:academic_years,id',
            'semester_id'        => 'nullable|exists:semesters,id',
        ]);

        // Đảm bảo học phần thuộc đúng bộ môn
        $course = Course::where('id', $request->course_id)
            ->where('department_id', $departmentId)
            ->first();

        if (!$course) {
            return back()->with('error', 'Học phần không thuộc bộ môn của bạn.')
                         ->withInput();
        }

        // Lấy status pending nếu có
        $pendingId = StatusCode::where('name', 'pending')->value('id');

        // Generate exam_code đơn giản (EP-2025-0001, ...)
        $examCode = 'EX-' . now()->format('Ymd-His') . '-' . rand(100, 999);

        Exam::create([
            'exam_code'         => $examCode,
            'course_id'         => $course->id,
            'academic_year_id'  => $request->academic_year_id,
            'semester_id'       => $request->semester_id,
            'exam_name'         => $request->exam_name,
            'exam_type'         => $request->exam_type,
            'exam_batch'        => $request->exam_batch,
            'exam_form'         => $request->exam_form,
            'exam_start'        => $request->exam_start,
            'exam_end'          => $request->exam_end,
            'room_id'           => $request->room_id,
            'expected_students' => $request->expected_students,
            'notes'             => $request->notes,
            'required_proctors' => null,
            'status_id'         => $pendingId,
        ]);

        return back()->with('success', 'Đã đề xuất kỳ thi thành công, chờ duyệt!');
    }

    /**
     * Xóa đề xuất thi (chỉ khi chưa duyệt)
     * Route: truongbomon.dexuathi.destroy (DELETE)
     */
    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $lecture = $user->lecture;
        if (!$lecture) {
            abort(403, 'Không tìm thấy thông tin giảng viên (Trưởng bộ môn)');
        }

        $departmentId = $lecture->department_id;

        $exam = Exam::with('course', 'status')->findOrFail($id);

        // Đảm bảo kỳ thi thuộc môn của bộ môn mình
        if (!$exam->course || $exam->course->department_id != $departmentId) {
            return back()->with('error', 'Bạn không có quyền xóa kỳ thi này.');
        }

        // Nếu đã duyệt thì không cho xóa
        $statusName = optional($exam->status)->name;
        if ($statusName === 'approved') {
            return back()->with('error', 'Kỳ thi đã duyệt, không thể xóa.');
        }

        $exam->delete();

        return back()->with('success', 'Đã xóa đề xuất kỳ thi.');
    }
}
