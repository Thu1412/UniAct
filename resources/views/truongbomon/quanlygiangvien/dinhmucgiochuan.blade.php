@extends('layouts.appbomon')

@section('title', 'Định mức giờ chuẩn giảng viên')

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
        margin-top: 4px;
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
    .filter-group select {
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 13px;
    }
    .dark-mode .filter-group select {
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

    .table-wrapper {
        margin-top: 8px;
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
        padding: 9px 10px;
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

    .text-right { text-align: right; }
    .text-center { text-align: center; }

    .small-muted {
        font-size: 12px;
        color: #6b7280;
        margin-top: 8px;
    }
    .dark-mode .small-muted { color: #9ca3af; }

    .input-hours {
        width: 90px;
        padding: 4px 6px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 13px;
        text-align: right;
    }
    .dark-mode .input-hours {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }
</style>

<div class="container">
    <div class="container-header">
        <div class="header-title">
            <h1>Định mức giờ chuẩn giảng viên</h1>
            <p class="header-subtitle">
                Thiết lập định mức (ví dụ 600 tiết) cho từng giảng viên trong bộ môn.
            </p>
        </div>
    </div>

    {{-- Filter Năm học / Học kỳ --}}
    <form method="GET"
      action="{{ route('truongbomon.quanlygiangvien.dinhmucgiochuan') }}"
      class="filter-bar">
    <div class="filter-group">
        <label for="academic_year_id">Năm học</label>
        <select name="academic_year_id" id="academic_year_id"
                onchange="this.form.submit()">
            @foreach($academicYears as $y)
                <option value="{{ $y->id }}"
                    {{ (int) $selectedYearId === (int) $y->id ? 'selected' : '' }}>
                    {{ $y->year_code }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="filter-group">
        <label for="semester_id">Học kỳ</label>
        <select name="semester_id" id="semester_id"
                onchange="this.form.submit()">
            @foreach($semesters as $s)
                <option value="{{ $s->id }}"
                    {{ (int) $selectedSemesterId === (int) $s->id ? 'selected' : '' }}>
                    {{ $s->semester_name }}
                </option>
            @endforeach
        </select>
    </div>
</form>


    {{-- Form cập nhật định mức --}}
    <form method="POST"
          action="{{ route('truongbomon.quanlygiangvien.dinhmucgiochuan.update') }}">
        @csrf

        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
        <input type="hidden" name="semester_id" value="{{ $selectedSemesterId }}">

        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th style="width:50px;">STT</th>
                    <th>Họ tên giảng viên</th>
                    <th>Bộ môn</th>
                    <th class="text-center" style="width:110px;">Định mức (tiết)</th>
                    <th class="text-center" style="width:120px;">Giờ đã phân công</th>
                    <th class="text-center" style="width:120px;">Giờ còn lại</th>
                </tr>
                </thead>
                <tbody>
                @forelse($lecturers as $index => $gv)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $gv->full_name }}</td>
                        <td>{{ $gv->department->department_name ?? '' }}</td>
                        <td class="text-center">
                            <input type="number"
                                   name="max_standard_hours[{{ $gv->id }}]"
                                   class="input-hours"
                                   min="0"
                                   step="10"
                                   value="{{ old('max_standard_hours.'.$gv->id, $gv->max_standard ?? 600) }}">
                        </td>
                        <td class="text-center">
                            {{ $gv->approved_hours }}
                        </td>
                        <td class="text-center">
                            {{ $gv->remaining_hours }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            Không có giảng viên nào trong bộ môn.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
            <p class="small-muted">
                Nếu không nhập, hệ thống sẽ mặc định <b>600 tiết</b> cho giảng viên.
            </p>

            @if($lecturers->count())
                <button type="submit" class="btn btn-primary">
                    💾 Lưu định mức giờ chuẩn
                </button>
            @endif
        </div>
    </form>
</div>
@endsection