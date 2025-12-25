<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

use App\Models\{
    TeachingDuty,
    Lecture,
    Course,
    AcademicYear,
    Semester,
    StatusCode,
    Room,
    Exam,
    ExamLecture
};

class ThongTinGiangDayController extends Controller
{
    /**
     * Danh sách lịch giảng dạy + filter + dropdown
     */
    public function dsgiangday(Request $request)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $selectedYearId     = $request->input('academic_year_id');
        $selectedSemesterId = $request->input('semester_id');
        $searchText         = $request->input('search');

        // Dropdown năm học theo trường
        $academicYears = AcademicYear::where('university_id', $user->university_id)
            ->orderByDesc('id')
            ->get(['id', 'year_code']);

        // Dropdown học kỳ:
        // - Nếu đã chọn năm học => chỉ load học kỳ của năm đó để UI đúng
        // - Nếu chưa chọn => load tất cả (hoặc có thể rỗng, tùy anh)
        $semesters = Semester::query()
            ->select('id', 'semester_name', 'academic_year_id')
            ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->orderByDesc('id')
            ->get();

        // Dropdown course (nếu course có scope theo trường thì anh thêm whereHas/where university_id)
        $courses = Course::orderBy('course_name')
            ->get(['id', 'course_name', 'department_id']);

        // Dropdown giảng viên theo trường
        $lecturers = Lecture::where('university_id', $user->university_id)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'department_id', 'status_id']);

        // Dropdown phòng theo trường
        $rooms = Room::where('university_id', $user->university_id)
            ->where('status_id', 1)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Query danh sách lịch
        $query = TeachingDuty::with([
                'lecture:id,full_name,department_id',
                'course:id,course_name,department_id',
                'semester:id,semester_name,academic_year_id',
                'academicYear:id,year_code,university_id',
                'status:id,name',
                'room:id,name,university_id',
            ])
            ->whereHas('academicYear', function ($q) use ($user) {
                $q->where('university_id', $user->university_id);
            });

        if (!empty($selectedYearId)) {
            $query->where('academic_year_id', $selectedYearId);
        }

        if (!empty($selectedSemesterId)) {
            $query->where('semester_id', $selectedSemesterId);
        }

        if (!empty($searchText)) {
            $text = '%' . trim($searchText) . '%';
            $query->where(function ($q) use ($text) {
                $q->whereHas('course', fn($qq) => $qq->where('course_name', 'like', $text))
                    ->orWhereHas('lecture', fn($qq) => $qq->where('full_name', 'like', $text))
                    ->orWhereHas('room', fn($qq) => $qq->where('name', 'like', $text))
                    ->orWhere('class_group', 'like', $text)
                    ->orWhere('notes', 'like', $text);
            });
        }

        $listGiangDay = $query->orderByDesc('id')->paginate(20);
        $statusCodes  = StatusCode::orderBy('id')->get(['id', 'name']);

        return view('admin.thongtingiangday.dsgiangday', compact(
            'listGiangDay',
            'statusCodes',
            'academicYears',
            'semesters',
            'selectedYearId',
            'selectedSemesterId',
            'searchText',
            'courses',
            'lecturers',
            'rooms'
        ));
    }

    /**
     * API: load học kỳ theo năm học (JSON)
     * Route blade đang gọi: admin.thongtingiangday.dsgiangday.semestersByYear
     */
    public function semestersByYear($yearId)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        // năm học phải thuộc trường
        $yearOk = AcademicYear::where('id', $yearId)
            ->where('university_id', $user->university_id)
            ->exists();

        if (!$yearOk) {
            return response()->json(['success'=>false,'message'=>'Năm học không hợp lệ'], 404);
        }

        $items = Semester::query()
            ->select('id', 'semester_name')
            ->where('academic_year_id', $yearId)
            ->orderByDesc('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    /**
     * Lấy 1 duty (JSON) để đổ vào modal sửa
     */
    public function getDuty($id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        $duty = TeachingDuty::with(['lecture','course','semester','academicYear','room'])
            ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $duty]);
    }

    /**
     * Tạo lịch giảng dạy (AJAX JSON)
     * Route blade đang gọi: admin.thongtingiangday.dsgiangday.store
     */
    public function storeTeaching(Request $r)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        $this->ensureYearSemester($r, $user);
        $this->normalizeDateTime($r, 'start_time');
        $this->normalizeDateTime($r, 'end_time');

        // validate cơ bản
        $r->validate([
            'lecture_id'        => 'nullable|exists:lectures,id',
            'course_id'         => 'required|exists:courses,id',
            'academic_year_id'  => 'required|exists:academic_years,id',
            'semester_id'       => 'required|exists:semesters,id',
            'room_id'           => 'nullable|exists:rooms,id',

            'start_time'        => 'required|date_format:Y-m-d H:i:s',
            'end_time'          => 'required|date_format:Y-m-d H:i:s|after:start_time',

            'duty_type'         => 'nullable|string|max:50',
            'hours'             => 'nullable|numeric|min:0',
            'class_group'       => 'nullable|string|max:100',
            'venue'             => 'nullable|string|max:150',
            'duty_date'         => 'nullable|date',
            'notes'             => 'nullable|string|max:500',
            'status_id'         => 'nullable|exists:status_codes,id',
        ]);

        // scope year theo trường
        $yearOk = AcademicYear::where('id', $r->academic_year_id)
            ->where('university_id', $user->university_id)
            ->exists();
        if (!$yearOk) {
            return response()->json(['success'=>false,'message'=>'Năm học không thuộc trường bạn.'], 422);
        }

        // semester phải thuộc year
        $semOk = Semester::where('id', $r->semester_id)
            ->where('academic_year_id', $r->academic_year_id)
            ->exists();
        if (!$semOk) {
            return response()->json(['success'=>false,'message'=>'Học kỳ không thuộc năm học đã chọn.'], 422);
        }

        // scope phòng theo trường
        if ($r->filled('room_id')) {
            $roomOk = Room::where('id', $r->room_id)
                ->where('university_id', $user->university_id)
                ->exists();
            if (!$roomOk) return response()->json(['success'=>false,'message'=>'Phòng không thuộc trường bạn.'], 422);
        }

        // scope giảng viên theo trường
        if ($r->filled('lecture_id')) {
            $lecOk = Lecture::where('id', $r->lecture_id)
                ->where('university_id', $user->university_id)
                ->exists();
            if (!$lecOk) return response()->json(['success'=>false,'message'=>'Giảng viên không thuộc trường bạn.'], 422);
        }

        // auto tính hours nếu không nhập
        $hours = $r->input('hours');
        if ($hours === null || $hours === '' ) {
            $hours = $this->calcHoursFromTime($r->start_time, $r->end_time); // theo 45 phút/tiết
            $r->merge(['hours' => $hours]);
        }

        // check trùng lịch
        if ($r->filled('room_id') && $this->hasRoomConflict((int)$r->room_id, $r->start_time, $r->end_time)) {
            return response()->json(['success'=>false,'message'=>'Trùng thời gian với phòng đã chọn.'], 422);
        }
        if ($r->filled('lecture_id') && $this->hasLectureConflict((int)$r->lecture_id, $r->start_time, $r->end_time)) {
            return response()->json(['success'=>false,'message'=>'Giảng viên bị trùng lịch.'], 422);
        }

        $data = $r->only([
            'duty_type','lecture_id','course_id','academic_year_id','semester_id',
            'hours','class_group','venue','duty_date','notes','status_id',
            'start_time','end_time','room_id'
        ]);

        if (empty($data['status_id'])) $data['status_id'] = 1;

        $d = TeachingDuty::create($data);

        return response()->json(['success'=>true,'message'=>'Tạo lịch giảng dạy thành công!','id'=>$d->id]);
    }

    /**
     * Cập nhật lịch (AJAX JSON)
     * Route blade đang gọi: admin.thongtingiangday.update
     */
    public function updateTeaching(Request $r, $id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        $d = TeachingDuty::whereHas('academicYear', fn($q)=>$q->where('university_id',$user->university_id))
            ->findOrFail($id);

        $this->normalizeDateTime($r, 'start_time');
        $this->normalizeDateTime($r, 'end_time');

        $r->validate([
            'lecture_id'        => 'nullable|exists:lectures,id',
            'course_id'         => 'sometimes|required|exists:courses,id',
            'academic_year_id'  => 'sometimes|required|exists:academic_years,id',
            'semester_id'       => 'sometimes|required|exists:semesters,id',
            'room_id'           => 'nullable|exists:rooms,id',

            'start_time'        => 'sometimes|required|date_format:Y-m-d H:i:s',
            'end_time'          => 'sometimes|required|date_format:Y-m-d H:i:s|after:start_time',

            'duty_type'         => 'nullable|string|max:50',
            'hours'             => 'nullable|numeric|min:0',
            'class_group'       => 'nullable|string|max:100',
            'venue'             => 'nullable|string|max:150',
            'duty_date'         => 'nullable|date',
            'notes'             => 'nullable|string|max:500',
            'status_id'         => 'nullable|exists:status_codes,id',
        ]);

        // scope year theo trường
        $newYearId = $r->input('academic_year_id', $d->academic_year_id);
        $newSemId  = $r->input('semester_id', $d->semester_id);

        if ($r->filled('academic_year_id')) {
            $yearOk = AcademicYear::where('id', $newYearId)
                ->where('university_id', $user->university_id)->exists();
            if (!$yearOk) return response()->json(['success'=>false,'message'=>'Năm học không thuộc trường bạn.'], 422);
        }

        // semester phải thuộc year (kể cả khi chỉ đổi 1 trong 2)
        $semOk = Semester::where('id', $newSemId)
            ->where('academic_year_id', $newYearId)
            ->exists();
        if (!$semOk) {
            return response()->json(['success'=>false,'message'=>'Học kỳ không thuộc năm học đã chọn.'], 422);
        }

        // scope phòng
        if ($r->filled('room_id')) {
            $roomOk = Room::where('id',$r->room_id)
                ->where('university_id',$user->university_id)->exists();
            if (!$roomOk) return response()->json(['success'=>false,'message'=>'Phòng không thuộc trường bạn.'], 422);
        }

        // scope giảng viên
        if ($r->filled('lecture_id')) {
            $lecOk = Lecture::where('id',$r->lecture_id)
                ->where('university_id',$user->university_id)->exists();
            if (!$lecOk) return response()->json(['success'=>false,'message'=>'Giảng viên không thuộc trường bạn.'], 422);
        }

        // check trùng lịch (loại chính mình)
        $newStart = $r->input('start_time', $d->start_time);
        $newEnd   = $r->input('end_time', $d->end_time);
        $newRoom  = (int)($r->input('room_id', $d->room_id));
        $newLec   = (int)($r->input('lecture_id', $d->lecture_id));

        // auto tính hours nếu không gửi hours mà có start/end
        if ((!$r->filled('hours')) && $newStart && $newEnd) {
            $r->merge(['hours' => $this->calcHoursFromTime($newStart, $newEnd)]);
        }

        if ($newRoom && $newStart && $newEnd && $this->hasRoomConflict($newRoom, $newStart, $newEnd, $d->id)) {
            return response()->json(['success'=>false,'message'=>'Xung đột thời gian với phòng đã chọn.'], 422);
        }
        if ($newLec && $newStart && $newEnd && $this->hasLectureConflict($newLec, $newStart, $newEnd, $d->id)) {
            return response()->json(['success'=>false,'message'=>'Giảng viên bị trùng lịch.'], 422);
        }

        $d->fill($r->only([
            'duty_type','lecture_id','course_id','academic_year_id','semester_id',
            'hours','class_group','venue','duty_date','notes','status_id',
            'start_time','end_time','room_id'
        ]));

        if (!$d->status_id) $d->status_id = 1;
        $d->save();

        return response()->json(['success'=>true,'message'=>'Cập nhật lịch giảng dạy thành công!']);
    }

    /**
     * Xóa 1 lịch (AJAX JSON)
     */
    public function destroyTeaching(Request $r, $id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        $deleted = TeachingDuty::where('id', $id)
            ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
            ->delete();

        if (!$deleted) {
            return response()->json(['success'=>false,'message'=>'Không tìm thấy hoặc không có quyền xóa.'], 404);
        }

        return response()->json(['success'=>true,'message'=>'Đã xóa lịch giảng dạy.']);
    }

    /**
     * Xóa nhiều (AJAX JSON)
     */
    public function bulkDelete(Request $r)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

        $ids = collect($r->input('ids', []))
            ->map(fn($v)=>(int)$v)
            ->filter()
            ->values();

        if ($ids->isEmpty()) {
            return response()->json(['success'=>false, 'message'=>'Không có ID để xóa.'], 422);
        }

        $deleted = TeachingDuty::whereIn('id', $ids)
            ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
            ->delete();

        return response()->json([
            'success' => true,
            'message' => "Đã xóa {$deleted} bản ghi.",
            'deleted' => $deleted
        ]);
    }

    /**
     * Auto-assign phòng + giảng viên (AJAX JSON)
     */
    public function autoAssignTeaching(Request $r)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

        $count       = max(0, (int) $r->input('count', 0)); // 0 = không giới hạn
        $scope       = $r->input('scope', 'selected');      // selected|all
        $selectedIds = collect($r->input('selected_ids', []))->map(fn($v)=>(int)$v)->filter()->values();

        $yearId = $r->input('academic_year_id');
        $semId  = $r->input('semester_id');

        if (!$yearId) {
            $yearId = AcademicYear::where('university_id', $user->university_id)->orderByDesc('id')->value('id');
        }
        if (!$semId && $yearId) {
            $semId = Semester::where('academic_year_id', $yearId)->orderByDesc('id')->value('id');
        }

        $query = TeachingDuty::with(['course','lecture','room','academicYear'])
            ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
            ->when($yearId, fn($q) => $q->where('academic_year_id', $yearId))
            ->when($semId, fn($q) => $q->where('semester_id', $semId))
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->where(function ($q) {
                $q->whereNull('lecture_id')->orWhereNull('room_id');
            })
            ->orderBy('start_time');

        if ($scope === 'selected' && $selectedIds->isNotEmpty()) {
            $query->whereIn('id', $selectedIds);
        }

        if ($count > 0) $query->limit($count);

        $duties = $query->get();
        if ($duties->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Không có bản ghi cần tự động phân công.']);
        }

        $rooms = Room::where('university_id', $user->university_id)
            ->where('status_id', 1)
            ->orderBy('name')
            ->get(['id','name']);

        // Giữ theo anh: status_id = 8 là đang công tác
        $lecturers = Lecture::where('university_id', $user->university_id)
            ->where('status_id', 8)
            ->orderBy('full_name')
            ->get(['id','full_name','department_id']);

        $assigned = 0;
        $skipped  = 0;

        foreach ($duties as $duty) {
            $start = $duty->start_time;
            $end   = $duty->end_time;

            if (empty($duty->room_id)) {
                $freeRoom = $rooms->first(fn($room) => !$this->hasRoomConflict($room->id, $start, $end, $duty->id));
                if ($freeRoom) $duty->room_id = $freeRoom->id;
            }

            if (empty($duty->lecture_id)) {
                $depId = $duty->course->department_id ?? null;
                $candidates = $lecturers;

                if ($depId) {
                    $candidates = $lecturers->sortByDesc(fn($lec) => (int) ($lec->department_id == $depId));
                }

                $freeLec = $candidates->first(fn($lec) => !$this->hasLectureConflict($lec->id, $start, $end, $duty->id));
                if ($freeLec) $duty->lecture_id = $freeLec->id;
            }

            if ($duty->room_id && $duty->lecture_id) {
                // nếu hours trống thì tự tính luôn
                if (empty($duty->hours)) {
                    $duty->hours = $this->calcHoursFromTime($start, $end);
                }
                $duty->save();
                $assigned++;
            } else {
                $skipped++;
            }
        }

        $msg = "Đã tự động phân công cho {$assigned} lịch giảng dạy.";
        if ($skipped > 0) $msg .= " Bỏ qua {$skipped} lịch (thiếu phòng/GV khả dụng).";

        return response()->json([
            'success'  => true,
            'message'  => $msg,
            'assigned' => $assigned,
            'skipped'  => $skipped,
        ]);
    }

    /* ========================== Helpers ========================== */

    private function ensureYearSemester(Request $r, $user): void
    {
        if (!$r->filled('academic_year_id')) {
            $year = AcademicYear::where('university_id', $user->university_id)
                ->orderByDesc('id')->first();

            if (!$year) {
                throw ValidationException::withMessages([
                    'academic_year_id' => 'Chưa cấu hình Năm học cho trường.'
                ]);
            }
            $r->merge(['academic_year_id' => $year->id]);
        }

        if (!$r->filled('semester_id')) {
            // ✅ semester theo year
            $sem = Semester::where('academic_year_id', $r->academic_year_id)
                ->orderByDesc('id')->first();

            if (!$sem) {
                throw ValidationException::withMessages([
                    'semester_id' => 'Năm học này chưa có Học kỳ.'
                ]);
            }
            $r->merge(['semester_id' => $sem->id]);
        }
    }

    private function normalizeDateTime(Request $r, string $field): void
    {
        if (!$r->filled($field)) return;

        $val = trim((string)$r->input($field));

        // dd/mm/yyyy HH:mm
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4}) (\d{1,2}):(\d{2})$/', $val, $m)) {
            $val = sprintf('%04d-%02d-%02d %02d:%02d:00', $m[3], $m[2], $m[1], $m[4], $m[5]);
            $r->merge([$field => $val]);
            return;
        }

        $val = str_replace('T', ' ', $val);

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $val)) {
            $val .= ':00';
        }

        $ts = strtotime($val);
        if ($ts !== false) {
            $val = date('Y-m-d H:i:s', $ts);
        }

        $r->merge([$field => $val]);
    }

    /**
     * Tính số tiết từ start-end theo chuẩn 45 phút/tiết
     * 07:00-11:30 => 270 phút => 6 tiết
     */
    private function calcHoursFromTime($start, $end): float
    {
        $startTs = strtotime((string)$start);
        $endTs   = strtotime((string)$end);
        if (!$startTs || !$endTs || $endTs <= $startTs) return 0;

        $minutes = (int) round(($endTs - $startTs) / 60);
        $hours = $minutes / 45;

        // làm tròn 0.25 cho đẹp (tùy anh)
        return (float) (round($hours * 4) / 4);
    }

    private function hasRoomConflict(int $roomId, $start, $end, int $excludeId = null): bool
    {
        $examConflict = Exam::where('room_id', $roomId)
            ->where('exam_start', '<', $end)
            ->where('exam_end', '>', $start)
            ->exists();

        if ($examConflict) return true;

        return TeachingDuty::where('room_id', $roomId)
            ->when($excludeId, fn($q)=>$q->where('id','!=',$excludeId))
            ->where('start_time','<',$end)
            ->where('end_time','>',$start)
            ->exists();
    }

    private function hasLectureConflict(int $lectureId, $start, $end, int $excludeId = null): bool
    {
        $teachConflict = TeachingDuty::where('lecture_id', $lectureId)
            ->when($excludeId, fn($q)=>$q->where('id','!=',$excludeId))
            ->where('start_time','<',$end)
            ->where('end_time','>',$start)
            ->exists();

        if ($teachConflict) return true;

        return ExamLecture::join('exam_proctorings', 'exam_lectures.exam_proctoring_id', '=', 'exam_proctorings.id')
            ->join('exams', 'exam_proctorings.exam_id', '=', 'exams.id')
            ->where('exam_lectures.lecture_id', $lectureId)
            ->where('exams.exam_start','<',$end)
            ->where('exams.exam_end','>',$start)
            ->exists();
    }
}
