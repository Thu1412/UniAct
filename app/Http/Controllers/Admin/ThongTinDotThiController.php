<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\ExamProctoring;
use App\Models\Exam;
use App\Models\Room;
use App\Models\Lecture;
use App\Models\ExamLecture;
use App\Models\TeachingDuty;
use Carbon\Carbon;
use App\Models\Course;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Mail;
use App\Mail\ExamNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;
class ThongTinDotThiController extends Controller
{
   public function index()
{
    $user = Auth::user();
    if (!$user) return redirect()->route('login');
    $examTypesAll = collect(config('exam_types'))->filter(fn($item) => $item['university_id'] == $user->university_id)->values();
    $examFormsAll = collect(config('exam_forms'))->filter(fn($item) => $item['university_id'] == $user->university_id)->values();

    $perPage = 5;
    $currentPageType = request()->get('page_type', 1);
    $currentPageForm = request()->get('page_form', 1);

    $examTypes = new LengthAwarePaginator(
        $examTypesAll->forPage($currentPageType, $perPage),
        $examTypesAll->count(),
        $perPage,
        $currentPageType,
        ['path' => url()->current(), 'pageName' => 'page_type']
    );

    $examForms = new LengthAwarePaginator(
        $examFormsAll->forPage($currentPageForm, $perPage),
        $examFormsAll->count(),
        $perPage,
        $currentPageForm,
        ['path' => url()->current(), 'pageName' => 'page_form']
    );
    $academicYear = AcademicYear::latest()->first();
    $semester = Semester::latest()->first();
    $exams = Exam::where('academic_year_id', $academicYear->id ?? 0)
             ->where('semester_id', $semester->id ?? 0)
             ->orderBy('exam_start', 'asc')
             ->paginate(10); 

    return view('admin.thongtindotthi.index', compact(
        'examTypes','examForms','exams'
    ));
}



   public function lichgacthi(HttpRequest $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $academicYear = AcademicYear::latest()->first();
    $semester = Semester::latest()->first();

    // Phòng thi active
    $rooms = Room::where('status_id', 1)
        ->where('university_id', $user->university_id) // chỉ lấy phòng cùng trường
        ->orderBy('name')->get();

    // Giảng viên của trường
    $lectures = Lecture::where('university_id', $user->university_id)
        ->orderBy('full_name')->get();
    $semesterId = $request->get('semester_id'); 
    $examId = $request->get('exam_id');
    
    // Lấy tất cả kỳ thi thuộc trường của user để hiển thị trong dropdown (không lọc theo năm học/kỳ)
    $examsForDropdown = Exam::with(['course', 'room', 'semester', 'academicYear'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->orderBy('exam_start', 'asc')
        ->get();
    
    // Query để hiển thị danh sách lịch gác thi (có thể lọc theo năm học/kỳ)
    $examsQuery = Exam::with(['course', 'room', 'semester', 'academicYear'])
    ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
    ->when($academicYear, fn($q) => $q->where('academic_year_id', $academicYear->id))
    ->when($semester, fn($q) => $q->where('semester_id', $semester->id))
    ->when($examId, fn($q) => $q->where('id', $examId));
    $exams = $examsQuery->orderBy('exam_start', 'asc')->get();
    // Query lịch gác thi - chỉ lọc theo university_id của user
    $examProctoringsQuery = ExamProctoring::with(['exam.course', 'exam.room', 'exam.semester', 'exam.academicYear', 'lectures','secretaryUser'])
        ->whereHas('exam', function($q) use ($user, $examId) {
            // Luôn lọc theo university_id thông qua academicYear
            $q->whereHas('academicYear', fn($q2) => $q2->where('university_id', $user->university_id));
            // Lọc theo exam_id nếu có trong request
            if ($examId) {
                $q->where('id', $examId);
            }
        });
    
    // Sắp xếp - ưu tiên exam_start, nếu null thì dùng created_at (tương thích MySQL)
    $examProctorings = $examProctoringsQuery
        ->orderByRaw('CASE WHEN exam_start IS NULL THEN 1 ELSE 0 END')
        ->orderBy('exam_start', 'desc')
        ->orderBy('created_at', 'desc')
        ->paginate(10);
    // Courses (nếu muốn lọc theo university, thay Course::all() bằng whereHas)
    $courses = Course::orderBy('course_name')->get();

    $semesters = Semester::orderBy('semester_name')->get();

    // examTypes / examForms theo university
    $examTypes = collect(config('exam_types'))
        ->filter(fn($e) => !isset($e['university_id']) || $e['university_id'] == $user->university_id)
        ->values();

    $examForms = collect(config('exam_forms'))
        ->filter(fn($e) => !isset($e['university_id']) || $e['university_id'] == $user->university_id)
        ->values();

    return view('admin.thongtindotthi.lichgacthi', compact(
        'exams', 'examsForDropdown', 'rooms', 'lectures', 'examProctorings', 'courses', 'semesters', 'examTypes', 'examForms'
    ));
}

    /**
     * Kiểm tra giảng viên có bị trùng lịch hay không trong khoảng thời gian đã cho.
     */
    private function lecturerHasConflict(int $lectureId, $start, $end, $ignoreExamProctoringId = null): bool
    {
        $startTime = Carbon::parse($start);
        $endTime = Carbon::parse($end);

        // Bận giảng dạy
        $busyTeaching = TeachingDuty::where('lecture_id', $lectureId)
            ->where(function($q) use ($startTime, $endTime){
                $q->whereBetween('start_time', [$startTime, $endTime])
                  ->orWhereBetween('end_time', [$startTime, $endTime])
                  ->orWhere(function($q2) use ($startTime, $endTime){
                      $q2->where('start_time','<=',$startTime)
                         ->where('end_time','>=',$endTime);
                  });
            })
            ->exists();

        if ($busyTeaching) return true;

        // Bận gác thi
        $busyProctoring = ExamLecture::join('exam_proctorings','exam_lectures.exam_proctoring_id','=','exam_proctorings.id')
            ->join('exams','exam_proctorings.exam_id','=','exams.id')
            ->when($ignoreExamProctoringId, fn($q)=>$q->where('exam_proctorings.id','!=',$ignoreExamProctoringId))
            ->where('exam_lectures.lecture_id', $lectureId)
            ->where(function($q) use ($startTime, $endTime){
                $q->whereBetween('exams.exam_start', [$startTime, $endTime])
                  ->orWhereBetween('exams.exam_end', [$startTime, $endTime])
                  ->orWhere(function($q2) use ($startTime, $endTime){
                      $q2->where('exams.exam_start','<=',$startTime)
                         ->where('exams.exam_end','>=',$endTime);
                  });
            })
            ->exists();

        return $busyProctoring;
    }

public function getExamsForAdmin(Request $request)
{
    $user = auth()->user();

    $exams = Exam::with(['course', 'room', 'semester', 'academicYear'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->orderBy('exam_start', 'asc')
        ->get();

    return response()->json([
        'status' => 'success',
        'data' => $exams
    ]);
}


public function getExamDetails($id)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập']);
    }

    // Chỉ lấy kỳ thi thuộc trường của user đăng nhập
    $exam = Exam::with(['course', 'room', 'semester', 'academicYear'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->find($id);

    if (!$exam) {
        return response()->json(['success' => false, 'message' => 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn']);
    }

    // Lấy giá trị thô từ database để format lại (vì Exam model có accessor)
    $examStartRaw = $exam->getOriginal('exam_start');
    $examEndRaw = $exam->getOriginal('exam_end');
    $exam = Exam::with(['course', 'room', 'semester', 'academicYear'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', auth()->user()->university_id))
        ->find($id); 

    if (!$exam) {
        return response()->json([
            'success' => false,
            'message' => 'Kỳ thi không tồn tại'
        ]);
    }
    return response()->json([
        'success' => true,
        'data' => [
            'exam_name' => $exam->exam_name,
            'course_name' => $exam->course->course_name ?? '',
            'semester_name' => $exam->semester->semester_name ?? '',
            'exam_type' => $exam->exam_type,
            'exam_form' => $exam->exam_form,
            'room_name' => $exam->room->name ?? '',
            'exam_date' => $exam->exam_date,
            'start_time' => $examStartRaw ? Carbon::parse($examStartRaw)->format('d/m/Y H:i') : null,
            'end_time' => $examEndRaw ? Carbon::parse($examEndRaw)->format('d/m/Y H:i') : null,
            'student_count' => $exam->expected_students ?? 0,
            'course_group' => $exam->course->course_group ?? '', // Có thể thêm logic lấy course_group nếu cần
        ]
    ]);
}

    private function getConfigPath($type)
    {
        return config_path($type . '.php'); 
    }

    private function saveConfig($type, $data)
    {
        $export = var_export(array_values($data), true);
        $content = "<?php\n\nreturn $export;\n";
        file_put_contents($this->getConfigPath($type), $content);
    }

    public function listConfig($type)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $all = config($type) ?? [];
        $items = array_filter($all, function ($item) use ($user) {
            return isset($item['university_id']) && $item['university_id'] == $user->university_id;
        });

        return response()->json(array_values($items));
    }

   public function storeConfig(Request $request, $type)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

    $request->validate([
        'code' => 'required|string|max:50',
        'name' => 'required|string|max:255',
        'status_id' => 'required|integer|in:1,2',
    ]);

    $all = config($type) ?? [];

    $exists = collect($all)->first(function ($item) use ($request, $user) {
        return isset($item['university_id']) 
            && $item['university_id'] == $user->university_id
            && mb_strtolower($item['name']) === mb_strtolower($request->name);
    });
    if ($exists) {
        return response()->json(['success' => false, 'message' => 'Tên này đã tồn tại, vui lòng nhập tên khác']);
    }

    $now = now()->format('d-m-Y');

    $newItem = [
        'code'          => $request->code,
        'name'          => $request->name,
        'status_id'     => $request->status_id ?? 1,
        'created_at'    => $now,
        'updated_at'    => $now,
        'university_id' => $user->university_id,
    ];
    if ($type === 'exam_forms') $newItem['note'] = $request->note ?? '';

    $all[] = $newItem;
    $this->saveConfig($type, $all);

    // ✅ Trả JSON thay vì redirect
    return response()->json(['success' => true, 'message' => 'Thêm cấu hình thành công!']);
}

public function updateConfig(Request $request, $type, $code)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

    $request->validate([
        'code' => 'required|string|max:50',
        'name' => 'required|string|max:255',
        'status_id' => 'required|integer|in:1,2',
    ]);

    $all = config($type) ?? [];

    $exists = collect($all)->first(function ($item) use ($request, $user, $code) {
        return isset($item['university_id']) 
            && $item['university_id'] == $user->university_id
            && $item['code'] !== $code
            && mb_strtolower($item['name']) === mb_strtolower($request->name);
    });
    if ($exists) {
        return response()->json(['success' => false, 'message' => 'Tên này đã tồn tại, vui lòng nhập tên khác']);
    }

    $now = now()->format('d-m-Y');

    $found = false;
    foreach ($all as &$item) {
        if ($item['code'] === $code && $item['university_id'] == $user->university_id) {
            $item['code']      = $request->code;
            $item['name']      = $request->name;
            $item['status_id'] = $request->status_id ?? 1;
            $item['updated_at']= $now;
            if ($type === 'exam_forms') {
                $item['note'] = $request->note ?? ($item['note'] ?? '');
            }
            $found = true;
            break;
        }
    }

    if (!$found) {
        return response()->json(['success' => false, 'message' => 'Không tìm thấy bản ghi cần sửa'], 404);
    }

    $this->saveConfig($type, $all);

    // ✅ Trả JSON thay vì redirect
    return response()->json(['success' => true, 'message' => 'Cập nhật cấu hình thành công!']);
}

    public function store(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    // Validate dữ liệu nhập vào
    $request->validate([
        'exam_id' => 'required|exists:exams,id',
        'sl_gv_can' => 'required|integer|min:1|max:10',
        'sl_tt_can' => 'required|integer|min:0|max:10',
        'main_teacher_id' => 'required|exists:lectures,id',
    ], [
        'exam_id.required' => 'Vui lòng chọn kỳ thi.',
        'sl_gv_can.required' => 'Vui lòng chọn số lượng giảng viên cần.',
        'sl_gv_can.integer' => 'Số lượng giảng viên phải là số nguyên.',
        'sl_gv_can.min' => 'Số lượng giảng viên tối thiểu là 1.',
        'sl_gv_can.max' => 'Số lượng giảng viên tối đa là 10.',
        'sl_tt_can.required' => 'Vui lòng chọn số lượng thanh tra cần.',
        'sl_tt_can.integer' => 'Số lượng thanh tra phải là số nguyên.',
        'sl_tt_can.min' => 'Số lượng thanh tra tối thiểu là 0.',
        'sl_tt_can.max' => 'Số lượng thanh tra tối đa là 10.',
        'main_teacher_id.required' => 'Vui lòng chọn giảng viên chủ nhiệm.',
        'main_teacher_id.exists' => 'Giảng viên được chọn không tồn tại.',
    ]);

    // Kiểm tra kỳ thi thuộc trường của user đăng nhập
    $exam = Exam::with(['academicYear', 'room'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->find($request->exam_id);

    if (!$exam) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn'], 403);
        }
        return redirect()->back()->with('error', 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn');
    }

    // Kiểm tra trùng lịch (đã có lịch gác thi cho kỳ thi này chưa)
    $exists = ExamProctoring::where('exam_id', $request->exam_id)->first();

    if ($exists) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Lịch gác thi cho kỳ thi này đã tồn tại'], 409);
        }
        return redirect()->back()->with('error', 'Lịch gác thi cho kỳ thi này đã tồn tại');
    }

    // Lấy thông tin từ exam
    $examStart = $exam->getOriginal('exam_start');
    $examEnd = $exam->getOriginal('exam_end');

    // Kiểm tra giảng viên chủ nhiệm thuộc trường của user
    $mainTeacher = Lecture::where('id', $request->main_teacher_id)
        ->where('university_id', $user->university_id)
        ->first();

    if (!$mainTeacher) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Giảng viên chủ nhiệm không tồn tại hoặc không thuộc trường của bạn'], 403);
        }
        return redirect()->back()->with('error', 'Giảng viên chủ nhiệm không tồn tại hoặc không thuộc trường của bạn');
    }

    // Tạo mới lịch gác thi
    $examProctoring = ExamProctoring::create([
        'exam_id'         => $request->exam_id,
        'lecture_id'      => $request->main_teacher_id, // denormalized lưu trực tiếp vào exam_proctorings
        'room_id'         => $exam->room_id ?? null,
        'exam_start'      => $examStart,
        'exam_end'        => $examEnd,
        'required_proctors' => $request->sl_gv_can,
        'required_assistants' => $request->sl_tt_can,
        'expected_students' => $exam->expected_students ?? 0,
        'assignment_type' => 'chinh',
        'assigned_proctors' => 0,
        'assigned_assistants' => 0,
    ]);

    // Validate trùng lịch trước khi gán giảng viên chủ nhiệm
    if ($this->lecturerHasConflict($request->main_teacher_id, $examStart, $examEnd)) {
        // Xóa lịch vừa tạo nếu giảng viên không khả dụng
        $examProctoring->delete();
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Giảng viên được chọn đang bận trong khung giờ này. Vui lòng chọn giảng viên khác.'], 422);
        }
        return redirect()->back()->with('error', 'Giảng viên được chọn đang bận trong khung giờ này. Vui lòng chọn giảng viên khác.');
    }

    // Tạo liên kết với giảng viên chủ nhiệm
    ExamLecture::create([
        'exam_proctoring_id' => $examProctoring->id,
        'lecture_id' => $request->main_teacher_id,
        'assignment_type' => 'chinh',
    ]);

    // Cập nhật số lượng đã phân công và đồng bộ lecture_id
    $examProctoring->update([
        'lecture_id' => $request->main_teacher_id,
        'assigned_proctors' => 1,
    ]);

    // Gửi email thông báo cho giảng viên được phân công
    try {
        $this->sendAssignmentEmail($examProctoring, $mainTeacher);
    } catch (\Exception $e) {
        Log::error('Lỗi gửi email thông báo phân công gác thi: ' . $e->getMessage());
    }

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json(['success' => true, 'message' => 'Thêm lịch gác thi thành công!']);
    }

    return redirect()->route('thongtindotthi.lichgacthi')
                     ->with('success', 'Thêm lịch gác thi thành công!');
}
    public function getCourseInfo($id)
{
    $course = Course::find($id);
    if (!$course) {
        return response()->json(['success' => false, 'message' => 'Không tìm thấy môn học']);
    }

    return response()->json([
        'success' => true,
        'course' => $course
    ]);
}

    public function destroyConfig($type, $code)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

    $all = config($type) ?? [];
    $before = count($all);

    $all = array_filter($all, function ($item) use ($user, $code) {
        return !($item['code'] === $code && $item['university_id'] == $user->university_id);
    });

    if (count($all) === $before) {
        return response()->json(['success' => false, 'message' => 'Không tìm thấy bản ghi cần xóa'], 404);
    }

    $this->saveConfig($type, $all);

    // ✅ Trả JSON
    return response()->json(['success' => true, 'message' => 'Xóa cấu hình thành công!']);
}

    public function destroyConfigs(Request $request, $type)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

        $codes = $request->ids ?? [];
        if(empty($codes)) return response()->json(['success'=>false,'message'=>'Chưa chọn mục nào']);

        $all = config($type) ?? [];
        $all = array_filter($all, function($item) use ($user, $codes) {
            return !in_array($item['code'], $codes) || $item['university_id'] != $user->university_id;
        });

        $this->saveConfig($type, $all);
        return response()->json(['success'=>true]);
    }
    public function destroyMultiple(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
            }
            return redirect()->back()->with('error', 'Bạn chưa đăng nhập');
        }

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Vui lòng chọn ít nhất một lịch gác thi để xóa']);
            }
            return redirect()->back()->with('error', 'Vui lòng chọn ít nhất một dòng để xóa.');
        }

        // Lấy thông tin các lịch gác thi trước khi xóa để gửi email
        $examProctorings = ExamProctoring::with(['exam.course', 'exam.room', 'lectures'])
            ->whereIn('id', $ids)
            ->whereHas('exam', function($q) use ($user) {
                $q->whereHas('academicYear', fn($q2) => $q2->where('university_id', $user->university_id));
            })
            ->get();

        if ($examProctorings->isEmpty()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch gác thi nào để xóa']);
            }
            return redirect()->back()->with('error', 'Không tìm thấy lịch gác thi nào để xóa.');
        }

        // Gửi email thông báo hủy phân công cho các giảng viên
        foreach ($examProctorings as $ep) {
            foreach ($ep->lectures as $lecture) {
                try {
                    $this->sendCancellationEmail($ep, $lecture);
                } catch (\Exception $e) {
                    Log::error('Lỗi gửi email thông báo hủy phân công: ' . $e->getMessage());
                }
            }
        }

        // Xóa các lịch gác thi
        ExamLecture::whereIn('exam_proctoring_id', $ids)->delete();
        ExamProctoring::whereIn('id', $ids)->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Đã xóa ' . count($ids) . ' lịch gác thi và gửi email thông báo cho giảng viên']);
        }

        return redirect()->back()->with('success', 'Đã xóa ' . count($ids) . ' lịch gác thi và gửi email thông báo cho giảng viên.');
    }
    public function phanconggacthi()
{
    $user = Auth::user();
    if (!$user) return redirect()->route('login');

    // Lấy danh sách exam thuộc trường
    $exams = Exam::with(['room','academicYear'])
        ->whereHas('academicYear', fn($q)=>$q->where('university_id', $user->university_id))
        ->orderBy('exam_start')
        ->paginate(10);

    // Map sang danh sách "ca thi" là exam_proctorings (đảm bảo luôn có record)
    $caThis = $exams->getCollection()->map(function($exam){
        $ep = ExamProctoring::firstOrCreate(
            ['exam_id' => $exam->id],
            [
                'room_id' => $exam->room_id,
                'exam_start' => $exam->getOriginal('exam_start'),
                'exam_end'   => $exam->getOriginal('exam_end'),
                'assignment_type' => 'thuky',
                'assigned_proctors' => 0,
                'assigned_assistants' => 0,
            ]
        );

        // gắn thêm info để view render cho tiện
        $ep->room_name = $exam->room?->name ?? '---';
        $ep->exam_start_view = $exam->exam_start;
        $ep->exam_end_view   = $exam->exam_end;
        return $ep;
    });

    return view('admin.thongtindotthi.phanconggacthi', compact('caThis'));
}
public function updateSecretaryUser(Request $request, $id)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

    $request->validate([
        'secretary_user_id' => 'nullable|integer|exists:users,id'
    ]);

    $ep = ExamProctoring::with('exam.academicYear')->findOrFail($id);
    if (!$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success'=>false,'message'=>'Ca thi không thuộc quyền'], 403);
    }

    $ep->secretary_user_id = $request->secretary_user_id ?: null;
    $ep->save();

    return response()->json(['success'=>true,'message'=>'Đã lưu user thư ký']);
}


// Lấy danh sách giảng viên khả dụng theo ca thi (dùng cho modal bầu thư ký)
public function getAvailableLectures($examProctoringId)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    $caThi = ExamProctoring::with(['exam.academicYear'])
        ->findOrFail($examProctoringId);

    // Chỉ cho phép xem ca thi thuộc trường của user
    if (!$caThi->exam || !$caThi->exam->academicYear || $caThi->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success' => false, 'message' => 'Ca thi không thuộc quyền quản lý của bạn'], 403);
    }

    $examStart = Carbon::parse($caThi->exam->exam_start);
    $examEnd   = Carbon::parse($caThi->exam->exam_end);

    // Giảng viên bận dạy
    $busyTeachingIds = TeachingDuty::where(function($q) use ($examStart, $examEnd){
        $q->whereBetween('start_time', [$examStart, $examEnd])
          ->orWhereBetween('end_time', [$examStart, $examEnd])
          ->orWhere(function($q2) use ($examStart, $examEnd){
              $q2->where('start_time','<=',$examStart)
                 ->where('end_time','>=',$examEnd);
          });
    })->pluck('lecture_id');

    // Giảng viên đã phân công gác TRÙNG GIỜ nhưng ở ca thi khác
    $busyProctoringIds = ExamLecture::join('exam_proctorings','exam_lectures.exam_proctoring_id','=','exam_proctorings.id')
        ->join('exams','exam_proctorings.exam_id','=','exams.id')
        ->where('exam_proctorings.id', '!=', $examProctoringId) // ❗ bỏ qua chính ca thi đang sửa
        ->where(function($q) use ($examStart, $examEnd){
            $q->whereBetween('exams.exam_start', [$examStart, $examEnd])
              ->orWhereBetween('exams.exam_end', [$examStart, $examEnd])
              ->orWhere(function($q2) use ($examStart, $examEnd){
                  $q2->where('exams.exam_start','<=',$examStart)
                     ->where('exams.exam_end','>=',$examEnd);
              });
        })->pluck('exam_lectures.lecture_id');

    $unavailableIds = $busyTeachingIds->merge($busyProctoringIds)->unique();

    // Chỉ lấy GV thuộc trường của user
    $availableLectures = Lecture::where('university_id', $user->university_id)
        ->whereNotIn('id', $unavailableIds)
        ->orderBy('full_name')
        ->get(['id','lecturer_code','full_name','email','phone']);

    return response()->json($availableLectures);
}
    public function getProctoringJson($id)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

    $ep = ExamProctoring::with([
        'exam.course','exam.room','exam.semester','exam.academicYear',
        'lectures' => function($q){
            $q->select('lectures.id','lecturer_code','full_name','email','phone');
        },
        'secretaryUser:id,name,email' // nhớ tạo relation ở model (bước 3)
    ])->find($id);

    if (!$ep || !$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success'=>false,'message'=>'Không tồn tại hoặc không thuộc quyền'], 404);
    }

    $exam = $ep->exam;

    $lectures = $ep->lectures->map(function($l){
        $attendanceStatus = $l->pivot->attendance_status ?? null;
        $checked = $attendanceStatus === 'completed';

        $checkedTime = null;
        if (!empty($l->pivot->attendance_time)) {
            try { $checkedTime = Carbon::parse($l->pivot->attendance_time)->format('d/m/Y H:i'); }
            catch (\Exception $e) { $checkedTime = $l->pivot->attendance_time; }
        }

        return [
            'id'              => $l->id,
            'lecturer_code'   => $l->lecturer_code,
            'full_name'       => $l->full_name,
            'email'           => $l->email,
            'phone'           => $l->phone,
            'assignment_type' => $l->pivot->assignment_type ?? 'thuky',
            'checked_in'      => $checked,
            'note'            => $l->pivot->attendance_note ?? null,
            'checked_in_time' => $checkedTime,
        ];
    })->values();

    return response()->json([
        'success' => true,
        'data' => [
            'id' => $ep->id, // exam_proctorings.id
            'exam_proctoring_id' => $ep->id,
            'exam_id' => $ep->exam_id, // exams.id (thật)
            'exam_name' => optional($exam->course)->course_name ?? $exam->exam_name ?? '-',
            'room_name' => optional($exam->room)->name ?? '-',
            'exam_start' => $exam->exam_start ? Carbon::parse($exam->exam_start)->format('d/m/Y H:i') : null,
            'exam_end'   => $exam->exam_end ? Carbon::parse($exam->exam_end)->format('d/m/Y H:i') : null,
            'assignment_type' => $ep->assignment_type ?? 'thuky',

            'secretary_user_id' => $ep->secretary_user_id,
            'secretary_user_name' => optional($ep->secretaryUser)->name,

            'lectures' => $lectures,
        ]
    ]);
}

public function getAvailableUsers($examProctoringId)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

    $ep = ExamProctoring::with('exam.academicYear')->findOrFail($examProctoringId);
    if (!$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success'=>false,'message'=>'Ca thi không thuộc quyền'], 403);
    }

    $users = \App\Models\User::query()
    ->select('id','name','email')
    ->where('status_id', 1)   // hoặc giá trị “active” thật của anh
    ->orderBy('name')
    ->get();

    return response()->json($users);
}
public function saveSecretaryAssignments(Request $request, $id = null)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

    $request->validate([
        'exam_proctoring_id' => 'required|integer|exists:exam_proctorings,id',
        'lecture_ids'        => 'array',
        'lecture_ids.*'      => 'integer|exists:lectures,id',
        'secretary_user_id'  => 'nullable|integer|exists:users,id',
        'assignment_type'    => 'required|in:thuky,chinh,phu,dubi',
    ]);

    $epId = (int)$request->exam_proctoring_id;

    // nếu update/{id} thì ép đúng id
    if ($id !== null && (int)$id !== $epId) {
        return response()->json(['success'=>false,'message'=>'Sai id ca thi'], 422);
    }

    $ep = ExamProctoring::with(['exam.academicYear'])->findOrFail($epId);

    if (!$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success'=>false,'message'=>'Ca thi không thuộc quyền'], 403);
    }

    // 1) Lưu user thư ký (1 người)
    $ep->secretary_user_id = $request->secretary_user_id ?: null;
    $ep->assignment_type = $request->assignment_type; // optional: lưu type hiện tại
    $ep->save();

    // 2) Lưu danh sách GV vào pivot theo assignment_type
    $type = $request->assignment_type;
    $exam = $ep->exam;
    $startRaw = $exam->getOriginal('exam_start');
    $endRaw   = $exam->getOriginal('exam_end');

    // reset nhóm type đang chỉnh
    ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('assignment_type', $type)
        ->delete();

    $added = 0;
    foreach (($request->lecture_ids ?? []) as $lid) {
        $lid = (int)$lid;
        if (!$lid) continue;

        // lọc giảng viên cùng trường
        $okLecture = Lecture::where('id',$lid)->where('university_id',$user->university_id)->exists();
        if (!$okLecture) continue;

        // check trùng lịch
        if ($this->lecturerHasConflict($lid, $startRaw, $endRaw, $ep->id)) continue;

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id' => $lid,
            'assignment_type' => $type,
        ]);
        $added++;
    }

    // 3) cập nhật bộ đếm
    $ep->assigned_proctors = ExamLecture::where('exam_proctoring_id', $ep->id)->count();
    $ep->save();

    return response()->json(['success'=>true,'message'=>"Đã lưu. Thêm {$added} GV."]);
}

public function updateSecretaryAssignments(Request $request, $id)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    $request->validate([
        // exam_id gửi lên vẫn là exam_proctoring_id, nhưng id trong URL cũng chính là nó
        'exam_id'                => 'required|integer|in:'.$id,
        'lecture_ids'            => 'required|array|min:1',
        'lecture_ids.*.id'       => 'required|integer|exists:lectures,id',
        'lecture_ids.*.type'     => 'nullable|string|in:thuky,chinh,phu,dubi',
        'assignment_type'        => 'required|string|in:thuky,chinh,phu,dubi',
    ]);

    $ep = ExamProctoring::with(['exam.academicYear'])
        ->findOrFail($id);

    if (!$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success' => false, 'message' => 'Ca thi không thuộc quyền quản lý của bạn'], 403);
    }

    $exam     = $ep->exam;
    $startRaw = $exam->getOriginal('exam_start');
    $endRaw   = $exam->getOriginal('exam_end');
    $targetType = $request->assignment_type;

    // Xóa hết các phân công của type đang sửa
    ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('assignment_type', $targetType)
        ->delete();

    $added = 0;

    foreach ($request->lecture_ids as $item) {
        $lectureId = (int) ($item['id'] ?? 0);
        if (!$lectureId) continue;

        // kiểm tra trùng lịch (bỏ qua ca hiện tại)
        if ($this->lecturerHasConflict($lectureId, $startRaw, $endRaw, $ep->id)) {
            continue;
        }

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id'         => $lectureId,
            'assignment_type'    => $targetType,
        ]);

        $added++;
    }

    // Cập nhật lại tổng số giảng viên đã phân công
    $totalAssigned = ExamLecture::where('exam_proctoring_id', $ep->id)->count();
    $ep->update([
        'assigned_proctors' => $totalAssigned,
    ]);

    return response()->json([
        'success' => true,
        'message' => "Đã cập nhật phân công ({$targetType}) cho ca thi. Đã thêm {$added} giảng viên."
    ]);
}
public function storeSecretary(Request $request)
{
    $user = Auth::user();
    if (!$user) return response()->json(['success'=>false,'message'=>'Bạn chưa đăng nhập'], 401);

    $request->validate([
        'exam_id' => 'required|exists:exams,id',
        'lecture_ids' => 'array',
        'secretary_user_id' => 'nullable|integer',
        'assignment_type' => 'required|in:thuky,chinh,phu,dubi',
    ]);

    // 1) Check exam thuộc trường
    $exam = Exam::with('academicYear')
        ->whereHas('academicYear', fn($q)=>$q->where('university_id', $user->university_id))
        ->findOrFail($request->exam_id);

    // 2) Tạo / lấy ca thi (exam_proctorings) tương ứng exam
    $ep = ExamProctoring::firstOrCreate(
        ['exam_id' => $exam->id],
        [
            'room_id' => $exam->room_id,
            'exam_start' => $exam->getOriginal('exam_start'),
            'exam_end' => $exam->getOriginal('exam_end'),
            'assignment_type' => 'thuky',
            'assigned_proctors' => 0,
            'assigned_assistants' => 0,
        ]
    );

    // 3) Lưu user thư ký (1 người)
    $ep->secretary_user_id = $request->secretary_user_id;
    $ep->save();

    // 4) Lưu GV (nhiều người) vào exam_lectures theo assignment_type
    $type = $request->assignment_type;

    // Xoá nhóm type đang chỉnh (nếu anh muốn “set lại” đúng như modal)
    ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('assignment_type', $type)
        ->delete();

    $added = 0;
    $startRaw = $exam->getOriginal('exam_start');
    $endRaw   = $exam->getOriginal('exam_end');

    foreach (($request->lecture_ids ?? []) as $lid) {
        $lid = (int)$lid;
        if (!$lid) continue;

        if ($this->lecturerHasConflict($lid, $startRaw, $endRaw, $ep->id)) continue;

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id' => $lid,
            'assignment_type' => $type,
        ]);
        $added++;
    }

    $ep->assigned_proctors = ExamLecture::where('exam_proctoring_id', $ep->id)->count();
    $ep->save();

    return response()->json(['success'=>true,'message'=>"Đã lưu thư ký. Thêm {$added} GV."]);
}

public function storeSecretaryAssignments(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    $request->validate([
        // Lưu ý: exam_id ở đây là exam_proctoring_id
        'exam_id'                => 'required|integer|exists:exam_proctorings,id',
        'lecture_ids'            => 'required|array|min:1',
        'lecture_ids.*.id'       => 'required|integer|exists:lectures,id',
        'lecture_ids.*.type'     => 'nullable|string|in:thuky,chinh,phu,dubi',
        'assignment_type'        => 'required|string|in:thuky,chinh,phu,dubi',
    ]);

    $ep = ExamProctoring::with(['exam.academicYear'])
        ->findOrFail($request->exam_id);

    if (!$ep->exam || !$ep->exam->academicYear || $ep->exam->academicYear->university_id != $user->university_id) {
        return response()->json(['success' => false, 'message' => 'Ca thi không thuộc quyền quản lý của bạn'], 403);
    }

    $exam     = $ep->exam;
    $startRaw = $exam->getOriginal('exam_start');
    $endRaw   = $exam->getOriginal('exam_end');

    $added = 0;

    foreach ($request->lecture_ids as $item) {
        $lectureId = (int) ($item['id'] ?? 0);
        if (!$lectureId) continue;

        $type = $item['type'] ?? $request->assignment_type;

        // Nếu đã tồn tại trong ca thi -> bỏ qua
        $exists = ExamLecture::where('exam_proctoring_id', $ep->id)
            ->where('lecture_id', $lectureId)
            ->where('assignment_type', $type)
            ->exists();

        if ($exists) {
            continue;
        }

        // Kiểm tra trùng lịch (bỏ qua chính ca thi này)
        if ($this->lecturerHasConflict($lectureId, $startRaw, $endRaw, $ep->id)) {
            continue;
        }

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id'         => $lectureId,
            'assignment_type'    => $type,
        ]);

        $added++;
    }

    // Cập nhật lại tổng số giảng viên đã phân công (cho dễ thống kê)
    $totalAssigned = ExamLecture::where('exam_proctoring_id', $ep->id)->count();
    $ep->update([
        'assigned_proctors' => $totalAssigned,
    ]);

    return response()->json([
        'success' => true,
        'message' => $added > 0
            ? "Đã thêm {$added} giảng viên vào ca thi."
            : "Không có giảng viên nào được thêm (có thể do trùng lịch hoặc đã tồn tại)."
    ]);
}

public function getProctoringDetail($id)
{
    $ep = ExamProctoring::with([
        'exam.course',
        'exam.room',
        'lectures' => function ($q) {
            // Lấy luôn các cột cần từ bảng lectures
            $q->select('lectures.id', 'lecturer_code', 'full_name', 'email', 'phone');
        }
    ])->findOrFail($id);

    // Map status code -> label (tuỳ anh muốn gắn nhãn gì)
    $statusLabel = function (?string $status) {
        return match ($status) {
            'completed'   => 'Đã điểm danh',
            'in_progress' => 'Đang điểm danh',
            'absent'      => 'Vắng',
            default       => 'Chưa điểm danh',
        };
    };

    $formatTime = function ($time) {
        if (!$time) return null;
        try {
            return \Carbon\Carbon::parse($time)->format('d/m/Y H:i');
        } catch (\Exception $e) {
            return null;
        }
    };

    $proctors = $ep->lectures
        ->filter(fn ($l) => ($l->pivot->assignment_type ?? 'giangvien') === 'giangvien')
        ->map(function ($l) use ($statusLabel, $formatTime) {
            return [
                'id'                      => $l->id,
                'full_name'               => $l->full_name,
                'lecturer_code'           => $l->lecturer_code,
                'email'                   => $l->email,
                'phone'                   => $l->phone,
                'attendance_status'       => $l->pivot->attendance_status ?? null,
                'attendance_status_label' => $statusLabel($l->pivot->attendance_status ?? null),
                'attendance_note'         => $l->pivot->attendance_note ?? null,
                'attendance_time'         => $formatTime($l->pivot->attendance_time ?? null),
            ];
        })
        ->values();

    $assistants = $ep->lectures
        ->filter(fn ($l) => ($l->pivot->assignment_type ?? '') === 'trothong')
        ->map(function ($l) use ($statusLabel, $formatTime) {
            return [
                'id'                      => $l->id,
                'full_name'               => $l->full_name,
                'lecturer_code'           => $l->lecturer_code,
                'email'                   => $l->email,
                'phone'                   => $l->phone,
                'attendance_status'       => $l->pivot->attendance_status ?? null,
                'attendance_status_label' => $statusLabel($l->pivot->attendance_status ?? null),
                'attendance_note'         => $l->pivot->attendance_note ?? null,
                'attendance_time'         => $formatTime($l->pivot->attendance_time ?? null),
            ];
        })
        ->values();

    return response()->json([
        'success' => true,
        'data' => [
            'exam_id'            => $ep->exam_id,
            'exam_name'          => optional($ep->exam->course)->course_name ?? $ep->exam->exam_name ?? '-',
            'room_name'          => optional($ep->exam->room)->name,
            'exam_start'         => $ep->exam->exam_start,
            'exam_end'           => $ep->exam->exam_end,
            'assignment_type'    => $ep->assignment_type ?? 'chinh',
            'lectures'           => $ep->lectures->pluck('id')->toArray(),
            'proctors'           => $proctors,
            'assistants'         => $assistants,
            'required_proctors'  => $ep->required_proctors ?? 1,
            'required_assistants'=> $ep->required_assistants ?? 0,
        ]
    ]);
}


    // Thêm giảng viên vào ca thi (proctor/assistant)
    public function addLectureToProctoring(Request $request, $id)
{
    $request->validate([
        'lecture_id' => 'required|exists:lectures,id',
        'role' => 'required|in:proctor,assistant'
    ]);

    $ep = ExamProctoring::with('exam')->findOrFail($id);
    $lectureId = (int) $request->lecture_id;
    $role = $request->role;

    // Kiểm tra trùng lịch
    $exam = $ep->exam;
    $start = $exam->getOriginal('exam_start');
    $end   = $exam->getOriginal('exam_end');
    if ($this->lecturerHasConflict($lectureId, $start, $end, $ep->id)) {
        return response()->json(['success'=>false,'message'=>'Giảng viên đang bận trong khung giờ này.'], 422);
    }

    // Không thêm trùng
    $exists = ExamLecture::where('exam_proctoring_id',$ep->id)->where('lecture_id',$lectureId)->exists();
    if ($exists) {
        return response()->json(['success'=>false,'message'=>'Giảng viên đã có trong danh sách.'], 409);
    }

    // Giới hạn theo chỉ tiêu
    $currentProctors   = ExamLecture::where('exam_proctoring_id',$ep->id)->where('assignment_type','giangvien')->count();
    $currentAssistants = ExamLecture::where('exam_proctoring_id',$ep->id)->where('assignment_type','trothong')->count();

    if ($role === 'proctor') {
        $required = $ep->required_proctors ?? 1;
        if ($currentProctors >= $required) {
            return response()->json(['success'=>false,'message'=>'Đã đủ số lượng giảng viên coi thi.'], 422);
        }

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id'         => $lectureId,
            'assignment_type'    => 'giangvien'
        ]);
        $ep->update([
            'assigned_proctors' => $currentProctors + 1,
            'lecture_id'        => $ep->lecture_id ?: $lectureId
        ]);

    } else { // assistant
        $required = $ep->required_assistants ?? 0;
        if ($required <= 0) {
            return response()->json(['success'=>false,'message'=>'Không có số lượng thanh tra cần.'], 422);
        }
        if ($currentAssistants >= $required) {
            return response()->json(['success'=>false,'message'=>'Đã đủ số lượng thanh tra.'], 422);
        }

        ExamLecture::create([
            'exam_proctoring_id' => $ep->id,
            'lecture_id'         => $lectureId,
            'assignment_type'    => 'trothong'
        ]);
        $ep->update(['assigned_assistants' => $currentAssistants + 1]);
    }

    // 🔔 Gửi email cho người vừa được thêm (dù là GV hay TT)
    try {
        $justAdded = Lecture::select('id','full_name','email')->find($lectureId);
        if ($justAdded) {
            $this->sendAssignmentEmail($ep->fresh(['exam.course','exam.room']), $justAdded);
        }
    } catch (\Exception $e) {
        Log::error("Lỗi gửi email khi thêm vào ca thi (ep_id={$ep->id}, lecture_id={$lectureId}): ".$e->getMessage());
        // vẫn trả success cho UI, chỉ log lỗi mail
    }

    return response()->json(['success'=>true]);
}


// Lưu mới
public function storeProctoring(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->back()->with('error', 'Bạn chưa đăng nhập');
    }

    $request->validate([
        'exam_id'=>'required|exists:exams,id',
        'lecture_ids'=>'required|array',
        'assignment_type'=>'required|string'
    ]);

    // Kiểm tra kỳ thi thuộc trường của user đăng nhập
    $exam = Exam::with('academicYear')
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->find($request->exam_id);

    if (!$exam) {
        return redirect()->back()->with('error', 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn');
    }

    $ep = ExamProctoring::create([
        'exam_id'=>$request->exam_id,
        'room_id'=>$exam->room_id ?? null,
        'exam_date'=>$exam->exam_start,
        'exam_time'=>'', // có thể tùy chỉnh
        'assignment_type'=>$request->assignment_type
    ]);

    $assignedAny = false;
    foreach($request->lecture_ids as $lid){
        if (!$this->lecturerHasConflict($lid, $exam->exam_start, $exam->exam_end)) {
            ExamLecture::create([
                'exam_proctoring_id'=>$ep->id,
                'lecture_id'=>$lid
            ]);
            $assignedAny = true;
        }
    }

    if (!$assignedAny) {
        $ep->delete();
        return redirect()->back()->with('warning', 'Không có giảng viên khả dụng trong khung giờ này.');
    }

    // Cập nhật số lượng đã phân công và gán lecture_id đại diện (giám thị 1 nếu có)
    $assignedCount = ExamLecture::where('exam_proctoring_id', $ep->id)->count();
    $firstLecture = ExamLecture::where('exam_proctoring_id', $ep->id)->orderBy('id')->first();
    $ep->update([
        'assigned_proctors' => $assignedCount,
        'lecture_id' => $firstLecture?->lecture_id,
    ]);

    return redirect()->back()->with('success', 'Thêm lịch gác thi thành công!');
}

// Update
public function updateProctoring(Request $request,$id)
{
    $user = Auth::user();
    if (!$user) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }
        return redirect()->back()->with('error', 'Bạn chưa đăng nhập');
    }

    $request->validate([
        'exam_id'=>'required|exists:exams,id',
        'sl_gv_can' => 'required|integer|min:1|max:10',
        'sl_tt_can' => 'required|integer|min:0|max:10',
        'main_teacher_id' => 'required|exists:lectures,id',
    ], [
        'exam_id.required' => 'Vui lòng chọn kỳ thi.',
        'sl_gv_can.required' => 'Vui lòng chọn số lượng giảng viên cần.',
        'sl_gv_can.integer' => 'Số lượng giảng viên phải là số nguyên.',
        'sl_gv_can.min' => 'Số lượng giảng viên tối thiểu là 1.',
        'sl_gv_can.max' => 'Số lượng giảng viên tối đa là 10.',
        'sl_tt_can.required' => 'Vui lòng chọn số lượng thanh tra cần.',
        'sl_tt_can.integer' => 'Số lượng thanh tra phải là số nguyên.',
        'sl_tt_can.min' => 'Số lượng thanh tra tối thiểu là 0.',
        'sl_tt_can.max' => 'Số lượng thanh tra tối đa là 10.',
        'main_teacher_id.required' => 'Vui lòng chọn giảng viên chủ nhiệm.',
        'main_teacher_id.exists' => 'Giảng viên được chọn không tồn tại.',
    ]);

    // Kiểm tra kỳ thi thuộc trường của user đăng nhập
    $exam = Exam::with('academicYear')
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->find($request->exam_id);

    if (!$exam) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn'], 403);
        }
        return redirect()->back()->with('error', 'Kỳ thi không tồn tại hoặc không thuộc quyền quản lý của bạn');
    }

    $ep = ExamProctoring::findOrFail($id);
    
    // Kiểm tra lịch gác thi này thuộc trường của user
    $existingExam = $ep->exam;
    if (!$existingExam || !$existingExam->academicYear || $existingExam->academicYear->university_id != $user->university_id) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Lịch gác thi này không thuộc quyền quản lý của bạn'], 403);
        }
        return redirect()->back()->with('error', 'Lịch gác thi này không thuộc quyền quản lý của bạn');
    }

    // Kiểm tra giảng viên chủ nhiệm thuộc trường của user
    $mainTeacher = Lecture::where('id', $request->main_teacher_id)
        ->where('university_id', $user->university_id)
        ->first();

    if (!$mainTeacher) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Giảng viên chủ nhiệm không tồn tại hoặc không thuộc trường của bạn'], 403);
        }
        return redirect()->back()->with('error', 'Giảng viên chủ nhiệm không tồn tại hoặc không thuộc trường của bạn');
    }

    // Kiểm tra trùng lịch cho giảng viên mới (bỏ qua chính lịch đang sửa)
    $examStart = $exam->getOriginal('exam_start');
    $examEnd = $exam->getOriginal('exam_end');
    if ($this->lecturerHasConflict($request->main_teacher_id, $examStart, $examEnd, $id)) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Giảng viên được chọn đang bận trong khung giờ này. Vui lòng chọn giảng viên khác.'], 422);
        }
        return redirect()->back()->with('error', 'Giảng viên được chọn đang bận trong khung giờ này. Vui lòng chọn giảng viên khác.');
    }

    // Cập nhật thông tin
    $ep->update([
        'exam_id' => $request->exam_id,
        'lecture_id' => $request->main_teacher_id, // đồng bộ lecture_id trên exam_proctorings
        'required_proctors' => $request->sl_gv_can,
        'required_assistants' => $request->sl_tt_can,
    ]);

    // Lấy giảng viên cũ để so sánh
    $oldLectures = $ep->lectures->pluck('id')->toArray();
    $newLectureId = $request->main_teacher_id;
    
    // Xóa cũ + thêm mới giảng viên chủ nhiệm
    ExamLecture::where('exam_proctoring_id',$id)->delete();
    ExamLecture::create([
        'exam_proctoring_id'=>$id,
        'lecture_id'=>$request->main_teacher_id,
        'assignment_type' => 'chinh',
    ]);

    // Cập nhật số lượng đã phân công
    $assignedCount = ExamLecture::where('exam_proctoring_id', $id)->count();
    $ep->update([
        'assigned_proctors' => $assignedCount,
    ]);

    // Gửi email nếu có thay đổi giảng viên
    if (!in_array($newLectureId, $oldLectures)) {
        try {
            $this->sendAssignmentEmail($ep->fresh(['exam.course', 'exam.room']), $mainTeacher);
        } catch (\Exception $e) {
            Log::error('Lỗi gửi email khi cập nhật phân công gác thi: ' . $e->getMessage());
        }
    }

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json(['success' => true, 'message' => 'Cập nhật lịch gác thi thành công!']);
    }

    return redirect()->back()->with('success', 'Cập nhật lịch gác thi thành công!');

}
public function autoAssignProctors(Request $request)
{
    $user = Auth::user();
    $count = max(0, (int) ($request->input('count', 0)));
    $scope = $request->input('scope', 'selected'); // selected|all
    $selectedIds = collect($request->input('selected_ids', []))->map(fn($v)=>(int)$v)->filter()->values();
    // 1) Tạo exam_proctorings cho các kỳ thi chưa có ca gác thi
    $examsWithoutProctoring = Exam::with(['academicYear','room'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->whereDoesntHave('examProctorings')
        ->orderBy('exam_start', 'asc')
        ->when($count > 0, fn($q)=>$q->limit($count))
        ->get();

    foreach ($examsWithoutProctoring as $exam) {
        $examStart = $exam->getOriginal('exam_start');
        $examEnd = $exam->getOriginal('exam_end');
        ExamProctoring::create([
            'exam_id' => $exam->id,
            'room_id' => $exam->room_id ?? null,
            'exam_start' => $examStart,
            'exam_end' => $examEnd,
            'required_proctors' => 1,
            'required_assistants' => 0,
            'expected_students' => $exam->expected_students ?? 0,
            'assignment_type' => 'chinh',
            'assigned_proctors' => 0,
            'assigned_assistants' => 0,
        ]);
    }

    // 2) Lấy các ca thi chưa có đủ giảng viên để tự động phân công
    $unassignedProctorings = ExamProctoring::with('exam', 'lectures')
        ->whereHas('exam', function($q) use ($user){
            $q->whereHas('academicYear', fn($q2)=>$q2->where('university_id', $user->university_id));
        })
        ->where(function($q){
            $q->whereNull('assigned_proctors')
              ->orWhereColumn('assigned_proctors', '<', 'required_proctors')
              ->orWhereDoesntHave('lectures');
        })
        ->when($scope === 'selected' && $selectedIds->isNotEmpty(), fn($q)=>$q->whereIn('id', $selectedIds))
        ->orderBy('exam_start')
        ->get();

    // Nếu không có ca thi nào
    if ($unassignedProctorings->isEmpty()) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Không có ca thi nào cần tự động phân công.']);
        }
        return redirect()->back()->with('warning', 'Không có ca thi nào cần tự động phân công.');
    }

    $assignedCount = 0;
    $skippedCount = 0;

    foreach ($unassignedProctorings as $ep) {
        $exam = $ep->exam;
        if (!$exam) continue;

        $examStart = Carbon::parse($exam->exam_start);
        $examEnd = Carbon::parse($exam->exam_end);

        $requiredProctors = $ep->required_proctors ?? 1;
        $requiredAssistants = $ep->required_assistants ?? 0;
        $currentProctors = ExamLecture::where('exam_proctoring_id', $ep->id)->where('assignment_type','giangvien')->count();
        $currentAssistants = ExamLecture::where('exam_proctoring_id', $ep->id)->where('assignment_type','trothong')->count();

        $busyTeachingIds = TeachingDuty::where(function($q) use ($examStart, $examEnd){
            $q->whereBetween('start_time', [$examStart, $examEnd])
              ->orWhereBetween('end_time', [$examStart, $examEnd])
              ->orWhere(function($q2) use ($examStart, $examEnd){
                  $q2->where('start_time','<=',$examStart)
                     ->where('end_time','>=',$examEnd);
              });
        })->pluck('lecture_id');

        $busyProctoringIds = ExamLecture::join('exam_proctorings','exam_lectures.exam_proctoring_id','=','exam_proctorings.id')
            ->join('exams','exam_proctorings.exam_id','=','exams.id')
            ->where(function($q) use ($examStart, $examEnd){
                $q->whereBetween('exams.exam_start', [$examStart, $examEnd])
                  ->orWhereBetween('exams.exam_end', [$examStart, $examEnd])
                  ->orWhere(function($q2) use ($examStart, $examEnd){
                      $q2->where('exams.exam_start','<=',$examStart)
                         ->where('exams.exam_end','>=',$examEnd);
                  });
            })->pluck('exam_lectures.lecture_id');

        $unavailableIds = $busyTeachingIds->merge($busyProctoringIds)->unique();

        $availableLectures = Lecture::where('university_id', $user->university_id)
        ->whereNotIn('id', $unavailableIds)
        ->orderBy('full_name')
        ->get();


        if ($availableLectures->count() < max(0, ($requiredProctors - $currentProctors)) + max(0, ($requiredAssistants - $currentAssistants))) {
            $skippedCount++;
            continue; // Không đủ giảng viên
        }

        // Chỉ lấy phần còn thiếu
        $needProctors = max(0, $requiredProctors - $currentProctors);
        $needAssistants = max(0, $requiredAssistants - $currentAssistants);

        $proctorLectures = $availableLectures->take($needProctors);
        $assistantLectures = $availableLectures->slice($needProctors)->take($needAssistants);

        foreach ($proctorLectures as $lecture) {
            ExamLecture::create([
                'exam_proctoring_id' => $ep->id,
                'lecture_id' => $lecture->id,
                'assignment_type' => 'giangvien'
            ]);
        }

        foreach ($assistantLectures as $lecture) {
            ExamLecture::create([
                'exam_proctoring_id' => $ep->id,
                'lecture_id' => $lecture->id,
                'assignment_type' => 'trothong'
            ]);
        }

        // Cập nhật bộ đếm đã phân công
        $newProctorsCount = $currentProctors + $proctorLectures->count();
        $newAssistantsCount = $currentAssistants + $assistantLectures->count();
        $firstLecture = ExamLecture::where('exam_proctoring_id', $ep->id)->orderBy('id')->first();
        $ep->update([
            'assigned_proctors' => $newProctorsCount,
            'assigned_assistants' => $newAssistantsCount,
            'lecture_id' => $firstLecture?->lecture_id,
        ]);

        $assignedCount++;
    }

    $message = "Đã tự động xếp lịch gác thi cho $assignedCount ca thi.";
    if ($skippedCount > 0) {
        $message .= " Có $skippedCount ca chưa đủ giảng viên nên chưa thể xếp.";
    }

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json(['success' => true, 'message' => $message]);
    }
    return redirect()->back()->with('success', $message);
}

    // Wrapper để giữ compatibility với route lichgacthi.autoSchedule
    public function autoSchedule(Request $request)
    {
        return $this->autoAssignProctors($request);
    }

// Xóa nhiều
/*public function destroyMultiple(Request $request)
{
    $ids = $request->ids ?? [];
    if(!$ids) return response()->json(['success'=>false,'message'=>'Chưa chọn mục']);
    ExamLecture::whereIn('exam_proctoring_id',$ids)->delete();
    ExamProctoring::whereIn('id',$ids)->delete();
    return response()->json(['success'=>true]);
}
*/
// Xóa giảng viên khỏi ca thi (proctor/assistant)
public function removeLectureFromProctoring(Request $request, $id)
{
    $request->validate([
        'lecture_id' => 'required|exists:lectures,id',
        'role'       => 'required|in:proctor,assistant',
    ]);

    $ep = ExamProctoring::with('exam')->findOrFail($id);
    $lectureId = (int) $request->lecture_id;
    $role = $request->role;

    // Map role UI -> assignment_type trong bảng exam_lectures
    $assignmentType = $role === 'proctor' ? 'giangvien' : 'trothong';

    // Tìm record trong exam_lectures
    $examLecture = ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('lecture_id', $lectureId)
        ->where('assignment_type', $assignmentType)
        ->first();

    if (!$examLecture) {
        return response()->json([
            'success' => false,
            'message' => 'Không tìm thấy phân công để xóa.'
        ], 404);
    }

    // Xóa phân công
    $examLecture->delete();

    // Cập nhật lại bộ đếm
    $currentProctors = ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('assignment_type', 'giangvien')
        ->count();

    $currentAssistants = ExamLecture::where('exam_proctoring_id', $ep->id)
        ->where('assignment_type', 'trothong')
        ->count();

    // Nếu giảng viên bị xóa đang là lecture_id đại diện trên exam_proctorings
    if ((int)$ep->lecture_id === $lectureId) {
        $newFirst = ExamLecture::where('exam_proctoring_id', $ep->id)
            ->orderBy('id')
            ->first();

        $ep->lecture_id = $newFirst?->lecture_id; // có thể null nếu không còn ai
    }

    $ep->assigned_proctors   = $currentProctors;
    $ep->assigned_assistants = $currentAssistants;
    $ep->save();

    // (Nếu anh muốn có thể gửi mail thông báo hủy riêng 1 GV ở đây,
    // dùng lại hàm sendCancellationEmail($ep, $lecture))

    return response()->json([
        'success' => true,
        'message' => 'Đã xóa giảng viên khỏi ca thi.'
    ]);
}

public function getExamsList()
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập']);
    }
    $exams = Exam::with(['course', 'room', 'semester', 'academicYear'])
        ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
        ->select('id', 'exam_name', 'exam_code', 'exam_start', 'exam_end')
        ->orderBy('exam_start', 'asc')
        ->get();
    return response()->json(['success' => true, 'data' => $exams]);
}

    public function getAvailableLecturesByExam($examId)
    {
        $user = Auth::user();
        $exam = Exam::with('academicYear')
            ->whereHas('academicYear', fn($q) => $q->where('university_id', $user->university_id))
            ->findOrFail($examId);

        $start = Carbon::parse($exam->getOriginal('exam_start'));
        $end = Carbon::parse($exam->getOriginal('exam_end'));

        $busyTeachingIds = TeachingDuty::where(function($q) use ($start, $end){
            $q->whereBetween('start_time', [$start, $end])
              ->orWhereBetween('end_time', [$start, $end])
              ->orWhere(function($q2) use ($start, $end){
                  $q2->where('start_time','<=',$start)->where('end_time','>=',$end);
              });
        })->pluck('lecture_id');

        $busyProctoringIds = ExamLecture::join('exam_proctorings','exam_lectures.exam_proctoring_id','=','exam_proctorings.id')
            ->join('exams','exam_proctorings.exam_id','=','exams.id')
            ->where(function($q) use ($start, $end){
                $q->whereBetween('exams.exam_start', [$start, $end])
                  ->orWhereBetween('exams.exam_end', [$start, $end])
                  ->orWhere(function($q2) use ($start, $end){
                      $q2->where('exams.exam_start','<=',$start)
                         ->where('exams.exam_end','>=',$end);
                  });
            })->pluck('exam_lectures.lecture_id');

        $unavailableIds = $busyTeachingIds->merge($busyProctoringIds)->unique();

        $availableLectures = Lecture::where('university_id', $user->university_id)
            ->whereNotIn('id', $unavailableIds)
            ->orderBy('full_name')
            ->get(['id','full_name']);

        return response()->json(['success' => true, 'data' => $availableLectures]);
    }
    private function mailSender(): array
{
    $u = Auth::user();
    $fallback = config('mail.from');

    return [
        $u->email ?? $fallback['address'] ?? null,
        $u->name  ?? $fallback['name']    ?? null,
    ];
}

    private function sendAssignmentEmail($examProctoring, $lecture)
{
    // 1) Gom danh sách email người nhận từ trường email của giảng viên
    $emails = [];
    if (!empty($lecture->email)) {
        $candidates = preg_split('/[;,\s]+/', (string) $lecture->email, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($candidates as $addr) {
            $addr = trim($addr);
            if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $addr;
            }
        }
    }
    if (empty($emails)) {
        // Không có email hợp lệ -> bỏ qua
        return;
    }

    // 2) Lấy thông tin kỳ thi & chuẩn hoá thời gian về Asia/Ho_Chi_Minh
    $exam = $examProctoring->exam;

    $examStart = Carbon::parse($examProctoring->exam_start ?? $exam->exam_start)
        ->timezone('Asia/Ho_Chi_Minh');
    $examEnd = Carbon::parse($examProctoring->exam_end ?? $exam->exam_end)
        ->timezone('Asia/Ho_Chi_Minh');

    // Phòng lỗi nhập ngược thời gian
    if ($examEnd->lt($examStart)) {
        [$examStart, $examEnd] = [$examEnd, $examStart];
    }

    // 3) Tính thời lượng hiển thị
    $durationMinutes = $examStart->diffInMinutes($examEnd);
    $hours = intdiv($durationMinutes, 60);
    $minutes = $durationMinutes % 60;
    $durationText = $durationMinutes > 0
        ? trim(($hours ? $hours . ' giờ' : '') . ' ' . ($minutes ? $minutes . ' phút' : ''))
        : 'Không xác định';
    if ($durationText === '') {
        $durationText = 'Không xác định';
    }

    // 4) Soạn nội dung
    $subjectLine = 'Thông báo phân công gác thi';
    $bodyLines = [
        'Kính gửi: ' . ($lecture->full_name ?? 'Quý thầy/cô'),
        'Bạn đã được phân công gác thi với thông tin sau:',
        '- Môn thi: ' . ($exam->course->course_name ?? $exam->exam_name ?? 'Chưa xác định'),
        '- Phòng thi: ' . ($exam->room->name ?? 'Chưa xác định'),
        '- Thời gian: ' . $examStart->format('d/m/Y H:i') . ' - ' . $examEnd->format('d/m/Y H:i'),
        '- Thời lượng: ' . $durationText,
    ];

    // 5) Xác định địa chỉ người gửi = user đang đăng nhập (fallback về config/mail.php)
    $user = Auth::user();
    $fallback = config('mail.from');
    $fromEmail = $user->email ?? ($fallback['address'] ?? null);
    $fromName  = $user->name  ?? ($fallback['name'] ?? null);

    // 6) Tạo mailable + gắn from động (và reply-to để đảm bảo người nhận bấm trả lời về người gửi)
    $mailable = new ExamNotification(
        $subjectLine,
        $bodyLines,
        $exam,
        'assign',
        $examStart,
        $examEnd,
        [
            'lecture_name'  => $lecture->full_name ?? '',
            'duration_text' => $durationText,
        ]
    );

    if ($fromEmail) {
        $mailable->from($fromEmail, $fromName);
        $mailable->replyTo($fromEmail, $fromName);
    }

    // 7) Gửi
    Mail::to($emails)->send($mailable);
}


private function sendCancellationEmail($examProctoring, $lecture)
{
    $emails = [];
    if (!empty($lecture->email)) {
        $candidates = preg_split('/[;,\s]+/', $lecture->email, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($candidates as $addr) {
            $addr = trim($addr);
            if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $addr;
            }
        }
    }
    if (empty($emails)) { return; }

    $exam = $examProctoring->exam;
    $examStart = Carbon::parse($examProctoring->exam_start ?? $exam->exam_start)
        ->timezone('Asia/Ho_Chi_Minh');
    $examEnd = Carbon::parse($examProctoring->exam_end ?? $exam->exam_end)
        ->timezone('Asia/Ho_Chi_Minh');

    if ($examEnd->lt($examStart)) {
        [$examStart, $examEnd] = [$examEnd, $examStart];
    }

    $durationMinutes = $examStart->diffInMinutes($examEnd);
    $hours = intdiv($durationMinutes, 60);
    $minutes = $durationMinutes % 60;
    $durationText = $durationMinutes > 0
        ? trim(($hours ? $hours . ' giờ' : '') . ' ' . ($minutes ? $minutes . ' phút' : ''))
        : 'Không xác định';
    if ($durationText === '') {
        $durationText = 'Không xác định';
    }

    $subjectLine = 'Thông báo hủy phân công gác thi';
    $bodyLines = [
        'Kính gửi: ' . $lecture->full_name,
        '',
        'Phân công gác thi của bạn đã bị hủy với thông tin sau:',
        '- Môn thi: ' . ($exam->course->course_name ?? $exam->exam_name ?? ''),
        '- Phòng thi: ' . ($exam->room->name ?? 'Chưa xác định'),
        '- Thời gian: ' . $examStart->format('d/m/Y H:i') . ' - ' . $examEnd->format('d/m/Y H:i'),
        '- Thời lượng: ' . $durationText,
        '',
        'Vui lòng kiểm tra lại lịch gác thi của bạn.',
        'Trân trọng cảm ơn!',
    ];

    Mail::to($emails)->send(new ExamNotification(
        $subjectLine,
        $bodyLines,
        $exam,
        'cancel',
        $examStart,
        $examEnd,
        [
            'lecture_name' => $lecture->full_name,
            'duration_text' => $durationText,
        ]
    ));
}

public function sendEmailNotifications(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    $ids = $request->input('ids', []);
    if (empty($ids)) {
        return response()->json(['success' => false, 'message' => 'Vui lòng chọn ít nhất một lịch gác thi']);
    }
    $examProctorings = ExamProctoring::with(['exam.course', 'exam.room', 'lectures:id,full_name,email'])
        ->whereIn('id', $ids)
        ->whereHas('exam', function($q) use ($user) {
            $q->whereHas('academicYear', fn($q2) => $q2->where('university_id', $user->university_id));
        })
        ->get();

    if ($examProctorings->isEmpty()) {
        return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch gác thi nào']);
    }

    $sentCount = 0;
    $skippedCount = 0;
    $lecturesNotified = collect();
    $errors = [];

    foreach ($examProctorings as $ep) {
        foreach ($ep->lectures as $lecture) {
            // Chỉ gửi 1 lần cho mỗi giảng viên
            $key = $lecture->id;
            if (!$lecturesNotified->has($key)) {
                // Kiểm tra email có tồn tại không
                if (empty($lecture->email)) {
                    $skippedCount++;
                    Log::warning("Giảng viên ID {$lecture->id} ({$lecture->full_name}) không có email, bỏ qua.");
                    continue;
                }

                try {
                    $this->sendAssignmentEmail($ep, $lecture);
                    $lecturesNotified->put($key, $lecture);
                    $sentCount++;
                    Log::info("Đã gửi email cho giảng viên ID {$lecture->id} ({$lecture->full_name}) - Email: {$lecture->email}");
                } catch (\Exception $e) {
                    $skippedCount++;
                    $errors[] = "Giảng viên {$lecture->full_name} (ID: {$lecture->id}): " . $e->getMessage();
                    Log::error('Lỗi gửi email cho giảng viên ' . $lecture->id . ' (' . $lecture->email . '): ' . $e->getMessage());
                }
            }
        }
    }

    $message = "Đã gửi email thông báo cho {$sentCount} giảng viên";
    if ($skippedCount > 0) {
        $message .= ". Bỏ qua {$skippedCount} giảng viên (không có email hoặc lỗi)";
    }

    return response()->json([
        'success' => true,
        'message' => $message,
        'sent' => $sentCount,
        'skipped' => $skippedCount,
        'errors' => $errors
    ]);
}

}
