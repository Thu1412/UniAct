@extends('layouts.app')

@section('title', 'Danh sách lịch gác thi')

@section('content')
<style>
body.modal-open {
    overflow: hidden;
}
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f9fafb;
    margin: 0;
}
#detailModal {
    z-index: 2000;
    backdrop-filter: blur(2px);
}

#detailModal .modal-content {
    max-width: 1100px;
    width: 95%;
    padding: 20px 24px;
    border-radius: 14px;
    border: 1px solid #e5e7eb;
}

.dark-mode #detailModal .modal-content {
    border-color: #4b5563;
}

.detail-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}

.detail-title-group h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
}

.detail-title-group p {
    margin: 4px 0 0;
    font-size: 13px;
    color: #6b7280;
}

.dark-mode .detail-title-group p {
    color: #9ca3af;
}

.detail-meta-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: flex-end;
}

.detail-meta-chips .pill {
    font-size: 11px;
    padding: 4px 10px;
}

.detail-close-btn {
    border: none;
    background: transparent;
    width: 32px;
    height: 32px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 1px solid #e5e7eb;
}

.detail-close-btn:hover {
    background: #f3f4f6;
}

.dark-mode .detail-close-btn {
    border-color: #4b5563;
}

.detail-tabs {
    display: inline-flex;
    gap: 6px;
    margin-bottom: 12px;
    padding: 4px;
    border-radius: 999px;
    background: #f3f4f6;
}

.dark-mode .detail-tabs {
    background: #111827;
}

.detail-tabs .btn {
    border-radius: 999px;
    padding: 4px 14px;
    font-size: 13px;
}

/* Bảng chi tiết gọn hơn */
.detail-table-wrap table th,
.detail-table-wrap table td {
    font-size: 13px;
    padding: 8px 8px;
}

.detail-table-wrap table tbody tr:hover {
    background: #f9fafb;
}

.dark-mode .detail-table-wrap table tbody tr:hover {
    background: #111827;
}

.badge-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 500;
}

.badge-status.default {
    background: #e5e7eb;
    color: #374151;
}
.badge-status.done {
    background: #dcfce7;
    color: #166534;
}
.badge-status.in-progress {
    background: #fef3c7;
    color: #92400e;
}
.badge-status.absent {
    background: #fee2e2;
    color: #b91c1c;
}

.dark-mode { background: #1f2937; color: #f3f4f6; }
.container { max-width: 1200px; margin: 20px auto; background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
h1, h4 { font-weight: 600; color: #333; }
.dark-mode h1, .dark-mode h4 { color: #f3f4f6; }

.btn { padding: 6px 14px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; transition: 0.2s; }
.btn-primary { background: #2563eb; color: #fff; }
.btn-primary:hover { background: #1d4ed8; }
.btn-secondary { background: #e5e7eb; color: #111827; margin-right:6px; }
.btn-secondary:hover { background: #d1d5db; }
.btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }
.btn-danger { background: #ef4444; color: #fff; }
.btn-danger:hover { background: #dc2626; }
.btn-success { background: #22c55e; color: #fff; }
.btn-success:hover { background: #16a34a; }
.btn-warning { background: #f59e0b; color: #fff; }
.btn-warning:hover { background: #d97706; }

.btn-icon {
    padding: 6px;
    width: 34px;
    height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    background: #fff;
    color: #111827;
    cursor: pointer;
}
.btn-icon:hover { background:#f9fafb; }

.btn-group-compact { display: inline-flex; gap: 8px; align-items: center; }

.pill { display:inline-flex; align-items:center; gap:6px; padding: 6px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
.pill-gray { background:#f3f4f6; color:#374151; }
.pill-green { background:#dcfce7; color:#166534; }
.pill-amber { background:#fef3c7; color:#92400e; }
.pill-blue { background:#dbeafe; color:#1e40af; }
.pill-outline { border:1px solid #e5e7eb; background:#fff; color:#111827; }

.subtle { color:#6b7280; font-size:12px; }

.tag-primary { background-color: #2563eb; }
.tag-green { background-color: #22c55e; }
.tag-blue { background-color: #3b82f6; }
.tag-gray { background-color: #6b7280; }

table { width: 100%; border-collapse: collapse; margin-top: 16px; }
table th, table td {
    padding: 12px 10px;
    border-bottom: 1px solid #e5e7eb;
    text-align: center;
    font-size: 14px;
    vertical-align: middle;
}
table th { background: #f1f5f9; font-weight: 600; }
.dark-mode table th { background: #374151; color: #f3f4f6; }
.dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }

.action-icon { background: none; border: none; font-size: 18px; cursor: pointer; }

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.7);
    justify-content: center;
    align-items: center;
    z-index: 5000;
    overflow-y: auto;
    padding: 20px;
}

/* Modal form Thêm/Sửa đè lên toàn view */
#examModal {
    z-index: 6000;
}

/* Khi có modal mở thì khóa scroll body */
body.modal-open {
    overflow: hidden;
}

.modal-content {
    background: #fff;
    border-radius: 12px;
    padding: 25px;
    width: 800px;
    max-width: 95%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    animation: fadeIn 0.3s ease;
}
.dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }

@keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

.modal-content h2 { margin-bottom: 16px; font-size: 20px; }

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px 30px;
    margin-bottom: 16px;
}
@media (max-width: 1200px) { .form-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }

.form-group { display: flex; flex-direction: column; margin-bottom: 12px; }
.form-group label { font-size: 14px; font-weight: 500; margin-bottom: 6px; }
.form-group label .required { color: red; margin-left: 2px; }

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    font-size: 14px;
    box-sizing: border-box;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 2px rgba(37,99,235,0.2);
    outline: none;
}

textarea { resize: vertical; }

.dark-mode .form-group input,
.dark-mode .form-group select,
.dark-mode .form-group textarea {
    background: #374151;
    color: #f3f4f6;
    border: 1px solid #6b7280;
}

.form-actions { text-align: right; margin-top: 12px; }
.modal-actions { margin-top: 16px; display: flex; justify-content: flex-end; gap: 12px; }

.row-full { grid-column: 1 / -1; }

.switch-group { display: flex; align-items: center; gap: 10px; }

body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }

.btn-cancel {
    background: #e53e3e;
    color: #fff;
    border-radius: 6px;
    padding: 6px 14px;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}
.btn-cancel:hover { background: #c53030; }

.custom-btn { background-color: #d4f5d4 !important; color: #000; border: 1px solid #a8e6a8; cursor: not-allowed; }

body.dark-mode table tbody tr:hover { background: #2b3443; }
</style>

<!-- Flash Message -->
<div id="flashMessage" style="position: fixed; top: 20px; left:50%; transform: translateX(-50%); z-index:9999; min-width: 300px;">
    @if(session('success'))
        <div class="alert alert-success" style="background:#22c55e; color:#fff; padding:12px 20px; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.2);">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning" style="background:#facc15; color:#000; padding:12px 20px; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.2);">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger" style="background:#ef4444; color:#fff; padding:12px 20px; border-radius:8px; box-shadow:0 4px 8px rgba(0,0,0,0.2);">{{ session('error') }}</div>
    @endif
</div>
<script>
setTimeout(()=> { document.getElementById('flashMessage')?.remove(); }, 5000);
</script>

<div class="container mt-4">
    <h4 class="mb-3">Danh sách lịch gác thi</h4>

    <div style="display:flex; gap:10px; margin-bottom:10px;">
        <button class="btn btn-primary" onclick="openExamModal('add')">+ Thêm mới</button>
        <button id="deleteExamBtn" class="btn btn-danger" disabled>Xóa 0 mục</button>
        <button id="sendEmailBtn" class="btn btn-success" disabled>Gửi email cho 0 ca thi</button>

        <button type="button" id="openAutoAssign" class="btn btn-warning">Tự động xếp lịch gác thi</button>
        
    </div>

    <input type="text" id="searchExam" placeholder="Tìm kiếm..." style="padding:8px 12px; border-radius:8px; border:1px solid #d1d5db; margin-bottom:10px; width:250px;">

    <div class="table-responsive">
        <table>
            <thead class="table-light">
                <tr>
                    <th><input type="checkbox" id="checkAllExam"></th>
                    <th>Môn thi</th>
                    <th>Phòng thi</th>
                    <th>Kỳ thi</th>
                    <th>Loại kỳ thi</th>
                    <th>Hình thức thi</th>
                    <th>Thời gian từ</th>
                    <th>Thời gian đến</th>
                    <th>Thời lượng (phút)</th>
                    <th>SLSV tham gia</th>
                    <th>SLGV cần</th>
                    <th>SLTT cần</th>
                    <th>SLGV đã có</th>
                    <th>SLTT đã có</th>
                    <th>Phân công</th>
                    
                    <th>Hiệu chỉnh</th>
                </tr>
            </thead>
            <tbody id="examTable">
                @forelse($examProctorings as $ep)
                <tr>
                    <td><input type="checkbox" class="row-check-exam" data-id="{{ $ep->id }}"></td>
                    <td>{{ $ep->exam->course->course_name ?? ($ep->exam->exam_name ?? '-') }}</td>
                    <td>{{ $ep->exam->room->name ?? '-' }}</td>
                    <td>{{ $ep->exam_name ?? '-' }}</td>
                    <td>{{ $ep->exam->exam_type_name ?? $ep->exam->exam_type ?? '-' }}</td>
                    <td>{{ $ep->exam->exam_form_name ?? $ep->exam->exam_form ?? '-' }}</td>
                    <td>{{ $ep->exam_start ? \Carbon\Carbon::parse($ep->exam_start)->format('d-m-Y H:i') : ($ep->exam->getOriginal('exam_start') ? \Carbon\Carbon::parse($ep->exam->getOriginal('exam_start'))->format('d-m-Y H:i') : '-') }}</td>
                    <td>{{ $ep->exam_end ? \Carbon\Carbon::parse($ep->exam_end)->format('d-m-Y H:i') : ($ep->exam->getOriginal('exam_end') ? \Carbon\Carbon::parse($ep->exam->getOriginal('exam_end'))->format('d-m-Y H:i') : '-') }}</td>
                    <td>
                        @php
                            $startRaw = $ep->getOriginal('exam_start') ?? $ep->exam->getOriginal('exam_start') ?? null;
                            $endRaw   = $ep->getOriginal('exam_end')   ?? $ep->exam->getOriginal('exam_end')   ?? null;
                            if ($startRaw && $endRaw) {
                                try {
                                    $start = \Carbon\Carbon::parse($startRaw);
                                    $end   = \Carbon\Carbon::parse($endRaw);
                                    $minTime = $start->lt($end) ? $start : $end;
                                    $maxTime = $start->gt($end) ? $start : $end;
                                    $duration = abs($maxTime->diffInMinutes($minTime));
                                } catch (\Exception $e) {
                                    $duration = '-';
                                }
                            } else {
                                $duration = '-';
                            }
                        @endphp
                        {{ $duration !== '-' ? $duration : '-' }}
                    </td>
                    <td>{{ $ep->expected_students ?? $ep->exam->expected_students ?? 0 }}</td>
                    <td>{{ $ep->required_proctors ?? 1 }}</td>
                    <td>{{ $ep->required_assistants ?? 0 }}</td>
                    <td>{{ $ep->assigned_proctors ?? $ep->lectures->count() }}</td>
                    <td>{{ $ep->assigned_assistants ?? 0 }}</td>
                    <td>
                        @php
                            $reqP = $ep->required_proctors ?? 1;
                            $reqA = $ep->required_assistants ?? 0;
                            $asP  = $ep->assigned_proctors ?? ($ep->lectures?->where('pivot.assignment_type','giangvien')->count() ?? 0);
                            $asA  = $ep->assigned_assistants ?? ($ep->lectures?->where('pivot.assignment_type','trothong')->count() ?? 0);
                            $pillClassP = ($asP >= $reqP) ? 'pill-green' : 'pill-amber';
                            $pillClassA = ($reqA === 0) ? 'pill-gray' : (($asA >= $reqA) ? 'pill-green' : 'pill-amber');
                        @endphp
                        <div class="btn-group-compact">
                            <span class="pill {{ $pillClassP }}"
                                  title="Giảng viên coi thi (đã/ cần)"
                                  onclick="openAssignModal({{ $ep->id }}, 'proctor', {{ $reqP }})"
                                  style="cursor:pointer;">
                                GV {{ $asP }}/{{ $reqP }}
                            </span>
                            <span class="pill {{ $pillClassA }}"
                                  title="Thanh tra (đã/ cần)"
                                  onclick="openAssignModal({{ $ep->id }}, 'assistant', {{ $reqA }})"
                                  style="cursor:pointer;">
                                TT {{ $asA }}/{{ $reqA }}
                            </span>

                            {{-- Nút xem chi tiết GV / TT --}}
                            <button type="button"
                                    class="btn-icon"
                                    title="Xem chi tiết GV / TT"
                                    onclick="openDetailModal({{ $ep->id }})">
                                👁
                            </button>
                        </div>
                    </td>
                   
                    <td>
                        <button class="action-icon" onclick="openExamModal('edit',{{ $ep->id }})">⚙️</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="16" style="text-align: center; padding: 20px;">
                        <p>Chưa có lịch gác thi nào. Hãy tạo mới bằng cách nhấn nút "+ Thêm mới" ở trên.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        {{ $examProctorings->links() }}
    </div>
</div>

<!-- Modal Thêm/Sửa -->
<div id="examModal" class="modal">
    <div class="modal-content" style="max-width:900px;">
        <h2 id="examModalTitle">Thêm mới lịch gác thi</h2>
        <form id="examForm" onsubmit="event.preventDefault(); saveExam();" class="p-3 bg-light rounded shadow-sm">
            <input type="hidden" id="examId">
            @csrf

            <!-- Kỳ thi -->
            <div class="form-group">
                <label for="examIdSelect">* Kỳ thi</label>
                <select id="examIdSelect">
                    <option value="">-- Chọn kỳ thi --</option>
                    @foreach($examsForDropdown ?? $exams as $exam)
                        @php $examStartRaw = $exam->getOriginal('exam_start'); @endphp
                        <option value="{{ $exam->id }}">
                            {{ $exam->exam_name ?? ($exam->course->course_name ?? '') }}
                            @if($examStartRaw)
                                ({{ \Carbon\Carbon::parse($examStartRaw)->format('d/m/Y H:i') }})
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="course">* Môn học</label>
                    <input type="text" id="course" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="courseGroup">* Nhóm học phần</label>
                    <input type="text" id="courseGroup" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="studentCount">* SL sinh viên tham gia</label>
                    <input type="number" id="studentCount" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="examType">* Loại kỳ thi</label>
                    <input type="text" id="examType" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="examMethod">* Hình thức thi</label>
                    <input type="text" id="examMethod" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="examRoom">* Phòng thi</label>
                    <input type="text" id="examRoom" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="startTime">* Thời gian từ</label>
                    <input type="datetime-local" id="startTime" class="form-control" disabled>
                </div>
                <div class="form-group">
                    <label for="endTime">* Thời gian đến</label>
                    <input type="datetime-local" id="endTime" class="form-control" disabled>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="teacherCount">* SL giảng viên cần <span class="required">*</span></label>
                    <select id="teacherCount" class="form-select" required>
                        <option value="">-- Chọn số lượng --</option>
                        @for ($i = 1; $i <= 10; $i++)
                            <option value="{{ $i }}">{{ $i }} giảng viên</option>
                        @endfor
                    </select>
                </div>
                <div class="form-group">
                    <label for="inspectorCount">* SL thanh tra cần <span class="required">*</span></label>
                    <select id="inspectorCount" class="form-select" required>
                        <option value="">-- Chọn số lượng --</option>
                        @for ($i = 0; $i <= 10; $i++)
                            <option value="{{ $i }}">{{ $i }} thanh tra</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group row-full">
                    <label for="specialRequirements">Các yêu cầu riêng biệt</label>
                    <textarea id="specialRequirements" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-group row-full">
                    <label for="note">Ghi chú</label>
                    <textarea id="note" rows="2" class="form-control"></textarea>
                </div>
                <div class="form-group row-full">
                    <label for="teamLink">TeamCode/Link (thi trực tuyến)</label>
                    <textarea id="teamLink" rows="2" class="form-control"></textarea>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="mainTeacher">Giảng viên chủ nhiệm <span class="required">*</span></label>
                    <select id="mainTeacher" class="form-select" required>
                        <option value="">-- Chọn giảng viên --</option>
                        @foreach ($lectures as $lecture)
                            <option value="{{ $lecture->id }}">{{ $lecture->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:5px;">
                    <input type="checkbox" id="hasFinalExam">
                    <label for="hasFinalExam">Có kiểm tra cuối học phần</label>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:5px;">
                    <input type="checkbox" id="useLab">
                    <label for="useLab">Có sử dụng phòng máy</label>
                </div>
            </div>

            <div class="form-actions" style="text-align:right; margin-top:12px;">
                <button type="reset" class="btn btn-secondary">Xóa</button>
                <button type="button" class="btn btn-cancel" onclick="closeExamModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Quản lý phân công -->
<div id="assignModal" class="modal">
    <div class="modal-content" style="max-width:800px;">
        <h2 id="assignModalTitle">Danh sách</h2>
        <div class="form-group">
            <label>Đang phân công:</label>
            <ul id="assignedList"></ul>
        </div>
        <div class="form-group">
            <label>Thêm giảng viên</label>
            <div style="display:flex; gap:8px; align-items:center;">
                <select id="availableLecturesSelect" class="form-select"></select>
                <button class="btn btn-primary" id="btnAddLecture">Thêm</button>
            </div>
            <small id="assignHint" style="color:#6b7280;"></small>
        </div>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeAssignModal()">Đóng</button>
        </div>
    </div>
</div>

<!-- Modal cấu hình tự động xếp -->
<div id="autoAssignModal" class="modal">
    <div class="modal-content" style="max-width:520px;">
        <h2 style="margin-bottom:12px;">Tự động xếp lịch gác thi</h2>
        <div class="form-group">
            <label>Số lượng tạo mới (cho kỳ thi chưa có lịch)</label>
            <input type="number" id="autoCount" min="0" value="0" class="form-control" />
        </div>
        <div class="form-group">
            <label>Áp dụng cho</label>
            <div class="switch-group">
                <input type="radio" name="autoScope" id="scopeSelected" value="selected" checked />
                <label for="scopeSelected">Các dòng đã chọn trong bảng</label>
            </div>
            <div class="switch-group">
                <input type="radio" name="autoScope" id="scopeAll" value="all" />
                <label for="scopeAll">Tất cả dòng chưa đủ phân công</label>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn btn-cancel" onclick="closeAutoAssignModal()">Hủy</button>
            <button class="btn btn-primary" id="confirmAutoAssign">Tạo / Phân công</button>
        </div>
    </div>
</div>

<!-- Modal XEM CHI TIẾT GV / TT -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <div class="detail-header">
            <div class="detail-title-group">
                <h2 id="detailModalTitle">Chi tiết ca thi</h2>
                <p id="detailModalSub"></p>
            </div>

            <div class="detail-meta-chips">
                <span id="chipGVCount" class="pill pill-blue">GV: 0</span>
                <span id="chipTTCount" class="pill pill-amber">TT: 0</span>
            </div>

            <button type="button"
                    class="detail-close-btn"
                    onclick="closeDetailModal()">
                ✕
            </button>
        </div>

        <!-- Tabs -->
        <div class="detail-tabs">
            <button type="button"
                    id="tabGV"
                    class="btn btn-primary"
                    onclick="switchDetailTab('gv')">
                Giảng viên coi thi
            </button>
            <button type="button"
                    id="tabTT"
                    class="btn btn-secondary"
                    onclick="switchDetailTab('tt')">
                Thanh tra
            </button>
        </div>

        <!-- Bảng GV -->
        <div id="detailGVWrapper">
            <h4 style="margin-bottom:8px;">Danh sách giảng viên coi thi</h4>
            <div class="table-responsive detail-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Họ và tên</th>
                            <th>Mã tài khoản</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Trạng thái điểm danh</th>
                            <th>Ghi chú</th>
                            <th>Thời gian điểm danh</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody id="detailGVBody"></tbody>
                </table>
            </div>
        </div>

        <!-- Bảng TT -->
        <div id="detailTTWrapper" style="display:none;">
            <h4 style="margin-bottom:8px;">Danh sách thanh tra</h4>
            <div class="table-responsive detail-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Họ và tên</th>
                            <th>Mã tài khoản</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Trạng thái điểm danh</th>
                            <th>Ghi chú</th>
                            <th>Thời gian điểm danh</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody id="detailTTBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const CURRENT_ROLE = @json(auth()->user()->user_type ?? auth()->user()->role);
    const CAN_TAKE_ATTENDANCE = ['giangvien', 'truongbomon', 'truongkhoa'].includes(CURRENT_ROLE);

    /* ========= Modal chi tiết GV / TT ========= */
    function switchDetailTab(type) {
        const gvWrap = document.getElementById('detailGVWrapper');
        const ttWrap = document.getElementById('detailTTWrapper');
        const tabGV  = document.getElementById('tabGV');
        const tabTT  = document.getElementById('tabTT');

        if (type === 'gv') {
            gvWrap.style.display = 'block';
            ttWrap.style.display = 'none';
            tabGV.classList.remove('btn-secondary');
            tabGV.classList.add('btn-primary');
            tabTT.classList.remove('btn-primary');
            tabTT.classList.add('btn-secondary');
        } else {
            gvWrap.style.display = 'none';
            ttWrap.style.display = 'block';
            tabTT.classList.remove('btn-secondary');
            tabTT.classList.add('btn-primary');
            tabGV.classList.remove('btn-primary');
            tabGV.classList.add('btn-secondary');
        }
    }

    // Format khoảng thời gian đẹp lại: 16/11/2025 • 15:05 - 17:05
    function formatDateTimeRange(startIso, endIso) {
        if (!startIso && !endIso) return '';

        const optsDate = { day: '2-digit', month: '2-digit', year: 'numeric' };
        const optsTime = { hour: '2-digit', minute: '2-digit', hour12: false };

        let start = startIso ? new Date(startIso) : null;
        let end   = endIso   ? new Date(endIso)   : null;

        // Chỉ có 1 đầu
        if (start && !end) {
            const datePart = start.toLocaleDateString('vi-VN', optsDate);
            const timePart = start.toLocaleTimeString('vi-VN', optsTime);
            return `${datePart} • ${timePart}`;
        }

        if (!start && end) {
            const datePart = end.toLocaleDateString('vi-VN', optsDate);
            const timePart = end.toLocaleTimeString('vi-VN', optsTime);
            return `${datePart} • ${timePart}`;
        }

        // Có cả 2
        const sameDay = start.toDateString() === end.toDateString();

        const datePart = start.toLocaleDateString('vi-VN', optsDate);
        const startTime = start.toLocaleTimeString('vi-VN', optsTime);
        const endTime   = end.toLocaleTimeString('vi-VN', optsTime);

        if (sameDay) {
            // 16/11/2025 • 15:05 - 17:05
            return `${datePart} • ${startTime} - ${endTime}`;
        } else {
            // 16/11/2025 15:05 - 17/11/2025 17:05
            return `${startTime} ${datePart} - ${endTime} ${end.toLocaleDateString('vi-VN', optsDate)}`;
        }
    }

    function openDetailModal(epId) {
        const modal   = document.getElementById('detailModal');
        const tbodyGV = document.getElementById('detailGVBody');
        const tbodyTT = document.getElementById('detailTTBody');

        tbodyGV.innerHTML = '';
        tbodyTT.innerHTML = '';
        modal.style.display = 'flex';
        switchDetailTab('gv');

        fetch(`/admin/thongtindotthi/lichgacthi/get/${epId}`)
            .then(r => r.json())
            .then(d => {
                if (!d.success) {
                    showFlash(d.message || 'Không tải được dữ liệu chi tiết', 'error');
                    return;
                }
                const data       = d.data || {};
                const proctors   = data.proctors   || [];
                const assistants = data.assistants || [];

                // --- Header info ---
                const examName  = data.exam_name
                                || data.exam?.exam_name
                                || data.exam?.course?.course_name
                                || 'Ca thi';

                const roomName  = data.room_name              // ở root
                                || data.exam_room             // tên khác
                                || data.exam?.room_name
                                || data.exam?.room?.name
                                || '-';

                const startTime = data.exam_start
                                || data.start_time
                                || data.exam?.exam_start
                                || '';

                const endTime   = data.exam_end
                                || data.end_time
                                || data.exam?.exam_end
                                || '';

                document.getElementById('detailModalTitle').textContent = examName;

                const rangeText = formatDateTimeRange(startTime, endTime);
                let subText = roomName;
                if (rangeText) {
                    subText += ' • ' + rangeText;
                }
                document.getElementById('detailModalSub').textContent = subText;

                // chips số lượng
                document.getElementById('chipGVCount').textContent = `GV: ${proctors.length}`;
                document.getElementById('chipTTCount').textContent = `TT: ${assistants.length}`;

                // Helper chuyển trạng thái -> badge
                const mapStatusClass = (status) => {
                    if (!status) return 'default';
                    const s = status.toString().toLowerCase();
                    if (s === 'completed' || s === 'done') return 'done';
                    if (s === 'in_progress' || s === 'in-progress') return 'in-progress';
                    if (s === 'absent' || s === 'vắng') return 'absent';
                    return 'default';
                };

                const mapStatusLabel = (status, fallback) => {
                    if (!status) return fallback;
                    const s = status.toString().toLowerCase();
                    if (s === 'completed' || s === 'done') return 'Đã điểm danh';
                    if (s === 'in_progress' || s === 'in-progress') return 'Đang điểm danh';
                    if (s === 'absent') return 'Vắng';
                    return fallback;
                };

                // --- Render GV ---
                proctors.forEach((p, idx) => {
                    const statusLabel = mapStatusLabel(p.attendance_status, p.attendance_status_label || 'Chưa điểm danh');
                    const statusClass = mapStatusClass(p.attendance_status);

                    const actionBtnGV = CAN_TAKE_ATTENDANCE ? `
                        <button class="btn btn-primary btn-sm"
                                onclick="doAttendance(${epId}, ${p.id}, 'proctor')">
                            Thực hiện điểm danh
                        </button>
                    ` : '';

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${idx + 1}</td>
                        <td>${p.full_name || ''}</td>
                        <td>${p.account_code || p.user_code || p.lecturer_code || '-'}</td>
                        <td>${p.email || '-'}</td>
                        <td>${p.phone || '-'}</td>
                        <td><span class="badge-status ${statusClass}">${statusLabel}</span></td>
                        <td>${p.attendance_note || 'Chưa có ghi chú'}</td>
                        <td>${p.attendance_time || '-'}</td>
                        <td style="white-space:nowrap;">${actionBtnGV}</td>
                    `;
                    tbodyGV.appendChild(tr);
                });

                // --- Render TT ---
                assistants.forEach((p, idx) => {
                    const statusLabel = mapStatusLabel(p.attendance_status, p.attendance_status_label || 'Chưa điểm danh');
                    const statusClass = mapStatusClass(p.attendance_status);

                    const actionBtnTT = CAN_TAKE_ATTENDANCE ? `
                        <button class="btn btn-primary btn-sm"
                                onclick="doAttendance(${epId}, ${p.id}, 'assistant')">
                            Thực hiện điểm danh
                        </button>
                    ` : '';

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${idx + 1}</td>
                        <td>${p.full_name || ''}</td>
                        <td>${p.account_code || p.user_code || p.lecturer_code || '-'}</td>
                        <td>${p.email || '-'}</td>
                        <td>${p.phone || '-'}</td>
                        <td><span class="badge-status ${statusClass}">${statusLabel}</span></td>
                        <td>${p.attendance_note || 'Chưa có ghi chú'}</td>
                        <td>${p.attendance_time || '-'}</td>
                        <td style="white-space:nowrap;">${actionBtnTT}</td>
                    `;
                    tbodyTT.appendChild(tr);
                });

                if (!proctors.length) {
                    tbodyGV.innerHTML = `<tr><td colspan="9">Chưa có giảng viên coi thi nào được phân công.</td></tr>`;
                }
                if (!assistants.length) {
                    tbodyTT.innerHTML = `<tr><td colspan="9">Chưa có thanh tra nào được phân công.</td></tr>`;
                }
            })
            .catch(() => {
                showFlash('Lỗi tải dữ liệu chi tiết', 'error');
            });
    }

    function closeDetailModal() {
        document.getElementById('detailModal').style.display = 'none';
    }

    // Route điểm danh
    function doAttendance(examProctoringId, lecturerId, role) {
        const url = `/admin/thongtindotthi/lichgacthi/${examProctoringId}/attendance?lecture_id=${lecturerId}&role=${role}`;
        window.location.href = url;
    }
</script>

<script>
// --- JS Checkbox chọn tất cả ---
document.getElementById('checkAllExam')?.addEventListener('change', function(){
    document.querySelectorAll('.row-check-exam').forEach(c => c.checked = this.checked);
    updateButtons();
});

// ====== Modal phân công (giảng viên/ thanh tra) ======
let currentAssign = { id: null, role: 'proctor', required: 0 };

function openAssignModal(epId, role, required){
    if (role === 'assistant' && (!required || Number(required) === 0)) {
        showFlash('Không có số lượng thanh tra cần.', 'warning');
        return;
    }
    currentAssign = { id: epId, role, required };
    document.getElementById('assignModalTitle').textContent = role==='proctor' ? 'Danh sách giảng viên coi thi' : 'Danh sách thanh tra';
    document.getElementById('assignedList').innerHTML = '';
    document.getElementById('availableLecturesSelect').innerHTML = '';
    document.getElementById('assignHint').textContent = role==='proctor' ? 'Chỉ thêm tối đa theo SLGV cần.' : 'Chỉ thêm tối đa theo SLTT cần.';
    document.getElementById('assignModal').style.display = 'flex';

    Promise.all([
        fetch(`/admin/thongtindotthi/lichgacthi/get/${epId}`).then(r=>r.json()),
        fetch(`/admin/thongtindotthi/lichgacthi/available-lectures/${epId}`).then(r=>r.json())
    ]).then(([detail, avail]) => {
        if (!detail.success) { showFlash('Không tải được chi tiết ca thi','error'); return; }
        const data = detail.data;
        const assigned = (role==='proctor' ? data.proctors : data.assistants) || [];
        const ul = document.getElementById('assignedList');
        assigned.forEach(item => {
            const li = document.createElement('li');
            li.textContent = item.full_name;
            const rm = document.createElement('button');
            rm.textContent = 'Xóa';
            rm.className = 'btn btn-danger';
            rm.style.marginLeft = '8px';
            rm.onclick = () => removeAssigned(epId, item.id);
            li.appendChild(rm);
            ul.appendChild(li);
        });

        const select = document.getElementById('availableLecturesSelect');
        const alreadyIds = new Set([...(data.proctors||[]), ...(data.assistants||[])].map(x=>x.id));
        (avail || []).forEach(l => {
            if (!alreadyIds.has(l.id)){
                const opt = document.createElement('option');
                opt.value = l.id;
                opt.textContent = l.full_name;
                select.appendChild(opt);
            }
        });
    }).catch(()=>showFlash('Lỗi tải dữ liệu','error'));

    document.getElementById('btnAddLecture').onclick = addAssigned;
}

function closeAssignModal(){
    document.getElementById('assignModal').style.display = 'none';
}

function addAssigned(){
    const select = document.getElementById('availableLecturesSelect');
    const lectureId = select.value;
    if (!lectureId) { showFlash('Hãy chọn giảng viên','warning'); return; }
    fetch(`/admin/thongtindotthi/lichgacthi/${currentAssign.id}/add-lecture`,{
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},
        body: JSON.stringify({ lecture_id: lectureId, role: currentAssign.role })
    }).then(r=>r.json()).then(d=>{
        if (!d.success){ showFlash(d.message||'Không thể thêm','error'); return; }
        showFlash('Đã thêm','success');
        setTimeout(()=>location.reload(), 600);
    }).catch(()=>showFlash('Lỗi thêm','error'));
}

function removeAssigned(epId, lectureId){
    fetch(`/admin/thongtindotthi/lichgacthi/${epId}/remove-lecture`,{
        method:'DELETE',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json'},
        body: JSON.stringify({ lecture_id: lectureId })
    }).then(r=>r.json()).then(d=>{
        if (!d.success){ showFlash(d.message||'Không thể xóa','error'); return; }
        showFlash('Đã xóa','success');
        setTimeout(()=>location.reload(), 600);
    }).catch(()=>showFlash('Lỗi xóa','error'));
}

document.querySelectorAll('.row-check-exam').forEach(c => c.addEventListener('change', updateButtons));

function updateButtons(){
    const checkedCount = document.querySelectorAll('.row-check-exam:checked').length;
    const deleteBtn = document.getElementById('deleteExamBtn');
    const sendEmailBtn = document.getElementById('sendEmailBtn');

    if (deleteBtn) {
        deleteBtn.disabled = checkedCount === 0;
        deleteBtn.textContent = checkedCount > 0 ? `Xóa ${checkedCount} mục` : 'Xóa 0 mục';
    }

    if (sendEmailBtn) {
        sendEmailBtn.disabled = checkedCount === 0;
        sendEmailBtn.textContent = checkedCount > 0 ? `Gửi email cho ${checkedCount} ca thi` : 'Gửi email cho 0 ca thi';
    }
}

// --- Xóa nhiều lịch gác thi ---
document.getElementById('deleteExamBtn')?.addEventListener('click', function(){
    const checkedBoxes = document.querySelectorAll('.row-check-exam:checked');
    const ids = Array.from(checkedBoxes).map(cb => cb.dataset.id);

    if (ids.length === 0) {
        alert('Vui lòng chọn ít nhất một lịch gác thi để xóa!');
        return;
    }

    if (!confirm(`Bạn có chắc chắn muốn xóa ${ids.length} lịch gác thi? Hệ thống sẽ gửi email thông báo hủy phân công cho các giảng viên.`)) {
        return;
    }

    fetch("{{ route('admin.thongtindotthi.lichgacthi.destroyMultiple') }}", {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ ids: ids })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showFlash(d.message || 'Đã xóa lịch gác thi thành công!', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showFlash(d.message || 'Xóa thất bại!', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showFlash('Đã có lỗi xảy ra khi xóa!', 'error');
    });
});

// --- Gửi email thông báo cho nhiều ca thi ---
document.getElementById('sendEmailBtn')?.addEventListener('click', function(){
    const checkedBoxes = document.querySelectorAll('.row-check-exam:checked');
    const ids = Array.from(checkedBoxes).map(cb => cb.dataset.id);

    if (ids.length === 0) {
        alert('Vui lòng chọn ít nhất một lịch gác thi để gửi email!');
        return;
    }

    if (!confirm(`Bạn có chắc chắn muốn gửi email thông báo cho ${ids.length} ca thi đã chọn?`)) {
        return;
    }

    this.disabled = true;
    this.textContent = 'Đang gửi...';

    fetch("{{ route('admin.thongtindotthi.lichgacthi.sendEmailNotifications') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ ids: ids })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showFlash(d.message || 'Đã gửi email thành công!', 'success');
        } else {
            showFlash(d.message || 'Gửi email thất bại!', 'error');
        }
        updateButtons();
    })
    .catch(error => {
        console.error('Error:', error);
        showFlash('Đã có lỗi xảy ra khi gửi email!', 'error');
        updateButtons();
    });
});

function openExamModal(type, id = '') {
    const modal = document.getElementById('examModal');
    const form  = document.getElementById('examForm');

    if (form) form.reset();

    document.getElementById('examId').value = id || '';

    document.getElementById('examModalTitle').textContent =
        type === 'add' ? 'Thêm mới lịch gác thi' : 'Sửa lịch gác thi';

    modal.style.display = 'flex';
    document.body.classList.add('modal-open');

    if (type === 'add') {
        const examSelect = document.getElementById('examIdSelect');
        if (examSelect) examSelect.value = '';

        const teacherCount   = document.getElementById('teacherCount');
        const inspectorCount = document.getElementById('inspectorCount');
        const mainTeacher    = document.getElementById('mainTeacher');
        const specialReq     = document.getElementById('specialRequirements');
        const note           = document.getElementById('note');
        const teamLink       = document.getElementById('teamLink');
        const hasFinalExam   = document.getElementById('hasFinalExam');
        const useLab         = document.getElementById('useLab');

        if (teacherCount)   teacherCount.value   = '';
        if (inspectorCount) inspectorCount.value = '';
        if (mainTeacher)    mainTeacher.value    = '';
        if (specialReq)     specialReq.value     = '';
        if (note)           note.value           = '';
        if (teamLink)       teamLink.value       = '';
        if (hasFinalExam)   hasFinalExam.checked = false;
        if (useLab)         useLab.checked       = false;

        return;
    }

    if (type === 'edit' && id) {
        fetch(`/admin/thongtindotthi/lichgacthi/get/${id}`)
            .then(r => r.json())
            .then(d => {
                if (!d.success) {
                    alert(d.message || 'Không thể tải dữ liệu');
                    return;
                }

                const e = d.data || {};

                const examSelect = document.getElementById('examIdSelect');
                if (examSelect && (e.exam_id ?? null) !== null) {
                    examSelect.value = e.exam_id;
                    examSelect.dispatchEvent(new Event('change'));
                }

                const teacherCount   = document.getElementById('teacherCount');
                const inspectorCount = document.getElementById('inspectorCount');

                if (teacherCount) {
                    teacherCount.value =
                        e.required_proctors ??
                        e.sl_gv_can ??
                        '';
                }

                if (inspectorCount) {
                    inspectorCount.value =
                        e.required_assistants ??
                        e.sl_tt_can ??
                        '';
                }

                const mainTeacher = document.getElementById('mainTeacher');
                if (mainTeacher) {
                    if (e.main_teacher_id) {
                        mainTeacher.value = e.main_teacher_id;
                    } else if (Array.isArray(e.lectures) && e.lectures.length > 0) {
                        mainTeacher.value = e.lectures[0].id || e.lectures[0];
                    }
                }

                const specialReq   = document.getElementById('specialRequirements');
                const note         = document.getElementById('note');
                const teamLink     = document.getElementById('teamLink');
                const hasFinalExam = document.getElementById('hasFinalExam');
                const useLab       = document.getElementById('useLab');

                if (specialReq) {
                    specialReq.value = e.special_requirements || e.specialRequirements || '';
                }
                if (note) {
                    note.value = e.note || '';
                }
                if (teamLink) {
                    teamLink.value = e.team_link || e.teamLink || '';
                }

                if (hasFinalExam) {
                    hasFinalExam.checked = !!(e.has_final_exam ?? e.hasFinalExam);
                }
                if (useLab) {
                    useLab.checked = !!(e.use_lab ?? e.useLab);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Đã có lỗi xảy ra khi tải dữ liệu');
            });
    }
}

function closeExamModal() {
    const modal = document.getElementById('examModal');
    modal.style.display = 'none';
    document.body.classList.remove('modal-open');
}

function saveExam(){
    const examIdSelect   = document.getElementById('examIdSelect').value;
    const teacherCount   = document.getElementById('teacherCount').value;
    const inspectorCount = document.getElementById('inspectorCount').value;
    const mainTeacherId  = document.getElementById('mainTeacher').value;
    const submitBtn      = document.querySelector('#examForm button[type="submit"]');

    if (!examIdSelect) {
        alert('Vui lòng chọn kỳ thi!');
        document.getElementById('examIdSelect').focus();
        return;
    }
    if (!teacherCount) {
        alert('Vui lòng chọn số lượng giảng viên cần!');
        document.getElementById('teacherCount').focus();
        return;
    }
    if (inspectorCount === '') {
        alert('Vui lòng chọn số lượng thanh tra cần!');
        document.getElementById('inspectorCount').focus();
        return;
    }
    if (!mainTeacherId) {
        alert('Vui lòng chọn giảng viên chủ nhiệm!');
        document.getElementById('mainTeacher').focus();
        return;
    }

    const data = {
        exam_id: examIdSelect,
        sl_gv_can: teacherCount,
        sl_tt_can: inspectorCount,
        main_teacher_id: mainTeacherId,
    };

    const examProctoringId = document.getElementById('examId').value;
    const url = examProctoringId
        ? "{{ url('/admin/thongtindotthi/lichgacthi/update') }}/" + examProctoringId
        : "{{ route('admin.thongtindotthi.lichgacthi.store') }}";

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Đang lưu...';
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(r => r.ok ? r.json() : r.json().then(err => Promise.reject(err)))
    .then(d => {
        if(d.success){
            closeExamModal();
            showFlash(d.message || 'Lưu thành công!', 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showFlash(d.message || 'Lưu thất bại!', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showFlash(error.message || 'Đã có lỗi xảy ra!', 'error');
    })
    .finally(() => {
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = submitBtn.dataset.originalText || 'Lưu';
        }
    });
}

// --- Auto assign ---
document.getElementById('openAutoAssign')?.addEventListener('click', function(){
    document.getElementById('autoAssignModal').style.display = 'flex';
});

function closeAutoAssignModal(){
    document.getElementById('autoAssignModal').style.display = 'none';
}

document.getElementById('confirmAutoAssign')?.addEventListener('click', function(){
    const count = parseInt(document.getElementById('autoCount').value || '0', 10) || 0;
    const scope = document.querySelector('input[name="autoScope"]:checked')?.value || 'selected';
    const selectedIds = Array.from(document.querySelectorAll('.row-check-exam:checked')).map(cb => cb.dataset.id);

    if (scope === 'selected' && selectedIds.length === 0) {
        showFlash('Hãy chọn ít nhất một dòng trong bảng.', 'warning');
        return;
    }

    fetch("{{ route('admin.thongtindotthi.lichgacthi.autoSchedule') }}",{
        method:'POST',
        headers:{
            'X-CSRF-TOKEN':'{{ csrf_token() }}',
            'Accept':'application/json',
            'Content-Type':'application/json',
            'X-Requested-With':'XMLHttpRequest'
        },
        body: JSON.stringify({ count, scope, selected_ids: selectedIds })
    })
    .then(res=>res.json()).then(d=>{
        closeAutoAssignModal();
        showFlash(d.message, d.success ? 'success':'warning');
        if (d.success) setTimeout(()=>location.reload(), 1000);
    }).catch(()=>showFlash('Đã có lỗi xảy ra!','error'));
});

// Flash helper
function showFlash(msg,type='success'){
    const div = document.createElement('div');
    div.innerText = msg;
    div.style.position='fixed';
    div.style.top='20px';
    div.style.left='50%';
    div.style.transform='translateX(-50%)';
    div.style.padding='12px 20px';
    div.style.borderRadius='8px';
    div.style.boxShadow='0 4px 8px rgba(0,0,0,0.2)';
    div.style.zIndex='9999';
    if(type==='success') div.style.background='#22c55e';
    if(type==='warning') div.style.background='#facc15';
    if(type==='error') div.style.background='#ef4444';
    div.style.color = type==='warning'?'#000':'#fff';
    document.body.appendChild(div);
    setTimeout(()=>div.remove(),5000);
}

// --- Search ---
document.getElementById('searchExam')?.addEventListener('input', function(){
    const val = this.value.toLowerCase();
    document.querySelectorAll('#examTable tr').forEach(r=>{
        r.style.display = Array.from(r.cells).some(c=>c.textContent.toLowerCase().includes(val))?'':'none';
    });
});

// --- Load thông tin khi chọn kỳ thi ---
document.getElementById('examIdSelect').addEventListener('change', function () {
    const examId = this.value;
    if (examId) {
        fetch(`/admin/thongtindotthi/${examId}/details`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const exam = data.data;
                    document.getElementById('course').value        = exam.course_name   || '';
                    document.getElementById('courseGroup').value   = exam.course_group  || '';
                    document.getElementById('studentCount').value  = exam.student_count || 0;
                    document.getElementById('examType').value      = exam.exam_type     || '';
                    document.getElementById('examMethod').value    = exam.exam_form     || '';
                    document.getElementById('examRoom').value      = exam.room_name     || '';
                    document.getElementById('startTime').value     = exam.start_time    || '';
                    document.getElementById('endTime').value       = exam.end_time      || '';

                    fetch(`/admin/thongtindotthi/lichgacthi/available-lectures-by-exam/${examId}`)
                        .then(r => r.json())
                        .then(res => {
                            if (res.success) {
                                const select = document.getElementById('mainTeacher');
                                const currentValue = select.value;
                                select.innerHTML = '<option value="">-- Chọn giảng viên --</option>';
                                res.data.forEach(l => {
                                    const opt = document.createElement('option');
                                    opt.value = l.id;
                                    opt.textContent = l.full_name;
                                    select.appendChild(opt);
                                });
                                if ([...select.options].some(o => o.value === currentValue)) {
                                    select.value = currentValue;
                                }
                            }
                        })
                        .catch(()=>{});
                } else {
                    alert(data.message || 'Không thể tải thông tin kỳ thi');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Đã có lỗi xảy ra khi tải thông tin kỳ thi');
            });
    }
});
</script>

@endsection
