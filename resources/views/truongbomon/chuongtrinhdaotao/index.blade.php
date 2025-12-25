@extends('layouts.appbomon')

@section('title', 'Chương trình đào tạo')

@section('content')
<style>
    :root {
        --bg: #f9fafb;
        --card: #ffffff;
        --text: #111827;
        --muted: #6b7280;
        --border: #e5e7eb;
        --soft: #f3f4f6;
        --primary: #2563eb;
    }

    .dark-mode {
        --bg: #1f2937;
        --card: #111827;
        --text: #f9fafb;
        --muted: #9ca3af;
        --border: #374151;
        --soft: #020617;
    }

    body {
        background: var(--bg);
        color: var(--text);
    }

    .program-container {
        max-width: 1200px;
        margin: 24px auto;
        padding: 20px;
        background: var(--card);
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
    }

    .program-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .program-title {
        font-size: 22px;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .program-meta {
        font-size: 13px;
        color: var(--muted);
        margin-top: 2px;
    }

    .program-badge-total {
        padding: 6px 14px;
        border-radius: 999px;
        background: var(--soft);
        border: 1px solid var(--border);
        font-size: 13px;
        color: var(--muted);
        white-space: nowrap;
    }

    .program-badge-total strong {
        color: var(--text);
    }

    /* FILTER BOX */
    .filter-box {
        background: var(--soft);
        border-radius: 12px;
        border: 1px solid var(--border);
        padding: 16px 18px;
        margin-bottom: 18px;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 24px;
        align-items: flex-start;
    }

    .filter-col {
        flex: 1 1 260px;
        min-width: 0;
    }

    .filter-col-title {
        font-size: 13px;
        font-weight: 600;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .filter-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 4px;
        color: var(--muted);
    }

    .filter-select {
        width: 100%;
        height: 38px;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid var(--border);
        font-size: 14px;
        outline: none;
        background: #ffffff;
        color: var(--text);
        transition: box-shadow 0.15s ease, border-color 0.15s ease;
    }

    .filter-input {
        height: 38px;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid var(--border);
        font-size: 14px;
        outline: none;
        background: #ffffff;
        color: var(--text);
        transition: box-shadow 0.15s ease, border-color 0.15s ease;
        width: 260px;        /* ngắn gọn như anh muốn */
        max-width: 100%;
    }

    .filter-select:focus,
    .filter-input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .dark-mode .filter-select,
    .dark-mode .filter-input {
        background: #020617;
        color: var(--text);
        border-color: var(--border);
    }

    .text-muted-small {
        color: var(--muted);
        font-size: 12px;
    }

    .filter-search-inline {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-search-inline .btn {
        white-space: nowrap;
        padding-inline: 10px 12px;
    }

    /* TABLE */
    .program-table-wrap {
        border-radius: 12px;
        border: 1px solid var(--border);
        overflow: hidden;
        background: #ffffff;
    }

    .dark-mode .program-table-wrap {
        background: #020617;
    }

    table.program-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 14px;
    }

    .program-table thead th {
        background: var(--soft);
        font-weight: 600;
        padding: 10px 8px;
        text-align: center;
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }

    .program-table tbody td {
        padding: 9px 8px;
        border-bottom: 1px dashed var(--border);
        text-align: center;
        vertical-align: middle;
    }

    .program-table tbody tr:hover {
        background: rgba(37, 99, 235, 0.03);
    }

    .program-table tbody td.text-left {
        text-align: left;
    }

    .pagination-wrapper {
        margin-top: 14px;
        display: flex;
        justify-content: flex-end;
    }

    @media (max-width: 768px) {
        .program-container {
            margin: 12px;
            padding: 14px;
        }

        .program-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .filter-row {
            flex-direction: column;
            gap: 16px;
        }
    }
</style>

<div class="program-container">
    {{-- HEADER --}}
    <div class="program-header">
        <div>
            <h2 class="program-title">
                🎓 Chương trình đào tạo
            </h2>
            <div class="program-meta">
                Khoa: <strong>{{ $faculty->faculty_name ?? 'N/A' }}</strong>
                — Bộ môn: <strong>{{ $department->department_name ?? 'N/A' }}</strong><br>
                Trưởng bộ môn chỉ xem được CTĐT thuộc khoa/bộ môn của mình.
            </div>
        </div>

        <div class="program-badge-total">
            Tổng CTĐT: <strong>{{ $programs->total() }}</strong>
        </div>
    </div>

    {{-- BỘ LỌC --}}
    <div class="filter-box">
        <form method="GET" action="{{ route('truongbomon.chuongtrinhdaotao.index') }}">
            <div class="filter-row">
                {{-- Cột trái: Khóa --}}
                <div class="filter-col">
                    <div class="filter-col-title">Khóa</div>
                    <select name="cohort" id="cohort" class="filter-select" onchange="this.form.submit()">
                        <option value="">-- Tất cả khóa --</option>
                        @foreach($cohorts as $cohort)
                            <option value="{{ $cohort }}" {{ ($selectedCohort ?? '') == $cohort ? 'selected' : '' }}>
                                {{ $cohort }}
                            </option>
                        @endforeach
                    </select>
                    <div class="text-muted-small mt-1">
                        Chọn khóa để lọc các CTĐT tương ứng.
                    </div>
                </div>

                {{-- Cột phải: Tìm kiếm --}}
                <div class="filter-col">
                    <div class="filter-col-title">Tìm kiếm</div>
                    <div class="filter-search-inline">
                        <input
                            type="text"
                            name="q"
                            class="filter-input"
                            placeholder="Tìm mã / tên CTĐT, năm tuyển sinh..."
                            value="{{ $search ?? '' }}"
                        >
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-search me-1"></i> Tìm kiếm
                        </button>
                    </div>
                    <div class="text-muted-small mt-1">
                        Có thể nhập mã CTĐT, tên CTĐT hoặc năm tuyển sinh.
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- BẢNG CTĐT --}}
    <div class="program-table-wrap">
        <table class="program-table">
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
                @forelse($programs as $index => $program)
                    <tr>
                        <td>{{ $programs->firstItem() + $index }}</td>
                        <td>{{ $program->program_code }}</td>
                        <td class="text-left">{{ $program->program_name }}</td>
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
                        <td colspan="10" class="text-center text-muted py-4">
                            Chưa có chương trình đào tạo nào thuộc khoa của bạn.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrapper">
        {{ $programs->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
