@extends('layouts.appbomon')

@section('title', 'Trưởng Bộ Môn')

@section('content')
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f9fafb;
        margin: 0;
    }

    .container {
        max-width: 1200px;
        margin: 20px auto;
        padding: 20px;
    }

    /* Card trường */
    .uni-card {
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 14px;
        cursor: pointer;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s;
    }
    .uni-card:hover {
        background: #f1f5f9;
        transform: translateY(-2px);
    }

    .uni-title {
        font-size: 18px;
        font-weight: 600;
        color: #2563eb;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .uni-subtitle {
        font-size: 13px;
        color: #4b5563;
    }

    .toggle-icon {
        font-size: 20px;
        color: #6b7280;
        transition: transform 0.3s;
    }
    .uni-card.active .toggle-icon {
        transform: rotate(90deg);
        color: #2563eb;
    }

    /* Thông tin chi tiết */
    .uni-details {
        display: none;
        background: #fff;
        padding: 16px 18px;
        margin-top: -10px;
        margin-bottom: 14px;
        border-radius: 0 0 12px 12px;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
    }

    .details-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 8px 16px;
        font-size: 14px;
    }

    .details-label {
        font-weight: 600;
        color: #4b5563;
        margin-right: 4px;
    }

    /* Thông báo */
    .alert {
        padding: 10px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
        font-size: 14px;
    }
    .alert-success {
        background: #ecfdf3;
        border: 1px solid #22c55e;
        color: #166534;
    }
    .alert-danger {
        background: #fef2f2;
        border: 1px solid #ef4444;
        color: #991b1b;
    }

    /* Grid thống kê */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 16px;
        margin-top: 12px;
    }

    .stat-card {
        background: #f9fafb;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        transition: all 0.3s;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.12);
    }

    .stat-icon {
        font-size: 18px;
        padding: 10px;
        border-radius: 50%;
        background: #eff6ff;
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        min-width: 38px;
    }

    .stat-info {
        display: flex;
        flex-direction: column;
    }
    .stat-label {
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 4px;
    }
    .stat-value {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
    }

    /* Bảng giảng viên */
    .section-card {
        background: #fff;
        border-radius: 12px;
        padding: 18px 20px;
        margin-top: 16px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.08);
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: #111827;
    }

    .section-subtitle {
        font-size: 13px;
        color: #6b7280;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
        font-size: 13px;
    }
    table th, table td {
        padding: 8px 10px;
        border-bottom: 1px solid #e5e7eb;
        text-align: left;
        vertical-align: middle;
    }
    table th {
        background: #f3f4f6;
        font-weight: 600;
    }

    .text-center { text-align: center; }
    .text-right  { text-align: right; }

    .badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
    }
    .badge-success {
        background: #dcfce7;
        color: #166534;
    }
    .badge-secondary {
        background: #e5e7eb;
        color: #4b5563;
    }
    .badge-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    /* Dark mode */
    body.dark-mode .uni-card {
        background: #1f2937;
        color: #f3f4f6;
        box-shadow: 0 4px 6px rgba(0,0,0,0.3);
    }
    body.dark-mode .uni-card:hover { background: #374151; }
    body.dark-mode .uni-details { background: #2c2c3e; color: #f3f4f6; }
    body.dark-mode .details-label { color: #e5e7eb; }

    body.dark-mode .stat-card {
        background: #1f2937;
        color: #f3f4f6;
        box-shadow: 0 2px 6px rgba(0,0,0,0.4);
    }
    body.dark-mode .stat-label { color: #9ca3af; }
    body.dark-mode .stat-value { color: #f9fafb; }
    body.dark-mode .stat-icon {
        background: #111827;
        color: #93c5fd;
    }

    body.dark-mode .section-card {
        background: #1f2937;
        color: #f3f4f6;
        box-shadow: 0 4px 8px rgba(0,0,0,0.5);
    }
    body.dark-mode table th {
        background: #374151;
        color: #f3f4f6;
        border-bottom-color: #4b5563;
    }
    body.dark-mode table td {
        border-bottom-color: #4b5563;
    }
</style>

<div class="container">

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Card thông tin chung trường / khoa / bộ môn --}}
    @php
        $uni  = $university ?? optional(auth()->user()->university);
        $dept = $department ?? optional(optional(auth()->user()->lecture)->department);
        $fac  = $faculty ?? optional($dept->faculty ?? null);
    @endphp

    <div class="uni-card" onclick="toggleUniDetails(this)">
        <div class="uni-title">
            <span>{{ $uni->university_name ?? 'Chưa thiết lập trường' }}</span>
            <span class="uni-subtitle">
                Khoa/Viện: {{ $fac->faculty_name ?? '---' }}  •  Bộ môn: {{ $dept->department_name ?? '---' }}
            </span>
            <span class="uni-subtitle">
                Năm học hiện tại:
                <strong>{{ optional($currentYear)->year_code ?? '---' }}</strong>
                &nbsp;–&nbsp; Học kỳ:
                <strong>{{ optional($currentSemester)->semester_name ?? '---' }}</strong>
            </span>
        </div>
        <div class="toggle-icon">
            ▶
        </div>
    </div>

    <div class="uni-details" id="uni-details">
        <div class="details-row">
            <div>
                <span class="details-label">Địa chỉ:</span>
                <span>{{ $uni->address ?? 'Chưa cập nhật' }}</span>
            </div>
            <div>
                <span class="details-label">Website:</span>
                <span>{{ $uni->website ?? '---' }}</span>
            </div>
            <div>
                <span class="details-label">Số điện thoại:</span>
                <span>{{ $uni->phone ?? '---' }}</span>
            </div>
            <div>
                <span class="details-label">Email:</span>
                <span>{{ $uni->email ?? '---' }}</span>
            </div>
        </div>

        {{-- Grid thống kê nhanh --}}
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    👩‍🏫
                </div>
                <div class="stat-info">
                    <span class="stat-label">Tổng giảng viên bộ môn</span>
                    <span class="stat-value">{{ $stats['total_lecturers'] ?? ($lecturers->count() ?? 0) }}</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    ✅
                </div>
                <div class="stat-info">
                    <span class="stat-label">Giảng viên đang làm việc</span>
                    <span class="stat-value">{{ $stats['active_lecturers'] ?? $lecturers->where('status_id',1)->count() }}</span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    ⏱
                </div>
                <div class="stat-info">
                    <span class="stat-label">Tổng giờ đã phân công (HK này)</span>
                    <span class="stat-value">
                        {{ number_format($stats['total_hours'] ?? $lecturers->sum('current_hours') ?? 0, 2) }}
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    📊
                </div>
                <div class="stat-info">
                    <span class="stat-label">Tiến độ trung bình</span>
                    <span class="stat-value">
                        {{ number_format($stats['average_progress'] ?? 0, 1) }}%
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Danh sách giảng viên trong bộ môn --}}
    <div class="section-card">
        <div class="section-header">
            <div>
                <div class="section-title">Danh sách giảng viên bộ môn</div>
                <div class="section-subtitle">
                    Thống kê định mức & khối lượng giảng dạy trong
                    {{ optional($currentYear)->year_code ?? 'năm học hiện tại' }},
                    học kỳ {{ optional($currentSemester)->semester_name ?? '---' }}.
                </div>
            </div>
            <div>
                <a href="{{ route('truongbomon.quanlygiangvien.dinhmucgiochuan') }}"
                   class="btn btn-sm btn-primary"
                   style="padding: 8px 14px; border-radius: 8px; background:#2563eb; color:#fff; text-decoration:none;">
                    ⚙️ Thiết lập định mức giờ chuẩn
                </a>
            </div>
        </div>

        <table>
            <thead>
            <tr>
                <th style="width:50px;">STT</th>
                <th>Họ tên giảng viên</th>
                <th style="width:170px;">Email</th>
                <th style="width:110px;">Điện thoại</th>
                <th style="width:90px;" class="text-center">Trạng thái</th>
                <th style="width:110px;" class="text-center">Định mức (tiết)</th>
                <th style="width:120px;" class="text-center">Đã phân công</th>
                <th style="width:120px;" class="text-center">Còn lại</th>
                <th style="width:90px;" class="text-center">Tiến độ</th>
            </tr>
            </thead>
            <tbody>
            @forelse($lecturers as $index => $gv)
                @php
                    $statusName = $gv->status_name
                        ?? optional($gv->status)->name
                        ?? 'Không rõ';
                    $badgeClass = match ($statusName) {
                        'active', 'Đang làm việc' => 'badge-success',
                        'inactive', 'Nghỉ việc'   => 'badge-danger',
                        default                   => 'badge-secondary',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $gv->full_name }}</td>
                    <td>{{ $gv->email ?? '---' }}</td>
                    <td class="text-center">{{ $gv->phone ?? '---' }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">
                            {{ $statusName }}
                        </span>
                    </td>
                    <td class="text-center">
                        {{ $gv->max_standard_hours ?? 600 }}
                    </td>
                    <td class="text-center">
                        {{ number_format($gv->current_hours ?? $gv->approved_hours ?? 0, 2) }}
                    </td>
                    <td class="text-center">
                        {{ number_format($gv->remaining_hours ?? 0, 2) }}
                    </td>
                    <td class="text-center">
                        {{ number_format($gv->progress_percentage ?? 0, 1) }}%
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">
                        Chưa có giảng viên nào trong bộ môn này.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleUniDetails(card) {
        const details = document.getElementById('uni-details');
        const isShown  = details.style.display === 'block';

        details.style.display = isShown ? 'none' : 'block';
        if (card) {
            card.classList.toggle('active', !isShown);
        }
    }
</script>
@endsection
