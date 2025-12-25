@extends('layouts.app')

@section('title','Quản lý Phân công gác thi')

@section('content')
<style>
.container { max-width:1200px; margin:20px auto; background:#fff; border-radius:12px; padding:18px; box-shadow:0 4px 6px rgba(0,0,0,0.06); }
table { width:100%; border-collapse:collapse; margin-top:14px; }
table th, table td { padding:10px; border-bottom:1px solid #e5e7eb; text-align:center; font-size:14px; }
table th { background:#f1f5f9; font-weight:600; }
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);justify-content:center;align-items:center;z-index:1000;}
.modal-content{background:#fff;border-radius:10px;padding:18px;width:720px;max-width:95%;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.badge { padding:6px 10px; border-radius:8px; color:#fff; }
.bg-success { background:#22c55e; }
.bg-warning { background:#f59e0b; }
</style>

<div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h1>Phân công gác thi</h1>
        <input id="searchBox" placeholder="Tìm kiếm..." style="padding:8px 12px;border-radius:8px;border:1px solid #d1d5db;">
    </div>

    <div style="margin-top:12px; display:flex; gap:10px;">
        <button class="btn btn-primary" onclick="openProctoringModal('add')">+ Phân công</button>
        <button id="deleteBtn" class="btn btn-disabled" disabled>Xóa 0 mục</button>
    </div>

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAll"></th>
                <th>Môn</th>
                <th>Giảng viên</th>
                <th>Ca / Phòng</th>
                <th>Loại</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody id="dataTable">
            @foreach($proctorings as $p)
            <tr>
                <td><input type="checkbox" class="row-check" data-id="{{ $p->id }}"></td>
                <td>{{ $p->exam->course->course_name ?? '' }}</td>
                <td>{{ $p->lecture->full_name ?? '' }}</td>
                <td>
                    {{ optional($p->exam->room)->name ?? 'Chưa có phòng' }} <br>
                    {{ optional($p->exam->exam_start)->format('d-m-Y H:i') ?? '' }}
                </td>
                <td>{{ $p->assignment_type }}</td>
                <td>
                    <span class="badge {{ $p->status_id == 11 ? 'bg-success' : 'bg-warning' }}">
                        {{ $p->status_id == 11 ? 'Đã duyệt' : 'Chưa duyệt' }}
                    </span>
                </td>
                <td>
                    <button onclick="openProctoringModal('edit',{{ $p->id }})" class="btn">⚙️</button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-3">{{ $proctorings->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Modal phân công --}}
<div id="proctoringModal" class="modal">
    <div class="modal-content">
        <h2 id="modalTitle">Phân công giảng viên</h2>
        <form onsubmit="event.preventDefault(); saveProctoring();">
            <input type="hidden" id="proctoringId">
            <div class="form-grid">
                <div>
                    <label>Chọn kỳ thi (phải có phòng)</label>
                    <select id="examId" required style="width:100%;padding:8px;">
                        <option value="">-- Chọn kỳ thi --</option>
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}">{{ $ex->course->course_name ?? '' }} — {{ $ex->exam_start->format('d-m H:i') ?? '' }} — {{ $ex->room->name ?? 'Chưa phòng' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label>Chọn Giảng viên (chỉ hiện giảng viên rảnh)</label>
                    <select id="lectureId" required style="width:100%;padding:8px;">
                        <option value="">-- Chọn giảng viên --</option>
                        {{-- We will load available lecturers by AJAX when exam selected --}}
                    </select>
                </div>

                <div>
                    <label>Loại phân công</label>
                    <select id="assignmentType" style="width:100%;padding:8px;" required>
                        <option value="chinh">Chính</option>
                        <option value="phu">Phụ</option>
                    </select>
                </div>

                <div>
                    <label>Thứ tự (nếu cần)</label>
                    <input type="number" id="proctorOrder" style="width:100%;padding:8px;">
                </div>
            </div>

            <div style="text-align:right;margin-top:12px;">
                <button type="button" onclick="closeProctoringModal()" class="btn btn-secondary">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
/* checkbox & delete multiple */
const checkAll = document.getElementById('checkAll');
const deleteBtn = document.getElementById('deleteBtn');
function updateDeleteBtn(){
    const n = document.querySelectorAll('.row-check:checked').length;
    deleteBtn.disabled = n===0;
    deleteBtn.classList.toggle('btn-disabled', n===0);
    deleteBtn.textContent = `Xóa ${n} mục`;
}
document.querySelectorAll('.row-check').forEach(cb=>cb.addEventListener('change', updateDeleteBtn));
checkAll.addEventListener('change', function(){ document.querySelectorAll('.row-check').forEach(cb=>cb.checked = this.checked); updateDeleteBtn(); });
deleteBtn.addEventListener('click', function(){
    const ids = Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.dataset.id);
    if (!ids.length || !confirm(`Xóa ${ids.length} phân công?`)) return;
    fetch("{{ route('admin.exam_proctorings.destroyMultiple') }}", {
        method:'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'}, body: JSON.stringify({ ids })
    }).then(r=>r.json()).then(d=> { if(d.success) location.reload(); else alert('Lỗi'); });
});

/* Search */
document.getElementById('searchBox').addEventListener('keyup', function(){
    const kw = this.value.toLowerCase();
    document.querySelectorAll('#dataTable tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(kw) ? '' : 'none';
    });
});

/* Modal proctoring */
function openProctoringModal(type,id=''){
    document.getElementById('modalTitle').textContent = type === 'add' ? 'Phân công giảng viên' : 'Sửa phân công';
    document.getElementById('proctoringId').value = id || '';
    document.getElementById('lectureId').innerHTML = '<option value="">-- Chọn giảng viên --</option>';
    if (type === 'edit' && id) {
        fetch(`/admin/exam-proctorings/get/${id}`).then(r=>r.json()).then(d=>{
            if (!d.success) { alert('Không tải dữ liệu'); return; }
            const p = d.data;
            document.getElementById('examId').value = p.exam_id;
            // load available lecturers for this exam, then set selected
            loadAvailableLecturers(p.exam_id, p.lecture_id);
            document.getElementById('assignmentType').value = p.assignment_type;
            document.getElementById('proctorOrder').value = p.proctor_order ?? '';
        });
    } else {
        // add new: reset fields
        document.getElementById('examId').value = '';
        document.getElementById('lectureId').value = '';
        document.getElementById('assignmentType').value = 'chinh';
        document.getElementById('proctorOrder').value = '';
    }
    document.getElementById('proctoringModal').style.display = 'flex';
}
function closeProctoringModal(){ document.getElementById('proctoringModal').style.display = 'none'; }

/* when exam selection changes -> load available lecturers */
document.getElementById('examId').addEventListener('change', function(){
    const examId = this.value;
    if (!examId) {
        document.getElementById('lectureId').innerHTML = '<option value="">-- Chọn giảng viên --</option>';
        return;
    }
    loadAvailableLecturers(examId);
});

function loadAvailableLecturers(examId, selectedLectureId = null) {
    fetch(`/admin/exam-proctorings/available-lecturers/${examId}`)
    .then(r=>r.json()).then(d=>{
        if (!d.success) { alert('Không lấy được danh sách giảng viên'); return; }
        const sel = document.getElementById('lectureId');
        sel.innerHTML = '<option value="">-- Chọn giảng viên --</option>';
        d.data.forEach(l => {
            const opt = document.createElement('option');
            opt.value = l.id;
            opt.textContent = `${l.full_name} — ${l.email || ''}`;
            if (selectedLectureId && selectedLectureId == l.id) opt.selected = true;
            sel.appendChild(opt);
        });
        // If editing and selectedLectureId may be busy (because it's the current assigned), include it
        if (selectedLectureId) {
            // check whether selectedLectureId present; if not, fetch its info and append
            if (![...sel.options].some(o=>o.value == selectedLectureId)) {
                fetch(`/admin/exam-proctorings/get/${document.getElementById('proctoringId').value}`).then(r=>r.json()).then(d2=>{
                    if (d2.success) {
                        const lec = d2.data.lecture;
                        if (lec) {
                            const opt2 = document.createElement('option');
                            opt2.value = lec.id;
                            opt2.textContent = lec.full_name + ' (đã phân công)';
                            opt2.selected = true;
                            sel.appendChild(opt2);
                        }
                    }
                });
            }
        }
    });
}

function saveProctoring(){
    const id = document.getElementById('proctoringId').value;
    const exam_id = document.getElementById('examId').value;
    const lecture_id = document.getElementById('lectureId').value;
    const assignment_type = document.getElementById('assignmentType').value;
    const proctor_order = document.getElementById('proctorOrder').value;

    if (!exam_id || !lecture_id) { alert('Chọn kỳ thi và giảng viên'); return; }

    fetch("{{ route('admin.exam_proctorings.store') }}", {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body:JSON.stringify({ id, exam_id, lecture_id, assignment_type, proctor_order })
    }).then(r=>r.json()).then(d=>{
        if (d.success) location.reload(); else alert(d.message || 'Lỗi lưu');
    }).catch(e=>alert('Lỗi: '+e.message));
}
</script>
@endsection
