@extends('layouts.appbomon')

@section('title', 'Lập phân công giảng dạy')

@section('content')
<style>
.container {
    max-width:1200px;
    margin:20px auto;
    background:#fff;
    border-radius:12px;
    padding:18px 20px 22px;
    box-shadow:0 4px 6px rgba(15,23,42,0.08);
}
.container-header {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
}
.container-header h1 {
    font-size:20px;
    font-weight:600;
    margin:0;
}
.header-subtitle {
    font-size:13px;
    color:#6b7280;
    margin-top:2px;
}
.badge-filter{
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:3px 8px;
    border-radius:999px;
    background:#eff6ff;
    color:#1d4ed8;
    font-size:11px;
    font-weight:500;
    margin-right:4px;
}
.badge-filter span{font-weight:600;}

#searchBox{
    padding:7px 10px;
    border-radius:8px;
    border:1px solid #d1d5db;
    font-size:14px;
    min-width:220px;
}

.filter-bar{
    margin-top:14px;
    padding:10px 12px;
    border-radius:10px;
    background:#f9fafb;
    display:flex;
    flex-wrap:wrap;
    gap:10px 18px;
    align-items:center;
}
.filter-group{
    display:flex;
    flex-direction:column;
    gap:4px;
    min-width:180px;
}
.filter-group label{
    font-size:12px;
    font-weight:600;
    color:#4b5563;
    text-transform:uppercase;
    letter-spacing:.03em;
}
.filter-group select{
    padding:6px 10px;
    border-radius:8px;
    border:1px solid #d1d5db;
    font-size:13px;
}

.btn{
    padding:7px 14px;
    border-radius:8px;
    border:none;
    font-size:13px;
    cursor:pointer;
    font-weight:500;
    display:inline-flex;
    align-items:center;
    gap:6px;
}
.btn-primary{background:#2563eb;color:#fff;}
.btn-primary:hover{background:#1d4ed8;}
.btn-secondary{background:#e5e7eb;color:#111827;}
.btn-secondary:hover{background:#d1d5db;}
.btn-outline{
    background:#fff;
    border:1px solid #d1d5db;
    color:#111827;
}
.btn-outline:hover{
    background:#f3f4f6;
}

.table-wrapper{
    margin-top:14px;
    border-radius:10px;
    overflow:hidden;
    border:1px solid #e5e7eb;
}
table{width:100%;border-collapse:collapse;}
th,td{
    padding:9px 10px;
    border-bottom:1px solid #e5e7eb;
    font-size:13px;
}
th{
    background:#f1f5f9;
    font-weight:600;
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:.04em;
    color:#4b5563;
    text-align:left;
}
tbody tr:hover{background:#f9fafb;}

.course-title{
    font-weight:500;
}
.course-sub{
    font-size:12px;
    color:#6b7280;
}
.badge-assignment{
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:3px 8px;
    border-radius:999px;
    background:#eef2ff;
    color:#4f46e5;
    font-size:11px;
    margin:2px 4px 2px 0;
}
.badge-warning{
    padding:3px 8px;
    border-radius:999px;
    background:#fef3c7;
    color:#b45309;
    font-size:11px;
    font-weight:500;
}
.text-muted{font-size:13px;color:#6b7280;}

.footer-actions{
    margin-top:14px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:8px;
}
.footer-actions small{
    font-size:12px;
    color:#6b7280;
}

/* Modal */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    justify-content:center;
    align-items:center;
    z-index:1000;
}
.modal-content{
    background:#fff;
    border-radius:10px;
    padding:18px 20px 20px;
    width:720px;
    max-width:95%;
}
.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:8px;
}
.modal-header h2{
    font-size:18px;
    margin:0;
}
.modal-body{
    margin-top:8px;
}
.modal-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
}
.modal-row-full{
    margin-top:10px;
}
.modal-field{
    display:flex;
    flex-direction:column;
    gap:4px;
}
.modal-field label{
    font-size:13px;
    font-weight:500;
}
.modal-field select,
.modal-field input,
.modal-field textarea{
    padding:6px 10px;
    border-radius:8px;
    border:1px solid #d1d5db;
    font-size:13px;
}
.modal-field textarea{min-height:60px;resize:vertical;}
.modal-footer{
    margin-top:12px;
    text-align:right;
}
.alert{
    border-radius:8px;
    padding:8px 10px;
    font-size:13px;
    margin-top:10px;
}
.alert-success{
    background:#ecfdf3;
    color:#166534;
    border:1px solid #bbf7d0;
}
.alert-warning{
    background:#fffbeb;
    color:#92400e;
    border:1px solid #fed7aa;
}
.alert-error{
    background:#fef2f2;
    color:#b91c1c;
    border:1px solid #fecaca;
}
</style>

<div class="container">
    {{-- Messages --}}
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            @foreach($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    {{-- Header --}}
    <div class="container-header">
        <div>
            <h1>Lập phân công giảng dạy</h1>
            <div class="header-subtitle">
                Chọn Năm học &amp; Học kỳ để phân công giảng viên cho các học phần đã mở.
            </div>
            <div style="margin-top:6px;">
                @if($selectedYearId && ($y = $academicYears->firstWhere('id',$selectedYearId)))
                    <span class="badge-filter"><span>Năm học</span> {{ $y->year_code }}</span>
                @endif
                @if($selectedSemesterId && ($s = $semesters->firstWhere('id',$selectedSemesterId)))
                    <span class="badge-filter"><span>Học kỳ</span> {{ $s->semester_name }}</span>
                @endif
            </div>
        </div>

        <div>
            <input id="searchBox"
                   placeholder="Tìm theo mã / tên học phần..."
                   value="{{ $search ?? '' }}">
        </div>
    </div>

    {{-- Filter --}}
    <form id="filterForm"
          method="GET"
          action="{{ route('truongbomon.quanlygiangvien.phanconggiangday') }}"
          class="filter-bar">
        <div class="filter-group">
            <label for="academic_year_id">Năm học</label>
            <select name="academic_year_id" id="academic_year_id" onchange="this.form.submit()">
                <option value="">-- Chọn năm học --</option>
                @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ ($selectedYearId ?? '') == $y->id ? 'selected' : '' }}>
                        {{ $y->year_code }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <label for="semester_id">Học kỳ</label>
            <select name="semester_id" id="semester_id" onchange="this.form.submit()">
                <option value="">-- Chọn học kỳ --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->id }}" {{ ($selectedSemesterId ?? '') == $s->id ? 'selected' : '' }}>
                        {{ $s->semester_name }}
                        @if($s->academicYear)
                            ({{ $s->academicYear->year_code }})
                        @endif
                    </option>
                @endforeach
            </select>
        </div>

        <input type="hidden" name="q" id="qHidden" value="{{ $search ?? '' }}">
    </form>

    @if(!$selectedYearId || !$selectedSemesterId)
        <p class="text-muted" style="margin-top:12px;">
            Vui lòng chọn <b>Năm học</b> và <b>Học kỳ</b> để xem danh sách học phần đã mở và lập phân công giảng dạy.
        </p>
    @else
        {{-- Bảng học phần --}}
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px;">Mã HP</th>
                        <th>Học phần</th>
                        <th style="width:80px;">Tín chỉ</th>
                        <th style="width:80px;">LT/TH</th>
                        <th>Phân công hiện tại</th>
                        <th style="width:120px;">Tổng tiết (môn)</th>
                        <th style="width:130px;text-align:center;">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="dataTable">
                @php
                    $totalCourses = $courseSemesters->count();
                @endphp
                @forelse($courseSemesters as $cs)
                    @php
                        $c = $cs->course;
                        $assigns = $cs->teachingAssignments;
                        $sumPeriodsCourse = $assigns->sum('total_periods');
                    @endphp
                    <tr>
                        <td>{{ $c?->course_code }}</td>
                        <td>
                            <div class="course-title">{{ $c?->course_name }}</div>
                            <div class="course-sub">
                                {{ $c?->educationProgram?->program_name }}
                                @if($c?->educationProgram?->cohort_code)
                                    ({{ $c->educationProgram->cohort_code }})
                                @endif
                            </div>
                        </td>
                        <td>
                            {{ $c?->credit ?? '-' }}
                        </td>
                        <td>
                            LT: {{ $c?->theory_credits ?? 0 }}<br>
                            TH: {{ $c?->practice_credits ?? 0 }}
                        </td>
                        <td>
                            @if($assigns->count())
                                @foreach($assigns as $a)
                                    <div class="badge-assignment">
                                        {{ $a->lecture?->full_name ?? 'GV ?' }}
                                        <span>
                                            (LT: {{ $a->theory_groups }}, TH: {{ $a->practice_groups }},
                                            {{ $a->total_periods }} tiết)
                                        </span>
                                    </div>
                                @endforeach
                            @else
                                <span class="text-muted">Chưa phân công</span>
                            @endif
                        </td>
                        <td>
                            {{ $sumPeriodsCourse }} tiết
                        </td>
                        <td style="text-align:center;">
                            <button type="button"
                                    class="btn btn-outline"
                                    onclick="openAssignModal({{ $cs->id }}, '{{ addslashes($c?->course_code) }}', '{{ addslashes($c?->course_name) }}')">
                                ⚙️ Phân công
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-muted" style="text-align:center;">
                            Không có học phần nào được mở trong học kỳ này.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="footer-actions">
            <small>
                @if($totalCourses)
                    Có <b>{{ $totalCourses }}</b> học phần được mở trong học kỳ này.
                    Hãy nhấn <b>⚙️ Phân công</b> để gán giảng viên và số nhóm.
                @else
                    Không có học phần nào. Hãy kiểm tra lại màn hình <b>Mở học phần theo Năm học / Học kỳ</b>.
                @endif
            </small>
        </div>
    @endif
</div>

{{-- Modal Phân công --}}
<div id="assignModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Phân công giảng dạy</h2>
            <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">✕</button>
        </div>
        <div class="modal-body">
            <form id="assignForm" method="POST" action="{{ route('truongbomon.quanlygiangvien.phanconggiangday.save') }}">
                @csrf
                <input type="hidden" name="course_semester_id" id="courseSemesterId">

                <div class="modal-field">
                    <label>Học phần</label>
                    <input type="text" id="courseInfo" readonly>
                </div>

                <div class="modal-row" style="margin-top:10px;">
                    <div class="modal-field">
                        <label>Giảng viên</label>
                        <select name="lecture_id" required>
                            <option value="">-- Chọn giảng viên --</option>
                            @foreach($lecturers as $lec)
                                <option value="{{ $lec->id }}">{{ $lec->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Ghi chú (tuỳ chọn)</label>
                        <input type="text" name="note" placeholder="VD: Dạy lớp CNTT-K25A, K25B...">
                    </div>
                </div>

                <div class="modal-row" style="margin-top:10px;">
                    <div class="modal-field">
                        <label>Số nhóm Lý thuyết</label>
                        <input type="number" name="theory_groups" min="0" value="0">
                    </div>
                    <div class="modal-field">
                        <label>Số nhóm Thực hành</label>
                        <input type="number" name="practice_groups" min="0" value="0">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">Hủy</button>
                    <button type="submit" class="btn btn-primary">💾 Lưu phân công</button>
                </div>
            </form>

            <div class="alert alert-warning" style="margin-top:10px;">
                Hệ thống sẽ tự tính số tiết theo CTĐT (LT: 15 tiết/tín chỉ, TH: 30 tiết/tín chỉ) và
                cảnh báo nếu tổng giờ của giảng viên vượt định mức <b>max_standard_hours</b> (mặc định 600 tiết/năm).
            </div>
        </div>
    </div>
</div>

<script>
// search realtime (front-end)
document.getElementById('searchBox').addEventListener('keyup', function(){
    const kw = this.value.toLowerCase();
    document.getElementById('qHidden').value = this.value; // sync để khi submit filter vẫn giữ
    document.querySelectorAll('#dataTable tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(kw) ? '' : 'none';
    });
});

// Modal logic
function openAssignModal(courseSemesterId, courseCode, courseName){
    document.getElementById('courseSemesterId').value = courseSemesterId;
    document.getElementById('courseInfo').value = courseCode + ' - ' + courseName;

    // reset form basic
    const form = document.getElementById('assignForm');
    form.querySelector('select[name="lecture_id"]').value = '';
    form.querySelector('input[name="note"]').value = '';
    form.querySelector('input[name="theory_groups"]').value = 0;
    form.querySelector('input[name="practice_groups"]').value = 0;

    document.getElementById('assignModal').style.display = 'flex';
}

function closeAssignModal(){
    document.getElementById('assignModal').style.display = 'none';
}
</script>
@endsection
