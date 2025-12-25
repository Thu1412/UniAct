@extends('layouts.app')

@section('title', 'Phân công chuyên môn')

@section('content')
<style>
    .pc-container {
        max-width: 1200px;
        margin: 24px auto;
        padding: 20px;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    }
    .pc-header {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .pc-title {
        font-size: 22px;
        font-weight: 700;
        margin: 0;
    }
    .pc-subtitle {
        font-size: 13px;
        color: #6b7280;
        margin: 4px 0 0;
    }
    .pc-filter-box {
        background: #f3f4f6;
        padding: 14px 16px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-bottom: 16px;
    }
    .pc-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }
    .pc-filter-group {
        flex: 1 1 200px;
    }
    .pc-filter-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #6b7280;
    }
    .pc-filter-select {
        width: 100%;
        height: 38px;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        font-size: 14px;
    }
    .pc-table-wrap {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }
    table.pc-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13px;
    }
    .pc-table thead th {
        background: #f9fafb;
        font-weight: 600;
        padding: 8px;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        white-space: nowrap;
    }
    .pc-table tbody td {
        padding: 8px;
        border-bottom: 1px dashed #e5e7eb;
        text-align: center;
        vertical-align: middle;
    }
    .pc-input-number {
        width: 70px;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
        padding: 4px 6px;
        font-size: 13px;
        text-align: right;
    }
    .pc-select-lecture {
        min-width: 180px;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
        padding: 4px 6px;
        font-size: 13px;
    }
    .pc-badge {
        display: inline-flex;
        padding: 2px 8px;
        border-radius: 999px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-size: 12px;
    }
    .pc-actions {
        margin-top: 12px;
        text-align: right;
    }
    .btn-primary {
        background: #2563eb;
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-primary:hover {
        background: #1d4ed8;
    }
    .pc-alert {
        padding: 8px 10px;
        border-radius: 8px;
        margin-bottom: 8px;
        font-size: 13px;
    }
    .pc-alert-success {
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #166534;
    }
    .pc-alert-warning {
        background: #fffbeb;
        border: 1px solid #facc15;
        color: #92400e;
    }
    .pc-alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #b91c1c;
    }
</style>

<div class="pc-container">
    <div class="pc-header">
        <div>
            <h2 class="pc-title">📚 Phân công chuyên môn</h2>
            <p class="pc-subtitle">
                Chọn năm học, học kỳ, bộ môn &amp; gán giảng viên dạy từng học phần. Số tiết được tính theo tín chỉ.
            </p>
        </div>
    </div>

    {{-- Thông báo --}}
    @if(session('success'))
        <div class="pc-alert pc-alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if(session('warnings') && count(session('warnings')))
        <div class="pc-alert pc-alert-warning">
            <ul class="mb-0 ps-3">
                @foreach(session('warnings') as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('errors') && count(session('errors')))
        <div class="pc-alert pc-alert-danger">
            <ul class="mb-0 ps-3">
                @foreach(session('errors') as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bộ lọc --}}
    <div class="pc-filter-box">
        <form method="GET" class="mb-0">
            <div class="pc-filter-row">
                <div class="pc-filter-group">
                    <label class="pc-filter-label">Năm học</label>
                    <select name="academic_year_id" class="pc-filter-select" onchange="this.form.submit()">
                        <option value="">-- Chọn năm học --</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                                {{ $year->year_code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pc-filter-group">
                    <label class="pc-filter-label">Học kỳ</label>
                    <select name="semester_id" class="pc-filter-select" onchange="this.form.submit()">
                        <option value="">-- Chọn học kỳ --</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ $selectedSemesterId == $sem->id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pc-filter-group">
                    <label class="pc-filter-label">Bộ môn</label>
                    <select name="department_id" class="pc-filter-select" onchange="this.form.submit()">
                        <option value="">-- Chọn bộ môn --</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ $selectedDeptId == $dept->id ? 'selected' : '' }}>
                                {{ $dept->department_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="pc-subtitle mt-2">
                * Chỉ khi chọn đủ Năm học + Học kỳ + Bộ môn thì danh sách học phần mới hiển thị.
            </p>
        </form>
    </div>

    @if($selectedYearId && $selectedSemesterId && $selectedDeptId)
        @if($courseSemesters->isEmpty())
            <div class="pc-alert pc-alert-warning">
                Không tìm thấy học phần nào mở trong năm học / học kỳ / bộ môn này.
            </div>
        @else
            <form method="POST" action="{{ route('admin.phancong.save') }}">
                @csrf

                <div class="pc-table-wrap">
                    <table class="pc-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Mã học phần</th>
                                <th>Tên học phần</th>
                                <th>Tín chỉ (LT / TH)</th>
                                <th>Số nhóm LT</th>
                                <th>Số nhóm TH</th>
                                <th>Tổng tiết</th>
                                <th>Giảng viên được phân công</th>
                                <th>Trạng thái duyệt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($courseSemesters as $index => $cs)
                                @php
                                    $course     = $cs->course;
                                    $assignment = $assignments->get($cs->id);

                                    $theoryCredits   = (int)($course->theory_credits ?? 0);
                                    $practiceCredits = (int)($course->practice_credits ?? 0);

                                    $theoryGroups    = (int) optional($assignment)->theory_groups;
                                    $practiceGroups  = (int) optional($assignment)->practice_groups;
                                    $totalPeriods    = (int) optional($assignment)->total_periods;

                                    // Trạng thái duyệt:
                                    // - Nếu assignment tồn tại nhưng dean_status null -> coi như approved (Admin tạo)
                                    // - Nếu không có assignment -> status = null (Chưa lưu)
                                    $status = null;
                                    if ($assignment) {
                                        $status = $assignment->dean_status ?? 'approved';
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $course->course_code }}</td>
                                    <td>{{ $course->course_name }}</td>
                                    <td>
                                        <span class="pc-badge">
                                            LT: {{ $theoryCredits }} | TH: {{ $practiceCredits }}
                                        </span>
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="items[{{ $index }}][theory_groups]"
                                               class="pc-input-number"
                                               min="0"
                                               value="{{ $theoryGroups }}">
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="items[{{ $index }}][practice_groups]"
                                               class="pc-input-number"
                                               min="0"
                                               value="{{ $practiceGroups }}">
                                    </td>
                                    <td>
                                        <span class="pc-badge">
                                            {{ $totalPeriods }} tiết
                                        </span>
                                    </td>
                                    <td>
                                        <select name="items[{{ $index }}][lecture_id]" class="pc-select-lecture">
                                            <option value="">-- Chưa phân công --</option>
                                            @foreach($lecturers as $lec)
                                                <option value="{{ $lec->id }}"
                                                    {{ $assignment && $assignment->lecture_id == $lec->id ? 'selected' : '' }}>
                                                    {{ $lec->full_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>

                                    <td>
                                        @if(!$assignment)
                                            <span class="pc-badge">
                                                Chưa lưu phân công
                                            </span>
                                        @else
                                            @if($status === 'approved')
                                                <span class="pc-badge" style="background:#dcfce7;border-color:#22c55e;color:#166534;">
                                                    ✅ Đã duyệt (Trưởng khoa / Admin)
                                                </span>
                                            @elseif($status === 'rejected')
                                                <span class="pc-badge" style="background:#fee2e2;border-color:#fecaca;color:#b91c1c;">
                                                    ❌ Trưởng khoa từ chối
                                                </span>
                                            @else
                                                <span class="pc-badge" style="background:#fffbeb;border-color:#facc15;color:#92400e;">
                                                    ⏳ Chờ Trưởng khoa duyệt
                                                </span>
                                            @endif
                                        @endif
                                    </td>

                                    {{-- Hidden --}}
                                    <input type="hidden"
                                           name="items[{{ $index }}][course_semester_id]"
                                           value="{{ $cs->id }}">
                                    <input type="hidden"
                                           name="items[{{ $index }}][academic_year_id]"
                                           value="{{ $selectedYearId }}">
                                    <input type="hidden"
                                           name="items[{{ $index }}][semester_id]"
                                           value="{{ $selectedSemesterId }}">
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pc-actions">
                    <button type="submit" class="btn-primary">
                        💾 Lưu phân công
                    </button>
                </div>
            </form>
        @endif
    @endif
</div>
@endsection
