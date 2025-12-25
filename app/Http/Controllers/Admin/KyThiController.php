<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Exam, Course, Room, Semester, AcademicYear, ExamProctoring, StatusCode};
use Illuminate\Support\Facades\{DB, Log, Auth};
use Carbon\Carbon;

class KyThiController extends Controller
{
    /* ======================================================
       🔹 1. TRANG CHÍNH
    ====================================================== */
    public function index()
    {
        $user = Auth::user();
        $universityId = $user->university_id;

        $courses = Course::whereHas('educationProgram.faculty', fn($q) =>
            $q->where('university_id', $universityId)
        )->get();

        $rooms = Room::where('university_id', $universityId)
            ->where('category', 'thi')
            ->get();

        $examForms = collect(config('exam_forms', []))
            ->where('university_id', $universityId)
            ->pluck('name', 'code')
            ->toArray();

        $examTypes = collect(config('exam_types', []))
            ->where('university_id', $universityId)
            ->pluck('name', 'code')
            ->toArray();

        $academicYears = AcademicYear::where('university_id', $universityId)->get();
        $semesters = Semester::whereIn('academic_year_id', $academicYears->pluck('id'))->get();

        $semestersByYear = $semesters->groupBy('academic_year_id')
            ->map(fn($items) => $items->map(fn($s) => ['id' => $s->id, 'name' => $s->semester_name]))
            ->toArray();

        $exams = Exam::with(['course', 'room', 'semester', 'academicYear', 'status'])
            ->whereHas('course.educationProgram.faculty', function($q) use ($universityId) {
                $q->where('university_id', $universityId);
            })
            ->paginate(20);

        return view('admin.kythi.index', compact(
            'courses', 'rooms', 'exams', 'academicYears', 'semesters', 'semestersByYear', 'examForms', 'examTypes'
        ));
    }

    /* ======================================================
       🔹 2. HELPER CHUNG
    ====================================================== */
    private function overlapWhere($start, $end, $excludeId = null)
    {
        return function ($q) use ($start, $end, $excludeId) {
            if ($excludeId) $q->where('exams.id', '<>', $excludeId);
            $q->where(function ($sub) use ($start, $end) {
                $sub->whereBetween('exams.exam_start', [$start, $end])
                    ->orWhereBetween('exams.exam_end', [$start, $end])
                    ->orWhere(fn($inner) => $inner
                        ->where('exams.exam_start', '<=', $start)
                        ->where('exams.exam_end', '>=', $end));
            });
        };
    }

    private function roomHasConflict($roomId, $start, $end, $excludeId = null)
    {
        return Exam::where('room_id', $roomId)
            ->where($this->overlapWhere($start, $end, $excludeId))
            ->exists();
    }

   private function lecturerHasConflict($lectureId, $start, $end, $excludeId = null)
    {
        return ExamProctoring::where('lecture_id', $lectureId)
            ->join('exams', 'exam_proctorings.exam_id', '=', 'exams.id')
            ->when($excludeId, fn($q) => $q->where('exams.id', '<>', $excludeId))
            ->where(function($q) use ($start, $end){
                $q->whereBetween('exams.exam_start', [$start, $end])
                  ->orWhereBetween('exams.exam_end', [$start, $end])
                  ->orWhere(fn($q2) => $q2->where('exams.exam_start','<=',$start)->where('exams.exam_end','>=',$end));
            })->exists();
    }

     private function generateExamCode()
    {
        return 'KT' . strtoupper(str()->random(5));
    }

    /* ======================================================
       🔹 3. CRUD KỲ THI
    ====================================================== */
    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|integer',
            'semester_id' => 'required|integer',
            'academic_year_id' => 'required|integer',
            'exam_start' => 'required|date',
            'exam_end' => 'required|date|after:exam_start'
        ]);

        $user = Auth::user();
        $course = Course::findOrFail($request->course_id);

        if ($course->educationProgram->faculty->university_id != $user->university_id)
            return response()->json(['success' => false, 'message' => 'Môn học không thuộc trường của bạn']);

        $examStart = Carbon::parse($request->exam_start);
        $examEnd = Carbon::parse($request->exam_end);

        // kiểm tra trùng phòng
        if ($request->room_id && $this->roomHasConflict($request->room_id, $examStart, $examEnd))
            return response()->json(['success' => false, 'message' => 'Phòng đã bị trùng giờ']);

        // kiểm tra giảng viên trùng lịch
        foreach ($request->lecturer_ids ?? [] as $lid) {
            if ($this->lecturerHasConflict($lid, $examStart, $examEnd))
                return response()->json(['success' => false, 'message' => "Giảng viên ID $lid đang trùng lịch"]);
        }

        $exam = Exam::create([
            'exam_code' => $this->generateExamCode(),
            'exam_name' => $request->exam_name,
            'course_id' => $request->course_id,
            'semester_id' => $request->semester_id,
            'academic_year_id' => $request->academic_year_id,
            'exam_form' => $request->exam_form,
            'exam_type' => $request->exam_type,
            'exam_start' => $examStart,
            'exam_end' => $examEnd,
            'room_id' => $request->room_id,
            'expected_students' => $request->expected_students,
            'status_id' => StatusCode::where('name', 'Đang lập kế hoạch')->value('id') ?? 1,
        ]);

        foreach ($request->lecturer_ids ?? [] as $lid) {
            ExamProctoring::updateOrCreate(
                ['exam_id' => $exam->id, 'lecture_id' => $lid],
                ['assignment_type' => 'giám thị chính', 'status_id' => StatusCode::where('name', 'Đang phân công')->value('id') ?? 1]
            );
        }

        return response()->json(['success' => true, 'exam' => $exam]);
    }

    public function update(Request $request, $id)
    {
        $exam = Exam::findOrFail($id);
        $request->validate([
            'exam_start' => 'required|date',
            'exam_end' => 'required|date|after:exam_start'
        ]);

        $examStart = Carbon::parse($request->exam_start);
        $examEnd = Carbon::parse($request->exam_end);

        if ($request->room_id && $this->roomHasConflict($request->room_id, $examStart, $examEnd, $id))
            return response()->json(['success' => false, 'message' => 'Phòng đã bị trùng giờ']);

        foreach ($request->lecturer_ids ?? [] as $lid) {
            if ($this->lecturerHasConflict($lid, $examStart, $examEnd, $id))
                return response()->json(['success' => false, 'message' => "Giảng viên ID $lid trùng lịch"]);
        }

        $exam->update($request->only([
            'exam_name', 'course_id', 'semester_id', 'academic_year_id',
            'exam_form', 'exam_type', 'exam_start', 'exam_end', 'room_id', 'expected_students'
        ]));

        return response()->json(['success' => true, 'exam' => $exam]);
    }

    public function destroy($id)
    {
        Exam::findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }

    public function destroyMultiple(Request $r)
    {
        Exam::whereIn('id', $r->ids ?? [])->delete();
        return response()->json(['success' => true]);
    }

    public function autoSchedule(Request $request)
    {
        $user = Auth::user();
        $universityId = $user->university_id;

        $exams = Exam::whereNull('room_id')
            ->whereHas('course.educationProgram.faculty', fn($q) => $q->where('university_id', $universityId))
            ->orderBy('exam_start')
            ->get();

        if ($exams->isEmpty()) {
            return response()->json(['success'=>false, 'message'=>'Không có kỳ thi chưa được xếp phòng!']);
        }

        $scheduled = [];

        foreach ($exams as $exam) {
            $examStart = $exam->exam_start;
            $examEnd = $exam->exam_end;

            $availableRooms = Room::where('university_id', $universityId)
                ->where('category','thi') // phòng hợp lệ
                ->where('is_locked',0)
                ->whereDoesntHave('exams', function($q) use($examStart,$examEnd){
                    $q->where(function($sub) use($examStart,$examEnd){
                        $sub->whereBetween('exam_start',[$examStart,$examEnd])
                            ->orWhereBetween('exam_end',[$examStart,$examEnd])
                            ->orWhere(fn($inner) => $inner->where('exam_start','<=',$examStart)->where('exam_end','>=',$examEnd));
                    });
                })->get();

            foreach ($availableRooms as $room) {
                $lecturerIds = ExamProctoring::where('exam_id', $exam->id)->pluck('lecture_id');
                $conflict = collect($lecturerIds)->contains(fn($lid) => $this->lecturerHasConflict($lid,$examStart,$examEnd,$exam->id));
                if ($conflict) continue;

                if ($room->capacity >= ($exam->expected_students ?? 0)) {
                    $exam->update([
                        'room_id' => $room->id,
                        'exam_code' => $exam->exam_code ?? $this->generateExamCode()
                    ]);
                    $scheduled[] = $exam->id;
                    break;
                }
            }
        }

        return response()->json([
            'success'=>true,
            'message'=>'Đã xếp tự động '.count($scheduled).' kỳ thi',
            'scheduled_ids'=>$scheduled
        ]);
    }
    public function autoKyThiTheoKy(Request $request)
{
    $loaiKyThi = $request->loai_ky_thi;
    $hinhThucThi = $request->hinh_thuc_thi;
    $soLuong = $request->so_luong;

    // Ví dụ tạo tự động số lượng kỳ thi tương ứng:
    for ($i = 0; $i < $soLuong; $i++) {
        Exam::create([
            'name' => "Kỳ thi tự động " . ($i + 1),
            'loai_ky_thi' => $loaiKyThi,
            'hinh_thuc_thi' => $hinhThucThi,
            'status' => 'Chưa xếp lịch',
            'created_at' => now(),
        ]);
    }

    return response()->json([
        'status' => 200,
        'message' => "Tạo tự động {$soLuong} kỳ thi thành công!"
    ]);
}
    public function autoScheduleByTerm(Request $request)
{
    $exam_type = $request->input('exam_type');
    $exam_form = $request->input('exam_form');
    $quantity  = (int) $request->input('quantity', 1);
    $course_id = $request->input('course_id'); // bắt buộc
    $semester_id = $request->input('semester_id');
    $academic_year_id = $request->input('academic_year_id');
    $expected_students = (int) $request->input('expected_students') ?: 20;

    for($i=1; $i<=$quantity; $i++){
        Exam::create([
            'exam_name' => "Kỳ thi tự động $i",
            'course_id' => $course_id,
            'semester_id' => $semester_id,
            'academic_year_id' => $academic_year_id,
            'exam_type' => $exam_type,
            'exam_form' => $exam_form,
            'exam_start' => now()->addDays($i), // tạo thời gian khác nhau
            'exam_end' => now()->addDays($i)->addHours(2),
            'expected_students' => $expected_students,
            'status_id' => StatusCode::where('name','Chưa xếp lịch')->value('id') ?? 1,
        ]);
    }

    return response()->json([
        'success' => true,
        'message' => "$quantity kỳ thi đã được tạo thành công!"
    ]);
}



private function autoScheduleForSingleExam($exam)
{
    // Tương tự như logic trong autoSchedule, nhưng chỉ áp dụng cho một kỳ thi
    $user = Auth::user();
    $universityId = $user->university_id;

    $examStart = $exam->exam_start;
    $examEnd = $exam->exam_end;

    // Tìm phòng phù hợp
    $availableRoom = Room::where('university_id', $universityId)
        ->where('category', 'thi')
        ->where('is_locked', 0)
        ->whereDoesntHave('exams', fn($q) =>
            $q->where(function ($sub) use ($examStart, $examEnd) {
                $sub->whereBetween('exam_start', [$examStart, $examEnd])
                    ->orWhereBetween('exam_end', [$examStart, $examEnd])
                    ->orWhere(fn($inner) => $inner
                        ->where('exam_start', '<=', $examStart)
                        ->where('exam_end', '>=', $examEnd));
            })
        )
        ->first();

    if ($availableRoom && $availableRoom->capacity >= ($exam->expected_students ?? 0)) {
        $exam->update([
            'room_id' => $availableRoom->id,
            'exam_code' => $exam->exam_code ?? $this->generateExamCode()
        ]);
    }
}
// Hàm xếp lịch cho một kỳ thi (bạn có thể tái sử dụng hàm cũ)
private function autoScheduleForSingleKyThi($kythi){
    // Logic sắp phòng, giảng viên, ca thi, v.v...
}

    /* ======================================================
       🔹 5. PHÂN CÔNG GIÁM THỊ
    ====================================================== */
    public function assignLectures($id)
    {
        $exam = Exam::with(['course.educationProgram.faculty.lectures', 'examProctorings'])->findOrFail($id);
        return view('admin.kythi.assign', compact('exam'));
    }

    public function storeAssignment(Request $r, $id)
    {
        $exam = Exam::findOrFail($id);

        foreach ($r->lecturer_ids ?? [] as $lid) {
            $conflict = $this->lecturerHasConflict($lid, $exam->exam_start, $exam->exam_end, $exam->id);
            if ($conflict) continue;

            ExamProctoring::updateOrCreate(
                ['exam_id' => $id, 'lecture_id' => $lid],
                ['assignment_type' => 'giám thị chính', 'status_id' => StatusCode::where('name', 'Đang phân công')->value('id') ?? 1]
            );
        }

        return response()->json(['success' => true, 'exam' => $exam->load('examProctorings.lecture')]);
    }

    /* ======================================================
       🔹 6. RESET PHÒNG
    ====================================================== */
    public function resetRoomExams()
    {
        $user = Auth::user();
        $universityId = $user->university_id;

        Exam::whereHas('course.educationProgram.faculty', fn($q) => $q->where('university_id', $universityId))
            ->update(['room_id' => null]);

        return response()->json(['success' => true, 'message' => 'Đã reset phòng cho các kỳ thi']);
    }
}
