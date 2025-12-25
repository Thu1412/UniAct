@extends('layouts.appbomon')

@section('title', 'Biên bản họp chuyên môn - Trưởng Bộ môn')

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

    .page-wrapper {
        max-width: 1200px;
        margin: 24px auto;
        padding: 0 10px 24px;
    }

    .page-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 16px;
    }

    .page-title {
        font-weight: 650;
        font-size: 20px;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .page-subtitle {
        font-size: 13px;
        color: var(--muted);
    }

    .badge-role {
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: var(--soft);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        color: var(--muted);
    }

    .badge-role strong {
        color: var(--text);
    }

    /* Card danh sách cuộc họp */
    .card-meeting {
        background: var(--card);
        border-radius: 14px;
        border: 1px solid var(--border);
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }

    .card-meeting-header {
        padding: 14px 18px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
    }

    .card-meeting-title {
        font-size: 15px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .card-meeting-sub {
        font-size: 12px;
        color: var(--muted);
    }

    .card-meeting-body {
        padding: 10px 18px 14px;
    }

    /* Item cuộc họp */
    .meeting-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 14px;
        padding: 10px 0;
        border-bottom: 1px solid var(--border);
    }

    .meeting-item:last-child {
        border-bottom: none;
    }

    .meeting-title {
        font-size: 15px;
        font-weight: 600;
        margin-bottom: 3px;
    }

    .meeting-meta {
        font-size: 13px;
        color: var(--muted);
    }

    .meeting-meta + .meeting-meta {
        margin-top: 2px;
    }

    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        border-radius: 999px;
        padding: 4px 10px;
        font-weight: 500;
        border: 1px solid transparent;
    }
    .status-pending {
        background: #fef9c3;
        color: #92400e;
        border-color: #fde68a;
    }
    .status-approved {
        background: #dcfce7;
        color: #166534;
        border-color: #bbf7d0;
    }
    .status-other {
        background: #e5e7eb;
        color: #374151;
        border-color: #d1d5db;
    }

    .meeting-actions {
        text-align: right;
        min-width: 180px;
    }

    .meeting-actions .btn {
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 999px;
    }

    .empty-state {
        border-radius: 12px;
        border: 1px dashed var(--border);
        padding: 18px;
        text-align: center;
        color: var(--muted);
        background: var(--soft);
        margin-top: 4px;
        font-size: 14px;
    }

    /* Dark mode tweaks */
    body.dark-mode .card-meeting {
        background: #111827;
        border-color: #1f2937;
        box-shadow: 0 10px 26px rgba(0,0,0,0.7);
    }
    body.dark-mode .card-meeting-header {
        border-color: #1f2937;
    }
    body.dark-mode .meeting-item {
        border-color: #1f2937;
    }
    body.dark-mode .badge-role {
        background: #020617;
        border-color: #374151;
        color: #e5e7eb;
    }
</style>

<div class="page-wrapper">
    {{-- HEADER --}}
    <div class="page-header">
        <div>
            <h4 class="page-title">
                <i class="fas fa-handshake text-primary"></i>
                Biên bản họp chuyên môn bộ môn
            </h4>
            <div class="page-subtitle">
                Năm học:
                <strong>{{ optional($currentYear)->year_code ?? 'Chưa thiết lập' }}</strong>
                &nbsp;•&nbsp;
                Học kỳ:
                <strong>{{ optional($currentSemester)->semester_name ?? 'Chưa thiết lập' }}</strong>
            </div>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="badge-role">
                <i class="fas fa-user-tie"></i>
                Vai trò: <strong>Trưởng bộ môn</strong>
            </span>
        </div>
    </div>

    {{-- FLASH MESSAGE --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    {{-- CARD DANH SÁCH CUỘC HỌP --}}
    <div class="card-meeting">
        <div class="card-meeting-header">
            <div>
                <div class="card-meeting-title">
                    <i class="fas fa-list text-primary"></i>
                    Danh sách cuộc họp chuyên môn
                </div>
                <div class="card-meeting-sub">
                    Theo bộ môn và học kỳ / năm học hiện tại
                </div>
            </div>
            <div class="card-meeting-sub">
                Tổng số cuộc họp:
                <strong>{{ $meetings->count() }}</strong>
            </div>
        </div>

        <div class="card-meeting-body">
            @if($meetings->isEmpty())
                <div class="empty-state">
                    <i class="fas fa-info-circle mb-2 d-block" style="font-size: 18px;"></i>
                    Chưa có biên bản họp chuyên môn nào được ghi nhận cho học kỳ / năm học hiện tại.
                </div>
            @else
                @foreach($meetings as $meeting)
                    @php
                        $statusName = optional($meeting->status)->name;
                        $statusClass = 'status-other';
                        if ($statusName === 'pending')  $statusClass = 'status-pending';
                        if ($statusName === 'approved') $statusClass = 'status-approved';
                    @endphp

                    <div class="meeting-item">
                        <div>
                            <div class="meeting-title">
                                {{ $meeting->title ?? 'Không có tiêu đề' }}
                            </div>
                            <div class="meeting-meta">
                                <i class="far fa-calendar-alt mr-1"></i>
                                {{ optional($meeting->meeting_date)->format('d/m/Y H:i') ?? 'Chưa xác định' }}

                                @if($meeting->department)
                                    &nbsp;•&nbsp;
                                    <i class="fas fa-sitemap mr-1"></i>
                                    {{ $meeting->department->department_name }}
                                @endif
                            </div>
                            <div class="meeting-meta">
                                <i class="fas fa-user-friends mr-1"></i>
                                Thành phần tham dự:
                                @if($meeting->participants)
                                    {{ \Illuminate\Support\Str::limit($meeting->participants, 90) }}
                                @else
                                    <span class="text-muted">Chưa cập nhật</span>
                                @endif
                            </div>
                        </div>

                        <div class="meeting-actions">
                            <div class="mb-2">
                                <span class="status-pill {{ $statusClass }}">
                                    <i class="fas fa-circle" style="font-size: 7px;"></i>
                                    {{ $statusName ? strtoupper($statusName) : 'KHÔNG RÕ' }}
                                </span>
                            </div>

                            @if($meeting->minutes_file)
                                <a href="{{ asset($meeting->minutes_file) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   target="_blank">
                                    <i class="fas fa-file-download mr-1"></i>
                                    Xem biên bản
                                </a>
                            @else
                                <button class="btn btn-sm btn-outline-secondary" disabled>
                                    <i class="fas fa-file mr-1"></i>
                                    Chưa đính kèm biên bản
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection
