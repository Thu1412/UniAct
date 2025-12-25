@extends('layouts.apptruongkhoa')

@section('title', 'Khối lượng công việc giảng viên - Trưởng khoa')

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

    .info-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .info-pill {
        background: #ecfdf5;
        color: #166534;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .dark-mode .info-pill {
        background: #064e3b;
        color: #bbf7d0;
    }

    .info-pill span.label {
        font-weight: 600;
    }

    h2.department-title {
        font-size: 18px;
        font-weight: 600;
        margin-top: 22px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    h2.department-title .badge {
        font-size: 12px;
        padding: 3px 8px;
        border-radius: 999px;
        background: #e5f3ff;
        color: #1d4ed8;
    }

    .dark-mode h2.department-title .badge {
        background: #1e293b;
        color: #bfdbfe;
    }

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

    tbody tr:nth-child(even) {
        background: #f9fafb;
    }

    .dark-mode tbody tr:nth-child(even) {
        background: #030712;
    }

    .lecture-name {
        font-weight: 600;
    }

    .chip {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
    }

    .chip.normal {
        background: #ecfdf5;
        color: #166534;
    }

    .chip.warning {
        background: #fef3c7;
        color: #92400e;
    }

    .chip.danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .dark-mode .chip.normal {
        background: #064e3b;
        color: #bbf7d0;
    }

    .dark-mode .chip.warning {
        background: #78350f;
        color: #fffbeb;
    }

    .dark-mode .chip.danger {
        background: #7f1d1d;
        color: #fecaca;
    }

    .progress-bar-wrap {
        width: 120px;
        height: 6px;
        border-radius: 999px;
        background: #e5e7eb;
        overflow: hidden;
        margin-top: 4px;
    }

    .dark-mode .progress-bar-wrap {
        background: #374151;
    }

    .progress-bar-inner {
        height: 100%;
        border-radius: 999px;
    }

    .progress-ok {
        background: #22c55e;
    }

    .progress-warning {
        background: #f97316;
    }

    .progress-danger {
        background: #ef4444;
    }

    .note-col {
        max-width: 220px;
        white-space: normal;
    }

    .empty-message {
        font-size: 14px;
        color: #6b7280;
        font-style: italic;
        margin-top: 8px;
    }

    .dark-mode .empty-message {
        color: #9ca3af;
    }
</style>

<div class="container">
    <h1>Khối lượng công việc giảng viên trong khoa</h1>
    <p class="subtitle">
        Xem tổng hợp giờ giảng dạy, coi thi, nhiệm vụ khác và giờ quy chuẩn của giảng viên thuộc các bộ môn trong khoa.
    </p>

    {{-- Bộ lọc năm học / học kỳ --}}
    <form method="GET" style="margin-bottom: 14px;">
        <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <div>
                <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px;">
                    Năm học
                </label>
                <select name="academic_year_id" onchange="this.form.submit()"
                        style="min-width: 180px; padding: 6px 10px; border-radius:8px; border:1px solid #e5e7eb;">
                    <option value="">-- Chọn năm học --</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}"
                            {{ (string)$selectedYearId === (string)$year->id ? 'selected' : '' }}>
                            {{ $year->year_code }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="font-size:13px;font-weight:600;display:block;margin-bottom:4px;">
                    Học kỳ
                </label>
                <select name="semester_id" onchange="this.form.submit()"
                        style="min-width: 180px; padding: 6px 10px; border-radius:8px; border:1px solid #e5e7eb;">
                    <option value="">-- Tất cả học kỳ --</option>
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}"
                            {{ (string)$selectedSemesterId === (string)$sem->id ? 'selected' : '' }}>
                            {{ $sem->semester_name }} (Thứ tự: {{ $sem->order_number }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>

    {{-- Thông tin năm / học kỳ đang xem --}}
    <div class="info-bar">
        <div class="info-pill">
            <span class="label">Đang xem năm học:</span>
            <span>
                @if(isset($selectedYear) && $selectedYear)
                    {{ $selectedYear->year_code }}
                @elseif($currentYear)
                    {{ $currentYear->year_code }} (mặc định hiện tại)
                @else
                    Chưa cấu hình
                @endif
            </span>
        </div>
        <div class="info-pill">
            <span class="label">Đang xem học kỳ:</span>
            <span>
                @if(isset($selectedSemester) && $selectedSemester)
                    {{ $selectedSemester->semester_name }} (Thứ tự: {{ $selectedSemester->order_number }})
                @elseif($currentSemester)
                    {{ $currentSemester->semester_name }} (hiện tại)
                @else
                    Chưa cấu hình
                @endif
            </span>
        </div>
    </div>

    @php
        $departmentsById = $departments->keyBy('id');
    @endphp

    @forelse($groupedByDepartment as $departmentId => $items)
        @php
            $dept = $departmentsById->get($departmentId);
        @endphp

        <h2 class="department-title">
            Bộ môn: {{ $dept?->department_name ?? 'Không xác định' }}
            <span class="badge">{{ $items->count() }} giảng viên</span>
        </h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Giảng viên</th>
                        <th>Bộ môn</th>
                        <th>Giờ giảng dạy</th>
                        <th>Giờ coi thi</th>
                        <th>Giờ nhiệm vụ khác</th>
                        <th>Tổng giờ quy chuẩn</th>
                        <th>Định mức tối đa</th>
                        <th>Tỉ lệ sử dụng</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($items as $workload)
                    @php
                        $lecture      = $workload->lecture;
                        $lectureDept  = $lecture?->department;
                        $maxStandard  = $lecture?->max_standard_hours ?? 0;
                        $used         = $workload->standard_hours ?? 0;
                        $percent      = $maxStandard > 0 ? round($used / $maxStandard * 100, 1) : null;

                        if (is_null($percent)) {
                            $chipClass = 'normal';
                            $chipText  = 'Chưa có định mức';
                            $barClass  = 'progress-ok';
                            $barWidth  = 0;
                        } elseif ($percent <= 100) {
                            $chipClass = 'normal';
                            $chipText  = $percent.'% / Đúng định mức';
                            $barClass  = 'progress-ok';
                            $barWidth  = min($percent, 100);
                        } elseif ($percent <= 120) {
                            $chipClass = 'warning';
                            $chipText  = $percent.'% / Vượt nhẹ';
                            $barClass  = 'progress-warning';
                            $barWidth  = min($percent, 130);
                        } else {
                            $chipClass = 'danger';
                            $chipText  = $percent.'% / Vượt nhiều';
                            $barClass  = 'progress-danger';
                            $barWidth  = 130; // hiển thị max 130%
                        }
                    @endphp
                    <tr>
                        <td>
                            <div class="lecture-name">{{ $lecture?->full_name ?? 'N/A' }}</div>
                            @if($lecture && $lecture->lecturer_code)
                                <div style="font-size: 11px; color: #6b7280;">
                                    Mã GV: {{ $lecture->lecturer_code }}
                                </div>
                            @endif
                        </td>
                        <td>
                            {{ $lectureDept?->department_name ?? '---' }}
                        </td>
                        <td>{{ number_format($workload->teaching_hours, 2) }}</td>
                        <td>{{ number_format($workload->exam_proctoring_hours, 2) }}</td>
                        <td>{{ number_format($workload->other_duty_hours, 2) }}</td>
                        <td>{{ number_format($workload->standard_hours, 2) }}</td>
                        <td>
                            @if($maxStandard > 0)
                                {{ number_format($maxStandard, 2) }}
                            @else
                                ---
                            @endif
                        </td>
                        <td>
                            <span class="chip {{ $chipClass }}">{{ $chipText }}</span>
                            <div class="progress-bar-wrap">
                                <div class="progress-bar-inner {{ $barClass }}"
                                     style="width: {{ $barWidth }}%;"></div>
                            </div>
                        </td>
                        <td class="note-col">
                            {{ $workload->notes ?? '---' }}
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="empty-message">
            Chưa có dữ liệu khối lượng công việc cho năm học / học kỳ đang chọn hoặc chưa cấu hình bộ môn trong khoa.
        </p>
    @endforelse
</div>
@endsection
