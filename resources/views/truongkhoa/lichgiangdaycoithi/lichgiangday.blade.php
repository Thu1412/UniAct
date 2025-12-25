@extends('layouts.apptruongkhoa')

@section('title', 'Lịch giảng dạy theo khoa')

@section('content')
@php
    use Carbon\Carbon;
@endphp

<style>
    /* ===== Style nền & container giống màn khối lượng công việc ===== */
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
        max-width: 1300px;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        padding: 20px 20px 30px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .dark-mode .container {
        background: #111827;
        color: #e5e7eb;
        box-shadow: 0 10px 30px rgba(0,0,0,0.6);
    }

    h1 {
        font-size: 22px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #111827;
    }

    .dark-mode h1 {
        color: #f9fafb;
    }

    .subtitle {
        font-size: 14px;
        color: #6b7280;
        margin-bottom: 16px;
    }

    .dark-mode .subtitle {
        color: #9ca3af;
    }

    /* ===== Header & badge ===== */
    .schedule-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 8px;
    }

    .badge-soft {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
    }

    .badge-soft-blue {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .dark-mode .badge-soft-blue {
        background: #1e293b;
        color: #bfdbfe;
    }

    .badge-soft-green {
        background: #ecfdf3;
        color: #15803d;
    }

    .dark-mode .badge-soft-green {
        background: #064e3b;
        color: #bbf7d0;
    }

    .badge-soft-gray {
        background: #f3f4f6;
        color: #374151;
    }

    .dark-mode .badge-soft-gray {
        background: #020617;
        color: #d1d5db;
    }

    /* ===== Thống kê nhanh ===== */
    .summary-row {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }

    .summary-card {
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .dark-mode .summary-card {
        background: #020617;
        border-color: #374151;
    }

    .summary-card .label {
        font-size: 12px;
        color: #6b7280;
    }

    .dark-mode .summary-card .label {
        color: #9ca3af;
    }

    .summary-card .value {
        font-size: 16px;
        font-weight: 600;
        color: #111827;
    }

    .dark-mode .summary-card .value {
        color: #e5e7eb;
    }

    /* ===== Bộ lọc ===== */
    .filter-card {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 12px 14px;
        margin-bottom: 18px;
        background: #f9fafb;
    }

    .dark-mode .filter-card {
        background: #020617;
        border-color: #374151;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .filter-grid .form-group label {
        font-size: 12px;
        color: #4b5563;
        margin-bottom: 2px;
        display: block;
    }

    .dark-mode .filter-grid .form-group label {
        color: #d1d5db;
    }

    .filter-grid .form-control,
    .filter-grid .form-select {
        font-size: 13px;
        padding: 6px 8px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #111827;
    }

    .dark-mode .filter-grid .form-control,
    .dark-mode .filter-grid .form-select {
        background: #020617;
        border-color: #374151;
        color: #e5e7eb;
    }

    .filter-actions {
        margin-top: 10px;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 13px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
    }

    .btn-primary {
        background: #2563eb;
        color: #fff;
    }

    .btn-outline-secondary {
        background: #ffffff;
        border: 1px solid #d1d5db;
        color: #374151;
    }

    .dark-mode .btn-outline-secondary {
        background: #020617;
        border-color: #4b5563;
        color: #e5e7eb;
    }

    /* ===== Table ===== */
    .table-wrapper {
        overflow-x: auto;
        margin-bottom: 18px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
    }

    .dark-mode .table-wrapper {
        border-color: #374151;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    thead {
        background: #f3f4f6;
    }

    .dark-mode thead {
        background: #111827;
    }

    th, td {
        padding: 8px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
        vertical-align: top;
    }

    .dark-mode th, .dark-mode td {
        border-color: #374151;
    }

    th {
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
    }

    .dark-mode th {
        color: #d1d5db;
    }

    td {
        color: #111827;
    }

    .dark-mode td {
        color: #e5e7eb;
    }

    tbody tr:nth-child(even) {
        background: #f9fafb;
    }

    .dark-mode tbody tr:nth-child(even) {
        background: #030712;
    }

    td.text-muted {
        color: #6b7280;
    }

    .dark-mode td.text-muted {
        color: #9ca3af;
    }

    td.wrap {
        white-space: normal;
    }

    .pagination-wrapper {
        margin-top: 12px;
        display: flex;
        justify-content: flex-end;
    }

    @media (max-width: 1024px) {
        .filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .container {
            margin: 10px;
            padding: 14px;
        }
        .filter-grid {
            grid-template-columns: 1fr;
        }
        .summary-row {
            grid-template-columns: 1fr;
        }
        .schedule-header-row {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<div class="container">
    {{-- Header --}}
    <div class="schedule-header-row">
        <div>
            <h1>📚 Lịch giảng dạy theo khoa</h1>
            <div class="subtitle">
                Khoa:
                <strong>{{ $faculty?->faculty_name ?? 'Chưa xác định khoa' }}</strong>
                <span class="badge-soft badge-soft-blue ms-1">
                    Năm học:
                    @if($academicYearId && $academicYears->count())
                        {{ optional($academicYears->firstWhere('id', $academicYearId))->year_code }}
                    @else
                        Tất cả
                    @endif
                </span>
            </div>
        </div>

        {{-- Sau này anh có thể thêm nút Export nếu cần --}}
        {{-- <button class="btn-sm btn-outline-secondary">Xuất Excel</button> --}}
    </div>

    {{-- Thống kê nhanh --}}
    <div class="summary-row">
        <div class="summary-card">
            <span class="label">Tổng số buổi dạy</span>
            <span class="value">{{ number_format($totalDuties ?? 0) }}</span>
        </div>
        <div class="summary-card">
            <span class="label">Tổng giờ giảng</span>
            <span class="value">{{ number_format($totalHours ?? 0, 2) }}</span>
        </div>
        <div class="summary-card">
            <span class="label">Số giảng viên tham gia</span>
            <span class="value">{{ number_format($totalLectures ?? 0) }}</span>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('truongkhoa.lichgiangdaycoithi.lichgiangday') }}">
            <div class="filter-grid">
                <div class="form-group">
                    <label for="academic_year_id">Năm học</label>
                    <select name="academic_year_id" id="academic_year_id" class="form-select"
                            onchange="this.form.submit()">
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}"
                                {{ (int)$academicYearId === (int)$year->id ? 'selected' : '' }}>
                                {{ $year->year_code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="semester_id">Học kỳ</label>
                    <select name="semester_id" id="semester_id" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach($semesters as $sem)
                            <option value="{{ $sem->id }}"
                                {{ (int)$semesterId === (int)$sem->id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_from">Từ ngày</label>
                    <input type="date" name="date_from" id="date_from"
                           value="{{ request('date_from') }}" class="form-control">
                </div>

                <div class="form-group">
                    <label for="date_to">Đến ngày</label>
                    <input type="date" name="date_to" id="date_to"
                           value="{{ request('date_to') }}" class="form-control">
                </div>

                <div class="form-group">
                    <label for="duty_type">Loại nhiệm vụ</label>
                    <input type="text" name="duty_type" id="duty_type"
                           value="{{ request('duty_type') }}" class="form-control"
                           placeholder="Lý thuyết, Thực hành...">
                </div>

                <div class="form-group">
                    <label for="course_keyword">Môn học</label>
                    <input type="text" name="course_keyword" id="course_keyword"
                           value="{{ request('course_keyword') }}" class="form-control"
                           placeholder="Tên hoặc mã học phần">
                </div>

                <div class="form-group">
                    <label for="room_id">Phòng học</label>
                    <select name="room_id" id="room_id" class="form-select">
                        <option value="">Tất cả</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}"
                                {{ (string)request('room_id') === (string)$room->id ? 'selected' : '' }}>
                                {{ $room->name }} ({{ $room->capacity ?? '...' }} chỗ)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Trạng thái</label>
                    <input type="text" name="status" id="status"
                           value="{{ request('status') }}" class="form-control"
                           placeholder="Đã dạy, Hoàn thành...">
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-sm btn-primary">
                    Lọc dữ liệu
                </button>
                <a href="{{ route('truongkhoa.lichgiangdaycoithi.lichgiangday') }}" class="btn-sm btn-outline-secondary">
                    Xoá lọc
                </a>
            </div>
        </form>
    </div>

    {{-- Bảng lịch giảng dạy --}}
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Ngày</th>
                    <th>Thời gian</th>
                    <th>Môn học</th>
                    <th>Lớp / Nhóm</th>
                    <th>Giảng viên</th>
                    <th>Phòng</th>
                    <th>Số giờ</th>
                    <th>Loại nhiệm vụ</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
            @forelse($duties as $duty)
                @php
                    $date = $duty->duty_date ? Carbon::parse($duty->duty_date) : null;
                    $start = $duty->start_time ? Carbon::parse($duty->start_time) : null;
                    $end   = $duty->end_time ? Carbon::parse($duty->end_time) : null;
                    $statusName = $duty->status?->name ?? $duty->status ?? 'Chưa cập nhật';
                    $statusKey  = strtolower($statusName);
                @endphp
                <tr>
                    <td>
                        @if($date)
                            <div style="font-weight:600;">
                                {{ $date->format('d/m/Y') }}
                            </div>
                            <div class="text-muted" style="font-size:11px;">
                                {{ $date->locale('vi')->isoFormat('dddd') }}
                            </div>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if($start)
                            <div style="font-weight:600;">
                                {{ $start->format('H:i') }} - {{ $end?->format('H:i') }}
                            </div>
                        @else
                            —
                        @endif
                    </td>
                    <td class="wrap">
                        <div style="font-weight:600;">
                            {{ $duty->course?->course_name ?? 'Không rõ môn' }}
                        </div>
                        <div class="text-muted" style="font-size:11px;">
                            Mã HP: {{ $duty->course?->course_code ?? '—' }}<br>
                            Bộ môn: {{ $duty->course?->department?->department_name ?? '—' }}
                        </div>
                    </td>
                    <td class="wrap">
                        <div style="font-weight:600;">
                            {{ $duty->class_group ?? '—' }}
                        </div>
                        <div class="text-muted" style="font-size:11px;">
                            Địa điểm chi tiết: {{ $duty->venue ?? '—' }}
                        </div>
                    </td>
                    <td class="wrap">
                        <div style="font-weight:600;">
                            {{ $duty->lecture?->full_name ?? '—' }}
                        </div>
                        @if($duty->lecture && $duty->lecture->lecturer_code)
                            <div class="text-muted" style="font-size:11px;">
                                Mã GV: {{ $duty->lecture->lecturer_code }}
                            </div>
                        @endif
                    </td>
                    <td class="wrap">
                        <div style="font-weight:600;">
                            {{ $duty->room?->name ?? 'Chưa xếp phòng' }}
                        </div>
                        <div class="text-muted" style="font-size:11px;">
                            Sức chứa: {{ $duty->room?->capacity ?? '—' }}
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;">
                            {{ $duty->hours ?? '—' }} giờ
                        </div>
                    </td>
                    <td>
                        <span class="badge-soft badge-soft-gray">
                            {{ $duty->duty_type ?? '—' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge-soft
                            @if(in_array($statusKey, ['hoàn thành','đã dạy','completed'])) badge-soft-green
                            @elseif(in_array($statusKey, ['đã khoá','locked'])) badge-soft-blue
                            @else badge-soft-gray
                            @endif
                        ">
                            {{ $statusName }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-muted" style="text-align:center; padding: 14px;">
                        Chưa có lịch giảng dạy nào theo điều kiện lọc hiện tại.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- Phân trang --}}
    <div class="pagination-wrapper">
        {{ $duties->links() }}
    </div>
</div>
@endsection
