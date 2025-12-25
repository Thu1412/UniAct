@extends('layouts.appbomon')

@section('title', 'Đề xuất lịch thi - Trưởng Bộ môn')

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
        justify-content: flex-end;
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
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid var(--border);
        margin-bottom: 16px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: space-between;
        align-items: center;
    }

    .filter-box-left {
        font-size: 13px;
        color: var(--muted);
    }

    .filter-box-left strong {
        color: var(--text);
    }

    .filter-box-right {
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

    .badge-status.approved {
        background: #dcfce7;
        color: #166534;
        border-color: #22c55e;
    }

    .badge-status.rejected {
        background: #fee2e2;
        color: #991b1b;
        border-color: #f87171;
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

        .filter-box {
            flex-direction: column;
            align-items: flex-start;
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
    {{-- HEADER --}}
    <div class="schedule-header">
        <div>
            <h2 class="schedule-title">
                📅 Đề xuất lịch thi
            </h2>
            <p class="schedule-subtitle">
                Trưởng Bộ môn đề xuất, theo dõi và quản lý các kỳ thi theo học phần.
            </p>
        </div>

        @php
            $totalExams = $exams->count();
            $totalStudents = $exams->sum('expected_students');
        @endphp

        <div class="stats-pill-group">
            <div class="stats-pill">
                Kỳ thi đã đề xuất: <strong>{{ $totalExams }}</strong>
            </div>
            <div class="stats-pill">
                Tổng SV dự kiến: <strong>{{ $totalStudents }}</strong>
            </div>
        </div>
    </div>

    {{-- KHUNG THÔNG TIN NĂM HỌC + NÚT THÊM --}}
    <div class="filter-box">
        <div class="filter-box-left">
            <div>
                Năm học:
                <strong>{{ optional($currentYear)->year_code ?? 'Chưa thiết lập' }}</strong>
                &nbsp;•&nbsp;
                Học kỳ:
                <strong>{{ optional($currentSemester)->semester_name ?? 'Chưa thiết lập' }}</strong>
            </div>
            <div class="text-muted-small mt-1">
                Vui lòng đảm bảo đã cấu hình đúng năm học và học kỳ trước khi đề xuất lịch thi.
            </div>
        </div>

        <div class="filter-box-right">
            <button type="button"
                    class="btn btn-primary btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#addExamModal">
                <i class="fas fa-plus me-1"></i> Thêm kỳ thi
            </button>
        </div>
    </div>

    {{-- THÔNG BÁO --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Lỗi nhập liệu:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    {{-- BẢNG DANH SÁCH KỲ THI --}}
    <div class="schedule-table-wrap mt-3">
        <table class="schedule-table">
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Học phần</th>
                    <th>Tên kỳ thi</th>
                    <th>Loại thi</th>
                    <th>Hình thức</th>
                    <th>Thời gian</th>
                    <th>Phòng thi</th>
                    <th>Số SV</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>
                @forelse($exams as $index => $exam)
                    @php
                        $statusName = optional($exam->status)->name; // pending / approved / rejected
                    @endphp
                    <tr>
                        <td data-label="STT">
                            {{ $index + 1 }}
                        </td>

                        <td data-label="Học phần" style="text-align:left;">
                            <strong>{{ $exam->course->course_code ?? '---' }}</strong><br>
                            <span class="text-muted-small">
                                {{ $exam->course->course_name ?? 'Chưa có tên học phần' }}
                            </span>
                        </td>

                        <td data-label="Tên kỳ thi" style="text-align:left;">
                            {{ $exam->exam_name ?? '---' }}
                            @if($exam->exam_code)
                                <br>
                                <span class="text-muted-small">Mã: {{ $exam->exam_code }}</span>
                            @endif
                        </td>

                        <td data-label="Loại thi">
                            <span class="badge-soft">
                                {{ $exam->exam_type ?? '---' }}
                            </span>
                        </td>

                        <td data-label="Hình thức">
                            <span class="badge-soft">
                                {{ $exam->exam_form ?? '---' }}
                            </span>
                        </td>

                        <td data-label="Thời gian">
                            @if($exam->exam_start && $exam->exam_end)
                                <span class="badge-soft">
                                    {{ \Carbon\Carbon::parse($exam->exam_start)->format('d/m/Y H:i') }}
                                    &nbsp;-&nbsp;
                                    {{ \Carbon\Carbon::parse($exam->exam_end)->format('d/m/Y H:i') }}
                                </span>
                            @else
                                <span class="text-muted-small">Chưa thiết lập</span>
                            @endif
                        </td>

                        <td data-label="Phòng thi">
                            @if(optional($exam->room)->name)
                                <span class="badge-room">
                                    {{ $exam->room->name }}
                                </span>
                                @if($exam->room->capacity)
                                    <br>
                                    <span class="text-muted-small">
                                        {{ $exam->room->capacity }} chỗ
                                    </span>
                                @endif
                            @else
                                <span class="text-muted-small">Chưa phân</span>
                            @endif
                        </td>

                        <td data-label="Số SV">
                            {{ $exam->expected_students ?? 0 }}
                        </td>

                        <td data-label="Trạng thái">
                            @if($statusName === 'pending')
                                <span class="badge-status pending">
                                    <i class="fas fa-clock me-1"></i>Chờ duyệt
                                </span>
                            @elseif($statusName === 'approved')
                                <span class="badge-status approved">
                                    <i class="fas fa-check me-1"></i>Đã duyệt
                                </span>
                            @elseif($statusName === 'rejected')
                                <span class="badge-status rejected">
                                    <i class="fas fa-times me-1"></i>Từ chối
                                </span>
                            @else
                                <span class="badge-status">
                                    Không rõ
                                </span>
                            @endif
                        </td>

                        <td data-label="Thao tác">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button"
                                        class="btn btn-outline-primary"
                                        onclick="editExam({{ $exam->id }})"
                                        title="Sửa kỳ thi">
                                    <i class="fas fa-edit"></i>
                                </button>

                                @if($statusName !== 'approved')
                                    <button type="button"
                                            class="btn btn-outline-danger"
                                            onclick="deleteExam({{ $exam->id }})"
                                            title="Xóa kỳ thi">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            <i class="fas fa-info-circle me-1"></i>
                            Chưa có kỳ thi nào được đề xuất.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Nếu $exams là paginator thì anh có thể thêm phân trang ở đây --}}
    {{-- 
    <div class="pagination-wrapper">
        {{ $exams->links() }}
    </div>
    --}}
</div>

{{-- MODAL THÊM KỲ THI --}}
<div class="modal fade" id="addExamModal" tabindex="-1" aria-labelledby="addExamModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="addExamModalLabel">
                    <i class="fas fa-plus-square me-2"></i>
                    Thêm kỳ thi mới
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <form action="{{ route('truongbomon.dexuathi.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    {{-- Hàng 1: Học phần + Tên kỳ thi --}}
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Học phần <span class="text-danger">*</span></label>
                            <select name="course_id" class="form-select" required>
                                <option value="">-- Chọn học phần --</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">
                                        {{ $course->course_code }} - {{ $course->course_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tên kỳ thi <span class="text-danger">*</span></label>
                            <input type="text"
                                   name="exam_name"
                                   class="form-control"
                                   placeholder="VD: Thi giữa kỳ lần 1"
                                   required>
                        </div>
                    </div>

                    {{-- Hàng 2: Loại thi + Hình thức + Ca thi --}}
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Loại thi <span class="text-danger">*</span></label>
                            <select name="exam_type" class="form-select" required>
                                <option value="">-- Chọn loại thi --</option>
                                <option value="Giữa kỳ">Giữa kỳ</option>
                                <option value="Cuối kỳ">Cuối kỳ</option>
                                <option value="Thi lại">Thi lại</option>
                                <option value="Thi cải thiện">Thi cải thiện</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Hình thức thi <span class="text-danger">*</span></label>
                            <select name="exam_form" class="form-select" required>
                                <option value="">-- Chọn hình thức --</option>
                                <option value="Thi viết">Thi viết</option>
                                <option value="Thi vấn đáp">Thi vấn đáp</option>
                                <option value="Thi thực hành">Thi thực hành</option>
                                <option value="Thi trực tuyến">Thi trực tuyến</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Ca thi</label>
                            <input type="text"
                                   name="exam_batch"
                                   class="form-control"
                                   placeholder="VD: Ca 1, Ca 2">
                        </div>
                    </div>

                    {{-- Hàng 3: Thời gian --}}
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Thời gian bắt đầu <span class="text-danger">*</span></label>
                            <input type="datetime-local"
                                   name="exam_start"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Thời gian kết thúc <span class="text-danger">*</span></label>
                            <input type="datetime-local"
                                   name="exam_end"
                                   class="form-control"
                                   required>
                        </div>
                    </div>

                    {{-- Hàng 4: Phòng thi + Số SV --}}
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phòng thi</label>
                            <select name="room_id" class="form-select">
                                <option value="">-- Chọn phòng thi --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}">
                                        {{ $room->name }}
                                        @if($room->capacity)
                                            ({{ $room->capacity }} chỗ)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số sinh viên dự kiến <span class="text-danger">*</span></label>
                            <input type="number"
                                   name="expected_students"
                                   class="form-control"
                                   min="1"
                                   required>
                        </div>
                    </div>

                    {{-- Ghi chú --}}
                    <div class="mb-3">
                        <label class="form-label">Ghi chú</label>
                        <textarea name="notes"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Ghi chú thêm (nếu có)..."></textarea>
                    </div>

                    {{-- Hidden: năm học + học kỳ --}}
                    <input type="hidden" name="academic_year_id" value="{{ optional($currentYear)->id }}">
                    <input type="hidden" name="semester_id" value="{{ optional($currentSemester)->id }}">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">
                        Hủy
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Lưu đề xuất
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- JS HÀNH ĐỘNG --}}
<script>
// Sửa kỳ thi – placeholder
function editExam(id) {
    alert('Chức năng chỉnh sửa kỳ thi đang được phát triển.');
}

// Xóa kỳ thi
function deleteExam(id) {
    if (!confirm('Bạn có chắc chắn muốn xóa kỳ thi này?')) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/truongbomon/dexuathi/${id}`;

    const methodInput = document.createElement('input');
    methodInput.type = 'hidden';
    methodInput.name = '_method';
    methodInput.value = 'DELETE';

    const tokenInput = document.createElement('input');
    tokenInput.type = 'hidden';
    tokenInput.name = '_token';
    tokenInput.value = '{{ csrf_token() }}';

    form.appendChild(methodInput);
    form.appendChild(tokenInput);
    document.body.appendChild(form);
    form.submit();
}
</script>
@endsection
