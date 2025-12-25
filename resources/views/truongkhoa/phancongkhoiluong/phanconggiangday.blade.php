@extends('layouts.apptruongkhoa')

@section('title', 'Duyệt phân công giảng dạy - Trưởng khoa')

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

    /* ===== TIÊU ĐỀ CHUYỂN MÀU ===== */
    .page-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 10px;
        align-items: flex-end;
        margin-bottom: 16px;
    }

    .page-title {
        font-size: 26px;
        font-weight: 800;
        margin: 0;
        letter-spacing: 0.5px;
        position: relative;
        display: inline-block;
        padding: 8px 18px 4px;
        background: linear-gradient(90deg, #ff1e1e, #ff6b6b, #ff1e1e);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-size: 400% 400%;
        animation: title-shine 3s linear infinite;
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

    .subtitle {
        font-size: 14px;
        color: #6b7280;
        margin: 2px 0 8px;
    }

    .dark-mode .subtitle {
        color: #9ca3af;
    }

    /* ===== FILTER BAR ===== */
    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: flex-end;
        margin-top: 4px;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .filter-group label {
        font-size: 13px;
        color: #4b5563;
        font-weight: 500;
    }

    .filter-select {
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 13px;
        min-width: 170px;
        background: #ffffff;
    }

    .filter-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 1px rgba(37, 99, 235, 0.25);
    }

    .dark-mode .filter-select {
        background: #111827;
        color: #e5e7eb;
        border-color: #374151;
    }

    .dark-mode .filter-group label {
        color: #e5e7eb;
    }

    .filter-summary {
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 10px;
    }

    .dark-mode .filter-summary {
        color: #9ca3af;
    }

    .filter-summary span {
        font-weight: 600;
        color: #111827;
    }

    .dark-mode .filter-summary span {
        color: #f9fafb;
    }

    /* ===== INFO BAR HIỆN TẠI HỆ THỐNG ===== */
    .info-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }

    .info-pill {
        background: #eef2ff;
        color: #3730a3;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .dark-mode .info-pill {
        background: #1f2937;
        color: #e5e7eb;
    }

    .info-pill span.label {
        font-weight: 600;
    }

    /* ===== BỘ MÔN & BẢNG ===== */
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

    tbody tr:hover {
        background: #eff6ff;
    }

    .dark-mode tbody tr:nth-child(even) {
        background: #030712;
    }

    .dark-mode tbody tr:hover {
        background: #020617;
    }

    .lecture-name {
        font-weight: 600;
    }

    .course-code {
        font-family: "JetBrains Mono", Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        padding: 2px 6px;
        border-radius: 4px;
        background: #eff6ff;
        color: #1d4ed8;
        display: inline-block;
    }

    .dark-mode .course-code {
        background: #1e293b;
        color: #bfdbfe;
    }

    .badge-type {
        padding: 2px 6px;
        border-radius: 999px;
        font-size: 11px;
        display: inline-block;
    }

    .badge-type.lt {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-type.th {
        background: #dcfce7;
        color: #166534;
    }

    .dark-mode .badge-type.lt {
        background: #78350f;
        color: #fffbeb;
    }

    .dark-mode .badge-type.th {
        background: #14532d;
        color: #bbf7d0;
    }

    .note-col {
        max-width: 220px;
        white-space: normal;
    }

    /* ====== Trạng thái duyệt & nút ====== */
    .status-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 500;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-approved {
        background: #dcfce7;
        color: #166534;
    }

    .status-rejected {
        background: #fee2e2;
        color: #b91c1c;
    }

    .action-buttons {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .btn-approve,
    .btn-reject {
        border: none;
        border-radius: 6px;
        padding: 4px 8px;
        font-size: 12px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-width: 90px;
    }

    .btn-approve {
        background: #16a34a;
        color: #fff;
    }

    .btn-approve:hover {
        background: #15803d;
    }

    .btn-reject {
        background: #dc2626;
        color: #fff;
    }

    .btn-reject:hover {
        background: #b91c1c;
    }

    .dark-mode .btn-approve {
        background: #22c55e;
    }

    .dark-mode .btn-reject {
        background: #ef4444;
    }

    /* ====== EMPTY STATE ====== */
    .empty-state-box {
        margin-top: 12px;
        padding: 20px 18px;
        border-radius: 12px;
        border: 1px dashed #d1d5db;
        background: #f9fafb;
        display: flex;
        align-items: flex-start;
        gap: 14px;
    }

    .empty-icon {
        width: 40px;
        height: 40px;
        border-radius: 999px;
        background: #eef2ff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .empty-text-title {
        font-weight: 600;
        margin-bottom: 4px;
        color: #111827;
    }

    .empty-text-desc {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
    }

    .dark-mode .empty-state-box {
        background: #020617;
        border-color: #374151;
    }

    .dark-mode .empty-text-title {
        color: #e5e7eb;
    }

    .dark-mode .empty-text-desc {
        color: #9ca3af;
    }
</style>

@php
    $departmentsById  = $departments->keyBy('id');
    $selectedYear     = isset($selectedYearId) ? $academicYears->firstWhere('id', $selectedYearId) : null;
    $selectedSemester = isset($selectedSemesterId) ? $semesters->firstWhere('id', $selectedSemesterId) : null;
@endphp

<div class="container">
    <div class="page-header">
        <div>
            <h1 class="page-title">DUYỆT phân công giảng dạy (Trưởng khoa)</h1>
            <p class="subtitle">
                Trưởng khoa xem và <strong>duyệt / từ chối</strong> các phân công giảng dạy do Trưởng bộ môn đề xuất.
            </p>
        </div>

        {{-- FILTER năm học / học kỳ --}}
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <label for="academic_year_id">Năm học:</label>
                <select id="academic_year_id"
                        name="academic_year_id"
                        class="filter-select"
                        onchange="this.form.submit()">
                    <option value="">-- Tất cả năm học --</option>
                    @foreach($academicYears as $year)
                        <option value="{{ $year->id }}"
                            {{ ($selectedYearId == $year->id) ? 'selected' : '' }}>
                            {{ $year->year_code }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label for="semester_id">Học kỳ:</label>
                <select id="semester_id"
                        name="semester_id"
                        class="filter-select"
                        onchange="this.form.submit()">
                    <option value="">-- Tất cả học kỳ --</option>
                    @foreach($semesters as $sem)
                        <option value="{{ $sem->id }}"
                            {{ ($selectedSemesterId == $sem->id) ? 'selected' : '' }}>
                            {{ $sem->semester_name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>


    {{-- Thông tin năm học / học kỳ hiện tại trong hệ thống --}}
    <div class="info-bar">
        <div class="info-pill">
            <span class="label">Năm học hiện tại:</span>
            <span>
                @if($currentYear)
                    {{ $currentYear->year_code }}
                @else
                    Chưa cấu hình
                @endif
            </span>
        </div>
        <div class="info-pill">
            <span class="label">Học kỳ hiện tại:</span>
            <span>
                @if($currentSemester)
                    {{ $currentSemester->semester_name }} (Thứ tự: {{ $currentSemester->order_number }})
                @else
                    Chưa cấu hình
                @endif
            </span>
        </div>
    </div>

    {{-- ========== EMPTY STATE KHI KHÔNG CÓ PHÂN CÔNG ========== --}}
    @if($groupedByDepartment->isEmpty())
        <div class="empty-state-box">
            <div class="empty-icon">
                📄
            </div>
            <div class="empty-text">
                <div class="empty-text-title">
                    Chưa có phân công giảng dạy cần Trưởng khoa duyệt
                </div>
                <p class="empty-text-desc">
                    Không tìm thấy phân công giảng dạy theo bộ lọc hiện tại.
                    Hãy kiểm tra lại năm học / học kỳ hoặc liên hệ Trưởng bộ môn để xác nhận.
                </p>
            </div>
        </div>
    @else
        {{-- ========== DANH SÁCH PHÂN CÔNG THEO BỘ MÔN ========== --}}
        @foreach ($groupedByDepartment as $departmentId => $items)
            @php
                $dept = $departmentsById->get($departmentId);
            @endphp

            <h2 class="department-title">
                Bộ môn: {{ $dept?->department_name ?? 'Không xác định' }}
                <span class="badge">{{ $items->count() }} phân công</span>
            </h2>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Giảng viên</th>
                            <th>Bộ môn</th>
                            <th>Mã học phần</th>
                            <th>Tên học phần</th>
                            <th>Chương trình đào tạo</th>
                            <th>TC LT/TH</th>
                            <th>Nhóm LT/TH</th>
                            <th>Tổng tiết</th>
                            <th>Trạng thái duyệt</th>
                            <th>Thao tác</th>
                            <th>Ghi chú (TBM / TK)</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($items as $assignment)
                        @php
                            $lecture       = $assignment->lecture;
                            $course        = optional($assignment->courseSemester)->course;
                            $courseDept    = optional($course)->department;
                            $eduProgram    = optional($course)->educationProgram;
                            $tcLt          = $course->theory_credits ?? 0;
                            $tcTh          = $course->practice_credits ?? 0;
                            // Đổi dean_status thành field thật trong DB nếu khác
                            $status        = $assignment->dean_status ?? 'pending';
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
                            <td>{{ $courseDept?->department_name ?? '---' }}</td>
                            <td>
                                @if($course)
                                    <span class="course-code">{{ $course->course_code }}</span>
                                @else
                                    ---
                                @endif
                            </td>
                            <td>{{ $course?->course_name ?? '---' }}</td>
                            <td>{{ $eduProgram?->program_name ?? '---' }}</td>
                            <td>
                                <span class="badge-type lt">LT: {{ $tcLt }}</span><br>
                                <span class="badge-type th">TH: {{ $tcTh }}</span>
                            </td>
                            <td>
                                LT: {{ $assignment->theory_groups }}<br>
                                TH: {{ $assignment->practice_groups }}
                            </td>
                            <td>{{ $assignment->total_periods }} tiết</td>
                            <td>
                                @if($status === 'approved')
                                    <span class="status-badge status-approved">Đã duyệt</span>
                                @elseif($status === 'rejected')
                                    <span class="status-badge status-rejected">Từ chối</span>
                                @else
                                    <span class="status-badge status-pending">Chờ Trưởng khoa duyệt</span>
                                @endif
                            </td>
                            <td>
                                <div class="action-buttons">
                                    @if($status === 'pending')
                                        {{-- ✅ ĐÚNG ROUTE NAME: truongkhoa.phancongkhoiluong.assignments.approve --}}
                                        <form action="{{ route('truongkhoa.phancongkhoiluong.assignments.approve', $assignment->id) }}"
                                              method="POST">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn-approve"
                                                    onclick="return confirm('Xác nhận DUYỆT phân công này?');">
                                                ✓ Duyệt
                                            </button>
                                        </form>

                                        {{-- ✅ ĐÚNG ROUTE NAME: truongkhoa.phancongkhoiluong.assignments.reject --}}
                                        <form action="{{ route('truongkhoa.phancongkhoiluong.assignments.reject', $assignment->id) }}"
                                              method="POST">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="btn-reject"
                                                    onclick="return confirm('Xác nhận TỪ CHỐI phân công này?');">
                                                ✗ Từ chối
                                            </button>
                                        </form>
                                    @elseif($status === 'approved')
                                        <span style="font-size: 12px; color:#16a34a;">Đã duyệt</span>
                                    @elseif($status === 'rejected')
                                        <span style="font-size: 12px; color:#b91c1c;">Đã từ chối</span>
                                    @endif
                                </div>
                            </td>
                            <td class="note-col">
                                {{ $assignment->note ?? '---' }}
                                @if(!empty($assignment->dean_note))
                                    <br>
                                    <span style="font-size: 11px; color:#6b7280;">
                                        (Ghi chú TK: {{ $assignment->dean_note }})
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
</div>
@endsection
