@extends('layouts.appGV')

@section('title', 'Danh sách học phần')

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
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .dark-mode .container {
        background: #2c2c3e;
        color: #f1f1f1;
        box-shadow: 0 6px 18px rgba(0,0,0,0.35);
    }

    h1 { font-size: 22px; font-weight: 600; margin-bottom: 16px; color: #333; }
    .dark-mode h1 { color: #f3f4f6; }

    .filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        margin-bottom: 16px;
        justify-content: space-between;
    }
    .filter-group {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }
    .filter-group label {
        font-size: 14px;
        font-weight: 500;
        white-space: nowrap;
    }
    .filter-group select,
    .filter-group input[type="text"] {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        min-width: 170px;
    }
    .dark-mode .filter-group select,
    .dark-mode .filter-group input[type="text"] {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: 0.2s;
        font-size: 14px;
    }
    .btn-secondary { background:#f3f4f6; color:#111827; }
    .btn-secondary:hover { background: #e5e7eb; }
    .btn-primary { background:#2563eb; color:#fff; }
    .btn-primary:hover { background:#1d4ed8; }

    .meta-row {
        display:flex;
        justify-content: space-between;
        align-items:center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 6px;
        color:#6b7280;
        font-size: 13px;
    }
    .dark-mode .meta-row { color:#9ca3af; }

    .badge {
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        display: inline-block;
    }
    .badge-count  { background:#eff6ff; color:#1d4ed8; }
    .badge-dept   { background:#ecfdf3; color:#15803d; }

    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    table th, table td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        font-size: 14px;
        vertical-align: middle;
    }
    table th { background: #f1f5f9; font-weight: 700; }
    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }

    tbody tr:hover { background-color: #f3f4f6; }
    .dark-mode tbody tr:hover { background:#2b3443; }

    .td-left { text-align:left; }
    .no-data {
        text-align:center;
        color:#6b7280;
        padding: 18px 0;
    }
    .dark-mode .no-data { color:#9ca3af; }

    .actions {
        display:flex;
        justify-content:center;
        gap:8px;
        flex-wrap: wrap;
    }
</style>

<div class="container">
    <h1>📚 Danh sách học phần bạn phụ trách</h1>

    {{-- Filter theo Năm học / Học kỳ --}}
    <form method="GET" action="{{ route('giangvien.thongtinmonhoc.dshocphan') }}" class="filter-bar">
        <div class="filter-group">
            <label for="academic_year_id">Năm học:</label>
            <select name="academic_year_id" id="academic_year_id" onchange="this.form.submit()">
                <option value="">-- Tất cả --</option>
                @foreach($academicYears as $y)
                    <option value="{{ $y->id }}" {{ (string)($selectedYearId ?? '') === (string)$y->id ? 'selected' : '' }}>
                        {{ $y->year_code ?? ($y->start_year.'-'.$y->end_year) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <label for="semester_id">Học kỳ:</label>
            <select name="semester_id" id="semester_id" onchange="this.form.submit()">
                <option value="">-- Tất cả --</option>
                @foreach($semesters as $s)
                    <option value="{{ $s->id }}" {{ (string)($selectedSemesterId ?? '') === (string)$s->id ? 'selected' : '' }}>
                        {{ $s->semester_name ?? ('Học kỳ '.$s->order_number) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <a class="btn btn-secondary" href="{{ route('giangvien.thongtinmonhoc.dshocphan') }}">Đặt lại</a>
        </div>
    </form>

    <div class="meta-row">
        <div>
            <span class="badge badge-count">{{ $courses->count() }} học phần</span>
            @php
                $deptCount = $courses->pluck('department.id')->filter()->unique()->count();
            @endphp
            <span class="badge badge-dept">{{ $deptCount }} bộ môn</span>
        </div>
        <div>
            @if($selectedYearId || $selectedSemesterId)
                Đang lọc:
                <b>
                    {{ $academicYears->firstWhere('id', $selectedYearId)?->year_code ?? 'Năm học' }}
                </b>
                /
                <b>
                    {{ $semesters->firstWhere('id', $selectedSemesterId)?->semester_name ?? 'Học kỳ' }}
                </b>
            @else
                Đang hiển thị: <b>Tất cả học phần</b>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 120px;">Mã môn</th>
                <th>Tên học phần</th>
                <th style="width: 200px;">Bộ môn</th>
                <th style="width: 220px;">CTĐT</th>
                <th style="width: 120px;">Chi tiết</th>
            </tr>
        </thead>
        <tbody>
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->course_code }}</td>
                    <td class="td-left">{{ $course->course_name }}</td>
                    <td>{{ $course->department?->department_name ?? '-' }}</td>
                    <td class="td-left">{{ $course->educationProgram?->program_name ?? '-' }}</td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('giangvien.thongtinmonhoc.chitiethocphan', $course->id) }}"
                               class="btn btn-primary">
                                Xem
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="no-data">
                        Không tìm thấy học phần nào theo bộ lọc hiện tại.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
