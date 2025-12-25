@extends('layouts.appGV')

@section('title', 'Lịch coi thi')

@section('content')
<style>
    .exam-container {
        max-width: 1200px;
        margin: 24px auto;
        padding: 20px;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
        color: #111827;
    }
    .dark-mode .exam-container {
        background: #1f2937;
        color: #f3f4f6;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.6);
    }

    .exam-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .exam-title {
        font-size: 22px;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .exam-subtitle {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
    }
    .dark-mode .exam-subtitle { color: #9ca3af; }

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

    .stats-pill strong { color: #111827; font-weight: 600; }

    .dark-mode .stats-pill {
        background: #020617;
        border-color: #374151;
        color: #9ca3af;
    }
    .dark-mode .stats-pill strong { color: #e5e7eb; }

    .exam-filter-box {
        background: #f9fafb;
        padding: 14px 16px;
        border-radius: 10px;
        border: 1px solid #e5e7eb;
        margin-bottom: 16px;
    }
    .dark-mode .exam-filter-box { background: #020617; border-color: #374151; }

    .exam-filter-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: flex-end;
    }

    .exam-filter-group { flex: 1 1 220px; }

    .exam-filter-label {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 4px;
        color: #6b7280;
    }
    .dark-mode .exam-filter-label { color: #9ca3af; }

    .exam-filter-input {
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
    .exam-filter-input::placeholder { color: #9ca3af; }
    .exam-filter-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25);
    }
    .dark-mode .exam-filter-input {
        background: #020617;
        color: #f9f9fb;
        border-color: #374151;
    }

    .text-muted-small { color: #9ca3af; font-size: 12px; }

    .exam-table-wrap {
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
        background: #ffffff;
    }
    .dark-mode .exam-table-wrap { background: #020617; border-color: #374151; }

    table.exam-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 14px;
    }

    .exam-table thead th {
        background: #eef2ff;
        font-weight: 600;
        padding: 10px;
        text-align: center;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }
    .dark-mode .exam-table thead th { background: #020617; border-color: #374151; }

    .exam-table tbody td {
        padding: 10px;
        text-align: center;
        border-bottom: 1px dashed #e5e7eb;
        vertical-align: middle;
    }
    .dark-mode .exam-table tbody td { border-bottom-color: #374151; }

    .exam-table tbody tr:hover { background: rgba(37, 99, 235, 0.04); }
    .dark-mode .exam-table tbody tr:hover { background: rgba(37, 99, 235, 0.15); }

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

    .badge-type {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #facc15;
    }
    .dark-mode .badge-type {
        background: rgba(250, 204, 21, 0.12);
        color: #facc15;
        border-color: rgba(250, 204, 21, 0.7);
    }

    .badge-assign {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        background: #ecfdf5;
        color: #166534;
        border: 1px solid #22c55e;
    }
    .dark-mode .badge-assign {
        background: rgba(34, 197, 94, 0.12);
        color: #bbf7d0;
        border-color: rgba(34, 197, 94, 0.7);
    }

    /* ✅ Badge điểm danh */
    .badge-att {
        display:inline-flex; align-items:center; padding:3px 10px;
        border-radius:999px; font-size:12px; font-weight:600;
        border:1px solid transparent;
    }
    .badge-att.pending { background:#f3f4f6; color:#374151; border-color:#e5e7eb; }
    .badge-att.in_progress { background:#fef3c7; color:#92400e; border-color:#facc15; }
    .badge-att.completed { background:#dcfce7; color:#166534; border-color:#22c55e; }
    .badge-att.absent { background:#fee2e2; color:#b91c1c; border-color:#ef4444; }

    /* ✅ Button điểm danh */
    .btn-att {
        padding:6px 10px; border-radius:10px; border:1px solid #e5e7eb;
        background:#fff; cursor:pointer; font-weight:600;
    }
    .btn-att:hover { background:#f9fafb; }
    .dark-mode .btn-att { background:#020617; border-color:#374151; color:#e5e7eb; }

    /* ✅ Modal basic (tận dụng style modal anh hay dùng) */
    .modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.7);
        justify-content: center;
        align-items: center;
        z-index: 6000;
        overflow-y: auto;
        padding: 20px;
    }

    body.modal-open { overflow: hidden; }

    .modal-content {
        background: #fff;
        border-radius: 12px;
        padding: 18px 18px;
        width: 520px;
        max-width: 95%;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }
    .dark-mode .modal-content { background:#1f2937; color:#f3f4f6; }

    .form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:12px; }
    .form-control {
        width:100%;
        padding:10px 12px;
        border-radius:8px;
        border:1px solid #d1d5db;
        outline:none;
    }
    .dark-mode .form-control { background:#374151; border-color:#6b7280; color:#f3f4f6; }

    .modal-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:8px; }

    .btn { padding: 8px 14px; border:none; border-radius:10px; cursor:pointer; font-weight:700; }
    .btn-primary { background:#2563eb; color:#fff; }
    .btn-secondary { background:#e5e7eb; color:#111827; }

    .pagination-wrapper { margin-top: 14px; display: flex; justify-content: flex-end; }

    @media (max-width: 768px) {
        .exam-container { margin: 12px; padding: 14px; }
        .exam-header { flex-direction: column; align-items: flex-start; }
        .exam-table thead { display: none; }
        .exam-table tbody tr { display: block; border-bottom: 1px solid #e5e7eb; margin-bottom: 10px; }
        .dark-mode .exam-table tbody tr { border-bottom-color: #374151; }
        .exam-table tbody td { display: flex; justify-content: space-between; padding: 6px 10px; text-align: left; }
        .exam-table tbody td::before {
            content: attr(data-label);
            font-weight: 600;
            color: #6b7280;
            margin-right: 8px;
        }
        .dark-mode .exam-table tbody td::before { color: #9ca3af; }
    }
</style>

<div class="exam-container">
    <div class="exam-header">
        <div>
            <h2 class="exam-title">📝 Lịch coi thi</h2>
            <p class="exam-subtitle">
                Xem các ca coi thi được phân công theo thời gian, phòng thi và loại kỳ thi.
            </p>
        </div>

        @php
            $totalRows = $examProctorings->total();
            $totalStudents = $examProctorings->sum(function($i){
                return (int)($i->expected_students ?? 0);
            });
        @endphp

        <div class="stats-pill-group">
            <div class="stats-pill">Tổng ca thi: <strong>{{ $totalRows }}</strong></div>
            <div class="stats-pill">Tổng SV dự kiến (trang hiện tại): <strong>{{ $totalStudents }}</strong></div>
        </div>
    </div>

    <div class="exam-filter-box">
        <div class="exam-filter-row">
            <div class="exam-filter-group">
                <label class="exam-filter-label">Tìm kiếm nhanh</label>
                <input type="text" id="examSearchInput" class="exam-filter-input"
                       placeholder="Nhập môn thi, phòng, loại thi..." autocomplete="off">
                <div class="text-muted-small mt-1">
                    Lọc nhanh trên bảng hiện tại, không tải lại trang.
                </div>
            </div>
        </div>
    </div>

    <div class="exam-table-wrap">
        <table class="exam-table">
            <thead>
                <tr>
                    <th>Ngày thi</th>
                    <th>Thời gian</th>
                    <th>Môn thi</th>
                    <th>Loại thi</th>
                    <th>Phòng</th>
                    <th>Số SV</th>
                    <th>Loại phân công</th>
                    <th>Điểm danh</th>
                    <th>Thao tác</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>

            <tbody id="examTableBody">
                @forelse($examProctorings as $item)
                    @php
                        $dateTxt = $item->exam_start ? \Carbon\Carbon::parse($item->exam_start)->format('d/m/Y') : '';
                        $startTxt = $item->exam_start ? \Carbon\Carbon::parse($item->exam_start)->format('H:i') : '';
                        $endTxt   = $item->exam_end   ? \Carbon\Carbon::parse($item->exam_end)->format('H:i') : '';

                        $st = $item->my_attendance_status ?? 'pending';
                        $stLabel = match($st){
                            'completed' => 'Đã điểm danh',
                            'in_progress' => 'Đang điểm danh',
                            'absent' => 'Vắng',
                            default => 'Chưa điểm danh'
                        };

                        $assignType = $item->my_assignment_type ?? $item->assignment_type ?? null;
                    @endphp

                    <tr class="exam-row">
                        <td data-label="Ngày thi">
                            {{ $dateTxt }}
                            @if($item->exam_start)
                                <div class="text-muted-small">
                                    {{ \Carbon\Carbon::parse($item->exam_start)->isoFormat('dddd') }}
                                </div>
                            @endif
                        </td>

                        <td data-label="Thời gian">
                            @if($startTxt || $endTxt)
                                <span class="badge-soft">{{ $startTxt }} - {{ $endTxt }}</span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Môn thi">
                            {{ $item->course_name ?? $item->exam?->exam_name ?? '—' }}
                        </td>

                        <td data-label="Loại thi">
                            @if($item->exam_type)
                                <span class="badge-type">{{ $item->exam_type }}</span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Phòng">
                            @if($item->room?->name)
                                <span class="badge-room">{{ $item->room->name }}</span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Số SV">{{ $item->expected_students ?? '—' }}</td>

                        <td data-label="Loại phân công">
                            @if($assignType)
                                <span class="badge-assign">{{ ucfirst($assignType) }}</span>
                            @else
                                <span class="text-muted-small">—</span>
                            @endif
                        </td>

                        <td data-label="Điểm danh">
                            <span class="badge-att {{ $st }}">{{ $stLabel }}</span>
                        </td>

                        <td data-label="Thao tác">
                            <button class="btn-att" type="button" onclick="openAttendanceModal({{ $item->id }})">
                                Điểm danh
                            </button>
                        </td>

                        <td data-label="Ghi chú">{{ $item->notes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            Không có lịch coi thi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrapper">
        {{ $examProctorings->withQueryString()->links() }}
    </div>
</div>

<!-- ✅ MODAL ĐIỂM DANH -->
<div id="attendanceModal" class="modal">
    <div class="modal-content">
        <h3 style="margin:0 0 12px;">Điểm danh ca thi</h3>

        <input type="hidden" id="att_exam_proctoring_id" />

        <div class="form-group">
            <label><b>Trạng thái</b></label>
            <select id="att_status" class="form-control">
                <option value="pending">Chưa điểm danh</option>
                <option value="in_progress">Đang điểm danh</option>
                <option value="completed">Đã điểm danh</option>
                <option value="absent">Vắng</option>
            </select>
        </div>

        <div class="form-group">
            <label><b>Ghi chú</b></label>
            <textarea id="att_note" rows="3" class="form-control" placeholder="(tuỳ chọn)"></textarea>
            <div class="text-muted-small" id="att_time_text" style="margin-top:6px;"></div>
        </div>

        <div class="modal-actions">
            <button class="btn btn-secondary" type="button" onclick="closeAttendanceModal()">Hủy</button>
            <button class="btn btn-primary" type="button" onclick="submitAttendance()">Lưu</button>
        </div>
    </div>
</div>

<script>
    // Lọc nhanh client-side
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('examSearchInput');
        const rows  = document.querySelectorAll('#examTableBody .exam-row');
        if (!input) return;

        input.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    });

    // ✅ Modal điểm danh
    function openAttendanceModal(epId){
        document.getElementById('att_exam_proctoring_id').value = epId;
        document.getElementById('att_note').value = '';
        document.getElementById('att_time_text').textContent = '';

        document.getElementById('attendanceModal').style.display = 'flex';
        document.body.classList.add('modal-open');

        fetch(`{{ url('giangvien/thongtingiangdaycoithi/lichcoithi') }}/${epId}/attendance`, {
            headers: { 'Accept':'application/json' }
        })
        .then(r=>r.json())
        .then(d=>{
            if(!d.success) return;
            document.getElementById('att_status').value = d.data.attendance_status || 'pending';
            document.getElementById('att_note').value   = d.data.attendance_note || '';
            if (d.data.attendance_time) {
                document.getElementById('att_time_text').textContent =
                    'Lần cập nhật: ' + new Date(d.data.attendance_time).toLocaleString('vi-VN');
            }
        })
        .catch(()=>{});
    }

    function closeAttendanceModal(){
        document.getElementById('attendanceModal').style.display = 'none';
        document.body.classList.remove('modal-open');
    }

    function submitAttendance(){
        const epId = document.getElementById('att_exam_proctoring_id').value;
        const status = document.getElementById('att_status').value;
        const note = document.getElementById('att_note').value;

        fetch(`{{ url('giangvien/thongtingiangdaycoithi/lichcoithi') }}/${epId}/attendance`,{
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':'{{ csrf_token() }}',
                'Accept':'application/json'
            },
            body: JSON.stringify({ attendance_status: status, attendance_note: note })
        })
        .then(r=>r.json())
        .then(d=>{
            if(!d.success){
                alert(d.message || 'Cập nhật thất bại');
                return;
            }
            alert(d.message || 'Đã cập nhật');
            closeAttendanceModal();
            location.reload();
        })
        .catch(()=>alert('Lỗi cập nhật điểm danh'));
    }
</script>
@endsection
