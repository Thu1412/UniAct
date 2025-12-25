<?php

namespace App\Http\Controllers\TruongKhoa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Meeting;
use App\Models\Department;
use App\Models\AcademicYear;
use App\Models\Semester;

class CuocHopController extends Controller
{
    /**
     * Danh sách + form CRUD cuộc họp khoa
     * Route: GET /truongkhoa/cuochopkhoa/cuochop
     * Name : truongkhoa.cuochopkhoa.cuochopkhoa
     */
    public function cuochop(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        // Trưởng khoa phải gắn với lecture -> department -> faculty
        $lecture = $user->lecture ?? null;
        if (! $lecture || ! $lecture->department) {
            abort(403, 'Tài khoản Trưởng khoa chưa được gắn với bộ môn / khoa.');
        }

        $facultyId    = $lecture->department->faculty_id;
        $universityId = $user->university_id;

        // ========= 1. Năm học & học kỳ =========
        $academicYears = AcademicYear::where('university_id', $universityId)
            ->orderByDesc('start_year')
            ->orderByDesc('id')
            ->get();

        $selectedAcademicYearId = $request->input('academic_year_id');
        if (! $selectedAcademicYearId && $academicYears->count() > 0) {
            $selectedAcademicYearId = $academicYears->first()->id;
        }

        $semesters = collect();
        if ($selectedAcademicYearId) {
            $semesters = Semester::where('academic_year_id', $selectedAcademicYearId)
                ->orderBy('order_number')
                ->get();
        }

        $selectedSemesterId = $request->input('semester_id');
        if (! $selectedSemesterId && $semesters->count() > 0) {
            $selectedSemesterId = $semesters->first()->id;
        }

        // ========= 2. Bộ môn thuộc khoa =========
        $departments = Department::where('faculty_id', $facultyId)
            ->orderBy('department_name')
            ->get();

        $selectedDepartmentId = $request->input('department_id');

        // ========= 3. Tìm kiếm cuộc họp =========
        $keyword = trim((string) $request->input('keyword', ''));

        $meetingsQuery = Meeting::query()
            ->with(['department', 'academicYear', 'semester'])
            ->whereHas('department', function ($q) use ($facultyId) {
                $q->where('faculty_id', $facultyId);
            });

        if ($selectedAcademicYearId) {
            $meetingsQuery->where('academic_year_id', $selectedAcademicYearId);
        }

        if ($selectedSemesterId) {
            $meetingsQuery->where('semester_id', $selectedSemesterId);
        }

        if ($selectedDepartmentId) {
            $meetingsQuery->where('department_id', $selectedDepartmentId);
        }

        if ($keyword !== '') {
            $meetingsQuery->where(function ($q) use ($keyword) {
                $q->where('title', 'like', '%' . $keyword . '%')
                    ->orWhere('content_summary', 'like', '%' . $keyword . '%');
            });
        }

        $meetings = $meetingsQuery
            ->orderBy('meeting_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        // ========= 4. Nếu có edit_id -> load bản ghi để edit =========
        $editingMeeting = null;
        if ($request->filled('edit_id')) {
            $editingMeeting = Meeting::with(['department', 'academicYear', 'semester'])
                ->whereHas('department', function ($q) use ($facultyId) {
                    $q->where('faculty_id', $facultyId);
                })
                ->find($request->input('edit_id'));
        }

        return view('truongkhoa.cuochopkhoa.cuochopkhoa', [
            'academicYears'          => $academicYears,
            'selectedAcademicYearId' => $selectedAcademicYearId,
            'semesters'              => $semesters,
            'selectedSemesterId'     => $selectedSemesterId,
            'departments'            => $departments,
            'selectedDepartmentId'   => $selectedDepartmentId,
            'keyword'                => $keyword,
            'meetings'               => $meetings,
            'editingMeeting'         => $editingMeeting,
        ]);
    }

    /**
     * Lưu cuộc họp mới
     * POST /truongkhoa/cuochopkhoa/cuochop
     * name: truongkhoa.cuochopkhoa.store
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (! $user) abort(401);

        $lecture = $user->lecture ?? null;
        if (! $lecture || ! $lecture->department) {
            abort(403, 'Tài khoản Trưởng khoa chưa được gắn với bộ môn / khoa.');
        }
        $facultyId = $lecture->department->faculty_id;

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id'      => ['required', 'exists:semesters,id'],
            'department_id'    => ['required', 'exists:departments,id'],
            'meeting_date'     => ['required', 'date'],
            'title'            => ['required', 'string', 'max:300'],
            'content_summary'  => ['nullable', 'string'],
            'participants'     => ['nullable', 'string'],
            'minutes_file'     => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        // Chỉ cho phép tạo cuộc họp cho bộ môn thuộc khoa của mình
        $department = Department::where('faculty_id', $facultyId)
            ->where('id', $validated['department_id'])
            ->first();

        if (! $department) {
            abort(403, 'Không được phép tạo cuộc họp cho bộ môn khác khoa.');
        }

        // Upload biên bản nếu có
        if ($request->hasFile('minutes_file')) {
            $path = $request->file('minutes_file')->store('meetings/minutes', 'public');
            $validated['minutes_file'] = 'storage/' . $path;
        }

        // Mặc định status_id = null (hoặc sau này anh mapping status_codes)
        $validated['status_id'] = $request->input('status_id');

        Meeting::create($validated);

        return redirect()
            ->route('truongkhoa.cuochopkhoa.cuochopkhoa')
            ->with('success', 'Tạo cuộc họp thành công.');
    }

    /**
     * Cập nhật cuộc họp
     * PUT /truongkhoa/cuochopkhoa/cuochop/{id}
     * name: truongkhoa.cuochopkhoa.update
     */
    public function update($id, Request $request)
    {
        $user = Auth::user();
        if (! $user) abort(401);

        $lecture = $user->lecture ?? null;
        if (! $lecture || ! $lecture->department) {
            abort(403, 'Tài khoản Trưởng khoa chưa được gắn với bộ môn / khoa.');
        }
        $facultyId = $lecture->department->faculty_id;

        $meeting = Meeting::with('department')->findOrFail($id);

        // Check quyền trên khoa
        if (! $meeting->department || $meeting->department->faculty_id != $facultyId) {
            abort(403, 'Không được phép sửa cuộc họp của khoa khác.');
        }

        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'semester_id'      => ['required', 'exists:semesters,id'],
            'department_id'    => ['required', 'exists:departments,id'],
            'meeting_date'     => ['required', 'date'],
            'title'            => ['required', 'string', 'max:300'],
            'content_summary'  => ['nullable', 'string'],
            'participants'     => ['nullable', 'string'],
            'minutes_file'     => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        // Check bộ môn vẫn thuộc khoa mình
        $department = Department::where('faculty_id', $facultyId)
            ->where('id', $validated['department_id'])
            ->first();

        if (! $department) {
            abort(403, 'Không được phép chuyển cuộc họp sang bộ môn thuộc khoa khác.');
        }

        // Nếu upload file mới -> xoá file cũ (nếu muốn)
        if ($request->hasFile('minutes_file')) {
            if ($meeting->minutes_file && str_starts_with($meeting->minutes_file, 'storage/')) {
                $oldPath = str_replace('storage/', '', $meeting->minutes_file);
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('minutes_file')->store('meetings/minutes', 'public');
            $validated['minutes_file'] = 'storage/' . $path;
        }

        $validated['status_id'] = $request->input('status_id');

        $meeting->update($validated);

        return redirect()
            ->route('truongkhoa.cuochopkhoa.cuochopkhoa')
            ->with('success', 'Cập nhật cuộc họp thành công.');
    }

    /**
     * Xoá cuộc họp
     * DELETE /truongkhoa/cuochopkhoa/cuochop/{id}
     * name: truongkhoa.cuochopkhoa.destroy
     */
    public function destroy($id)
    {
        $user = Auth::user();
        if (! $user) abort(401);

        $lecture = $user->lecture ?? null;
        if (! $lecture || ! $lecture->department) {
            abort(403, 'Tài khoản Trưởng khoa chưa được gắn với bộ môn / khoa.');
        }
        $facultyId = $lecture->department->faculty_id;

        $meeting = Meeting::with('department')->findOrFail($id);

        if (! $meeting->department || $meeting->department->faculty_id != $facultyId) {
            abort(403, 'Không được phép xoá cuộc họp của khoa khác.');
        }

        // Xoá file biên bản nếu muốn
        if ($meeting->minutes_file && str_starts_with($meeting->minutes_file, 'storage/')) {
            $oldPath = str_replace('storage/', '', $meeting->minutes_file);
            Storage::disk('public')->delete($oldPath);
        }

        $meeting->delete();

        return redirect()
            ->route('truongkhoa.cuochopkhoa.cuochopkhoa')
            ->with('success', 'Đã xoá cuộc họp.');
    }
}
