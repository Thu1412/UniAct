@extends('layouts.appbomon')

@section('title', 'Theo dõi tiến độ giờ chuẩn')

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
        padding: 20px 20px 28px;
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
        align-items: center;
        margin-bottom: 16px;
        gap: 12px;
    }
    .container-header h1 {
        font-size: 22px;
        font-weight: 600;
        margin: 0;
        color: #111827;
    }
    .dark-mode .container-header h1 {
        color: #f3f4f6;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        margin-bottom: 16px;
    }
    .filter-row .form-group {
        min-width: 220px;
    }
    .filter-row label {
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 4px;
        display: block;
    }

    .btn-primary-custom {
        background: #2563eb;
        border: none;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 14px;
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-primary-custom:hover {
        background: #1d4ed8;
    }

    table.table-progress {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-size: 14px;
    }
    table.table-progress thead {
        background: #f3f4f6;
    }
    .dark-mode table.table-progress thead {
        background: #374151;
    }
    table.table-progress th,
    table.table-progress td {
        padding: 8px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
    }
    .dark-mode table.table-progress th,
    .dark-mode table.table-progress td {
        border-color: #4b5563;
    }
    table.table-progress th {
        font-weight: 600;
        white-space: nowrap;
    }

    .badge-status {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 500;
    }
    .badge-status.info {
        background: #e0f2fe;
        color: #0369a1;
    }
    .badge-status.success {
        background: #dcfce7;
        color: #166534;
    }
    .badge-status.warning {
        background: #fef3c7;
        color: #92400e;
    }
    .badge-status.danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .progress-bar-wrap {
        background: #e5e7eb;
        border-radius: 999px;
        overflow: hidden;
        height: 8px;
        width: 100%;
    }
    .dark-mode .progress-bar-wrap {
        background: #4b5563;
    }
    .progress-bar {
        height: 100%;
        border-radius: 999px;
    }

    /* Màu thanh tiến độ theo trạng thái, không dùng class màu của framework để tránh xung đột */
    .progress-info  { background: #38bdf8; }
    .progress-success { background: #22c55e; }
    .progress-warning { background: #facc15; }
    .progress-danger  { background: #f97373; }

    .text-right {
        text-align: right;
    }
    .text-muted {
        color: #6b7280;
        font-size: 12px;
    }
</style>

<div class="container">
    <div class="container-header">
        <h1>Theo dõi tiến độ giờ chuẩn giảng viên</h1>
    </div>

    {{-- Filter năm học --}}
    <form method="GET" action="{{ route('truongbomon.phancongchuyenmon.theodoitiendogiochuan') }}">
        <div class="filter-row">
            <div class="form-group">
                <label for="academic_year_id">Năm học</label>
                <select name="academic_year_id" id="academic_year_id" class="form-control">
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}"
                            {{ (int)$year->id === (int)$selectedAcademicYearId ? 'selected' : '' }}>
                            {{ $year->name ?? ($year->start_date . ' - ' . $year->end_date) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-filter-circle"></i>
                Lọc
            </button>
        </div>
    </form>

    @if($progressData->count() === 0)
        <p class="text-muted">Không có dữ liệu phân công cho năm học này.</p>
    @else
        <table class="table-progress">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Giảng viên</th>
                    <th>Bộ môn</th>
                    <th class="text-right">Định mức (tiết/năm)</th>
                    <th class="text-right">Đã phân công (tiết)</th>
                    <th class="text-right">% hoàn thành</th>
                    <th>Tiến độ</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
            @foreach($progressData as $index => $row)
                @php
                    $lecture = $row['lecture'];
                    $assigned = $row['assigned'];
                    $max     = $row['max_hours'];
                    $percent = $row['percent'];
                    $status  = $row['status'];
                    $type    = $row['status_type'];

                    $progressClass = match($type) {
                        'success' => 'progress-success',
                        'warning' => 'progress-warning',
                        'danger'  => 'progress-danger',
                        default   => 'progress-info',
                    };
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $lecture->full_name }}</td>
                    <td>{{ optional($lecture->department)->department_name ?? '-' }}</td>
                    <td class="text-right">{{ number_format($max) }}</td>
                    <td class="text-right">{{ number_format($assigned) }}</td>
                    <td class="text-right">{{ $percent }}%</td>
                    <td style="min-width: 160px;">
                        <div class="progress-bar-wrap">
                            <div class="progress-bar {{ $progressClass }}"
                                 style="width: {{ min($percent, 130) }}%;">
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge-status {{ $type }}">{{ $status }}</span>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
