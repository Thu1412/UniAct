@extends('layouts.appGV')

@section('title', 'Chi tiết học phần')

@section('content')
<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f9fafb; margin:0; }
    .dark-mode { background:#1f2937; color:#f3f4f6; }

    .container{
        max-width:1200px; margin:20px auto; background:#fff; border-radius:12px;
        padding:20px; box-shadow:0 4px 6px rgba(0,0,0,0.1);
    }
    .dark-mode .container{ background:#2c2c3e; color:#f1f1f1; box-shadow:0 6px 18px rgba(0,0,0,0.35); }

    h1{ font-size:22px; font-weight:700; margin-bottom:10px; color:#111827; }
    .dark-mode h1{ color:#f3f4f6; }

    .sub{ color:#6b7280; font-size:13px; margin-bottom:14px; }
    .dark-mode .sub{ color:#9ca3af; }

    .grid{
        display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:16px;
    }
    @media (max-width: 900px){ .grid{ grid-template-columns: 1fr; } }

    .card{
        background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:14px;
    }
    .dark-mode .card{ background:#111827; border-color:#374151; }

    .row{ display:flex; gap:10px; align-items:flex-start; margin:6px 0; }
    .label{ width:130px; color:#6b7280; font-weight:600; font-size:13px; }
    .dark-mode .label{ color:#9ca3af; }
    .value{ flex:1; font-size:14px; color:#111827; }
    .dark-mode .value{ color:#f3f4f6; }

    .filter-bar{
        display:flex; flex-wrap:wrap; gap:12px; align-items:center;
        justify-content:space-between; margin: 12px 0 8px;
    }
    .filter-group{ display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
    .filter-group label{ font-size:14px; font-weight:600; white-space:nowrap; }
    .filter-group select{
        padding:6px 10px; border-radius:6px; border:1px solid #d1d5db;
        font-size:14px; min-width:200px;
    }
    .dark-mode .filter-group select{
        background:#374151; color:#f3f4f6; border-color:#6b7280;
    }

    .btn{
        padding:8px 14px; border:none; border-radius:10px; cursor:pointer;
        font-weight:700; transition:0.2s; font-size:14px; text-decoration:none; display:inline-block;
    }
    .btn-secondary{ background:#f3f4f6; color:#111827; }
    .btn-secondary:hover{ background:#e5e7eb; }
    .btn-primary{ background:#2563eb; color:#fff; }
    .btn-primary:hover{ background:#1d4ed8; }

    table{ width:100%; border-collapse:collapse; margin-top:10px; }
    th, td{ padding:12px 10px; border-bottom:1px solid #e5e7eb; text-align:center; font-size:14px; }
    th{ background:#f1f5f9; font-weight:800; }
    .dark-mode th{ background:#374151; color:#f3f4f6; }
    .dark-mode td{ border-bottom:1px solid #374151; color:#f3f4f6; }
    tbody tr:hover{ background:#f3f4f6; }
    .dark-mode tbody tr:hover{ background:#2b3443; }

    .badge{
        padding:4px 10px; border-radius:999px; font-size:12px; font-weight:800; display:inline-block;
    }
    .badge-blue{ background:#eff6ff; color:#1d4ed8; }
    .badge-green{ background:#ecfdf3; color:#15803d; }
    .badge-amber{ background:#fef3c7; color:#92400e; }

    .empty{ text-align:center; color:#6b7280; padding:16px 0; }
    .dark-mode .empty{ color:#9ca3af; }
</style>

<div class="container">
    <div class="filter-bar">
        <div>
            <h1>📘 Chi tiết học phần</h1>
            <div class="sub">
                Bạn chỉ xem được học phần mà bạn được phân công giảng dạy.
            </div>
        </div>
        <div class="filter-group">
            <a class="btn btn-secondary" href="{{ route('giangvien.thongtinmonhoc.dshocphan') }}">← Quay lại</a>
        </div>
    </div>

    {{-- Thông tin chung --}}
    <div class="grid">
        <div class="card">
            <div class="row">
                <div class="label">Mã học phần</div>
                <div class="value"><span class="badge badge-blue">{{ $course->course_code }}</span></div>
            </div>
            <div class="row">
                <div class="label">Tên học phần</div>
                <div class="value">{{ $course->course_name }}</div>
            </div>
            <div class="row">
                <div class="label">Bộ môn</div>
                <div class="value">{{ $course->department?->department_name ?? '-' }}</div>
            </div>
            <div class="row">
                <div class="label">CTĐT</div>
                <div class="value">{{ $course->educationProgram?->program_name ?? '-' }}</div>
            </div>
        </div>

        <div class="card">
            <div class="row">
                <div class="label">Tín chỉ</div>
                <div class="value">
                    <span class="badge badge-green">{{ $course->credit ?? '-' }}</span>
                </div>
            </div>
            <div class="row">
                <div class="label">Lý thuyết</div>
                <div class="value">{{ $course->theory_credits ?? '-' }}</div>
            </div>
            <div class="row">
                <div class="label">Thực hành</div>
                <div class="value">{{ $course->practice_credits ?? '-' }}</div>
            </div>
            <div class="row">
                <div class="label">Cập nhật</div>
                <div class="value">{{ $course->updated_at?->format('d-m-Y') ?? '-' }}</div>
            </div>
        </div>
    </div>

    {{-- Filter năm học cho "lần mở học phần" --}}
    <form method="GET" action="{{ route('giangvien.thongtinmonhoc.chitiethocphan', $course->id) }}" class="filter-bar">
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
            <a class="btn btn-secondary"
               href="{{ route('giangvien.thongtinmonhoc.chitiethocphan', $course->id) }}">
               Đặt lại
            </a>
        </div>
    </form>

    {{-- Bảng lần mở học phần --}}
    <div class="card">
        <div class="filter-bar" style="margin:0 0 8px;">
            <div class="sub" style="margin:0;">
                📌 Lần mở học phần theo năm học/học kỳ
                <span class="badge badge-amber">{{ $courseOpenings->count() }} lần mở</span>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Năm học</th>
                    <th>Học kỳ</th>
                    <th>Ghi chú</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courseOpenings as $op)
                    <tr>
                        <td>{{ $op->academicYear?->year_code ?? '-' }}</td>
                        <td>{{ $op->semester?->semester_name ?? '-' }}</td>
                        <td style="text-align:left;">
                            {{ $op->notes ?? '-' }}
                        </td>
                        <td>{{ $op->created_at?->format('d-m-Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">
                            Chưa có dữ liệu “lần mở học phần” (CourseSemester) cho học phần này.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
