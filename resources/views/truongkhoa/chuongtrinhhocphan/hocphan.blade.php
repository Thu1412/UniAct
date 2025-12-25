@extends('layouts.apptruongkhoa')

@section('title', 'Trưởng Khoa - Quản lý Học phần')

@section('content')
<style>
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
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    body.dark-mode .container {
        background:#2c2c3e;
        color:#f1f1f1;
        box-shadow:0 6px 18px rgba(0,0,0,0.35);
    }

    /* ===== TIÊU ĐỀ CHUYỂN MÀU ===== */
    .page-title {
        font-size: 26px;
        font-weight: 800;
        margin: 0;
        letter-spacing: 0.5px;
        position: relative;
        display: inline-block;
        padding: 8px 18px;
        background: linear-gradient(90deg, #ff1e1e, #ff6b6b, #ff1e1e);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-size: 400% 400%;
        animation: title-shine 3s linear infinite;
        text-align: left;
    }

    @keyframes title-shine {
        0% { background-position: -200px center; }
        100% { background-position: 200px center; }
    }

    .page-title::after {
        content: "";
        display: block;
        width: 0%;
        height: 3px;
        margin: 6px 0 0;
        background: linear-gradient(90deg, #ff1e1e, #ff6b6b, #ff1e1e);
        border-radius: 999px;
        animation: underlineGrow 1.2s ease-out forwards;
    }

    @keyframes underlineGrow {
        from { width: 0; }
        to   { width: 55%; }
    }

    .dark-mode .page-title {
        background: linear-gradient(90deg, #ff5252, #ff9999, #ff5252);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .header-row {
        display:flex;
        justify-content:space-between;
        align-items:flex-end;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    /* ===== FILTER BAR ===== */
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: flex-end;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .filter-group select,
    .filter-group input[type="text"] {
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        min-width: 180px;
        outline: none;
    }

    .filter-group input[type="text"]::placeholder {
        font-size: 13px;
        color: #9ca3af;
    }

    .dark-mode .filter-group select,
    .dark-mode .filter-group input[type="text"] {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    /* ===== TABLE & SEMESTER BADGE ===== */
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    table th, table td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align:center;
        font-size:14px;
    }
    table th {
        background: #f1f5f9;
        font-weight:600;
    }
    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }

    tbody tr:hover { background-color: #f3f4f6; }
    body.dark-mode table tbody tr:hover { background:#2b3443; }

    .semester-badge {
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        display: inline-block;
        text-transform: capitalize;
    }
    .semester-1 { background: #dcfce7; color: #16a34a; }
    .semester-2 { background: #fef9c3; color: #ca3c04ff; }
    .semester-3 { background: #dbeafe; color: #2563eb; }

    /* Dòng header Học kỳ */
    .semester-row { background: #e5e7eb; }
    .semester-row td {
        font-weight: 600;
        text-align: left;
    }
    .dark-mode .semester-row { background:#4b5563; }

    .semester-header-main {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }
    .semester-header-main .left { font-size: 14px; }
    .semester-header-main .right { font-size: 13px; color: #4b5563; }
    .dark-mode .semester-header-main .right { color:#e5e7eb; }

    .semester-header-main .badge {
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        margin-left: 4px;
    }
    .badge-count  { background:#eff6ff; color:#1d4ed8; }
    .badge-credit { background:#ecfdf3; color:#15803d; }

    /* Ẩn cột Bộ môn nếu không cần thiết */
    .department-col { display: none; }
</style>

<div class="container">
    <div class="header-row">
        <h1 class="page-title">Quản lý Học phần (Trưởng khoa)</h1>

        <div class="filter-bar">
            {{-- 🔹 Lọc theo Khóa (cohort_code: K25, D24...) --}}
            <div class="filter-group">
                <select id="filterCohort">
                    <option value="">-- Tất cả Khóa --</option>
                    @foreach($cohorts as $cohort)
                        <option value="{{ $cohort->cohort_code }}">{{ $cohort->cohort_code }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 🔹 Lọc theo CTĐT (phụ thuộc Khóa) --}}
            <div class="filter-group">
                <select id="filterProgram">
                    <option value="">-- Tất cả CTĐT --</option>
                    @foreach($programs as $p)
                        <option value="{{ $p->id }}" data-cohort="{{ $p->cohort_code }}">
                            {{ $p->program_name }} @if($p->cohort_code) ({{ $p->cohort_code }}) @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Search theo từ khóa --}}
            <div class="filter-group">
                <input type="text" id="searchCourse" placeholder="Tìm kiếm mã / tên học phần, CTĐT...">
            </div>
        </div>
    </div>

    @php
        // Gom nhóm theo Học kỳ + Năm học
        $groupedCourses = $courses instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? $courses->getCollection()->groupBy(function($c) {
                $cs = $c->courseSemesters->first();
                if (!$cs || !$cs->semester) {
                    return 'Khác||';
                }
                $semName  = $cs->semester->semester_name;
                $yearCode = $cs->semester->academicYear->year_code ?? '';
                return $semName.'||'.$yearCode;
            })
            : $courses->groupBy(function($c) {
                $cs = $c->courseSemesters->first();
                if (!$cs || !$cs->semester) {
                    return 'Khác||';
                }
                $semName  = $cs->semester->semester_name;
                $yearCode = $cs->semester->academicYear->year_code ?? '';
                return $semName.'||'.$yearCode;
            });
    @endphp

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Mã HP</th>
                <th>Tên HP</th>
                <th>Nhóm HP</th>
                <th>Tín chỉ tổng</th>
                <th>Lý thuyết</th>
                <th>Thực hành</th>
                <th>CTĐT</th>
                <th class="department-col">Bộ môn</th>
                <th>Học kỳ</th>
                <th>Năm học</th>
                <th>Ngày tạo</th>
                <th>Ngày cập nhật</th>
            </tr>
        </thead>

        <tbody id="courseTable">
        @php $rowIndex = 1; @endphp
        @forelse($groupedCourses as $key => $items)
            @php
                [$semName, $yearCode] = explode('||', $key);
                $totalCredits = $items->sum('credit');
                $totalCourses = $items->count();
            @endphp

            {{-- Dòng header Học kỳ --}}
            <tr class="semester-row">
                <td colspan="13">
                    <div class="semester-header-main">
                        <div class="left">
                            {{ $semName ?: 'Khác' }}
                            @if($yearCode)
                                - Năm học {{ $yearCode }}
                            @endif
                        </div>
                        <div class="right">
                            <span class="badge badge-count">{{ $totalCourses }} học phần</span>
                            <span class="badge badge-credit">{{ $totalCredits }} tín chỉ</span>
                        </div>
                    </div>
                </td>
            </tr>

            {{-- Các dòng học phần của Học kỳ đó --}}
            @foreach($items as $c)
                @php $cs = $c->courseSemesters->first(); @endphp
                <tr class="course-row">
                    <td>{{ $rowIndex++ }}</td>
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
                            <div style="font-size:12px; color:#6b7280;">
                                Khóa {{ $c->educationProgram->cohort_code }}
                            </div>
                        @endif
                    </td>

                    <td class="department-col" data-department-id="{{ $c->department_id }}">
                        {{ $c->department?->department_name ?? '-' }}
                    </td>

                    <td data-semester-id="{{ $cs?->semester_id ?? '' }}">
                        @if($cs)
                            @php
                                $semesterName = strtolower($cs->semester?->semester_name ?? '');
                                $cls = '';
                                if(in_array($semesterName, ['học kỳ 1','học kỳ i']))      $cls = 'semester-1';
                                elseif(in_array($semesterName, ['học kỳ 2','học kỳ ii'])) $cls = 'semester-2';
                                elseif(in_array($semesterName, ['học kỳ 3','học kỳ iii']))$cls = 'semester-3';
                            @endphp
                            <span class="semester-badge {{ $cls }}">{{ $cs->semester->semester_name }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $cs?->semester?->academicYear?->year_code ?? '-' }}</td>

                    <td>{{ $c->created_at?->format('d-m-Y') }}</td>
                    <td>{{ $c->updated_at?->format('d-m-Y') }}</td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="13">Chưa có học phần nào.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($courses instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <div class="mt-3">
            {{ $courses->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

<script>
/* Lọc theo từ khóa + Khóa + CTĐT */
const searchCourseInput   = document.getElementById('searchCourse');
const filterProgramSelect = document.getElementById('filterProgram');
const filterCohortSelect  = document.getElementById('filterCohort');

function filterCourses() {
    const keyword           = (searchCourseInput.value || '').toLowerCase();
    const selectedProgramId = filterProgramSelect.value;
    const selectedCohort    = filterCohortSelect.value;

    // Chỉ lọc trên các dòng học phần, không đụng dòng header học kỳ
    document.querySelectorAll('#courseTable tr.course-row').forEach(row => {
        const text = Array.from(row.querySelectorAll('td'))
            .slice(1, 9) // từ Mã HP tới CTĐT/Bộ môn
            .map(td => td.textContent.toLowerCase())
            .join(' ');

        const matchesKeyword = text.includes(keyword);

        const programTd    = row.querySelector('td[data-program-id]');
        const rowProgramId = programTd ? programTd.dataset.programId : '';
        const rowCohort    = programTd ? (programTd.dataset.cohort || '') : '';

        const matchesCohort  = !selectedCohort    || rowCohort    === selectedCohort;
        const matchesProgram = !selectedProgramId || rowProgramId === selectedProgramId;

        row.style.display = (matchesKeyword && matchesCohort && matchesProgram) ? '' : 'none';
    });
}

/* Khi đổi Khóa: ẩn/hiện option CTĐT tương ứng + reset nếu lệch Khóa */
function handleCohortChange() {
    const selectedCohort = filterCohortSelect.value;
    const options = filterProgramSelect.querySelectorAll('option');

    options.forEach((opt, idx) => {
        if (idx === 0) { // option "Tất cả CTĐT"
            opt.hidden = false;
            return;
        }
        const optCohort = opt.dataset.cohort || '';
        if (!selectedCohort) {
            opt.hidden = false;
        } else {
            opt.hidden = (optCohort !== selectedCohort);
        }
    });

    // Nếu CTĐT đang chọn không thuộc Khóa đã chọn thì reset
    const currentSelected = filterProgramSelect.value;
    if (currentSelected) {
        const currentOpt = filterProgramSelect.querySelector(`option[value="${currentSelected}"]`);
        if (currentOpt && currentOpt.hidden) {
            filterProgramSelect.value = '';
        }
    }

    filterCourses();
}

if (searchCourseInput)   searchCourseInput.addEventListener('keyup',  filterCourses);
if (filterProgramSelect) filterProgramSelect.addEventListener('change', filterCourses);
if (filterCohortSelect)  filterCohortSelect.addEventListener('change', handleCohortChange);
</script>
@endsection
