@extends('layouts.appbomon')

@section('title', 'Kết luận khối lượng công việc - Trưởng Bộ môn')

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

    .workload-page {
        max-width: 1200px;
        margin: 24px auto;
    }

    /* Header page */
    .workload-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 16px;
        padding: 0 4px;
    }

    .workload-title {
        font-size: 20px;
        font-weight: 650;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .workload-subtitle {
        font-size: 13px;
        color: var(--muted);
    }

    .badge-role {
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--soft);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted);
        white-space: nowrap;
    }

    .badge-role strong {
        color: var(--text);
    }

    /* Summary cards */
    .summary-row {
        margin-bottom: 16px;
        padding: 0 4px;
    }

    .summary-card {
        background: var(--card);
        border-radius: 14px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
        border: 1px solid var(--border);
        transition: all 0.2s ease;
    }

    .summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
    }

    .summary-icon {
        width: 38px;
        height: 38px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        font-size: 18px;
    }

    .summary-info {
        display: flex;
        flex-direction: column;
    }

    .summary-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--muted);
        font-weight: 600;
    }

    .summary-value {
        font-size: 18px;
        font-weight: 700;
        color: var(--text);
        margin-top: 2px;
    }

    .summary-sub {
        font-size: 11px;
        color: #9ca3af;
    }

    /* Card danh sách khối lượng */
    .workload-card {
        background: var(--card);
        border-radius: 14px;
        border: 1px solid var(--border);
        box-shadow: 0 8px 24px rgba(15,23,42,0.06);
        overflow: hidden;
    }

    .workload-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .workload-card-title {
        font-size: 15px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .workload-card-sub {
        font-size: 12px;
        color: var(--muted);
    }

    .workload-card-body {
        padding: 10px 18px 18px;
    }

    /* Table */
    .workload-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .workload-table thead th {
        background: var(--soft);
        border-bottom: 1px solid var(--border);
        padding: 9px 8px;
        text-align: center;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        white-space: nowrap;
    }

    .workload-table tbody td {
        border-bottom: 1px solid var(--border);
        padding: 8px 8px;
        vertical-align: middle;
        text-align: center;
    }

    .workload-table tbody tr:hover {
        background: rgba(37,99,235,0.03);
    }

    .lecture-name {
        font-weight: 600;
        color: var(--text);
    }

    .lecture-meta {
        font-size: 12px;
        color: var(--muted);
        text-align: left;
    }

    .lecture-cell {
        text-align: left;
    }

    .badge-status {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .badge-status-over {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #fecaca;
    }

    .badge-status-ok {
        background: #ecfdf3;
        color: #166534;
        border-color: #bbf7d0;
    }

    .badge-status-low {
        background: #fffbeb;
        color: #92400e;
        border-color: #fed7aa;
    }

    .workload-notes {
        font-size: 12px;
        text-align: left;
    }

    .workload-notes .placeholder {
        color: #9ca3af;
        font-style: italic;
    }

    /* Dark mode */
    body.dark-mode .workload-card,
    body.dark-mode .summary-card {
        background: #111827;
        border-color: #1f2937;
        box-shadow: 0 10px 26px rgba(0,0,0,0.7);
    }

    body.dark-mode .summary-label {
        color: #9ca3af;
    }

    body.dark-mode .summary-value {
        color: #f9fafb;
    }

    body.dark-mode .summary-sub {
        color: #9ca3af;
    }

    body.dark-mode .workload-table thead th {
        background: #020617;
        border-color: #1f2937;
        color: #e5e7eb;
    }

    body.dark-mode .workload-table tbody td {
        border-color: #1f2937;
    }

    body.dark-mode .workload-table tbody tr:hover {
        background: #020617;
    }
</style>

<div class="workload-page">

    {{-- HEADER + THÔNG TIN CHUNG --}}
    <div class="workload-header">
        <div>
            <h4 class="workload-title">
                <i class="fas fa-file-signature text-primary"></i>
                Kết luận khối lượng công việc giảng viên
            </h4>
            <div class="workload-subtitle">
                Năm học:
                <strong>{{ optional($currentYear)->year_code ?? 'Chưa thiết lập' }}</strong>
                &nbsp;•&nbsp;
                Học kỳ:
                <strong>{{ optional($currentSemester)->semester_name ?? 'Chưa thiết lập' }}</strong>
            </div>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="badge-role">
                <i class="fas fa-user-tie"></i>
                Vai trò: <strong>Trưởng bộ môn</strong>
            </span>
        </div>
    </div>

    {{-- TÍNH TOÁN THỐNG KÊ NHANH --}}
    @php
        $totalLecturers    = $workloads->count();
        $totalStandardHours = $workloads->sum('standard_hours');
        $avgStandardHours  = $totalLecturers ? $totalStandardHours / $totalLecturers : 0;

        $overLimitCount = $workloads->filter(function ($w) {
            $lecture = optional($w->lecture);
            $max = $lecture->max_standard_hours ?? 600;
            return ($w->standard_hours ?? 0) > $max;
        })->count();

        $reachThresholdCount = $workloads->filter(function ($w) {
            $lecture = optional($w->lecture);
            $max = $lecture->max_standard_hours ?? 600;
            $total = $w->standard_hours ?? 0;
            return $total <= $max && $total >= 0.9 * $max;
        })->count();
    @endphp

    {{-- SUMMARY CARDS --}}
    <div class="row summary-row">
        <div class="col-sm-6 col-md-3 mb-2">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="summary-info">
                    <div class="summary-label">Số giảng viên</div>
                    <div class="summary-value">{{ $totalLecturers }}</div>
                    <div class="summary-sub">Thuộc bộ môn của anh/chị</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3 mb-2">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="summary-info">
                    <div class="summary-label">Giờ chuẩn TB</div>
                    <div class="summary-value">{{ number_format($avgStandardHours, 2) }}</div>
                    <div class="summary-sub">Theo workload hiện tại</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3 mb-2">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-level-up-alt"></i>
                </div>
                <div class="summary-info">
                    <div class="summary-label">Vượt định mức</div>
                    <div class="summary-value">{{ $overLimitCount }}</div>
                    <div class="summary-sub">Tổng giờ &gt; định mức</div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-md-3 mb-2">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="summary-info">
                    <div class="summary-label">Đạt / Tiệm cận</div>
                    <div class="summary-value">{{ $reachThresholdCount }}</div>
                    <div class="summary-sub">≥ 90% và ≤ định mức</div>
                </div>
            </div>
        </div>
    </div>

    {{-- THÔNG BÁO --}}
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

    {{-- CARD DANH SÁCH KẾT LUẬN --}}
    <div class="workload-card">
        <div class="workload-card-header">
            <div>
                <div class="workload-card-title">
                    <i class="fas fa-list text-primary"></i>
                    Tổng hợp khối lượng công việc giảng viên bộ môn
                </div>
                <div class="workload-card-sub">
                    Dựa trên dữ liệu giờ giảng, coi thi và nhiệm vụ khác trong học kỳ / năm học hiện tại.
                </div>
            </div>
        </div>

        <div class="workload-card-body">
            <div class="table-responsive">
                <table class="workload-table">
                    <thead>
                        <tr class="text-center align-middle">
                            <th style="width: 55px;">STT</th>
                            <th style="min-width: 220px;">Giảng viên</th>
                            <th style="width: 110px;">Mã GV</th>
                            <th style="width: 120px;">Giờ giảng dạy</th>
                            <th style="width: 120px;">Giờ coi thi</th>
                            <th style="width: 130px;">Nhiệm vụ khác</th>
                            <th style="width: 130px;">Tổng giờ chuẩn</th>
                            <th style="width: 150px;">Định mức</th>
                            <th style="min-width: 230px;">Nhận xét / Kết luận</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($workloads as $index => $workload)
                            @php
                                $lecture     = optional($workload->lecture);
                                $total       = $workload->standard_hours ?? 0;
                                $maxStandard = $lecture->max_standard_hours ?? 600;
                                $ratio       = $maxStandard > 0 ? $total / $maxStandard : 0;

                                $statusClass = 'badge-status-low';
                                $statusText  = 'Chưa đạt';
                                if ($total > $maxStandard) {
                                    $statusClass = 'badge-status-over';
                                    $statusText  = 'Vượt định mức';
                                } elseif ($ratio >= 0.9) {
                                    $statusClass = 'badge-status-ok';
                                    $statusText  = 'Đạt / Tiệm cận';
                                }
                            @endphp
                            <tr>
                                <td class="align-middle">
                                    {{ $index + 1 }}
                                </td>

                                <td class="align-middle lecture-cell">
                                    <div class="lecture-name">
                                        {{ $lecture->full_name ?? '---' }}
                                    </div>
                                    <div class="lecture-meta">
                                        Bộ môn: {{ optional($lecture->department)->department_name ?? '---' }}
                                    </div>
                                </td>

                                <td class="align-middle">
                                    {{ $lecture->lecturer_code ?? '---' }}
                                </td>

                                <td class="align-middle">
                                    {{ number_format($workload->teaching_hours ?? 0, 2) }}
                                </td>

                                <td class="align-middle">
                                    {{ number_format($workload->exam_proctoring_hours ?? 0, 2) }}
                                </td>

                                <td class="align-middle">
                                    {{ number_format($workload->other_duty_hours ?? 0, 2) }}
                                </td>

                                <td class="align-middle">
                                    <strong>{{ number_format($total, 2) }}</strong>
                                </td>

                                <td class="align-middle">
                                    {{ number_format($maxStandard, 2) }}<br>
                                    <span class="badge-status {{ $statusClass }} mt-1">
                                        <i class="fas fa-circle" style="font-size: 7px;"></i>
                                        {{ $statusText }}
                                    </span>
                                </td>

                                <td class="align-middle">
                                    <div class="workload-notes">
                                        @if($workload->notes)
                                            {{ $workload->notes }}
                                        @else
                                            <span class="placeholder">
                                                Chưa có nhận xét. Trưởng bộ môn có thể bổ sung nhận xét trong
                                                màn hình chi tiết hoặc phiếu đánh giá (nếu hệ thống có).
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Chưa có dữ liệu khối lượng công việc cho học kỳ / năm học hiện tại.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
