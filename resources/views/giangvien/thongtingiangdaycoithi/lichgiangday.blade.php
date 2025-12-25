@extends('layouts.appGV')

@section('title', 'Lịch giảng dạy')

@section('content')
<style>
    .schedule-container {
        max-width: 1200px;
        margin: 24px auto;
        padding: 20px;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        color: #111827;
    }
    .dark-mode .schedule-container {
        background: #1f2937;
        color: #f3f4f6;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.6);
    }

    .schedule-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .schedule-title {
        font-size: 22px;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .schedule-subtitle {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
    }
    .dark-mode .schedule-subtitle { color: #9ca3af; }

    .stats-pill-group {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .stats-pill {
        padding: 6px 12px;
        border-radius: 999px;
        background: #f3f4f6;
        border: 1px solid #e5e7eb;
        font-size: 12px;
        color: #6b7280;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .stats-pill strong { color: #111827; }
    .dark-mode .stats-pill {
        background: #020617;
        border-color: #374151;
        color: #9ca3af;
    }
    .dark-mode .stats-pill strong { color: #e5e7eb; }

    .filter-box {
        background: #f9fafb;
        padding: 14px 16px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-bottom: 16px;
    }
    .dark-mode .filter-box {
        background: #020617;
        border-color: #374151;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: flex-end;
    }
    .filter-group { flex: 1 1 200px; }

    .filter-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #6b7280;
    }
    .dark-mode .filter-label { color: #9ca3af; }

    .filter-select,
    .filter-input {
        width: 100%;
        height: 38px;
        padding: 7px 10px;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        font-size: 14px;
        outline: none;
        background: #ffffff;
        color: #111827;
        transition: box-shadow 0.15s ease, border-color 0.15s ease, background 0.15s ease;
    }
    .filter-input::placeholder { color: #9ca3af; }
    .filter-select:focus,
    .filter-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }
    .dark-mode .filter-select,
    .dark-mode .filter-input {
        background: #020617;
        color: #f9f9fb;
        border-color: #374151;
    }

    .text-muted-small {
        color: #9ca3af;
        font-size: 12px;
    }
    .dark-mode .text-muted-small { color: #9ca3af; }

    .schedule-table-wrap {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
        background: #ffffff;
    }
    .dark-mode .schedule-table-wrap {
        background: #020617;
        border-color: #374151;
    }

    table.schedule-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 14px;
    }
    .schedule-table thead th {
        background: #f3f4f6;
        font-weight: 600;
        padding: 10px;
        text-align: center;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }
    .dark-mode .schedule-table thead th {
        background: #020617;
        border-color: #374151;
    }

    .schedule-table tbody td {
        padding: 10px;
        text-align: center;
        border-bottom: 1px dashed #e5e7eb;
        vertical-align: middle;
    }
    .dark-mode .schedule-table tbody td {
        border-bottom-color: #374151;
    }

    .schedule-table tbody tr:hover {
        background: rgba(37, 99, 235, 0.04);
    }
    .dark-mode .schedule-table tbody tr:hover {
        background: rgba(37, 99, 235, 0.15);
    }

    .badge-soft {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        background: rgba(37, 99, 235, 0.08);
        color: #1d4ed8;
        border: 1px solid rgba(37, 99, 235, 0.25);
    }
    .dark-mode .badge-soft {
        background: rgba(59, 130, 246, 0.15);
        color: #bfdbfe;
        border-color: rgba(59, 130, 246, 0.4);
    }

    .badge-room {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        background: #f3f4f6;
        color: #374151;
        border: 1px solid #e5e7eb;
    }
    .dark-mode .badge-room {
        background: #020617;
        color: #e5e7eb;
        border-color: #374151;
    }

    .pagination-wrapper {
        margin-top: 14px;
        display: flex;
        justify-content: flex-end;
    }

    @media (max-width: 768px) {
        .schedule-container {
            margin: 12px;
            padding: 14px;
        }
        .schedule-header {
            flex-direction: column;
            align-items: flex-start;
        }
        .filter-row {
            flex-direction: column;
            align-items: stretch;
        }
        .schedule-table thead { display: none; }
        .schedule-table tbody tr {
            display: block;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 10px;
        }
        .dark-mode .schedule-table tbody tr {
            border-bottom-color: #374151;
        }
        .schedule-table tbody td {
            display: flex;
            justify-content: space-between;
            padding: 6px 10px;
            text-align: left;
        }
        .schedule-table tbody td::before {
            content: attr(data-label);
            font-weight: 600;
            color: #6b7280;
            margin-right: 8px;
        }
        .dark-mode .schedule-table tbody td::before {
            color: #9ca3af;
        }
    }
</style>

<div class="schedule-container">
    <div class="schedule-header">
        <div>
            <h2 class="schedule-title">
                📘 Lịch giảng dạy
            </h2>
            <p class="schedule-subtitle">
                Xem lịch giảng dạy theo năm học, học kỳ và tìm nhanh theo môn học, lớp hoặc phòng.
            </p>
        </div>

        @php
            $totalRows  = $teachingDuties->total();
            $totalHours = $teachingDuties->sum('hours');
        @endphp

        <div class="stats-pill-group">
            <div class="stats-pill">
                Tổng lịch: <strong>{{ $totalRows }}</strong>
            </div>
            <div class="stats-pill">
                Tổng giờ (trang hiện tại): <strong>{{ number_format($totalHours, 2) }}</strong> tiết
            </div>
        </div>
    </div>

    <!-- Bộ lọc -->
    <div class="filter-box">
        <form method="GET">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label">Năm học</label>
                    <select name="academic_year_id" class="filter-select" onchange="this.form.submit()">
                        <option value="">-- Tất cả năm học --</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                                {{ $year->year_code }}
                            </option>
                        @endforeach
                    </select>
                    <div class="text-muted-small mt-1">
                        Chọn năm học để lọc lịch giảng dạy.
                    </div>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Học kỳ</label>
                    <select name="semester_id" class="filter-select" onchange="this.form.submit()">
                        <option value="">-- Tất cả học kỳ --</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ $selectedSemesterId == $sem->id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="text-muted-small mt-1">
                        Có thể kết hợp lọc theo năm học và học kỳ.
                    </div>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Tìm kiếm nhanh</label>
                    <input type="text"
                           id="searchInput"
                           class="filter-input"
                           placeholder="Nhập môn học, lớp, phòng..."
                           autocomplete="off">
                    <div class="text-muted-small mt-1">
                        Lọc nhanh trên bảng hiện tại (không tải lại trang).
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Bảng lịch giảng dạy -->
    <div class="schedule-table-wrap">
        <table class="schedule-table">
            <thead>
                <tr>
                    <th>Ngày</th>
                    <th>Thời gian</th>
                    <th>Môn học</th>
                    <th>Lớp</th>
                    <th>Số giờ</th>
                    <th>Phòng</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>

            <tbody id="scheduleBody">
                @forelse($teachingDuties as $duty)
                    @php
                        $dateTxt  = $duty->duty_date
                            ? \Carbon\Carbon::parse($duty->duty_date)->format('d/m/Y')
                            : '';
                        $startTxt = $duty->start_time
                            ? \Carbon\Carbon::parse($duty->start_time)->format('H:i')
                            : '';
                        $endTxt   = $duty->end_time
                            ? \Carbon\Carbon::parse($duty->end_time)->format('H:i')
                            : '';
                    @endphp

                    <tr class="schedule-row">
                        <td data-label="Ngày">
                            {{ $dateTxt }}
                            @if($duty->duty_date)
                                <div class="text-muted-small">
                                    {{ \Carbon\Carbon::parse($duty->duty_date)->isoFormat('dddd') }}
                                </div>
                            @endif
                        </td>

                        <td data-label="Thời gian">
                            @if ($startTxt || $endTxt)
                                <span class="badge-soft">
                                    {{ $startTxt }} - {{ $endTxt }}
                                </span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Môn học">
                            {{ $duty->course?->course_name ?? '—' }}
                        </td>

                        <td data-label="Lớp">
                            {{ $duty->class_group ?? '—' }}
                        </td>

                        <td data-label="Số giờ">
                            @if(!is_null($duty->hours))
                                <span class="badge-soft">
                                    {{ $duty->hours }} tiết
                                </span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Phòng">
                            @if($duty->room?->name)
                                <span class="badge-room">{{ $duty->room->name }}</span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Ghi chú">
                            {{ $duty->notes ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            Không có lịch giảng dạy.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrapper">
        {{ $teachingDuties->withQueryString()->links() }}
    </div>
</div>

<script>
    // Lọc nhanh client-side cho giảng viên
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('searchInput');
        const rows  = document.querySelectorAll('#scheduleBody .schedule-row');

        if (!input) return;

        input.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    });
</script>
@endsection
