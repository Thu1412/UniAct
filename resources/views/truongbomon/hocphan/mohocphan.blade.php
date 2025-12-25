@extends('layouts.appbomon')

@section('title', 'Mở học phần theo năm học / học kỳ')

@section('content')
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f9fafb;
        margin: 0;
    }
    .dark-mode {
        background: #1f2937;
        color: #f3f4f6;
    }

    .container {
        max-width: 1200px;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        padding: 20px 20px 24px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.08);
    }
    .dark-mode .container {
        background: #2c2c3e;
        color: #f1f1f1;
        box-shadow: 0 6px 18px rgba(0,0,0,0.35);
    }

    .container-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 14px;
    }
    .header-title {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .header-title h1 {
        font-size: 22px;
        font-weight: 600;
        margin: 0;
        color: #111827;
    }
    .dark-mode .header-title h1 { color: #f3f4f6; }
    .header-subtitle {
        font-size: 13px;
        color: #6b7280;
    }
    .dark-mode .header-subtitle { color: #9ca3af; }
    .header-badges {
        margin-top: 4px;
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
    }
    .badge-filter {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 500;
    }
    .badge-filter span { font-weight: 600; }

    .header-search {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    #searchBox {
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        min-width: 230px;
    }
    .dark-mode #searchBox {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 18px;
        align-items: center;
        margin-bottom: 14px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
    }
    .dark-mode .filter-bar {
        background: #111827;
        border-color: #374151;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 190px;
    }
    .filter-group label {
        font-size: 12px;
        font-weight: 600;
        color: #4b5563;
        text-transform: uppercase;
        letter-spacing: .03em;
    }
    .dark-mode .filter-group label { color: #e5e7eb; }

    .filter-group select,
    .filter-group input {
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 13px;
    }
    .dark-mode .filter-group select,
    .dark-mode .filter-group input {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    .btn {
        padding: 8px 16px;
        border-radius: 8px;
        border: none;
        font-size: 13px;
        cursor: pointer;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: 0.2s;
    }
    .btn-primary {
        background: #2563eb;
        color: #fff;
    }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary {
        background: #f3f4f6;
        color: #111827;
    }
    .btn-secondary:hover { background: #e5e7eb; }

    .table-wrapper {
        margin-top: 10px;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }
    .dark-mode .table-wrapper { border-color: #374151; }

    table {
        width: 100%;
        border-collapse: collapse;
    }
    table th, table td {
        padding: 10px 10px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
        text-align: left;
    }
    table th {
        background: #f1f5f9;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #4b5563;
    }
    table th.text-center,
    table td.text-center { text-align: center; }

    .dark-mode table th {
        background: #374151;
        color: #f3f4f6;
        border-bottom-color: #4b5563;
    }
    .dark-mode table td {
        border-bottom-color: #374151;
        color: #f3f4f6;
    }
    tbody tr:hover { background: #f9fafb; }
    .dark-mode tbody tr:hover { background: #111827; }

    /* Trạng thái: mở = xanh, chưa mở = vàng */
    .badge-open {
        padding: 3px 8px;
        border-radius: 999px;
        background: #dcfce7;      /* xanh nhạt */
        color: #15803d;           /* xanh đậm */
        font-size: 11px;
        font-weight: 600;
    }
    .badge-closed {
        padding: 3px 8px;
        border-radius: 999px;
        background: #fef9c3;      /* vàng nhạt */
        color: #ca8a04;           /* vàng đậm */
        font-size: 11px;
        font-weight: 600;
    }

    .text-muted {
        color: #6b7280;
        font-size: 13px;
    }
    .dark-mode .text-muted { color: #9ca3af; }

    .footer-actions {
        margin-top: 12px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .footer-actions small {
        font-size: 12px;
        color: #6b7280;
    }
    .dark-mode .footer-actions small { color: #9ca3af; }
</style>

<div class="container">
    {{-- Header --}}
    <div class="container-header">
        <div class="header-title">
            <h1>Mở học phần theo Năm học / Học kỳ</h1>

            <div class="header-badges">
                @if($selectedCohort)
                    <span class="badge-filter">
                        <span>Khóa</span> {{ $selectedCohort }}
                    </span>
                @endif
                @if($selectedProgramId && ($programs->firstWhere('id',$selectedProgramId)))
                    <span class="badge-filter">
                        <span>CTĐT</span> {{ $programs->firstWhere('id',$selectedProgramId)->program_name }}
                    </span>
                @endif
                @if($selectedYearId && ($academicYears->firstWhere('id',$selectedYearId)))
                    <span class="badge-filter">
                        <span>Năm học</span> {{ $academicYears->firstWhere('id',$selectedYearId)->year_code }}
                    </span>
                @endif
                @if($selectedSemesterId && ($semesters->firstWhere('id',$selectedSemesterId)))
                    <span class="badge-filter">
                        <span>Học kỳ</span> {{ $semesters->firstWhere('id',$selectedSemesterId)->semester_name }}
                    </span>
                @endif
            </div>
        </div>

        <div class="header-search">
            <input id="searchBox"
                   name="q"
                   form="filterForm"
                   placeholder="Tìm theo mã / tên học phần..."
                   value="{{ $search ?? '' }}">
        </div>
    </div>

    {{-- Filter (GET) --}}
    <form id="filterForm"
          method="GET"
          action="{{ route('truongbomon.quanlyhocphan.mohocphan') }}"
          class="filter-bar">

        <div class="filter-group">
            <label for="cohort">Khóa</label>
            <select name="cohort" id="cohort" onchange="this.form.submit()">
                <option value="">-- Tất cả Khóa --</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort }}" {{ ($selectedCohort ?? '') == $cohort ? 'selected' : '' }}>
                        {{ $cohort }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <label for="program_id">Chương trình đào tạo</label>
            <select name="program_id" id="program_id" onchange="this.form.submit()">
                <option value="">-- Tất cả CTĐT --</option>
                @foreach($programs as $p)
                    <option value="{{ $p->id }}"
                            data-cohort="{{ $p->cohort_code }}"
                            {{ ($selectedProgramId ?? '') == $p->id ? 'selected' : '' }}>
                        {{ $p->program_name }} @if($p->cohort_code) ({{ $p->cohort_code }}) @endif
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <label for="academic_year_id">Năm học</label>
            <select name="academic_year_id" id="academic_year_id" onchange="this.form.submit()">
                <option value="">-- Chọn Năm học --</option>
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
                <option value="">-- Chọn Học kỳ --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->id }}" {{ ($selectedSemesterId ?? '') == $s->id ? 'selected' : '' }}>
                        {{ $s->semester_name }}
                    </option>
                @endforeach
            </select>
        </div>


        <div class="filter-group" style="min-width: 180px;">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-secondary">
                Lọc
            </button>
        </div>
    </form>

    @if(!$selectedSemesterId || !$selectedYearId)
        <p class="text-muted" style="margin-top:10px;">
            Vui lòng chọn đầy đủ <b>Năm học</b> và <b>Học kỳ</b> để cấu hình danh sách học phần được mở.
        </p>
    @else
        {{-- Form POST để lưu danh sách mở học phần --}}
        <form method="POST" action="{{ route('truongbomon.quanlyhocphan.mohocphan.store') }}">
            @csrf

            {{-- giữ lại filter trong POST --}}
            <input type="hidden" name="cohort" value="{{ $selectedCohort }}">
            <input type="hidden" name="program_id" value="{{ $selectedProgramId }}">
            <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
            <input type="hidden" name="semester_id" value="{{ $selectedSemesterId }}">

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th class="text-center" style="width:55px;">Mở</th>
                            <th style="width:110px;">Mã HP</th>
                            <th>Tên học phần</th>
                            <th style="width:70px;" class="text-center">Tín chỉ</th>
                            <th style="width:80px;" class="text-center">Lý thuyết</th>
                            <th style="width:90px;" class="text-center">Thực hành</th>
                            <th>CTĐT</th>
                            <th style="width:80px;" class="text-center">Khóa</th>
                            <th style="width:110px;" class="text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody id="dataTable">
                    @forelse($courses as $c)
                        @php
                            $opened    = $openedMap[$c->id] ?? false;
                            $statusId  = $opened ? $statusOpenId : $statusClosedId;
                            $statusTxt = $statusCodes[$statusId] ?? ($opened ? 'Đang được mở' : 'Chưa mở');
                        @endphp
                        <tr>
                            <td class="text-center">
                                <input type="checkbox"
                                       name="course_ids[]"
                                       value="{{ $c->id }}"
                                       {{ $opened ? 'checked' : '' }}>
                            </td>
                            <td>{{ $c->course_code }}</td>
                            <td>{{ $c->course_name }}</td>
                            <td class="text-center">{{ $c->credit }}</td>
                            <td class="text-center">{{ $c->theory_credits }}</td>
                            <td class="text-center">{{ $c->practice_credits }}</td>
                            <td>{{ $c->educationProgram?->program_name }}</td>
                            <td class="text-center">{{ $c->educationProgram?->cohort_code }}</td>
                            <td class="text-center">
                                @if($statusId == $statusOpenId)
                                    <span class="badge-open">{{ $statusTxt }}</span>
                                @else
                                    <span class="badge-closed">{{ $statusTxt }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-muted">
                                Không có học phần nào thỏa điều kiện lọc.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="footer-actions">
                <small>
                    @if($courses->count())
                        Đang hiển thị <b>{{ $courses->count() }}</b> học phần thuộc bộ môn của bạn.
                        Tick vào cột <b>Mở</b> để cập nhật trạng thái "<b>Đang được mở</b>" trong học kỳ này.
                    @else
                        Không có dữ liệu để cấu hình trong lựa chọn hiện tại.
                    @endif
                </small>

                @if($courses->count())
                    <button type="submit" class="btn btn-primary">
                        💾 Lưu danh sách học phần được mở
                    </button>
                @endif
            </div>
        </form>
    @endif
</div>

<script>
    // Search realtime (front-end)
    document.getElementById('searchBox').addEventListener('keyup', function(){
        const kw = this.value.toLowerCase();
        document.querySelectorAll('#dataTable tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(kw) ? '' : 'none';
        });
    });

    // Ẩn CTĐT không thuộc Khóa đang chọn (giống màn dshocphan)
    const cohortSelect  = document.getElementById('cohort');
    const programSelect = document.getElementById('program_id');

    function handleCohortChange() {
        const selectedCohort = cohortSelect.value;

        [...programSelect.options].forEach((opt, idx) => {
            if (idx === 0) { opt.hidden = false; return; }
            const optCohort = opt.dataset.cohort || '';
            opt.hidden = selectedCohort && optCohort !== selectedCohort;
        });

        const currentSelected = programSelect.value;
        if (currentSelected) {
            const currentOpt = programSelect.querySelector(`option[value="${currentSelected}"]`);
            if (currentOpt && currentOpt.hidden) {
                programSelect.value = '';
            }
        }
    }

    if (cohortSelect && programSelect) {
        cohortSelect.addEventListener('change', handleCohortChange);
        handleCohortChange();
    }
</script>
@endsection
