@extends('layouts.appbomon')

@section('title', 'Báo cáo kết thúc học phần - Trưởng Bộ môn')

@section('content')
<style>
    :root {
        --bg: #f9fafb;
        --card: #ffffff;
        --text: #111827;
        --muted: #6b7280;
        --border: #e5e7eb;
        --soft: #f3f4f6;
        --primary: #2563eb;
    }

    .dark-mode {
        --bg: #1f2937;
        --card: #111827;
        --text: #f9fafb;
        --muted: #9ca3af;
        --border: #374151;
        --soft: #020617;
    }

    body {
        background: var(--bg);
        color: var(--text);
    }

    .page-container {
        max-width: 1350px;
        margin: 24px auto;
        padding: 0 10px 24px;
    }

    .card-shadow {
        background: var(--card);
        border-radius: 14px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
        border: 1px solid var(--border);
    }

    .card-header-custom {
        padding: 16px 20px 10px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }

    .card-title {
        font-size: 18px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--text);
        margin-bottom: 2px;
    }

    .card-subtitle {
        font-size: 13px;
        color: var(--muted);
    }

    .badge-soft {
        border-radius: 999px;
        padding: 6px 13px;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--border);
        background: var(--soft);
        color: var(--muted);
        white-space: nowrap;
    }

    .badge-soft strong {
        color: var(--text);
    }

    /* HEADER PAGE */
    .page-header-meta {
        font-size: 13px;
        color: var(--muted);
    }

    /* FILTER BOX */
    .filter-box {
        background: var(--soft);
        border-radius: 0 0 14px 14px;
        border-bottom: 1px solid var(--border);
        border-top: 1px solid var(--border);
        padding: 12px 20px 14px;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 18px;
        align-items: center;
    }

    .filter-col {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-label {
        font-size: 13px;
        font-weight: 500;
        color: var(--muted);
        white-space: nowrap;
    }

    .filter-select,
    .filter-input {
        border-radius: 999px;
        border: 1px solid var(--border);
        padding: 6px 11px;
        font-size: 13px;
        outline: none;
        background: #ffffff;
        color: var(--text);
    }

    .filter-select {
        min-width: 190px;
    }

    .filter-input {
        width: 260px;   /* ô search ngắn lại cho gọn */
        max-width: 100%;
    }

    .filter-input::placeholder {
        color: #9ca3af;
    }

    .filter-select:focus,
    .filter-input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    /* TABLE */
    .table-wrapper {
        padding: 10px 20px 18px;
    }

    .report-table-wrap {
        border-radius: 0 0 14px 14px;
        overflow: hidden;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
        font-size: 13px;
    }

    thead tr {
        background: var(--soft);
    }

    thead th {
        padding: 10px 8px;
        font-weight: 600;
        color: #374151;
        border-bottom: 1px solid var(--border);
        text-align: center;
        white-space: nowrap;
    }

    tbody td {
        padding: 9px 8px;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }

    tbody tr:hover {
        background: rgba(37, 99, 235, 0.03);
    }

    .text-muted-sm {
        font-size: 12px;
        color: var(--muted);
    }

    .badge-status {
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge-status-success {
        background: #ecfdf3;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .badge-status-warning {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fed7aa;
    }

    .badge-status-secondary {
        background: #f3f4f6;
        color: #374151;
        border: 1px solid #e5e7eb;
    }

    .pill-code {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 11px;
        background: #eef2ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
        gap: 6px;
    }

    .pill-program {
        font-size: 11px;
        border-radius: 999px;
        padding: 3px 9px;
        background: #ecfeff;
        color: #155e75;
        border: 1px solid #a5f3fc;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .stat-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 999px;
        padding: 4px 9px;
        font-size: 11px;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        min-width: 56px;
    }

    .notes-cell {
        max-width: 260px;
        font-size: 12px;
    }

    .notes-placeholder {
        color: #9ca3af;
        font-style: italic;
    }

    @media (max-width: 992px) {
        .page-container {
            padding: 0 8px 16px;
        }
        .card-header-custom {
            flex-direction: column;
            align-items: flex-start;
        }
        .filter-row {
            flex-direction: column;
            align-items: flex-start;
        }
        .filter-col {
            width: 100%;
        }
        .filter-input {
            width: 100%;
        }
    }

    /* Dark mode tweaks */
    body.dark-mode .card-shadow {
        background: #111827;
        border-color: #1f2937;
        box-shadow: 0 12px 30px rgba(0,0,0,0.7);
    }
    body.dark-mode .card-title { color: #f9fafb; }
    body.dark-mode .card-subtitle { color: #9ca3af; }
    body.dark-mode thead tr { background: #111827; }
    body.dark-mode thead th {
        color: #e5e7eb;
        border-color: #1f2937;
    }
    body.dark-mode tbody td { border-color: #1f2937; }
    body.dark-mode tbody tr:hover { background: #020617; }
    body.dark-mode .filter-box {
        background: #020617;
        border-color: #1f2937;
    }
    body.dark-mode .filter-select,
    body.dark-mode .filter-input {
        background: #020617;
        color: #e5e7eb;
        border-color: #374151;
    }
    body.dark-mode .pill-code {
        background: #1d243f;
        border-color: #4f46e5;
        color: #e0e7ff;
    }
    body.dark-mode .pill-program {
        background: #042f2e;
        border-color: #0e7490;
        color: #a5f3fc;
    }
    body.dark-mode .stat-chip {
        background: #020617;
        border-color: #1f2937;
        color: #e5e7eb;
    }
</style>

<div class="page-container">
    {{-- HEADER PAGE --}}
    <div class="mb-3 d-flex flex-wrap justify-content-between align-items-start">
        <div>
            <h4 class="mb-1" style="font-weight: 650;">
                <i class="fas fa-flag-checkered mr-2 text-primary"></i>
                Báo cáo kết thúc học phần
            </h4>
            <div class="page-header-meta">
                Bộ môn:
                <strong>{{ $departmentName ?? 'Chưa xác định' }}</strong>
                &nbsp;•&nbsp;
                Năm học:
                <strong>{{ optional($currentYear)->year_code ?? 'Chưa thiết lập' }}</strong>
                &nbsp;•&nbsp;
                Học kỳ:
                <strong>{{ optional($currentSemester)->semester_name ?? 'Chưa thiết lập' }}</strong>
            </div>
        </div>
        <div class="mt-2 mt-md-0 text-right">
            <span class="badge-soft">
                <i class="fas fa-user-tie"></i> Vai trò: <strong>Trưởng bộ môn</strong>
            </span>
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    {{-- CARD DANH SÁCH --}}
    <div class="card-shadow">
        <div class="card-header-custom">
            <div>
                <div class="card-title">
                    <i class="fas fa-list-check text-primary"></i>
                    Danh sách học phần & kết quả kết thúc
                </div>
                <div class="card-subtitle">
                    Tổng số học phần: <strong>{{ $courseReports->count() }}</strong>
                </div>
            </div>
            <div>
                <span class="badge-soft">
                    <i class="fas fa-circle text-success" style="font-size: 8px;"></i>
                    Theo học kỳ / năm học hiện tại
                </span>
            </div>
        </div>

        {{-- FILTER BOX (FE filter) --}}
        <div class="filter-box">
            <div class="filter-row">
                <div class="filter-col">
                    <span class="filter-label">
                        <i class="fas fa-filter mr-1"></i>Chương trình:
                    </span>
                    <select class="filter-select" id="filterProgram">
                        <option value="">Tất cả CTĐT</option>
                        @php
                            $programNames = $courseReports->pluck('program_name')->filter()->unique();
                        @endphp
                        @foreach($programNames as $pName)
                            <option value="{{ $pName }}">{{ $pName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-col">
                    <span class="filter-label">Trạng thái:</span>
                    <select class="filter-select" id="filterStatus">
                        <option value="">Tất cả</option>
                        <option value="success">Đã tổ chức thi</option>
                        <option value="warning">Chưa tổ chức thi</option>
                        <option value="secondary">Thiếu dữ liệu</option>
                    </select>
                </div>

                <div class="filter-col" style="margin-left:auto;">
                    <span class="filter-label">Tìm kiếm:</span>
                    <input type="text"
                           class="filter-input"
                           id="filterSearch"
                           placeholder="Mã / tên học phần...">
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="table-wrapper report-table-wrap">
            <div class="table-responsive">
                <table id="courseReportTable">
                    <thead>
                        <tr class="text-center align-middle">
                            <th style="width: 55px;">STT</th>
                            <th style="min-width: 220px;">Học phần</th>
                            <th style="width: 130px;">Chương trình</th>
                            <th style="width: 110px;">Số GV dạy</th>
                            <th style="width: 130px;">Tổng tiết giảng dạy</th>
                            <th style="width: 90px;">Số kỳ thi</th>
                            <th style="width: 120px;">SV dự kiến thi</th>
                            <th style="width: 140px;">Trạng thái</th>
                            <th style="min-width: 260px;">Nhận xét / Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($courseReports as $index => $report)
                            @php
                                $course = $report->course;
                                $statusClass = $report->status_type === 'success'
                                    ? 'badge-status-success'
                                    : ($report->status_type === 'warning'
                                        ? 'badge-status-warning'
                                        : 'badge-status-secondary');
                            @endphp
                            <tr class="course-row"
                                data-program="{{ $report->program_name }}"
                                data-status="{{ $report->status_type }}">
                                <td class="text-center align-middle">
                                    {{ $index + 1 }}
                                </td>

                                <td class="align-middle text-left">
                                    <div style="font-weight: 600;">
                                        {{ $course->course_name ?? '---' }}
                                    </div>
                                    <div class="mt-1 d-flex align-items-center flex-wrap" style="gap: 4px;">
                                        <span class="pill-code">
                                            <i class="fas fa-hashtag"></i>
                                            {{ $course->course_code ?? '---' }}
                                        </span>
                                        @if($course->credit)
                                            <span class="stat-chip">
                                                {{ $course->credit }} tín chỉ
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="align-middle text-center">
                                    @if($report->program_name)
                                        <span class="pill-program">
                                            <i class="fas fa-graduation-cap"></i>
                                            {{ $report->program_name }}
                                        </span>
                                    @else
                                        <span class="text-muted-sm">Chưa gắn CTĐT</span>
                                    @endif
                                </td>

                                <td class="align-middle text-center">
                                    <span class="stat-chip">
                                        {{ $report->lecturer_count ?? 0 }} GV
                                    </span>
                                </td>

                                <td class="align-middle text-center">
                                    <span class="stat-chip">
                                        {{ number_format($report->total_periods ?? 0) }} tiết
                                    </span>
                                </td>

                                <td class="align-middle text-center">
                                    <span class="stat-chip">
                                        {{ $report->exam_count ?? 0 }} kỳ
                                    </span>
                                </td>

                                <td class="align-middle text-center">
                                    <span class="stat-chip">
                                        {{ $report->expected_students ?? 0 }} SV
                                    </span>
                                </td>

                                <td class="align-middle text-center">
                                    <span class="badge-status {{ $statusClass }}">
                                        <i class="fas fa-circle" style="font-size: 7px;"></i>
                                        {{ $report->status }}
                                    </span>
                                </td>

                                <td class="align-middle notes-cell">
                                    @if($report->notes)
                                        {{ $report->notes }}
                                    @else
                                        <span class="notes-placeholder">
                                            Chưa có nhận xét. Trưởng bộ môn có thể ghi nhận xét tổng kết học phần tại đây (khi hệ thống hỗ trợ chỉnh sửa).
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Chưa có dữ liệu báo cáo kết thúc học phần cho học kỳ / năm học hiện tại.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- JS filter đơn giản trên FE --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const programSelect = document.getElementById('filterProgram');
        const statusSelect  = document.getElementById('filterStatus');
        const searchInput   = document.getElementById('filterSearch');
        const rows          = document.querySelectorAll('#courseReportTable tbody tr.course-row');

        function applyFilter() {
            const program = (programSelect.value || '').toLowerCase();
            const status  = (statusSelect.value || '').toLowerCase();
            const keyword = (searchInput.value || '').toLowerCase();

            rows.forEach(row => {
                const rowProgram = (row.getAttribute('data-program') || '').toLowerCase();
                const rowStatus  = (row.getAttribute('data-status') || '').toLowerCase();
                const textContent = row.innerText.toLowerCase();

                let visible = true;

                if (program && rowProgram !== program) visible = false;
                if (status && rowStatus !== status)   visible = false;
                if (keyword && !textContent.includes(keyword)) visible = false;

                row.style.display = visible ? '' : 'none';
            });
        }

        if (programSelect) programSelect.addEventListener('change', applyFilter);
        if (statusSelect)  statusSelect.addEventListener('change', applyFilter);
        if (searchInput)   searchInput.addEventListener('input', applyFilter);
    });
</script>
@endsection
