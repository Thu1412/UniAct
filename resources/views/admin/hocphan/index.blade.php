@extends('layouts.app')

@section('title', 'Quản lý Học phần')

@section('content')
<style>
/* ===== Base ===== */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f9fafb;
    margin: 0;
}
.dark-mode { background: #1f2937; color: #f3f4f6; }

.container {
    max-width: 1200px;
    margin: 20px auto;
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
body.dark-mode .container { background:#2c2c3e; box-shadow:0 6px 18px rgba(0,0,0,0.35); }

h1 { font-size: 22px; font-weight: 800; margin: 0; color: #111827; }
.dark-mode h1 { color: #f3f4f6; }

.btn {
    padding: 8px 14px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 700;
    transition: 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-primary { background: #2563eb; color:#fff; }
.btn-secondary { background:#f3f4f6; color:#111827; }
.btn-danger { background:#ef4444; color:#fff; }
.btn-success { background:#16a34a; color:#fff; }
.btn-primary:hover { background: #1d4ed8; }
.btn-secondary:hover { background: #e5e7eb; }
.btn-danger:hover { background:#dc2626; }
.btn-success:hover { background:#15803d; }
.btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

.toolbar {
    display:flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items:center;
    justify-content: space-between;
    margin-bottom: 12px;
}
.toolbar .right { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }

.input, select {
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    outline: none;
}
.dark-mode .input, .dark-mode select {
    background:#374151; color:#f3f4f6; border:1px solid #6b7280;
}
.help { font-size: 12px; color:#6b7280; margin-top: 6px; }
body.dark-mode .help { color:#cbd5e1; }

hr.sep { margin:16px 0; border:none; border-top:1px solid #e5e7eb; }
body.dark-mode hr.sep { border-top-color:#374151; }

/* ===== Table ===== */
table { width: 100%; border-collapse: collapse; margin-top: 12px; }
table th, table td {
    padding: 12px 10px;
    border-bottom: 1px solid #e5e7eb;
    text-align:center;
    font-size: 14px;
}
table th { background:#f1f5f9; font-weight:800; color:#374151; }
.dark-mode table th { background: #374151; color: #f3f4f6; }
.dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }
body.dark-mode table tbody tr:hover { background:#2b3443; }

.action-icon { background:none; border:none; font-size:18px; cursor:pointer; }

/* Group Header */
.semester-row { background: #e5e7eb; }
.dark-mode .semester-row { background:#2b3443; }
.semester-row td { font-weight: 900; text-align:left; }
.semester-header-main { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.semester-header-main .right { font-size: 13px; color:#4b5563; }
.dark-mode .semester-header-main .right { color:#cbd5e1; }

/* Badges */
.badge {
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
    margin-left: 6px;
    display:inline-block;
}
.badge-count  { background:#eff6ff; color:#1d4ed8; }
.badge-credit { background:#ecfdf3; color:#15803d; }
.badge-open   { background:#dcfce7; color:#166534; }
.badge-closed { background:#fee2e2; color:#991b1b; }
.badge-none   { background:#f3f4f6; color:#374151; }
.dark-mode .badge-none { background:#111827; color:#e5e7eb; }

/* Semester badge */
.semester-badge {
    padding: 4px 10px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 900;
    display:inline-block;
    text-transform: capitalize;
}
.semester-1 { background: #dcfce7; color: #16a34a; }
.semester-2 { background: #fef9c3; color: #b45309; }
.semester-3 { background: #dbeafe; color: #2563eb; }

/* Modal */
.modal {
    display:none; position:fixed; inset:0;
    background: rgba(0,0,0,0.5);
    justify-content:center; align-items:center;
    z-index:1000; padding: 16px;
}
.modal-content {
    background:#fff; border-radius:14px; padding:18px;
    width: 720px; max-width: 96%;
    box-shadow: 0 10px 24px rgba(0,0,0,0.2);
}
.dark-mode .modal-content { background:#1f2937; color:#f3f4f6; }

.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top: 10px; }
.form-group { display:flex; flex-direction:column; text-align:left; }
.form-group label { font-size:13px; font-weight:900; margin-bottom:6px; color:#374151; }
.dark-mode .form-group label { color:#e5e7eb; }
.form-group label .required { color:red; margin-left:2px; }
.form-group input, .form-group select {
    width:100%; padding:10px; border-radius:10px; border:1px solid #d1d5db;
}
.dark-mode .form-group input, .dark-mode .form-group select {
    background:#374151; color:#f3f4f6; border:1px solid #6b7280;
}
.form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top: 14px; }

/* Hide department col if you want */
.department-col { display: none; }
</style>

{{-- Alerts --}}
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger">
        <ul style="margin:0;">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="container">
    <div class="toolbar">
        <div class="left">
            <h1>Quản lý Học phần</h1>
            
        </div>

        <div class="right">
            {{-- ✅ Năm học --}}
            <select id="filterAcademicYear">
                @foreach($academicYears as $ay)
                    <option value="{{ $ay->id }}" {{ (string)($academicYearId ?? '') === (string)$ay->id ? 'selected' : '' }}>
                        {{ $ay->year_code }}
                    </option>
                @endforeach
            </select>

            {{-- Khóa --}}
            <select id="filterCohort">
                <option value="">-- Tất cả Khóa --</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort->cohort_code }}" {{ (string)($cohortCode ?? '') === (string)$cohort->cohort_code ? 'selected' : '' }}>
                        {{ $cohort->cohort_code }}
                    </option>
                @endforeach
            </select>

            {{-- CTĐT --}}
            <select id="filterProgram">
                <option value="">-- Tất cả CTĐT --</option>
                @foreach($programs as $p)
                    <option value="{{ $p->id }}"
                            data-cohort="{{ $p->cohort_code }}"
                            {{ (string)($programId ?? '') === (string)$p->id ? 'selected' : '' }}>
                        {{ $p->program_name }} @if($p->cohort_code) ({{ $p->cohort_code }}) @endif
                    </option>
                @endforeach
            </select>

            <input type="text" id="searchCourse" class="input" value="{{ $keyword ?? '' }}" placeholder="Tìm kiếm học phần... (Enter)">
        </div>
    </div>

    {{-- ===== MỞ/ĐÓNG HỌC PHẦN (course_semesters) ===== --}}
    <div style="background:#f8fafc; border:1px solid #e5e7eb; padding:12px; border-radius:12px;">
        <div style="font-size:15px; font-weight:900; color:#111827; margin-bottom:10px;">
            Mở học phần theo Học kỳ – Năm học 
        </div>

      
        <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            <select id="openSemesterId" style="min-width: 320px;">
                <option value="">-- Chọn học kỳ cần mở/đóng --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->id }}">
                        {{ $s->semester_name }} - {{ $s->academicYear->year_code ?? '' }}
                    </option>
                @endforeach
            </select>

            <button id="btnOpenBulk" class="btn btn-success">✅ Open</button>
            <button id="btnCloseBulk" class="btn btn-danger">⛔ Closed</button>
            <button id="btnOpenSuggested" class="btn btn-primary">⚡ Mở theo HK gợi ý</button>
        </div>
    </div>

    <hr class="sep">

    {{-- ===== CRUD COURSES ===== --}}
    <div style="display:flex; gap:10px; margin-bottom:10px;">
        <button class="btn btn-primary" onclick="openCourseModal('add')">➕ Thêm mới môn (Courses)</button>
        <button id="deleteCourseBtn" class="btn btn-disabled" disabled>🗑️ Xóa 0 mục</button>
    </div>

    @php
        /**
         * ✅ Group chuẩn theo NĂM HỌC đang chọn (academicYearId)
         * - Ưu tiên CourseSemester thuộc năm học đang chọn (controller đã filter)
         * - Nếu không có lần mở trong năm đó -> fallback HK gợi ý (courses.semester_id) nhưng CHỈ khi semester gợi ý thuộc năm đang chọn
         * - Nếu vẫn không có -> "Chưa gán"
         */
        $selectedAcademicYearId = $academicYearId ?? null;
        $coursesCollection = method_exists($courses, 'getCollection') ? $courses->getCollection() : collect($courses);

        $groupedCourses = $coursesCollection
            ->groupBy(function($c) use ($selectedAcademicYearId) {

                $cs = $c->courseSemesters?->first();

                if ($cs && $cs->semester) {
                    $semName  = $cs->semester->semester_name ?? 'Chưa gán';
                    $yearCode = $cs->semester->academicYear->year_code ?? '';
                    return $semName.'||'.$yearCode;
                }

                $sem = $c->semester;
                if ($sem && $sem->academicYear) {
                    if (!$selectedAcademicYearId || (string)$sem->academic_year_id === (string)$selectedAcademicYearId) {
                        $semName  = $sem->semester_name ?? 'Chưa gán';
                        $yearCode = $sem->academicYear->year_code ?? '';
                        return $semName.'||'.$yearCode;
                    }
                }

                return 'Chưa gán||';
            })
            ->sortBy(function ($items, $key) {
                if ($key === 'Chưa gán||') return '9999-99-99';

                [$semName, $yearCode] = explode('||', $key);
                if (empty($yearCode)) return '9999-99-98';

                $slug = mb_strtolower(trim($semName));
                $semOrder = 99;
                if (in_array($slug, ['học kỳ 1', 'học kỳ i'])) $semOrder = 1;
                elseif (in_array($slug, ['học kỳ 2', 'học kỳ ii'])) $semOrder = 2;
                elseif (in_array($slug, ['học kỳ 3', 'học kỳ iii'])) $semOrder = 3;

                return sprintf('%s-%02d', $yearCode, $semOrder);
            });
    @endphp

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAllCourse"></th>
                <th>Mã HP</th>
                <th>Tên HP</th>
                <th>Nhóm HP</th>
                <th>TC</th>
                <th>LT</th>
                <th>TH</th>
                <th>CTĐT</th>
                <th class="department-col">Bộ môn</th>
                <th>HK hiển thị</th>
                <th>Năm học</th>
                <th>Tạo</th>
                <th>Cập nhật</th>
                <th style="width:60px;">⚙️</th>
            </tr>
        </thead>

        <tbody id="courseTable">
        @forelse($groupedCourses as $key => $items)
            @php
                [$semName, $yearCode] = explode('||', $key);

                $totalCredits = $items->sum('credit');
                $totalCourses = $items->count();

                $openCount = 0; $closedCount = 0; $noneCount = 0;

                foreach ($items as $cc) {
                    $cs2 = $cc->courseSemesters?->first();
                    $st = $cs2?->status ?? null;
                    if ($st === 'open') $openCount++;
                    elseif ($st === 'closed') $closedCount++;
                    else $noneCount++;
                }
            @endphp

            <tr class="semester-row">
                <td colspan="14">
                    <div class="semester-header-main">
                        <div class="left">
                            {{ $semName ?: 'Chưa gán' }} @if($yearCode) - Năm học {{ $yearCode }} @endif
                        </div>
                        <div class="right">
                            <span class="badge badge-count">{{ $totalCourses }} môn</span>
                            <span class="badge badge-credit">{{ $totalCredits }} TC</span>
                            @if($openCount)   <span class="badge badge-open">{{ $openCount }} open</span> @endif
                            @if($closedCount) <span class="badge badge-closed">{{ $closedCount }} closed</span> @endif
                            @if($noneCount)   <span class="badge badge-none">{{ $noneCount }} chưa mở</span> @endif
                        </div>
                    </div>
                </td>
            </tr>

            @foreach($items as $c)
                @php
                    $cs = $c->courseSemesters?->first();

                    $sem = $cs?->semester ?? (
                        ($c->semester && (!$selectedAcademicYearId || (string)$c->semester->academic_year_id === (string)$selectedAcademicYearId))
                        ? $c->semester
                        : null
                    );

                    $yearCodeRow  = $sem?->academicYear?->year_code ?? '-';
                    $semesterName = $sem?->semester_name ?? null;

                    $semesterSlug = strtolower($semesterName ?? '');
                    $cls = '';
                    if (in_array($semesterSlug, ['học kỳ 1','học kỳ i'])) $cls = 'semester-1';
                    elseif (in_array($semesterSlug, ['học kỳ 2','học kỳ ii'])) $cls = 'semester-2';
                    elseif (in_array($semesterSlug, ['học kỳ 3','học kỳ iii'])) $cls = 'semester-3';

                    $lastOpenStatus = $cs?->status ?? null;
                    $suggestedSemesterId = $c->semester_id ?? '';
                @endphp

                <tr class="course-row">
                    <td><input type="checkbox" class="row-check-course" data-id="{{ $c->id }}"></td>
                    <td>{{ $c->course_code }}</td>
                    <td>{{ $c->course_name }}</td>
                    <td>{{ $c->course_group }}</td>
                    <td>{{ $c->credit }}</td>
                    <td>{{ $c->theory_credits }}</td>
                    <td>{{ $c->practice_credits }}</td>

                    <td data-program-id="{{ $c->education_program_id }}"
                        data-cohort="{{ $c->educationProgram?->cohort_code ?? '' }}">
                        {{ $c->educationProgram?->program_name ?? '-' }}
                        @if($c->educationProgram?->cohort_code)
                            <div style="font-size:12px; color:#6b7280;">Khóa {{ $c->educationProgram->cohort_code }}</div>
                        @endif
                    </td>

                    <td class="department-col" data-department-id="{{ $c->department_id }}">
                        {{ $c->department?->department_name ?? '-' }}
                    </td>

                    <td data-suggested-semester-id="{{ $suggestedSemesterId }}">
                        @if($sem)
                            <span class="semester-badge {{ $cls }}">{{ $semesterName }}</span>
                            @if($lastOpenStatus)
                                <span style="font-size:12px; font-weight:900; margin-left:6px; color:#6b7280;">
                                    ({{ $lastOpenStatus }})
                                </span>
                            @endif
                        @else
                            -
                        @endif
                    </td>

                    <td>{{ $yearCodeRow }}</td>
                    <td>{{ $c->created_at?->format('d-m-Y') }}</td>
                    <td>{{ $c->updated_at?->format('d-m-Y') }}</td>
                    <td><button class="action-icon" onclick="openCourseModal('edit','{{ $c->id }}')">⚙️</button></td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="14">Chưa có học phần nào.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="mt-3">
        {{ $courses->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- Modal Courses --}}
<div id="courseModal" class="modal">
    <div class="modal-content">
        <h2 id="courseModalTitle" style="margin:0 0 10px;">Thêm Môn học</h2>
        <div class="help">
            Đây là <b>Courses</b> trong CTĐT. “Mở học phần theo năm/học kỳ thật” nằm ở khối phía trên 
        </div>

        <form id="courseForm" onsubmit="event.preventDefault(); saveCourse();">
            <input type="hidden" id="courseId">

            <div class="form-grid">
                <div class="form-group">
                    <label>Mã HP <span class="required">*</span></label>
                    <input type="text" id="courseCode" required>
                </div>
                <div class="form-group">
                    <label>Tên HP <span class="required">*</span></label>
                    <input type="text" id="courseName" required>
                </div>
                <div class="form-group">
                    <label>Nhóm HP</label>
                    <input type="text" id="courseGroup">
                </div>
                <div class="form-group">
                    <label>Tín chỉ tổng</label>
                    <input type="number" id="courseCredit" min="0">
                </div>
                <div class="form-group">
                    <label>Tín chỉ lý thuyết</label>
                    <input type="number" id="theoryCredits" min="0">
                </div>
                <div class="form-group">
                    <label>Tín chỉ thực hành</label>
                    <input type="number" id="practiceCredits" min="0">
                </div>

                <div class="form-group">
                    <label>CTĐT <span class="required">*</span></label>
                    <select id="courseProgram" required>
                        <option value="">-- Chọn CTĐT --</option>
                        @foreach($programs as $p)
                            <option value="{{ $p->id }}">{{ $p->program_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>Bộ môn <span class="required">*</span></label>
                    <select id="courseDepartment" required>
                        <option value="">-- Chọn Bộ môn --</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->department_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group" style="grid-column: 1 / span 2;">
                    <label>Học kỳ gợi ý (courses.semester_id)</label>
                    <select id="courseSemester">
                        <option value="">-- (Không bắt buộc) --</option>
                        @foreach($semesters as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->semester_name }} - {{ $s->academicYear->year_code ?? '' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="help">Chỉ dùng để “mở theo HK gợi ý”. Không phải lần mở học phần thật.</div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeCourseModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
/* ========= Helpers ========= */
function csrfHeaders() {
    return {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json'
    };
}
function getSelectedCourseIds() {
    return [...document.querySelectorAll('.row-check-course:checked')].map(cb => cb.dataset.id);
}
function buildUrlWithParams(params) {
    const url = new URL(window.location.href);
    Object.keys(params).forEach(k => {
        if (params[k] === null || params[k] === undefined || params[k] === '') url.searchParams.delete(k);
        else url.searchParams.set(k, params[k]);
    });
    url.searchParams.delete('page');
    return url.toString();
}

/* ===================== Modal Courses ===================== */
function openCourseModal(type, id='') {
    document.getElementById('courseModalTitle').textContent =
        type === 'add' ? 'Thêm Môn học (Courses)' : 'Sửa Môn học (Courses)';
    document.getElementById('courseId').value = id;

    if (type === 'edit') {
        const row = document.querySelector(`.row-check-course[data-id='${id}']`)?.closest('tr');
        if (!row) return alert('Không tìm thấy dòng dữ liệu để sửa.');

        document.getElementById('courseCode').value      = row.children[1].textContent.trim();
        document.getElementById('courseName').value      = row.children[2].textContent.trim();
        document.getElementById('courseGroup').value     = row.children[3].textContent.trim();
        document.getElementById('courseCredit').value    = row.children[4].textContent.trim() || '';
        document.getElementById('theoryCredits').value   = row.children[5].textContent.trim() || '';
        document.getElementById('practiceCredits').value = row.children[6].textContent.trim() || '';

        document.getElementById('courseProgram').value     = row.children[7].dataset.programId ?? '';
        document.getElementById('courseDepartment').value  = row.children[8].dataset.departmentId ?? '';

        // HK gợi ý nằm ở dataset của cột "HK hiển thị"
        document.getElementById('courseSemester').value = row.children[9].dataset.suggestedSemesterId ?? '';
    } else {
        document.getElementById('courseCode').value = '';
        document.getElementById('courseName').value = '';
        document.getElementById('courseGroup').value = '';
        document.getElementById('courseCredit').value = '';
        document.getElementById('theoryCredits').value = '';
        document.getElementById('practiceCredits').value = '';
        document.getElementById('courseProgram').value = '';
        document.getElementById('courseDepartment').value = '';
        document.getElementById('courseSemester').value = '';
    }

    document.getElementById('courseModal').style.display = 'flex';
}
function closeCourseModal() {
    document.getElementById('courseModal').style.display = 'none';
}

/**
 * ✅ Save course (Courses)
 */
function saveCourse() {
    const id = document.getElementById('courseId').value || null;

    const payload = {
        id: id,
        course_code: document.getElementById('courseCode').value.trim(),
        course_name: document.getElementById('courseName').value.trim(),
        course_group: document.getElementById('courseGroup').value.trim(),
        credit: document.getElementById('courseCredit').value || null,
        theory_credits: document.getElementById('theoryCredits').value || null,
        practice_credits: document.getElementById('practiceCredits').value || null,
        education_program_id: document.getElementById('courseProgram').value,
        department_id: document.getElementById('courseDepartment').value,
        semester_id: document.getElementById('courseSemester').value || null, // HK gợi ý
    };

    fetch(`{{ route('admin.hocphan.storeCourse') }}`, {
        method: 'POST',
        headers: csrfHeaders(),
        body: JSON.stringify(payload)
    }).then(async r => {
        const d = await r.json().catch(()=>({}));
        if (r.ok && d.success) location.reload();
        else alert(d.message || 'Lỗi lưu môn học. Kiểm tra dữ liệu bắt buộc!');
    }).catch(e => {
        console.error(e);
        alert('Có lỗi kết nối khi lưu môn học');
    });
}

/* ===================== Xóa nhiều Courses ===================== */
const deleteCourseBtn = document.getElementById('deleteCourseBtn');
const checkAllCourse = document.getElementById('checkAllCourse');

checkAllCourse?.addEventListener('change', function() {
    document.querySelectorAll('.row-check-course').forEach(cb => cb.checked = this.checked);
    updateDeleteCourseBtn();
});
document.querySelectorAll('.row-check-course').forEach(cb => cb.addEventListener('change', updateDeleteCourseBtn));

function updateDeleteCourseBtn() {
    const n = document.querySelectorAll('.row-check-course:checked').length;
    deleteCourseBtn.disabled = n === 0;
    deleteCourseBtn.className = n === 0 ? 'btn btn-disabled' : 'btn btn-danger';
    deleteCourseBtn.textContent = `🗑️ Xóa ${n} mục`;
}

deleteCourseBtn?.addEventListener('click', function() {
    const ids = getSelectedCourseIds();
    if (!ids.length || !confirm(`Xóa ${ids.length} môn?`)) return;

    fetch(`{{ route('admin.hocphan.destroyMultiple') }}`, {
        method: 'DELETE',
        headers: csrfHeaders(),
        body: JSON.stringify({ ids })
    }).then(async r => {
        const d = await r.json().catch(()=>({}));
        if (r.ok && d.success) location.reload();
        else alert(d.message || 'Không xóa được môn.');
    });
});

/* ===================== Mở/Đóng học phần (CourseSemester) ===================== */
const btnOpenBulk = document.getElementById('btnOpenBulk');
const btnCloseBulk = document.getElementById('btnCloseBulk');
const btnOpenSuggested = document.getElementById('btnOpenSuggested');

function requireSemesterAndSelection() {
    const semesterId = document.getElementById('openSemesterId').value;
    if (!semesterId) { alert('Bạn cần chọn Học kỳ cần mở/đóng trước.'); return null; }
    const ids = getSelectedCourseIds();
    if (ids.length === 0) { alert('Bạn cần tick ít nhất 1 môn ở bảng.'); return null; }
    return { semesterId, ids };
}

btnOpenBulk?.addEventListener('click', function() {
    const data = requireSemesterAndSelection();
    if (!data) return;
    if (!confirm(`Mở học phần (OPEN) cho ${data.ids.length} môn?`)) return;

    fetch(`{{ route('admin.hocphan.openBulk') }}`, {
        method:'POST',
        headers: csrfHeaders(),
        body: JSON.stringify({ semester_id: data.semesterId, course_ids: data.ids })
    }).then(() => location.reload())
      .catch(e => { console.error(e); alert('Lỗi mở học phần'); });
});

btnCloseBulk?.addEventListener('click', function() {
    const data = requireSemesterAndSelection();
    if (!data) return;
    if (!confirm(`Đóng học phần (CLOSED) cho ${data.ids.length} môn?`)) return;

    fetch(`{{ route('admin.hocphan.closeBulk') }}`, {
        method:'POST',
        headers: csrfHeaders(),
        body: JSON.stringify({ semester_id: data.semesterId, course_ids: data.ids })
    }).then(() => location.reload())
      .catch(e => { console.error(e); alert('Lỗi đóng học phần'); });
});

btnOpenSuggested?.addEventListener('click', function() {
    const semesterId = document.getElementById('openSemesterId').value;
    if (!semesterId) { alert('Bạn cần chọn Học kỳ cần mở trước.'); return; }

    const programId = document.getElementById('filterProgram').value || null;
    if (!confirm(`Mở theo HK gợi ý cho ${programId ? 'CTĐT đang chọn' : 'các môn đang hiển thị'}?`)) return;

    fetch(`{{ route('admin.hocphan.openSuggested') }}`, {
        method:'POST',
        headers: csrfHeaders(),
        body: JSON.stringify({ semester_id: semesterId, program_id: programId })
    }).then(() => location.reload())
      .catch(e => { console.error(e); alert('Lỗi mở theo HK gợi ý'); });
});

/* ===================== Filter flow chuẩn: Năm học -> Khóa -> CTĐT -> Search ===================== */
const filterAcademicYear   = document.getElementById('filterAcademicYear');
const filterCohortSelect   = document.getElementById('filterCohort');
const filterProgramSelect  = document.getElementById('filterProgram');
const searchCourseInput    = document.getElementById('searchCourse');

// ✅ lọc option CTĐT theo Khóa (mượt UI)
function filterProgramsByCohort(cohort) {
    if (!filterProgramSelect) return;
    const opts = [...filterProgramSelect.options];

    opts.forEach((opt, idx) => {
        if (idx === 0) return; // "-- Tất cả CTĐT --"
        const c = opt.getAttribute('data-cohort') || '';
        opt.hidden = !!cohort && c !== cohort;
    });

    // nếu CTĐT đang chọn không thuộc cohort => reset
    const selected = filterProgramSelect.selectedOptions[0];
    const selectedCohort = selected?.getAttribute('data-cohort') || '';
    if (cohort && selectedCohort !== cohort) {
        filterProgramSelect.value = '';
    }
}

// chạy khi load
filterProgramsByCohort(filterCohortSelect?.value || '');

filterAcademicYear?.addEventListener('change', function () {
    // đổi Năm học: reset Khóa + CTĐT
    window.location = buildUrlWithParams({
        academic_year_id: this.value,
        cohort_code: '',
        program_id: '',
        q: searchCourseInput?.value || ''
    });
});

filterCohortSelect?.addEventListener('change', function () {
    // đổi Khóa: reset CTĐT (chuẩn flow)
    filterProgramsByCohort(this.value || '');

    window.location = buildUrlWithParams({
        academic_year_id: filterAcademicYear?.value || '',
        cohort_code: this.value,
        program_id: '', // ✅ reset program để tránh chọn CTĐT sai khóa
        q: searchCourseInput?.value || ''
    });
});

filterProgramSelect?.addEventListener('change', function () {
    window.location = buildUrlWithParams({
        academic_year_id: filterAcademicYear?.value || '',
        cohort_code: filterCohortSelect?.value || '',
        program_id: this.value,
        q: searchCourseInput?.value || ''
    });
});

searchCourseInput?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        window.location = buildUrlWithParams({
            academic_year_id: filterAcademicYear?.value || '',
            cohort_code: filterCohortSelect?.value || '',
            program_id: filterProgramSelect?.value || '',
            q: this.value || ''
        });
    }
});
</script>
@endsection
