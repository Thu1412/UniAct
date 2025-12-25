<?php

namespace App\Http\Controllers\TruongBoMon;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\EducationProgram;
use App\Models\Faculty;
use App\Models\Lecture;
use App\Models\Department;

class CurriculumController extends Controller
{
    /**
     * Trưởng bộ môn chỉ được:
     *  - Xem CTĐT thuộc Khoa của mình
     *  - Không thêm / sửa / xóa
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Chỉ cho role 'truongbomon' vào
        if ($user->role !== 'truongbomon') {
            abort(403, 'Chỉ trưởng bộ môn mới được truy cập trang này.');
        }

        // Lấy giảng viên gắn với user
        $lecture = $user->lecture ?? null;
        if (!$lecture) {
            abort(403, 'Tài khoản của bạn chưa được gán vào giảng viên/bộ môn.');
        }

        // Lấy bộ môn và khoa của trưởng bộ môn
        $department = $lecture->department ?? null;
        if (!$department) {
            abort(403, 'Giảng viên chưa được gán vào bộ môn.');
        }

        $faculty = $department->faculty ?? null;
        if (!$faculty) {
            abort(403, 'Bộ môn của bạn chưa được gán vào khoa.');
        }

        // ---- FILTER: Khóa (cohort) + search ----
        $selectedCohort = $request->get('cohort'); // ?cohort=K25...
        $search         = $request->get('q');      // ?q=...

        // Danh sách khóa của các CTĐT trong khoa này
        $cohorts = EducationProgram::where('faculty_id', $faculty->id)
            ->whereNotNull('cohort_code')
            ->select('cohort_code')
            ->distinct()
            ->orderBy('cohort_code')
            ->pluck('cohort_code');

        // Query CTĐT thuộc khoa của trưởng bộ môn
        $query = EducationProgram::with('faculty')
            ->where('faculty_id', $faculty->id);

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
            ->withQueryString();

        return view('truongbomon.chuongtrinhdaotao.index', [
            'programs'        => $programs,
            'cohorts'         => $cohorts,
            'selectedCohort'  => $selectedCohort,
            'search'          => $search,
            'faculty'         => $faculty,
            'department'      => $department,
        ]);
    }
}
