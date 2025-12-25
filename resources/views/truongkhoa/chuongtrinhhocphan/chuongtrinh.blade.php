@extends('layouts.apptruongkhoa')

@section('title', 'Chương trình đào tạo - Trưởng khoa')

@section('content')
<style>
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
    }

    .filter-group select,
    .filter-group input[type="text"] {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        min-width: 180px;
    }

    .dark-mode .filter-group select,
    .dark-mode .filter-group input[type="text"] {
        background: #374151;
        color: #f3f4f6;
        border-color: #6b7280;
    }

    /* ===== BODY & CONTAINER ===== */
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
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    body.dark-mode .container {
        background: #2c2c3e;
        color: #f1f1f1;
        box-shadow: 0 6px 18px rgba(0,0,0,0.35);
    }

    .container1 { text-align: center; }

    /* ===== TIÊU ĐỀ CHUYỂN MÀU ===== */
    .page-title {
        font-size: 28px;
        font-weight: 800;
        text-align: center;
        margin-bottom: 20px;
        letter-spacing: 1px;
        position: relative;
        display: inline-block;
        padding: 10px 20px;
        background: linear-gradient(90deg, #ff1e1e, #ff6b6b, #ff1e1e);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-size: 400% 400%;
        animation: shine 3s linear infinite;
    }

    @keyframes shine {
        0% { background-position: -200px center; }
        100% { background-position: 200px center; }
    }

    .page-title::after {
        content: "";
        display: block;
        width: 0%;
        height: 3px;
        margin: 5px auto 0;
        background: linear-gradient(90deg, #ff1e1e, #ff6b6b, #ff1e1e);
        border-radius: 2px;
        animation: underlineGrow 1.2s ease-out forwards;
    }

    @keyframes underlineGrow {
        from { width: 0; }
        to { width: 60%; }
    }

    .dark-mode .page-title {
        background: linear-gradient(90deg, #ff5252, #ff9999, #ff5252);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* ===== BUTTON ===== */
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.2s;
        font-size: 14px;
    }

    .btn-secondary { background: #f3f4f6; color: #111827; }
    .btn-secondary:hover { background: #e5e7eb; }

    /* ===== TABLE ===== */
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 16px;
    }

    table td { vertical-align: middle; }

    table th, table td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        font-size: 14px;
    }

    table th {
        background: #f1f5f9;
        font-weight: 600;
        text-align: center;
    }

    .dark-mode table th {
        background: #374151;
        color: #f3f4f6;
    }

    .dark-mode table td {
        border-bottom: 1px solid #374151;
        color: #f3f4f6;
    }

    tbody tr:hover { background-color: #f3f4f6; }
    body.dark-mode table tbody tr:hover { background: #2b3443; }
</style>

<div class="container">
    <div class="container1">
        {{-- Tiêu đề có hiệu ứng chuyển màu --}}
        <h1 class="page-title">Chương trình đào tạo (Khoa)</h1>
    </div>

    {{-- 🔎 Filter: khóa + search --}}
    <form method="GET" action="{{ route('truongkhoa.chuongtrinhhocphan.chuongtrinh') }}" class="filter-bar">
        <div class="filter-group">
            <label for="cohort">Khóa:</label>
            <select name="cohort" id="cohort" onchange="this.form.submit()">
                <option value="">-- Tất cả khóa --</option>
                @foreach($cohorts as $cohort)
                    <option value="{{ $cohort }}" {{ ($selectedCohort ?? '') == $cohort ? 'selected' : '' }}>
                        {{ $cohort }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-group">
            <input type="text"
                   name="q"
                   placeholder="Tìm mã / tên CTĐT, khóa..."
                   value="{{ $search ?? '' }}">
            <button type="submit" class="btn btn-secondary">Tìm kiếm</button>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Mã CTĐT</th>
                <th>CTĐT bộ môn</th>
                <th>Khóa</th>
                <th>Năm tuyển sinh</th>
                <th>Khoa/Viện</th>
                <th>Mã hệ đào tạo</th>
                <th>Tên hệ đào tạo</th>
                <th>Ngày tạo</th>
                <th>Ngày cập nhật</th>
            </tr>
        </thead>
        <tbody>
            @forelse($programs as $program)
                <tr>
                    <td>{{ $loop->iteration + ($programs->currentPage()-1) * $programs->perPage() }}</td>
                    <td>{{ $program->program_code }}</td>
                    <td>{{ $program->program_name }}</td>
                    <td>{{ $program->cohort_code ?? '—' }}</td>
                    <td>{{ $program->intake_year ?? '—' }}</td>
                    <td>{{ $program->faculty->faculty_name ?? '—' }}</td>
                    <td>{{ $program->education_system_code }}</td>
                    <td>{{ $program->education_system_name }}</td>
                    <td>{{ $program->created_at?->format('d-m-Y H:i') }}</td>
                    <td>{{ $program->updated_at?->format('d-m-Y H:i') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">Không có chương trình đào tạo nào thuộc khoa của bạn.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="d-flex justify-content-end mt-3">
        @if($programs instanceof \Illuminate\Pagination\LengthAwarePaginator)
            {{ $programs->onEachSide(1)->links('pagination::bootstrap-5') }}
        @endif
    </div>
</div>
@endsection
