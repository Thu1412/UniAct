@extends('layouts.app')

@section('content')
<style>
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

    h1 {
        font-size: 22px;
        font-weight: 600;
        margin-bottom: 16px;
        color: #333;
    }

    .dark-mode h1 { color: #f3f4f6; }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.2s;
    }

    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary:hover { background: #e5e7eb; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 16px;
    }
    table td {
        vertical-align: middle;
    }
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

    .form-group label {
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 6px;
    }

    .form-group label .required { color: red; margin-left: 2px; }

    .form-group input, .form-group select {
        width: 100%;
        padding: 8px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
    }

    .dark-mode .form-group input, .dark-mode .form-group select {
        background: #374151;
        color: #f3f4f6;
        border: 1px solid #6b7280;
    }

    .form-row {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .form-row .form-group {
        flex: 1; 
        min-width: 200px; 
    }

    .modal-actions {
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
    }

    body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
    body.dark-mode h1 { color: #f3f4f6; }
    body.dark-mode table tbody tr:hover { background: #2b3443; }
</style>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1>Quản lý Kỳ Thi</h1>
        <input type="text" id="searchExam" placeholder="Tìm kiếm kỳ thi..." class="form-control" style="max-width:300px;">
    </div>

    <div class="mb-3 d-flex gap-2">
    <button class="btn btn-primary" onclick="openExamModal('add')">+ Thêm Kỳ Thi</button>
    <button id="deleteExamBtn" class="btn" style="background-color:#FCA5A5; color:#fff;" disabled>Xóa 0 mục</button>
    <button id="btnOpenAutoExam" class="btn" style="background-color:#BBF7D0; color:#065F46;">Xếp kỳ thi tự động</button>
    <button class="btn" style="background-color:#FEF3C7; color:#111827;" onclick="autoSchedule()">Gán phòng thi tự động</button>
</div>

    <table >
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAllExam"></th>
                <th>Tên Kỳ Thi</th>
                <th>Môn Học</th>
                <th>Học Kỳ</th>
                <th>Năm Học</th>
                <th>Loại kỳ thi</th>
                <th>Hình thức thi</th>
                <th>Ngày Thi</th>
                <th>Phòng</th>
                <th>Số lượng SV</th>
                <th>Trạng thái</th>
                <th>Hiệu chỉnh</th>
            </tr>
        </thead>
        <tbody id="examTable">
            @foreach($exams as $exam)
            <tr>
                <td><input type="checkbox" class="row-check-exam" data-id="{{ $exam->id }}"></td>
                <td>{{ $exam->exam_name }}</td>
                <td>{{ $exam->course->course_name ?? '' }}</td>
                <td>{{ $exam->semester->semester_name ?? '' }}</td>
                <td>{{ $exam->academicYear?->start_date?->format('d/m/Y') ?? '' }} - {{ $exam->academicYear?->end_date?->format('d/m/Y') ?? '' }}</td>
                <td>{{ $examTypes[$exam->exam_type] ?? $exam->exam_type }}</td>
                <td>{{ $examForms[$exam->exam_form] ?? $exam->exam_form }}</td>
                <td>
    {{ $exam->exam_start?->format('d/m/Y H:i') }}
    -
    {{ $exam->exam_end?->format('d/m/Y H:i') }}
</td>


                <td>{{ $exam->room->name ?? '' }}</td>
                <td>{{ $exam->expected_students ?? 0 }}</td>
                <td>{{ $exam->status->name ?? 'Chưa xác định' }}</td>
                <td>
                    <button class="action-icon" onclick="openExamModal(
    'edit',
    '{{ $exam->id }}',
    '{{ $exam->exam_name }}',
    '{{ $exam->course_id }}',
    '{{ $exam->exam_type }}',
    '{{ $exam->exam_form }}',
    '{{ $exam->exam_start_for_input }}',
    '{{ $exam->exam_end_for_input }}',
    '{{ $exam->room_id }}',
    '{{ $exam->semester_id }}',
    '{{ $exam->academic_year_id }}'
)"

>⚙️</button>
                   
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-3">
        {{ $exams->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- Modal Thêm/Sửa (Bootstrap 5 chuẩn) --}}
<div class="modal fade" id="examModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="examModalTitle">Thêm Kỳ Thi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="examFormModal" onsubmit="event.preventDefault(); saveExam();">
            <input type="hidden" id="examId">

            <div class="form-row">
                <div class="form-group">
                    <label>Tên Kỳ Thi</label>
                    <input type="text" id="examName" name="exam_name" required>
                </div>
                <div class="form-group">
                    <label>Môn Học</label>
                    <select id="courseId" name="course_id" required>
                        <option value="">Chọn môn</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->course_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Năm Học</label>
                    <select id="academicYearId" name="academic_year_id" required>
                        <option value="">Chọn năm học</option>
                        @foreach($academicYears as $year)
                            <option value="{{ $year->id }}">{{ $year->start_date->format('Y') }} - {{ $year->end_date->format('Y') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Học Kỳ</label>
                    <select id="semesterId" name="semester_id" required>
                        <option value="">Chọn học kỳ</option>
                        @foreach($semesters as $semester)
                            <option value="{{ $semester->id }}" data-year="{{ $semester->academic_year_id }}">{{ $semester->semester_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Loại kỳ thi</label>
                    <select id="examType" name="exam_type">
                        <option value="">Chọn loại kỳ thi</option>
                        @foreach($examTypes as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Hình thức thi</label>
                    <select id="examForm" name="exam_form">
                        <option value="">Chọn hình thức thi</option>
                        @foreach($examForms as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Ngày Bắt Đầu</label>
                    <input type="datetime-local" id="examStart" name="exam_start" required>

                </div>
                <div class="form-group">
                    <label>Ngày Kết Thúc</label>
                    <input type="datetime-local" id="examEnd" name="exam_end" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Phòng</label>
                    <select id="roomId" name="room_id">
                        <option value="">Chọn phòng</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->id }}">{{ $room->name }} ({{ $room->capacity }} chỗ)</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Số sinh viên thi</label>
                    <input type="number" id="requiredProctors" name="expected_students" min="1">
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- Modal Xếp kỳ thi tự động --}}
<div class="modal fade" id="autoExamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cấu hình tạo kỳ thi tự động</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="autoExamForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-bold">Loại kỳ thi</label>
                        <select name="exam_type" class="form-select" required>
                            <option value="">-- Chọn loại kỳ thi --</option>
                            @foreach($examTypes as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Hình thức thi</label>
                        <select name="exam_form" class="form-select" required>
                            <option value="">-- Chọn hình thức --</option>
                            @foreach($examForms as $code => $name)
                                <option value="{{ $code }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Môn Học</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">-- Chọn môn học --</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->course_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Số lượng kỳ thi muốn tạo</label>
                        <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" onclick="submitAutoExam()">Tạo</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var examModal = new bootstrap.Modal(document.getElementById('examModal'));
    var autoExamModal = new bootstrap.Modal(document.getElementById('autoExamModal'));

window.openExamModal = function(mode,id='',name='',course_id='',exam_type='',exam_form='',start='',end='',room_id='',semester_id='',academic_year_id=''){
    document.getElementById('examModalTitle').textContent = mode==='add'?'Thêm Kỳ Thi':'Sửa Kỳ Thi';
    document.getElementById('examId').value = id;
    document.getElementById('examName').value = name || '';
    document.getElementById('courseId').value = course_id || '';
    document.getElementById('examType').value = exam_type || '';
    document.getElementById('examForm').value = exam_form || '';

    // 👇 giờ start, end đã là 'YYYY-MM-DDTHH:MM' nên set thẳng
    document.getElementById('examStart').value = start || '';
    document.getElementById('examEnd').value   = end   || '';

    document.getElementById('roomId').value = room_id || '';
    document.getElementById('semesterId').value = semester_id || '';
    document.getElementById('academicYearId').value = academic_year_id || '';

    examModal.show();
}


    document.getElementById('btnOpenAutoExam').addEventListener('click', function(){
        autoExamModal.show();
    });

    
    
    function updateDeleteBtn(){
        const rowChecks = document.querySelectorAll('.row-check-exam');
        const checked = Array.from(rowChecks).filter(r=>r.checked);
        const deleteBtn = document.getElementById('deleteExamBtn');
        deleteBtn.disabled = checked.length===0;
        deleteBtn.classList.toggle('btn-disabled', checked.length===0);
        deleteBtn.textContent = checked.length>0?`Xóa ${checked.length} mục`:'Xóa 0 mục';
    }
    document.getElementById('checkAllExam').addEventListener('change', function(){
        document.querySelectorAll('.row-check-exam').forEach(r=>r.checked=this.checked);
        updateDeleteBtn();
    });
    document.addEventListener('change', function(e){
        if(e.target.classList.contains('row-check-exam')) updateDeleteBtn();
    });
    document.getElementById('deleteExamBtn').addEventListener('click', () => {
        if (!confirm('Bạn có chắc muốn xóa các kỳ thi đã chọn?')) return;
        const ids = Array.from(document.querySelectorAll('.row-check-exam'))
            .filter(r => r.checked)
            .map(r => r.dataset.id);
        fetch(`{{ route('admin.kythi.destroyMultiple') }}`, {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
            body: JSON.stringify({ ids })
        })
        .then(r => r.json())
        .then(d => { if(d.success){ location.reload(); } else { alert(d.message || 'Xóa thất bại'); } })
        .catch(err => { console.error(err); alert('Đã có lỗi xảy ra!'); });
    });

    // Search nhanh
    document.getElementById('searchExam').addEventListener('input', function(){
        const q = this.value.toLowerCase();
        document.querySelectorAll('#examTable tr').forEach(tr=>{
            tr.style.display = Array.from(tr.children).some(td=>td.textContent.toLowerCase().includes(q))?'':'none';
        });
    });

    // Load semester theo năm học
    document.getElementById('academicYearId').addEventListener('change', function(){
        const yearId = this.value;
        const semesterSelect = document.getElementById('semesterId');
        Array.from(semesterSelect.options).forEach(opt => {
            if(opt.value === "") return;
            opt.style.display = (opt.dataset.year === yearId) ? 'block' : 'none';
        });
        semesterSelect.value = "";
    });
});

// Lưu kỳ thi
function saveExam(){
    const id = document.getElementById('examId').value;
    const formEl = document.getElementById('examFormModal');
    const formData = new FormData(formEl);
    if(id) formData.append('_method','PUT');
    const url = id ? `{{ url('admin/kythi') }}/${id}` : `{{ route('admin.kythi.store') }}`;

    fetch(url,{
        method:'POST',
        headers:{
    'X-CSRF-TOKEN':'{{ csrf_token() }}',
    'Accept': 'application/json'
},
        body: formData
    }).then(async r=>{
        const contentType = r.headers.get('content-type') || '';
        let data;
        if(contentType.includes('application/json')){
            data = await r.json();
        } else {
            const text = await r.text();
            try { data = JSON.parse(text); } catch(e) { data = { success: false, message: text } }
        }
        return { ok: r.ok, data };
    }).then(({ok,data})=>{
        if(data.success){ location.reload(); } else { alert(data.message || 'Lưu thất bại.'); }
    }).catch(err=>{ console.error(err); alert('Đã có lỗi khi lưu.'); });
}

// Auto tạo kỳ thi
function submitAutoExam(){
    let form=document.getElementById('autoExamForm');
    let formData=new FormData(form);
    fetch(`{{ route('admin.kythi.autoScheduleByTerm') }}`,{
        method:'POST',
        headers:{
    'X-CSRF-TOKEN':'{{ csrf_token() }}',
    'Accept': 'application/json'
},

        body:formData
    })
    .then(r=>r.json())
    .then(data=>{ alert(data.message); if(data.success) location.reload(); })
    .catch(err=>{ console.error(err); alert('Lỗi kết nối đến server'); });
}

// Xếp phòng tự động
function autoSchedule(){
    if(!confirm("Bạn có chắc muốn xếp phòng thi tự động?")) return;
    fetch("{{ route('admin.kythi.autoSchedule') }}",{
        method:'POST',
        headers:{
    'Content-Type':'application/json',
    'X-CSRF-TOKEN':'{{ csrf_token() }}',
    'Accept': 'application/json'
}
    })
    .then(res=>res.json())
    .then(data=>{ alert(data.message || "Hoàn tất"); if(data.success) location.reload(); })
    .catch(err=>{ console.error(err); alert("Đã có lỗi xảy ra!"); });
}
</script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/vn.js"></script>
@endsection
