@extends('layouts.apptruongkhoa')

@section('title', 'Cuộc họp khoa')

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

    .cuochop-container {
        max-width: 1300px;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px 24px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    .dark-mode .cuochop-container {
        background: #111827;
        color: #e5e7eb;
        box-shadow: 0 10px 30px rgba(0,0,0,0.6);
    }

    .cuochop-title {
        font-size: 22px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .dark-mode .cuochop-title {
        color: #f9fafb;
    }

    .cuochop-subtitle {
        font-size: 14px;
        color: #6b7280;
        margin-bottom: 14px;
    }

    .dark-mode .cuochop-subtitle {
        color: #9ca3af;
    }

    .cuochop-layout {
        display: grid;
        grid-template-columns: minmax(0, 360px) minmax(0, 1fr);
        gap: 16px;
        margin-top: 8px;
    }

    @media (max-width: 992px) {
        .cuochop-layout {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    .cuochop-card {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        background: #ffffff;
        overflow: hidden;
    }

    .dark-mode .cuochop-card {
        background: #020617;
        border-color: #374151;
    }

    .cuochop-card-header {
        padding: 8px 12px;
        border-bottom: 1px solid #e5e7eb;
        background: #f9fafb;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dark-mode .cuochop-card-header {
        background: #020617;
        border-color: #374151;
    }

    .cuochop-card-header-title {
        font-size: 15px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .cuochop-card-body {
        padding: 10px 12px 12px;
    }

    .cuochop-alert {
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        margin-bottom: 8px;
    }

    .cuochop-alert-success {
        background: #ecfdf5;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .cuochop-alert-danger {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .cuochop-form-group {
        margin-bottom: 8px;
    }

    .cuochop-form-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 3px;
        display: block;
    }

    .cuochop-form-label span.text-danger {
        font-weight: 700;
    }

    .cuochop-select,
    .cuochop-input,
    .cuochop-textarea {
        width: 100%;
        font-size: 13px;
        padding: 6px 8px;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
        background: #ffffff;
    }

    .cuochop-textarea {
        resize: vertical;
    }

    .cuochop-select:focus,
    .cuochop-input:focus,
    .cuochop-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 1px rgba(37,99,235,0.15);
    }

    .dark-mode .cuochop-select,
    .dark-mode .cuochop-input,
    .dark-mode .cuochop-textarea {
        background: #020617;
        border-color: #374151;
        color: #e5e7eb;
    }

    .cuochop-form-footer {
        margin-top: 10px;
        display: flex;
        justify-content: space-between;
        gap: 8px;
    }

    .cuochop-btn {
        border-radius: 999px;
        border: 1px solid transparent;
        padding: 5px 12px;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        text-decoration: none;
    }

    .cuochop-btn-primary {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }

    .cuochop-btn-primary:hover {
        background: #1d4ed8;
    }

    .cuochop-btn-outline-secondary {
        background: transparent;
        border-color: #d1d5db;
        color: #4b5563;
    }

    .cuochop-btn-outline-secondary:hover {
        background: #f3f4f6;
    }

    .cuochop-btn-icon {
        font-size: 14px;
    }

    .cuochop-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
    }

    .cuochop-filter-item {
        min-width: 150px;
        flex: 1;
    }

    .cuochop-filter-item-small {
        max-width: 130px;
        flex: 0 0 auto;
    }

    .cuochop-table-wrapper {
        overflow-x: auto;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-top: 8px;
    }

    .dark-mode .cuochop-table-wrapper {
        border-color: #374151;
    }

    .cuochop-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .cuochop-table thead {
        background: #f3f4f6;
    }

    .dark-mode .cuochop-table thead {
        background: #020617;
    }

    .cuochop-table th,
    .cuochop-table td {
        padding: 7px 9px;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: top;
        text-align: left;
    }

    .dark-mode .cuochop-table th,
    .dark-mode .cuochop-table td {
        border-color: #374151;
    }

    .cuochop-table th {
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
    }

    .dark-mode .cuochop-table th {
        color: #d1d5db;
    }

    .cuochop-table tbody tr:nth-child(even) {
        background: #f9fafb;
    }

    .dark-mode .cuochop-table tbody tr:nth-child(even) {
        background: #030712;
    }

    .cuochop-badge-empty {
        font-size: 11px;
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f3f4f6;
        color: #6b7280;
    }

    .dark-mode .cuochop-badge-empty {
        background: #1e293b;
        color: #9ca3af;
    }

    .cuochop-actions {
        display: flex;
        justify-content: center;
        gap: 4px;
    }

    .cuochop-btn-xs {
        padding: 3px 7px;
        font-size: 12px;
        border-radius: 999px;
    }

    .cuochop-btn-outline-warning {
        border-radius: 999px;
        border: 1px solid #f59e0b;
        background: #fef3c7;
        color: #92400e;
    }

    .cuochop-btn-outline-warning:hover {
        background: #fde68a;
    }

    .cuochop-btn-outline-danger {
        border-radius: 999px;
        border: 1px solid #ef4444;
        background: #fee2e2;
        color: #991b1b;
    }

    .cuochop-btn-outline-danger:hover {
        background: #fecaca;
    }

    .cuochop-text-muted {
        color: #6b7280;
        font-size: 12px;
    }

    .dark-mode .cuochop-text-muted {
        color: #9ca3af;
    }

    .cuochop-empty {
        font-size: 14px;
        color: #6b7280;
        font-style: italic;
        padding: 14px 0;
        text-align: center;
    }

    .dark-mode .cuochop-empty {
        color: #9ca3af;
    }

    .cuochop-pagination {
        padding: 8px 10px;
        display: flex;
        justify-content: flex-end;
    }
</style>

<div class="cuochop-container">
    <h1 class="cuochop-title">
        📅 Quản lý cuộc họp khoa / bộ môn
    </h1>
    <p class="cuochop-subtitle">
        Trưởng khoa tạo, cập nhật và theo dõi các cuộc họp của các bộ môn trong khoa theo năm học, học kỳ.
    </p>

    {{-- Thông báo --}}
    @if(session('success'))
        <div class="cuochop-alert cuochop-alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="cuochop-alert cuochop-alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li style="font-size: 13px;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="cuochop-layout">
        {{-- FORM CREATE / UPDATE --}}
        <div>
            <div class="cuochop-card">
                <div class="cuochop-card-header">
                    <div class="cuochop-card-header-title">
                        @php
                            $isEdit = isset($editingMeeting) && $editingMeeting;
                        @endphp
                        @if($isEdit)
                            ✏️ Sửa cuộc họp
                        @else
                            ➕ Thêm cuộc họp mới
                        @endif
                    </div>
                </div>
                <div class="cuochop-card-body">
                    @php
                        $action = $isEdit
                            ? route('truongkhoa.cuochopkhoa.update', $editingMeeting->id)
                            : route('truongkhoa.cuochopkhoa.store');
                    @endphp

                    <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
                        @csrf
                        @if($isEdit)
                            @method('PUT')
                        @endif

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">
                                Năm học <span class="text-danger">*</span>
                            </label>
                            <select name="academic_year_id" class="cuochop-select">
                                @foreach($academicYears as $year)
                                    <option value="{{ $year->id }}"
                                        {{ old('academic_year_id', $isEdit ? $editingMeeting->academic_year_id : $selectedAcademicYearId) == $year->id ? 'selected' : '' }}>
                                        {{ $year->year_code }}
                                        @if($year->start_date && $year->end_date)
                                            ({{ \Carbon\Carbon::parse($year->start_date)->format('Y') }}
                                            - {{ \Carbon\Carbon::parse($year->end_date)->format('Y') }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">
                                Học kỳ <span class="text-danger">*</span>
                            </label>
                            <select name="semester_id" class="cuochop-select">
                                @foreach($semesters as $semester)
                                    <option value="{{ $semester->id }}"
                                        {{ old('semester_id', $isEdit ? $editingMeeting->semester_id : $selectedSemesterId) == $semester->id ? 'selected' : '' }}>
                                        {{ $semester->semester_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">
                                Bộ môn <span class="text-danger">*</span>
                            </label>
                            <select name="department_id" class="cuochop-select">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}"
                                        {{ old('department_id', $isEdit ? $editingMeeting->department_id : $selectedDepartmentId) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->department_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">
                                Thời gian họp <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local"
                                   name="meeting_date"
                                   class="cuochop-input"
                                   value="{{ old('meeting_date', $isEdit && $editingMeeting->meeting_date
                                            ? \Carbon\Carbon::parse($editingMeeting->meeting_date)->format('Y-m-d\TH:i')
                                            : '') }}">
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">
                                Tiêu đề cuộc họp <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="title"
                                   class="cuochop-input"
                                   value="{{ old('title', $isEdit ? $editingMeeting->title : '') }}"
                                   placeholder="VD: Họp giao ban đầu học kỳ...">
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">Nội dung / Tóm tắt</label>
                            <textarea name="content_summary"
                                      rows="3"
                                      class="cuochop-textarea"
                                      placeholder="Nội dung chính, kết luận...">{{ old('content_summary', $isEdit ? $editingMeeting->content_summary : '') }}</textarea>
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">Thành phần tham dự</label>
                            <textarea name="participants"
                                      rows="2"
                                      class="cuochop-textarea"
                                      placeholder="Ví dụ: Trưởng khoa, Trưởng BM CNTT, toàn thể giảng viên BM...">{{ old('participants', $isEdit ? $editingMeeting->participants : '') }}</textarea>
                        </div>

                        <div class="cuochop-form-group">
                            <label class="cuochop-form-label">Biên bản cuộc họp (PDF/DOC)</label>
                            <input type="file" name="minutes_file" class="cuochop-input">
                            @if($isEdit && $editingMeeting->minutes_file)
                                <div class="cuochop-text-muted" style="margin-top: 4px;">
                                    File hiện tại:
                                    <a href="{{ asset($editingMeeting->minutes_file) }}" target="_blank">
                                        Xem biên bản
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="cuochop-form-footer">
                            @if($isEdit)
                                <a href="{{ route('truongkhoa.cuochopkhoa.cuochopkhoa') }}"
                                   class="cuochop-btn cuochop-btn-outline-secondary">
                                    Hủy sửa
                                </a>
                            @else
                                <span></span>
                            @endif

                            <button type="submit" class="cuochop-btn cuochop-btn-primary">
                                @if($isEdit)
                                    <i class="bi bi-save cuochop-btn-icon"></i> Cập nhật
                                @else
                                    <i class="bi bi-plus-circle cuochop-btn-icon"></i> Lưu cuộc họp
                                @endif
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- BỘ LỌC + DANH SÁCH CUỘC HỌP --}}
        <div>
            {{-- Bộ lọc --}}
            <div class="cuochop-card" style="margin-bottom: 10px;">
                <div class="cuochop-card-body">
                    <form method="GET" action="{{ route('truongkhoa.cuochopkhoa.cuochopkhoa') }}">
                        <div class="cuochop-filter-row">
                            <div class="cuochop-filter-item">
                                <label class="cuochop-form-label">Năm học</label>
                                <select name="academic_year_id" class="cuochop-select">
                                    @foreach($academicYears as $year)
                                        <option value="{{ $year->id }}"
                                            {{ $year->id == $selectedAcademicYearId ? 'selected' : '' }}>
                                            {{ $year->year_code }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="cuochop-filter-item cuochop-filter-item-small">
                                <label class="cuochop-form-label">Học kỳ</label>
                                <select name="semester_id" class="cuochop-select">
                                    <option value="">Tất cả</option>
                                    @foreach($semesters as $semester)
                                        <option value="{{ $semester->id }}"
                                            {{ $semester->id == $selectedSemesterId ? 'selected' : '' }}>
                                            {{ $semester->semester_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="cuochop-filter-item">
                                <label class="cuochop-form-label">Bộ môn</label>
                                <select name="department_id" class="cuochop-select">
                                    <option value="">Tất cả bộ môn</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}"
                                            {{ (string)$dept->id === (string)$selectedDepartmentId ? 'selected' : '' }}>
                                            {{ $dept->department_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="cuochop-filter-item">
                                <label class="cuochop-form-label">Từ khóa</label>
                                <input type="text"
                                       name="keyword"
                                       class="cuochop-input"
                                       value="{{ $keyword }}"
                                       placeholder="Tiêu đề / nội dung...">
                            </div>

                            <div class="cuochop-filter-item-small">
                                <button type="submit" class="cuochop-btn cuochop-btn-primary" style="width: 100%;">
                                    <i class="bi bi-search cuochop-btn-icon"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Danh sách cuộc họp --}}
            <div class="cuochop-card">
                <div class="cuochop-card-header">
                    <div class="cuochop-card-header-title">
                        📄 Danh sách cuộc họp
                    </div>
                </div>

                <div class="cuochop-card-body" style="padding-top: 6px;">
                    <div class="cuochop-table-wrapper">
                        <table class="cuochop-table">
                            <thead>
                                <tr>
                                    <th style="width: 140px;">Ngày họp</th>
                                    <th style="width: 190px;">Bộ môn</th>
                                    <th style="width: 130px;">Năm học / HK</th>
                                    <th>Tiêu đề / Nội dung</th>
                                    <th style="width: 120px; text-align: center;">Biên bản</th>
                                    <th style="width: 95px; text-align: center;">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($meetings as $meeting)
                                    <tr>
                                        <td>
                                            @if($meeting->meeting_date)
                                                {{ \Carbon\Carbon::parse($meeting->meeting_date)->format('d/m/Y H:i') }}
                                            @else
                                                <span class="cuochop-text-muted">Chưa rõ</span>
                                            @endif
                                        </td>
                                        <td>{{ $meeting->department->department_name ?? '---' }}</td>
                                        <td style="font-size: 13px;">
                                            {{ $meeting->academicYear->year_code ?? '' }}<br>
                                            <span class="cuochop-text-muted">
                                                {{ $meeting->semester->semester_name ?? '' }}
                                            </span>
                                        </td>
                                        <td>
                                            <strong>{{ $meeting->title ?? 'Không có tiêu đề' }}</strong>
                                            @if($meeting->content_summary)
                                                <div class="cuochop-text-muted" style="max-width: 420px;">
                                                    {{ \Illuminate\Support\Str::limit(strip_tags($meeting->content_summary), 110) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="text-align: center;">
                                            @if($meeting->minutes_file)
                                                <a href="{{ asset($meeting->minutes_file) }}"
                                                   target="_blank"
                                                   class="cuochop-btn cuochop-btn-xs cuochop-btn-primary"
                                                   style="border-radius: 999px; padding-inline: 10px;">
                                                    <i class="bi bi-file-earmark-text"></i> Xem
                                                </a>
                                            @else
                                                <span class="cuochop-badge-empty">
                                                    Chưa có
                                                </span>
                                            @endif
                                        </td>
                                        <td style="text-align: center;">
                                            <div class="cuochop-actions">
                                                {{-- Sửa: load lại trang với edit_id --}}
                                                <a href="{{ route('truongkhoa.cuochopkhoa.cuochopkhoa', array_merge(request()->query(), ['edit_id' => $meeting->id])) }}"
                                                   class="cuochop-btn cuochop-btn-xs cuochop-btn-outline-warning">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                {{-- Xoá --}}
                                                <form method="POST"
                                                      action="{{ route('truongkhoa.cuochopkhoa.destroy', $meeting->id) }}"
                                                      onsubmit="return confirm('Xác nhận xoá cuộc họp này?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="cuochop-btn cuochop-btn-xs cuochop-btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="cuochop-empty">
                                            Không có cuộc họp nào theo điều kiện lọc hiện tại.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($meetings->hasPages())
                        <div class="cuochop-pagination">
                            {{ $meetings->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
