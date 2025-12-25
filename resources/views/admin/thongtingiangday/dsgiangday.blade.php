@extends('layouts.app')

@section('title', 'Lịch giảng dạy')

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
    body { background: var(--bg); color: var(--text); }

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

    .stats-pill-group { display: flex; gap: 8px; flex-wrap: wrap; }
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
    .stats-pill strong { color: var(--text); font-weight: 600; }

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
    .filter-group { flex: 1 1 200px; }
    .filter-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 4px;
        color: var(--muted);
    }
    .filter-select, .filter-input {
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
    .dark-mode .filter-select, .dark-mode .filter-input {
        background: #020617;
        color: var(--text);
        border-color: var(--border);
    }
    .filter-input::placeholder { color: #9ca3af; }
    .filter-select:focus, .filter-input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }

    .schedule-actions {
        display: flex;
        gap: 8px;
        margin-bottom: 10px;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .schedule-table-wrap {
        border-radius: 12px;
        border: 1px solid var(--border);
        overflow: hidden;
        background: #ffffff;
    }
    .dark-mode .schedule-table-wrap { background: #020617; }

    table.schedule-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px; }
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
    .schedule-table tbody tr:hover { background: rgba(37, 99, 235, 0.04); }

    .text-muted-small { color: var(--muted); font-size: 12px; }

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

    .pagination-wrapper { margin-top: 14px; display: flex; justify-content: flex-end; }
    .btn-sm { font-size: 12px; padding: 4px 10px; }

    .select-help { font-size: 12px; color: var(--muted); margin-top: 4px; }

    @media (max-width: 768px) {
        .schedule-container { margin: 12px; padding: 14px; }
        .schedule-header { flex-direction: column; align-items: flex-start; }
        .filter-row { flex-direction: column; align-items: stretch; }
        .schedule-table thead { display: none; }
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
    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if(session('warnings') && is_array(session('warnings')))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach(session('warnings') as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    <div class="schedule-header">
        <div>
            <h2 class="schedule-title">📘 Lịch giảng dạy</h2>
        </div>

        @php
            $totalRows  = $listGiangDay->total();
            $totalHours = $listGiangDay->sum('hours'); // tổng trong trang hiện tại
        @endphp

        <div class="stats-pill-group">
            <div class="stats-pill">Tổng lịch: <strong>{{ $totalRows }}</strong></div>
            <div class="stats-pill">Tổng tiết (trang): <strong>{{ number_format($totalHours, 2) }}</strong> tiết</div>
        </div>
    </div>

    <!-- Bộ lọc -->
    <div class="filter-box">
        <form method="GET" id="filterForm">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="filter-label">Năm học</label>
                    <select id="yearSelect" name="academic_year_id" class="filter-select">
                        <option value="">-- Tất cả năm học --</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" {{ (string)$selectedYearId === (string)$year->id ? 'selected' : '' }}>
                                {{ $year->year_code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Học kỳ</label>
                    <select id="semesterSelect" name="semester_id" class="filter-select">
                        <option value="">-- Tất cả học kỳ --</option>
                        @foreach ($semesters as $sem)
                            <option value="{{ $sem->id }}" {{ (string)$selectedSemesterId === (string)$sem->id ? 'selected' : '' }}>
                                {{ $sem->semester_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group">
                    <label class="filter-label">Tìm kiếm nhanh</label>
                    <input type="text"
                           id="searchInput"
                           name="search"
                           class="filter-input"
                           placeholder="Nhập môn, giảng viên, lớp, phòng..."
                           autocomplete="off"
                           value="{{ $searchText }}">
                </div>
            </div>
        </form>
    </div>

    {{-- Thanh action --}}
    <div class="schedule-actions">
        <button type="button" class="btn btn-sm btn-primary" id="btnAddDuty">➕ Thêm lịch thủ công</button>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAutoAssign">🔄 Tự động phân công phòng & giảng viên</button>
        <button type="button" class="btn btn-sm btn-outline-danger" id="btnBulkDelete">🗑️ Xóa mục đã chọn</button>
    </div>

    <!-- Bảng lịch giảng dạy -->
    <div class="schedule-table-wrap">
        <table class="schedule-table">
            <thead>
            <tr>
                <th><input type="checkbox" id="checkAll"></th>
                <th>Ngày</th>
                <th>Thời gian</th>
                <th>Học phần</th>
                <th>Giảng viên</th>
                <th>Số tiết</th>
                <th>Phòng</th>
                <th>Ghi chú</th>
                <th>Thao tác</th>
            </tr>
            </thead>

            <tbody id="scheduleBody">
            @forelse($listGiangDay as $duty)
                @php
                    $dateTxt = $duty->duty_date
                        ? \Carbon\Carbon::parse($duty->duty_date)->format('Y-m-d')
                        : ($duty->start_time ? \Carbon\Carbon::parse($duty->start_time)->format('Y-m-d') : '');

                    $dateDisplay = $duty->duty_date
                        ? \Carbon\Carbon::parse($duty->duty_date)->format('d/m/Y')
                        : ($duty->start_time ? \Carbon\Carbon::parse($duty->start_time)->format('d/m/Y') : '');

                    $startTxt = $duty->start_time ? \Carbon\Carbon::parse($duty->start_time)->format('H:i') : '';
                    $endTxt   = $duty->end_time   ? \Carbon\Carbon::parse($duty->end_time)->format('H:i') : '';
                @endphp

                <tr class="schedule-row"
                    data-id="{{ $duty->id }}"
                    data-date="{{ $dateTxt }}"
                    data-start="{{ $startTxt }}"
                    data-end="{{ $endTxt }}"
                    data-room-id="{{ $duty->room_id }}">
                    <td data-label="Chọn">
                        <input type="checkbox" class="row-checkbox" value="{{ $duty->id }}">
                    </td>

                    <td data-label="Ngày">
                        {{ $dateDisplay }}
                        @if($duty->duty_date)
                            <div class="text-muted-small">{{ \Carbon\Carbon::parse($duty->duty_date)->isoFormat('dddd') }}</div>
                        @endif
                    </td>

                    <td data-label="Thời gian">
                        @if ($startTxt || $endTxt)
                            <span class="badge-soft">{{ $startTxt }} - {{ $endTxt }}</span>
                        @else
                            <span class="text-muted-small">—</span>
                        @endif
                    </td>

                    <td data-label="Học phần">{{ $duty->course?->course_name ?? '—' }}</td>

                    <td data-label="Giảng viên">
                        @if($duty->lecture?->full_name)
                            {{ $duty->lecture->full_name }}
                        @else
                            <span class="text-muted-small">Chưa phân công</span>
                        @endif
                    </td>

                    <td data-label="Số tiết">
                        @if(!is_null($duty->hours))
                            <span class="badge-soft">{{ $duty->hours }} tiết</span>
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

                    <td data-label="Ghi chú">{{ $duty->notes ?? '—' }}</td>

                    <td data-label="Thao tác">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit"
                                data-show-url="{{ route('admin.thongtingiangday.getDuty', $duty->id) }}"
                                data-update-url="{{ route('admin.thongtingiangday.update', $duty->id) }}">
                            Sửa
                        </button>

                        <button type="button"
                                class="btn btn-sm btn-outline-danger btn-delete"
                                data-delete-url="{{ route('admin.thongtingiangday.destroy', $duty->id) }}">
                            Xóa
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted">Không có lịch giảng dạy.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrapper">
        {{ $listGiangDay->withQueryString()->links() }}
    </div>
</div>

{{-- Modal Thêm lịch (thủ công) --}}
<div class="modal fade" id="addDutyModal" tabindex="-1" aria-labelledby="addDutyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="addDutyForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addDutyModalLabel">Thêm lịch giảng dạy (thủ công)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Năm học</label>
                        <select id="add_academic_year_id" class="form-select" required>
                            <option value="">-- Chọn năm học --</option>
                            @foreach($academicYears as $y)
                                <option value="{{ $y->id }}" {{ (string)$selectedYearId === (string)$y->id ? 'selected' : '' }}>
                                    {{ $y->year_code }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Học kỳ</label>
                        <select id="add_semester_id" class="form-select" required>
                            <option value="">-- Chọn học kỳ --</option>
                        </select>
                        <div class="select-help">Chọn năm học trước để load học kỳ.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Loại nhiệm vụ</label>
                        <select id="add_duty_type" class="form-select">
                            <option value="teaching" selected>Giảng dạy</option>
                            <option value="makeup">Dạy bù</option>
                            <option value="lab">Thực hành/Lab</option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Môn học</label>
                        <select id="add_course_id" class="form-select" required>
                            <option value="">-- Chọn môn học --</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">{{ $c->course_name }}</option>
                            @endforeach
                        </select>
                        <div class="select-help">Chọn theo tên môn (không nhập ID).</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Giảng viên</label>
                        <select id="add_lecture_id" class="form-select">
                            <option value="">-- Chưa phân công --</option>
                            @foreach($lecturers as $lec)
                                <option value="{{ $lec->id }}">{{ $lec->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Phòng</label>
                        <select id="add_room_id" class="form-select">
                            <option value="">-- Chưa chọn phòng --</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <div class="select-help">Có thể để trống rồi Auto Assign.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ngày dạy</label>
                        <input type="date" id="add_duty_date" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Giờ bắt đầu</label>
                        <input type="time" id="add_start_time" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Giờ kết thúc</label>
                        <input type="time" id="add_end_time" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Số tiết (hours)</label>
                        <input type="number" step="0.25" id="add_hours" class="form-control" placeholder="Tự tính nếu để trống">
                        <div class="select-help">Mặc định 1 tiết = 45 phút.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Nhóm học phần</label>
                        <input type="text" id="add_class_group" class="form-control" placeholder="VD CNTT-K19A">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ghi chú</label>
                        <input type="text" id="add_notes" class="form-control" placeholder="...">
                    </div>

                    <div class="col-12">
                        <div class="alert alert-info small mb-0">
                            Khi tạo mới, hệ thống sẽ tự check trùng phòng / trùng giảng viên.
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-primary btn-sm">Tạo lịch</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Sửa lịch --}}
<div class="modal fade" id="editDutyModal" tabindex="-1" aria-labelledby="editDutyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="editDutyForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editDutyModalLabel">Sửa lịch giảng dạy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" id="edit_duty_id">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Năm học</label>
                        <select id="edit_academic_year_id" class="form-select" required>
                            <option value="">-- Chọn năm học --</option>
                            @foreach($academicYears as $y)
                                <option value="{{ $y->id }}">{{ $y->year_code }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Học kỳ</label>
                        <select id="edit_semester_id" class="form-select" required>
                            <option value="">-- Chọn học kỳ --</option>
                        </select>
                        <div class="select-help">Chọn năm học trước để load học kỳ.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Môn học</label>
                        <select id="edit_course_id" class="form-select" disabled>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}">{{ $c->course_name }}</option>
                            @endforeach
                        </select>
                        <div class="select-help">Đang khóa (muốn sửa môn: bỏ disabled + gửi course_id lên update).</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Giảng viên</label>
                        <select id="edit_lecture_id" class="form-select">
                            <option value="">-- Chưa phân công --</option>
                            @foreach($lecturers as $lec)
                                <option value="{{ $lec->id }}">{{ $lec->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ngày dạy</label>
                        <input type="date" id="edit_duty_date" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Giờ bắt đầu</label>
                        <input type="time" id="edit_start_time" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Giờ kết thúc</label>
                        <input type="time" id="edit_end_time" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Số tiết (hours)</label>
                        <input type="number" step="0.25" id="edit_hours" class="form-control" placeholder="Tự tính nếu để trống">
                        <div class="select-help">Tự tính theo giờ bắt đầu/kết thúc.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Phòng</label>
                        <select id="edit_room_id" class="form-select">
                            <option value="">-- Chưa chọn phòng --</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ghi chú</label>
                        <input type="text" id="edit_notes" class="form-control" placeholder="...">
                    </div>
                </div>

                <div class="alert alert-info small mt-3 mb-0">
                    Khi lưu, chú ý:
                    <ul class="mb-0 ps-3">
                        <li>Không được trùng phòng so với lịch dạy khác và lịch thi (Exam)</li>
                        <li>Không được trùng giờ giảng viên (nếu có giảng viên)</li>
                    </ul>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                <button type="submit" class="btn btn-primary btn-sm">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = '{{ csrf_token() }}';

    // =========================
    // 1) CONFIG: tính tiết
    // =========================
    const MIN_PER_PERIOD = 45; // 45 phút/tiết
    const ROUND_STEP = 0.25;

    function roundToStep(value, step) {
        if (value == null || Number.isNaN(value)) return null;
        const inv = 1 / step;
        return Math.round(value * inv) / inv;
    }

    function calcPeriodsFromTimes(startHHMM, endHHMM) {
        if (!startHHMM || !endHHMM) return null;

        const [sh, sm] = startHHMM.split(':').map(Number);
        const [eh, em] = endHHMM.split(':').map(Number);
        if ([sh, sm, eh, em].some(v => Number.isNaN(v))) return null;

        let startMin = sh * 60 + sm;
        let endMin   = eh * 60 + em;

        if (endMin < startMin) endMin += 24 * 60; // qua ngày

        const diffMin = endMin - startMin;
        if (diffMin <= 0) return null;

        return roundToStep(diffMin / MIN_PER_PERIOD, ROUND_STEP);
    }

    function bindAutoHours(prefix) {
        const startEl = document.getElementById(`${prefix}_start_time`);
        const endEl   = document.getElementById(`${prefix}_end_time`);
        const hoursEl = document.getElementById(`${prefix}_hours`);
        if (!startEl || !endEl || !hoursEl) return;

        const update = () => {
            const val = calcPeriodsFromTimes(startEl.value, endEl.value);
            if (val !== null) hoursEl.value = val;
        };

        startEl.addEventListener('input', update);
        endEl.addEventListener('input', update);
        startEl.addEventListener('change', update);
        endEl.addEventListener('change', update);
    }

    bindAutoHours('add');
    bindAutoHours('edit');

    // =========================
    // 2) Filter top + load semesters
    // =========================
    const inputSearch = document.getElementById('searchInput');
    const filterForm = document.getElementById('filterForm');
    const yearSelect = document.getElementById('yearSelect');
    const semSelect  = document.getElementById('semesterSelect');

    const semestersByYearUrlTpl = `{{ route('admin.thongtingiangday.dsgiangday.semestersByYear', ['yearId' => '__ID__']) }}`;

    async function fetchSemesters(yearId) {
        if (!yearId) return [];
        const url = semestersByYearUrlTpl.replace('__ID__', yearId);
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const json = await res.json().catch(() => ({}));
        if (!res.ok || !json.success) throw new Error(json.message || 'Không tải được học kỳ.');
        return json.data || [];
    }

    async function loadSemestersToSelect(selectEl, yearId, placeholderText, keepSelectedId = null) {
        selectEl.innerHTML = `<option value="">${placeholderText}</option>`;
        if (!yearId) return;

        const list = await fetchSemesters(yearId);
        list.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.semester_name;
            selectEl.appendChild(opt);
        });
        if (keepSelectedId) selectEl.value = String(keepSelectedId);
    }

    if (yearSelect && semSelect && filterForm) {
        yearSelect.addEventListener('change', async function () {
            try {
                await loadSemestersToSelect(semSelect, this.value, '-- Tất cả học kỳ --', null);
                semSelect.value = '';
                filterForm.submit();
            } catch (e) {
                console.error(e);
                alert(e.message || 'Có lỗi khi tải học kỳ.');
            }
        });

        semSelect.addEventListener('change', function () {
            filterForm.submit();
        });

        const selectedYearId = `{{ $selectedYearId ?? '' }}`;
        const selectedSemesterId = `{{ $selectedSemesterId ?? '' }}`;
        if (selectedYearId) {
            loadSemestersToSelect(semSelect, selectedYearId, '-- Tất cả học kỳ --', selectedSemesterId || null)
                .catch(e => console.error(e));
        }
    }

    // =========================
    // 3) Lọc nhanh (client)
    // =========================
    if (inputSearch) {
        inputSearch.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();
            document.querySelectorAll('#scheduleBody .schedule-row').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    }

    // =========================
    // 4) Check all
    // =========================
    const checkAll = document.getElementById('checkAll');
    const rowCheckboxes = () => document.querySelectorAll('.row-checkbox');
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            rowCheckboxes().forEach(cb => cb.checked = checkAll.checked);
        });
    }

    // =========================
    // 5) Modal THÊM
    // =========================
    const addModalEl = document.getElementById('addDutyModal');
    const addModal = (addModalEl && window.bootstrap) ? new bootstrap.Modal(addModalEl) : null;

    const addYearSelect = document.getElementById('add_academic_year_id');
    const addSemSelect  = document.getElementById('add_semester_id');

    if (addYearSelect && addSemSelect) {
        addYearSelect.addEventListener('change', async function () {
            try {
                await loadSemestersToSelect(addSemSelect, this.value, '-- Chọn học kỳ --', null);
                addSemSelect.value = '';
            } catch (e) {
                console.error(e);
                alert(e.message || 'Có lỗi khi tải học kỳ.');
            }
        });
    }

    const btnAddDuty = document.getElementById('btnAddDuty');
    if (btnAddDuty) {
        btnAddDuty.addEventListener('click', async function () {
            if (!addModal) return;

            try {
                if (addYearSelect && addSemSelect && addYearSelect.value) {
                    await loadSemestersToSelect(addSemSelect, addYearSelect.value, '-- Chọn học kỳ --', addSemSelect.value || null);
                }

                const dateEl = document.getElementById('add_duty_date');
                if (dateEl && !dateEl.value) {
                    const today = new Date();
                    const yyyy = today.getFullYear();
                    const mm = String(today.getMonth() + 1).padStart(2, '0');
                    const dd = String(today.getDate()).padStart(2, '0');
                    dateEl.value = `${yyyy}-${mm}-${dd}`;
                }

                addModal.show();
            } catch (e) {
                console.error(e);
                alert(e.message || 'Có lỗi khi mở modal thêm.');
            }
        });
    }

    // Submit THÊM
    const addForm = document.getElementById('addDutyForm');
    if (addForm) {
        addForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const yearId   = addYearSelect?.value;
            const semId    = addSemSelect?.value;
            const dutyType = document.getElementById('add_duty_type')?.value;

            const courseId  = document.getElementById('add_course_id')?.value;
            const lectureId = document.getElementById('add_lecture_id')?.value;

            const date      = document.getElementById('add_duty_date')?.value;
            const startTime = document.getElementById('add_start_time')?.value;
            const endTime   = document.getElementById('add_end_time')?.value;

            const roomId    = document.getElementById('add_room_id')?.value;

            const hoursEl   = document.getElementById('add_hours');
            let hours       = hoursEl ? hoursEl.value : null;

            if ((!hours || hours === '') && startTime && endTime) {
                const auto = calcPeriodsFromTimes(startTime, endTime);
                if (auto !== null && hoursEl) {
                    hoursEl.value = auto;
                    hours = String(auto);
                }
            }

            const classGrp  = document.getElementById('add_class_group')?.value;
            const notes     = document.getElementById('add_notes')?.value;

            if (!yearId || !semId || !courseId || !date || !startTime || !endTime) {
                alert('Vui lòng chọn năm học, học kỳ, môn học và nhập đủ ngày/giờ.');
                return;
            }

            const payload = {
                academic_year_id: parseInt(yearId),
                semester_id: parseInt(semId),
                course_id: parseInt(courseId),

                lecture_id: lectureId ? parseInt(lectureId) : null,
                room_id: roomId ? parseInt(roomId) : null,

                duty_type: dutyType || 'teaching',
                duty_date: date,

                start_time: `${date} ${startTime}`,
                end_time: `${date} ${endTime}`,

                hours: hours ? parseFloat(hours) : null,
                class_group: classGrp || null,
                notes: notes || null,

                status_id: 1
            };

            try {
                const res = await fetch('{{ route('admin.thongtingiangday.dsgiangday.store') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    alert(data.message || 'Tạo lịch thất bại.');
                    return;
                }

                alert(data.message || 'Đã tạo lịch.');
                addModal?.hide();
                window.location.reload();
            } catch (err) {
                console.error(err);
                alert('Có lỗi xảy ra khi tạo lịch.');
            }
        });
    }

    // =========================
    // 6) Auto assign + Bulk delete
    // =========================
    const btnAutoAssign = document.getElementById('btnAutoAssign');
    if (btnAutoAssign) {
        btnAutoAssign.addEventListener('click', async function () {
            const ids = Array.from(rowCheckboxes())
                .filter(cb => cb.checked)
                .map(cb => parseInt(cb.value));

            const payload = {
                scope: ids.length ? 'selected' : 'all',
                selected_ids: ids,
                count: 0,
                academic_year_id: yearSelect?.value || null,
                semester_id: semSelect?.value || null,
            };

            if (!confirm('Thực hiện tự động phân công phòng & giảng viên cho ' + (ids.length ? 'các lịch đã chọn' : 'tất cả lịch phù hợp') + ' ?')) return;

            try {
                const res = await fetch('{{ route('admin.thongtingiangday.autoAssign') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json().catch(() => ({}));
                alert(data.message || 'Đã xử lý tự động phân công.');
                if (data.success) window.location.reload();
            } catch (e) {
                console.error(e);
                alert('Có lỗi xảy ra khi tự động phân công.');
            }
        });
    }

    const btnBulkDelete = document.getElementById('btnBulkDelete');
    if (btnBulkDelete) {
        btnBulkDelete.addEventListener('click', async function () {
            const ids = Array.from(rowCheckboxes())
                .filter(cb => cb.checked)
                .map(cb => parseInt(cb.value));

            if (!ids.length) {
                alert('Chưa chọn dòng nào để xóa.');
                return;
            }
            if (!confirm(`Xóa ${ids.length} lịch đã chọn?`)) return;

            try {
                const res = await fetch('{{ route('admin.thongtingiangday.bulkDelete') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids })
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    alert(data.message || 'Xóa nhiều thất bại.');
                    return;
                }

                alert(data.message || 'Đã xóa.');
                window.location.reload();
            } catch (e) {
                console.error(e);
                alert('Có lỗi xảy ra khi xóa nhiều.');
            }
        });
    }

    // =========================
    // 7) Modal SỬA
    // =========================
    const editModalEl = document.getElementById('editDutyModal');
    const editModal = (editModalEl && window.bootstrap) ? new bootstrap.Modal(editModalEl) : null;

    const editYearSelect = document.getElementById('edit_academic_year_id');
    const editSemSelect  = document.getElementById('edit_semester_id');

    if (editYearSelect && editSemSelect) {
        editYearSelect.addEventListener('change', async function () {
            try {
                await loadSemestersToSelect(editSemSelect, this.value, '-- Chọn học kỳ --', null);
                editSemSelect.value = '';
            } catch (e) {
                console.error(e);
                alert(e.message || 'Có lỗi khi tải học kỳ.');
            }
        });
    }

    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', async function () {
            const showUrl = this.dataset.showUrl;
            if (!showUrl || !editModal) return;

            try {
                const res = await fetch(showUrl, { headers: { 'Accept': 'application/json' } });
                const json = await res.json().catch(() => ({}));

                if (!json.success) {
                    alert(json.message || 'Không lấy được dữ liệu lịch giảng dạy.');
                    return;
                }

                const d = json.data;

                let date = d.duty_date;
                if (!date && d.start_time) date = d.start_time.substring(0, 10);

                const startTime = d.start_time ? d.start_time.substring(11, 16) : '';
                const endTime   = d.end_time ? d.end_time.substring(11, 16) : '';

                document.getElementById('edit_duty_id').value = d.id;
                document.getElementById('edit_duty_date').value = date || '';
                document.getElementById('edit_start_time').value = startTime;
                document.getElementById('edit_end_time').value = endTime;

                document.getElementById('edit_room_id').value = d.room_id ?? '';
                document.getElementById('edit_lecture_id').value = d.lecture_id ?? '';
                document.getElementById('edit_course_id').value = d.course_id ?? '';
                document.getElementById('edit_notes').value = d.notes || '';

                // year/semester
                if (editYearSelect && editSemSelect) {
                    editYearSelect.value = d.academic_year_id ?? '';
                    await loadSemestersToSelect(editSemSelect, d.academic_year_id ?? '', '-- Chọn học kỳ --', d.semester_id ?? null);
                }

                // hours
                const editHoursEl = document.getElementById('edit_hours');
                if (editHoursEl) {
                    if (d.hours != null) editHoursEl.value = d.hours;
                    else {
                        const auto = calcPeriodsFromTimes(startTime, endTime);
                        if (auto !== null) editHoursEl.value = auto;
                    }
                }

                document.getElementById('editDutyForm').dataset.updateUrl = this.dataset.updateUrl;
                editModal.show();
            } catch (e) {
                console.error(e);
                alert('Có lỗi xảy ra khi tải dữ liệu lịch.');
            }
        });
    });

    // Submit SỬA
    const editForm = document.getElementById('editDutyForm');
    if (editForm) {
        editForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const updateUrl = this.dataset.updateUrl;
            if (!updateUrl) return;

            const yearId = editYearSelect?.value;
            const semId  = editSemSelect?.value;

            const date      = document.getElementById('edit_duty_date')?.value;
            const startTime = document.getElementById('edit_start_time')?.value;
            const endTime   = document.getElementById('edit_end_time')?.value;

            const roomId    = document.getElementById('edit_room_id')?.value;
            const lectureId = document.getElementById('edit_lecture_id')?.value;
            const notes     = document.getElementById('edit_notes')?.value;

            const hoursEl = document.getElementById('edit_hours');
            let hours = hoursEl ? hoursEl.value : null;

            if ((!hours || hours === '') && startTime && endTime) {
                const auto = calcPeriodsFromTimes(startTime, endTime);
                if (auto !== null && hoursEl) {
                    hoursEl.value = auto;
                    hours = String(auto);
                }
            }

            if (!yearId || !semId) {
                alert('Vui lòng chọn năm học và học kỳ.');
                return;
            }
            if (!date || !startTime || !endTime) {
                alert('Vui lòng nhập đầy đủ ngày, giờ bắt đầu và giờ kết thúc.');
                return;
            }

            const payload = {
                _method: 'PUT',
                academic_year_id: parseInt(yearId),
                semester_id: parseInt(semId),

                duty_date: date,
                start_time: `${date} ${startTime}`,
                end_time: `${date} ${endTime}`,

                room_id: roomId ? parseInt(roomId) : null,
                lecture_id: lectureId ? parseInt(lectureId) : null,
                notes: notes || null,

                hours: hours ? parseFloat(hours) : null
            };

            try {
                const res = await fetch(updateUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    alert(data.message || 'Cập nhật lịch thất bại.');
                    return;
                }

                alert(data.message || 'Cập nhật lịch thành công.');
                editModal?.hide();
                window.location.reload();
            } catch (err) {
                console.error(err);
                alert('Có lỗi xảy ra khi lưu lịch.');
            }
        });
    }

    // =========================
    // 8) Xóa 1
    // =========================
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', async function () {
            const url = this.dataset.deleteUrl;
            if (!url) return;
            if (!confirm('Anh/chị chắc chắn muốn xóa lịch này?')) return;

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ _method: 'DELETE' })
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    alert(data.message || 'Xóa thất bại.');
                    return;
                }

                alert(data.message || 'Đã xóa lịch.');
                window.location.reload();
            } catch (e) {
                console.error(e);
                alert('Có lỗi xảy ra khi xóa.');
            }
        });
    });
});
</script>
@endsection
