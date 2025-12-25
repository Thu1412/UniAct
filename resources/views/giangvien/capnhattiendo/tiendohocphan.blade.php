@extends('layouts.appGV')

@section('title', 'Tiến độ học phần')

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

    .schedule-container {
        max-width: 1200px;
        margin: 24px auto;
        padding: 20px;
        background: var(--card);
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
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
        color: var(--muted);
        margin: 0;
    }

    .stats-pill-group {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .stats-pill {
        padding: 6px 12px;
        border-radius: 999px;
        background: var(--soft);
        border: 1px solid var(--border);
        font-size: 12px;
        color: var(--muted);
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .stats-pill strong {
        color: var(--text);
        font-weight: 600;
    }

    .filter-box {
        background: var(--soft);
        padding: 14px 16px;
        border-radius: 10px;
        border: 1px solid var(--border);
        margin-bottom: 16px;
    }

    .filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: flex-end;
    }

    .filter-group {
        flex: 1 1 200px;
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

    .dark-mode .filter-select {
        background: #020617;
        color: var(--text);
        border-color: var(--border);
    }

    .filter-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .filter-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .schedule-table-wrap {
        border-radius: 12px;
        border: 1px solid var(--border);
        overflow: hidden;
        background: #ffffff;
    }

    .dark-mode .schedule-table-wrap {
        background: #020617;
    }

    table.schedule-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 14px;
    }

    .schedule-table thead th {
        background: var(--soft);
        font-weight: 600;
        padding: 10px;
        text-align: center;
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }

    .schedule-table tbody td {
        padding: 10px;
        text-align: center;
        border-bottom: 1px dashed var(--border);
        vertical-align: middle;
    }

    .schedule-table tbody tr:hover {
        background: rgba(37, 99, 235, 0.04);
    }

    .text-muted-small {
        color: var(--muted);
        font-size: 12px;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        border: 1px solid transparent;
    }

    .badge-status.pending {
        background: #fef3c7;
        color: #92400e;
        border-color: #facc15;
    }

    .badge-status.completed {
        background: #dcfce7;
        color: #166534;
        border-color: #22c55e;
    }

    .badge-status.cancelled {
        background: #fee2e2;
        color: #991b1b;
        border-color: #f87171;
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

        .schedule-table thead {
            display: none;
        }

        .schedule-table tbody tr {
            display: block;
            border-bottom: 1px solid var(--border);
            margin-bottom: 10px;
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
            color: var(--muted);
            margin-right: 8px;
        }
    }
</style>

<div class="schedule-container">
    <div class="schedule-header">
        <div>
            <h2 class="schedule-title">
                📊 Tiến độ học phần
            </h2>
            <p class="schedule-subtitle">
                Xem chi tiết các buổi giảng dạy, số giờ và trạng thái hoàn thành cho các học phần anh đang phụ trách.
            </p>
        </div>

        <div class="stats-pill-group">
            <div class="stats-pill">
                Số buổi giảng dạy: <strong>{{ $totalSessions }}</strong>
            </div>
            <div class="stats-pill">
                Tổng số giờ: <strong>{{ number_format($totalHours, 2) }}</strong> giờ
            </div>
        </div>
    </div>

    {{-- Bộ lọc --}}
    <div class="filter-box">
        <form method="GET" action="{{ route('giangvien.capnhattiendoGV.tiendohocphan') }}">
            <div class="filter-row">
                <div class="filter-group">
                    <label for="academic_year_id" class="filter-label">Năm học</label>
                    <select name="academic_year_id" id="academic_year_id"
                            class="filter-select" onchange="this.form.submit()">
                        <option value="">-- Tất cả năm học --</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}"
                                {{ $selectedYearId == $year->id ? 'selected' : '' }}>
                                {{ $year->year_code ?? ($year->start_year . '-' . ($year->start_year + 1)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label for="semester_id" class="filter-label">Học kỳ</label>
                    <select name="semester_id" id="semester_id"
                            class="filter-select" onchange="this.form.submit()">
                        <option value="">-- Tất cả học kỳ --</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}"
                                {{ $selectedSemesterId == $semester->id ? 'selected' : '' }}>
                                {{ $semester->semester_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label for="course_id" class="filter-label">Học phần</label>
                    <select name="course_id" id="course_id" class="filter-select">
                        <option value="">-- Tất cả học phần của tôi --</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}"
                                {{ $selectedCourseId == $course->id ? 'selected' : '' }}>
                                {{ $course->course_code }} - {{ $course->course_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Tìm kiếm nhanh</label>
                    <input type="text" id="searchInput" class="filter-select"
                           placeholder="Nhập môn học, lớp, phòng...">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel"></i> Lọc
                    </button>
                    <a href="{{ route('giangvien.capnhattiendoGV.tiendohocphan') }}"
                       class="btn btn-outline-secondary btn-sm">
                        Đặt lại
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Bảng tiến độ --}}
    <div class="schedule-table-wrap">
        <table class="schedule-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Ngày dạy</th>
                    <th>Thời gian</th>
                    <th>Học phần</th>
                    <th>Lớp/nhóm</th>
                    <th>Phòng</th>
                    <th>Số giờ</th>
                    <th>Trạng thái</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody id="scheduleBody">
                @forelse ($duties as $index => $duty)
                    @php
                        $dateTxt = $duty->duty_date
                            ? \Carbon\Carbon::parse($duty->duty_date)->format('d/m/Y')
                            : '';
                        $startTxt = $duty->start_time
                            ? \Carbon\Carbon::parse($duty->start_time)->format('H:i')
                            : '';
                        $endTxt = $duty->end_time
                            ? \Carbon\Carbon::parse($duty->end_time)->format('H:i')
                            : '';
                        $status = $duty->status ?? 'pending';
                        $statusClass = match($status) {
                            'completed' => 'completed',
                            'cancelled' => 'cancelled',
                            default => 'pending'
                        };
                    @endphp

                    <tr class="schedule-row">
                        <td data-label="#">
                            {{ $duties->firstItem() + $index }}
                        </td>

                        <td data-label="Ngày dạy">
                            {{ $dateTxt ?: '—' }}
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

                        <td data-label="Học phần">
                            @if($duty->course)
                                <strong>{{ $duty->course->course_code }}</strong><br>
                                <span class="text-muted-small">
                                    {{ $duty->course->course_name }}
                                </span>
                            @else
                                (Không rõ)
                            @endif
                        </td>

                        <td data-label="Lớp/nhóm">
                            {{ $duty->class_group ?? '—' }}
                        </td>

                        <td data-label="Phòng">
                            @if($duty->room?->name)
                                <span class="badge-room">{{ $duty->room->name }}</span>
                            @else
                                {{ $duty->venue ?? '—' }}
                            @endif
                        </td>

                        <td data-label="Số giờ">
                            @if(!is_null($duty->hours))
                                <span class="badge-soft">
                                    {{ $duty->hours }} giờ
                                </span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Trạng thái">
                            <span class="badge-status {{ $statusClass }}">
                                {{ $status }}
                            </span>
                        </td>

                        <td data-label="Ghi chú">
                            {{ $duty->notes ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted">
                            Không có dữ liệu nhiệm vụ giảng dạy phù hợp bộ lọc.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Phân trang --}}
    <div class="pagination-wrapper">
        {{ $duties->withQueryString()->links() }}
    </div>
</div>

<script>
    // Lọc nhanh trên bảng (client-side)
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
