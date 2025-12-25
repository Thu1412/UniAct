@extends('layouts.app')

@section('title','Quản lý Phân công Giám thị')

@section('content')
<style>
.container { max-width:1200px; margin:20px auto; background:#fff; border-radius:12px; padding:18px; box-shadow:0 4px 6px rgba(0,0,0,0.06); }
table { width:100%; border-collapse:collapse; margin-top:14px; }
table th, table td { padding:10px; border-bottom:1px solid #e5e7eb; text-align:center; font-size:14px; }
table th { background:#f1f5f9; font-weight:600; }
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);justify-content:center;align-items:center;z-index:1000;}
.modal-content{background:#fff;border-radius:10px;padding:18px;width:680px;max-width:95%;}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
</style>

<div class="container">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h1>Quản lý Phân công Giám thị</h1>
        <input id="searchBox" placeholder="Tìm theo môn/giảng viên..." style="padding:8px 12px;border-radius:8px;border:1px solid #d1d5db;">
    </div>

    <div style="margin-top:12px; display:flex; gap:10px;">
        <button class="btn btn-primary" onclick="openProctorModal('add')">+ Thêm phân công</button>
        <button id="deleteBtn" class="btn btn-disabled" disabled>Xóa 0 mục</button>
    </div>

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAll"></th>
                <th>Môn thi</th>
                <th>Phòng</th>
                <th>Ngày giờ</th>
                <th>Giảng viên</th>
                <th>Loại</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody id="dataTable">
            @foreach($proctorings as $p)
            <tr>
                <td><input type="checkbox" class="row-check" data-id="{{ $p->id }}"></td>
                <td>{{ $p->exam->course->course_name ?? '-' }}</td>
                <td>{{ $p->exam->room->name ?? '-' }}</td>
                <td>{{ optional($p->exam->exam_start)->format('d-m-Y H:i') ?? '' }} - {{ optional($p->exam->exam_end)->format('H:i') ?? '' }}</td>
                <td>{{ $p->lecture->full_name ?? '-' }}</td>
                <td>{{ $p->assignment_type }}</td>
                <td>
                    <button class="btn" onclick="openProctorModal('edit',{{ $p->id }})">⚙️</button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-3">{{ $proctorings->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Modal Tạo / Sửa Phân công --}}
<div id="proctorModal" class="modal">
    <div class="modal-content">
        <h2 id="proctorModalTitle">Thêm phân công</h2>
        <form onsubmit="event.preventDefault(); saveProctor();">
            <input type="hidden" id="proctorId">
            <div class="form-grid">
                <div>
                    <label>Chọn Kỳ thi</label>
                    <select id="examId" required style="width:100%;padding:8px;" onchange="loadAvailableLecturers()">
                        <option value="">-- Chọn kỳ thi --</option>
                        @foreach($exams as $e)
                            <option value="{{ $e->id }}">{{ $e->course->course_name }} ({{ optional($e->exam_start)->format('d-m H:i') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Chọn Giảng viên</label>
                    <select id="lectureId" required style="width:100%;padding:8px;">
                        <option value="">-- Chọn giảng viên --</option>
                    </select>
                </div>
                <div>
                    <label>Loại phân công</label>
                    <input type="text" id="assignmentType" placeholder="Chính / Phụ" required style="width:100%;padding:8px;">
                </div>
                <div>
                    <label>Thứ tự gác (tuỳ chọn)</label>
                    <input type="number" id="proctorOrder" style="width:100%;padding:8px;">
                </div>
            </div>
            <div style="text-align:right;margin-top:12px;">
                <button type="button" class="btn btn-secondary" onclick="closeProctorModal()">Hủy</button>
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

/* Search realtime */
document.getElementById('searchBox').addEventListener('keyup', function(){
    const kw = this.value.toLowerCase();
    document.querySelectorAll('#dataTable tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(kw) ? '' : 'none';
    });
});

/* Modal proctoring */
function openProctorModal(type,id=''){
    document.getElementById('proctorModalTitle').textContent = type==='add' ? 'Thêm phân công' : 'Sửa phân công';
    document.getElementById('proctorId').value = id || '';
    if (type === 'edit' && id) {
        fetch(`/admin/exam-proctorings/get/${id}`).then(r=>r.json()).then(d=>{
            if (!d.success) { alert('Không tải được dữ liệu'); return; }
            const p = d.data;
            document.getElementById('examId').value = p.exam_id;
            loadAvailableLecturers(p.exam_id, p.lecture_id);
            document.getElementById('assignmentType').value = p.assignment_type ?? '';
            document.getElementById('proctorOrder').value = p.proctor_order ?? '';
        });
    } else {
        document.getElementById('examId').value = '';
        document.getElementById('lectureId').innerHTML = '<option value="">-- Chọn giảng viên --</option>';
        document.getElementById('assignmentType').value = '';
        document.getElementById('proctorOrder').value = '';
    }
    document.getElementById('proctorModal').style.display = 'flex';
}

function closeProctorModal(){ document.getElementById('proctorModal').style.display = 'none'; }

function saveProctor(){
    const id = document.getElementById('proctorId').value;
    const exam_id = document.getElementById('examId').value;
    const lecture_id = document.getElementById('lectureId').value;
    const assignment_type = document.getElementById('assignmentType').value;
    const proctor_order = document.getElementById('proctorOrder').value;

    if(!exam_id || !lecture_id || !assignment_type) { alert('Vui lòng điền đủ thông tin'); return; }

    fetch("{{ route('admin.exam_proctorings.store') }}", {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body:JSON.stringify({ id, exam_id, lecture_id, assignment_type, proctor_order })
    }).then(r=>r.json()).then(d=>{
        if(d.success) location.reload();
        else alert(d.message || 'Lỗi lưu');
    }).catch(e=>alert('Lỗi: ' + e.message));
}

/* Load giảng viên rảnh theo kỳ thi */
function loadAvailableLecturers(examId=null,selectedId=null){
    const exam_id = examId || document.getElementById('examId').value;
    if(!exam_id) return;
    fetch(`/admin/exam-proctorings/available-lecturers/${exam_id}`).then(r=>r.json()).then(d=>{
        if(d.success){
            const sel = document.getElementById('lectureId');
            sel.innerHTML = '<option value="">-- Chọn giảng viên --</option>';
            d.data.forEach(l => {
                const opt = document.createElement('option');
                opt.value = l.id;
                opt.textContent = l.full_name;
                if(selectedId && selectedId==l.id) opt.selected = true;
                sel.appendChild(opt);
            });
        }
    });
}
</script>
@endsection
