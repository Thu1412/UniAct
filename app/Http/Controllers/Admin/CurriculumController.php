<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Models\EducationProgram;
use App\Models\Faculty;

class CurriculumController extends Controller
{
    protected string $configKey = 'education_systems';
    protected string $configPath;

    public function __construct()
    {
        $this->configPath = config_path($this->configKey . '.php');
    }

    /**
     * Lấy danh sách hệ đào tạo theo trường của user
     */
    public function generateCode(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
    }

    // Prefix gồm chữ + số (anh đổi prefix tùy thích)
    // VD: CTDTK25-0001 nếu có cohort_code, còn không thì CTDT-0001
    $cohort = trim((string) $request->get('cohort_code', ''));
    $prefix = $cohort ? ('CTDT' . strtoupper($cohort) . '-') : 'CTDT-';

    // Chỉ lấy chương trình thuộc trường user
    $existingCodes = EducationProgram::whereHas('faculty', function ($q) use ($user) {
            $q->where('university_id', $user->university_id);
        })
        ->where('program_code', 'like', $prefix . '%')
        ->pluck('program_code')
        ->toArray();

    // Tìm số lớn nhất hiện có theo prefix (an toàn hơn so với count)
    $max = 0;
    foreach ($existingCodes as $code) {
        $num = (int) preg_replace('/\D+/', '', str_replace($prefix, '', $code));
        if ($num > $max) $max = $num;
    }

    $next = $max + 1;

    // format 4 số: 0001, 0002...
    $newCode = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);

    return response()->json([
        'success' => true,
        'code'    => $newCode
    ]);
}

    private function getEducationSystemsForUser($user)
    {
        $systems = config($this->configKey) ?? [];

        return collect($systems)
            ->filter(fn($sys) =>
                isset($sys['university_id']) &&
                (int) $sys['university_id'] === (int) $user->university_id
            )
            ->values();
    }

    public function index(Request $request)
{
    $user = Auth::user();
    if (!$user) {
        return redirect()->route('login');
    }

    $educationSystems = $this->getEducationSystemsForUser($user);

    // Lấy danh sách khóa distinct để đổ vào combobox
    $cohorts = EducationProgram::whereHas('faculty', function ($q) use ($user) {
            $q->where('university_id', $user->university_id);
        })
        ->whereNotNull('cohort_code')
        ->select('cohort_code')
        ->distinct()
        ->orderBy('cohort_code')
        ->pluck('cohort_code');

    $selectedCohort = $request->get('cohort'); // ?cohort=K25...
    $search = $request->get('q');              // ?q=...

    $query = EducationProgram::with('faculty')
        ->whereHas('faculty', function ($q) use ($user) {
            $q->where('university_id', $user->university_id);
        });

    if ($selectedCohort) {
        $query->where('cohort_code', $selectedCohort);
    }

    if ($search) {
        $q = trim($search);
        $query->where(function ($sub) use ($q) {
            $sub->where('program_code', 'like', "%{$q}%")
                ->orWhere('program_name', 'like', "%{$q}%")
                ->orWhere('cohort_code', 'like', "%{$q}%");
        });
    }

    $programs = $query
        ->orderBy('created_at', 'desc')
        ->paginate(10)
        ->withQueryString(); // giữ lại ?cohort=&q= khi chuyển trang

    $faculties = Faculty::where('university_id', $user->university_id)->get();

    return view('admin.chuongtrinhdaotao.index', compact(
        'programs',
        'faculties',
        'educationSystems',
        'cohorts',
        'selectedCohort',
        'search'
    ));
}


    /**
     * Lưu / cập nhật CTĐT (AJAX JSON)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $educationSystems = $this->getEducationSystemsForUser($user);
        $validCodes = $educationSystems->pluck('code')->toArray();

        $request->validate([
            'education_system_code' => 'required|string|in:' . implode(',', $validCodes),
            'program_code'          => 'required|string|max:100|unique:education_programs,program_code,' . $request->id,
            'program_name'          => 'required|string|max:250',
            'cohort_code'           => 'required|string|max:50',                 // K25, D24,...
            'intake_year'           => 'nullable|integer|min:2000|max:2100',     // 2025...
            'faculty_id'            => 'required|exists:faculties,id',
        ]);

        // Khoa phải thuộc trường của user
        $faculty = Faculty::where('id', $request->faculty_id)
            ->where('university_id', $user->university_id)
            ->firstOrFail();

        $educationSystemName = $educationSystems
            ->firstWhere('code', $request->education_system_code)['name'] ?? '';

        if ($request->id) {
            // Update
            $program = EducationProgram::where('id', $request->id)
                ->whereHas('faculty', function ($q) use ($user) {
                    $q->where('university_id', $user->university_id);
                })
                ->firstOrFail();

            $program->update([
                'program_code'          => $request->program_code,
                'program_name'          => $request->program_name,
                'cohort_code'           => $request->cohort_code,
                'intake_year'           => $request->intake_year,
                'faculty_id'            => $faculty->id,
                'education_system_code' => $request->education_system_code,
                'education_system_name' => $educationSystemName,
            ]);
        } else {
            // Create
            $program = EducationProgram::create([
                'program_code'          => $request->program_code,
                'program_name'          => $request->program_name,
                'cohort_code'           => $request->cohort_code,
                'intake_year'           => $request->intake_year,
                'faculty_id'            => $faculty->id,
                'education_system_code' => $request->education_system_code,
                'education_system_name' => $educationSystemName,
            ]);
        }

        return response()->json([
            'success' => true,
            'program' => $program
        ]);
    }

    /**
     * Xóa nhiều CTĐT
     */
    public function destroyMultiple(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);
        }

        $ids = $request->ids ?? [];

        try {
            EducationProgram::whereIn('id', $ids)
                ->whereHas('faculty', function ($q) use ($user) {
                    $q->where('university_id', $user->university_id);
                })
                ->delete();

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            Log::error('❌ Lỗi xóa nhiều chương trình: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Xóa nhiều thất bại'], 500);
        }
    }

    //========================== HỆ ĐÀO TẠO ==============================//

    public function hedaotao()
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $all = config($this->configKey) ?? [];
        $systems = array_filter($all, function ($item) use ($user) {
            return isset($item['university_id']) && (int) $item['university_id'] === (int) $user->university_id;
        });

        return view('admin.chuongtrinhdaotao.hedaotao', compact('systems'));
    }

    public function storeHDT(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

        $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
        ]);

        $all = config($this->configKey) ?? [];
        $now = now()->format('d/m/Y');

        $all[$request->code] = [
            'code'          => $request->code,
            'name'          => $request->name,
            'created_at'    => $now,
            'updated_at'    => $now,
            'university_id' => $user->university_id,
        ];

        $this->saveConfig($all);
        return response()->json(['success' => true]);
    }

    public function updateHDT(Request $request, $code)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

        $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
        ]);

        $all = config($this->configKey) ?? [];

        if (isset($all[$code]) && (int) $all[$code]['university_id'] === (int) $user->university_id) {
            $old = $all[$code];

            $all[$request->code] = [
                'code'          => $request->code,
                'name'          => $request->name,
                'created_at'    => $old['created_at'],
                'updated_at'    => now()->format('d/m/Y'),
                'university_id' => $user->university_id,
            ];

            if ($code !== $request->code) {
                unset($all[$code]);
            }

            $this->saveConfig($all);
        }

        return response()->json(['success' => true]);
    }

    public function destroyHDT($code)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['success' => false, 'message' => 'Bạn chưa đăng nhập'], 401);

        $all = config($this->configKey) ?? [];

        if (isset($all[$code]) && (int) $all[$code]['university_id'] === (int) $user->university_id) {
            unset($all[$code]);
            $this->saveConfig($all);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Ghi file config hệ đào tạo
     */
    protected function saveConfig($data)
    {
        $export  = var_export($data, true);
        $content = "<?php\n\nreturn $export ;\n";
        file_put_contents($this->configPath, $content);
    }
}
