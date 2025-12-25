@extends('layouts.app')

@section('content')
<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f9fafb; margin: 0; }
    .dark-mode { background: #1f2937; color: #f3f4f6; }

    .container {
        max-width: 1200px; margin: 20px auto; background: #fff; border-radius: 12px; padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    h1 { font-size: 22px; font-weight: 600; margin-bottom: 16px; color: #333; }
    .dark-mode h1 { color: #f3f4f6; }

    .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 500; transition: 0.2s; }
    .btn-primary { background: #2563eb; color: #fff; } .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary { background: #f3f4f6; color: #111827; } .btn-secondary:hover { background: #e5e7eb; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    table th, table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: center; font-size: 14px; vertical-align: middle; }
    table th { background: #f1f5f9; font-weight: 600; }
    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }

    .action-icon { background: none; border: none; font-size: 18px; cursor: pointer; }

    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
    .modal-content {
        background: #fff; border-radius: 12px; padding: 20px; width: 600px; max-width: 90%;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15); animation: fadeIn 0.3s ease;
    }
    .dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    .modal-content h2 { margin-bottom: 16px; font-size: 20px; }

    .form-group { display: flex; flex-direction: column; margin-bottom: 12px; }
    .form-group label { font-size: 14px; font-weight: 500; margin-bottom: 6px; }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #d1d5db; }
    .dark-mode .form-group input, .dark-mode .form-group select, .dark-mode .form-group textarea { background: #374151; color: #f3f4f6; border: 1px solid #6b7280; }

    .modal-actions { margin-top: 16px; display: flex; justify-content: flex-end; gap: 12px; }
    body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f9fafb;
    margin: 0;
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
.btn-icon { padding: 6px; width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; color: #111827; }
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
table th, table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: center; font-size: 14px; vertical-align: middle; }
table th { background: #f1f5f9; font-weight: 600; }
.dark-mode table th { background: #374151; color: #f3f4f6; }
.dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }
.action-icon { background: none; border: none; font-size: 18px; cursor: pointer; }
.modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; overflow-y: auto; padding: 20px; }
.modal-content { background: #fff; border-radius: 12px; padding: 25px; width: 800px; max-width: 95%; max-height: 90vh; overflow-y: auto; box-shadow: 0 6px 12px rgba(0,0,0,0.15); animation: fadeIn 0.3s ease; }
.dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
.modal-content h2 { margin-bottom: 16px; font-size: 20px; }
.form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px 30px; margin-bottom: 16px; }
@media (max-width: 1200px) { .form-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
.form-group { display: flex; flex-direction: column; margin-bottom: 12px; }
.form-group label { font-size: 14px; font-weight: 500; margin-bottom: 6px; }
.form-group label .required { color: red; margin-left: 2px; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #d1d5db; font-size: 14px; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.2); outline: none; }
textarea { resize: vertical; }
.dark-mode .form-group input, .dark-mode .form-group select, .dark-mode .form-group textarea { background: #374151; color: #f3f4f6; border: 1px solid #6b7280; }
.form-actions { text-align: right; margin-top: 12px; }
.modal-actions { margin-top: 16px; display: flex; justify-content: flex-end; gap: 12px; }
.row-full { grid-column: 1 / -1; }
.switch-group { display: flex; align-items: center; gap: 10px; }
body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
.btn-cancel { background: #e53e3e; color: #fff; border-radius: 6px; padding: 6px 14px; border: none; cursor: pointer; transition: 0.2s; }
.custom-btn { background-color: #d4f5d4 !important; color: #000; border: 1px solid #a8e6a8; cursor: not-allowed; }
.btn-cancel:hover { background: #c53030; }
body.dark-mode table tbody tr:hover { background: #2b3443; }
</style>

{{-- ===================== BẢNG LOẠI KỲ THI ===================== --}}
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Loại Kỳ Thi</h1>
        <input type="text" id="searchExamType" placeholder="Tìm kiếm loại kỳ thi..." style="padding:8px 12px; border-radius:8px; border:1px solid #d1d5db;">
    </div>
    <div style="display:flex; gap:10px; margin-bottom:10px;">
        <button class="btn btn-primary" onclick="openExamTypeModal('add')">+ Thêm mới</button>
        <button id="deleteExamTypeBtn" class="btn btn-disabled" disabled>Xóa 0 mục</button>
    </div>
    <table>
        <thead>
        <tr>
            <th><input type="checkbox" id="checkAllExamType"></th>
            <th>Mã</th>
            <th>Tên Loại Kỳ Thi</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Ngày cập nhật</th>
            <th>Hiệu chỉnh</th>
        </tr>
        </thead>
        <tbody id="examTypeTable">
        @foreach($examTypes as $type)
            <tr>
                <td><input type="checkbox" class="row-check-exam-type" data-id="{{ $type['code'] }}"></td>
                <td>{{ $type['code'] }}</td>
                <td>{{ $type['name'] }}</td>
                <td>
                    @php $statusId = $type['status_id'] ?? null; @endphp
                    <span class="badge
                        @if($statusId == 1) bg-success
                        @elseif($statusId == 2) bg-danger
                        @else bg-secondary
                        @endif">
                        {{ $statusId == 1 ? 'Đang hoạt động' : ($statusId == 2 ? 'Không hoạt động' : 'Chưa xác định') }}
                    </span>
                </td>
                <td>{{ $type['created_at'] ?? '-' }}</td>
                <td>{{ $type['updated_at'] ?? '-' }}</td>
                <td><button class="action-icon" onclick="openExamTypeModal('edit','{{ $type['code'] }}','{{ $type['name'] }}','{{ $type['status_id'] ?? 1 }}')">⚙️</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-3">
        {{ $examTypes->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- ===================== BẢNG HÌNH THỨC THI ===================== --}}
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Hình Thức Thi</h1>
        <input type="text" id="searchExamForm" placeholder="Tìm kiếm hình thức thi..." style="padding:8px 12px; border-radius:8px; border:1px solid #d1d5db;">
    </div>
    <div style="display:flex; gap:10px; margin-bottom:10px;">
        <button class="btn btn-primary" onclick="openExamFormModal('add')">+ Thêm mới</button>
        <button id="deleteExamFormBtn" class="btn btn-disabled" disabled>Xóa 0 mục</button>
    </div>
    <table>
        <thead>
        <tr>
            <th><input type="checkbox" id="checkAllExamForm"></th>
            <th>Mã</th>
            <th>Tên Hình Thức Thi</th>
            <th>Ghi chú</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Ngày cập nhật</th>
            <th>Hiệu chỉnh</th>
        </tr>
        </thead>
        <tbody id="examFormTable">
        @foreach($examForms as $form)
            <tr>
                <td><input type="checkbox" class="row-check-exam-form" data-id="{{ $form['code'] }}"></td>
                <td>{{ $form['code'] }}</td>
                <td>{{ $form['name'] }}</td>
                <td>{{ $form['note'] ?? '' }}</td>
                <td>
                    @php $statusId = $form['status_id'] ?? null; @endphp
                    <span class="badge
                        @if($statusId == 1) bg-success
                        @elseif($statusId == 2) bg-danger
                        @else bg-secondary
                        @endif">
                        {{ $statusId == 1 ? 'Đang hoạt động' : ($statusId == 2 ? 'Không hoạt động' : 'Chưa xác định') }}
                    </span>
                </td>
                <td>{{ $form['created_at'] ?? '-' }}</td>
                <td>{{ $form['updated_at'] ?? '-' }}</td>
                <td><button class="action-icon" onclick="openExamFormModal('edit','{{ $form['code'] }}','{{ $form['name'] }}','{{ $form['note'] ?? '' }}','{{ $form['status_id'] ?? 1 }}')">⚙️</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-3">
        {{ $examForms->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- ===================== MODAL LOẠI KỲ THI ===================== --}}
<div id="examTypeModal" class="modal">
    <div class="modal-content">
        <h2 id="examTypeModalTitle">Thêm Loại Kỳ Thi</h2>
        <form id="examTypeFormModal" onsubmit="event.preventDefault(); saveExamType();">
            <input type="hidden" id="examTypeMode" value="add">
            <input type="hidden" id="examTypeId">
            <div class="form-group"><label>Mã</label><input type="text" id="examTypeCode" placeholder="vd: midterm" required></div>
            <div class="form-group"><label>Tên Loại Kỳ Thi</label><input type="text" id="examTypeName" required></div>
            <div class="form-group"><label>Trạng thái</label>
                <select id="examTypeStatus">
                    <option value="1">Đang hoạt động</option>
                    <option value="2">Không hoạt động</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeExamTypeModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

{{-- ===================== MODAL HÌNH THỨC THI ===================== --}}
<div id="examFormModal" class="modal">
    <div class="modal-content">
        <h2 id="examFormModalTitle">Thêm Hình Thức Thi</h2>
        <form id="examFormForm" onsubmit="event.preventDefault(); saveExamForm();">
            <input type="hidden" id="examFormMode" value="add">
            <input type="hidden" id="examFormId">
            <div class="form-group"><label>Mã</label><input type="text" id="examFormCode" placeholder="vd: onl/off/mix" required></div>
            <div class="form-group"><label>Tên Hình Thức Thi</label><input type="text" id="examFormName" required></div>
            <div class="form-group"><label>Ghi chú</label><textarea id="examFormNote" rows="3"></textarea></div>
            <div class="form-group"><label>Trạng thái</label>
                <select id="examFormStatus">
                    <option value="1">Đang hoạt động</option>
                    <option value="2">Không hoạt động</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeExamFormModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
/* ===== Search ===== */
document.getElementById('searchExamType').addEventListener('keyup', function(){
    const keyword = this.value.toLowerCase();
    document.querySelectorAll('#examTypeTable tr').forEach(row=>{
        const text = Array.from(row.querySelectorAll('td')).map(td=>td.textContent.toLowerCase()).join(' ');
        row.style.display = text.includes(keyword) ? '' : 'none';
    });
});
document.getElementById('searchExamForm').addEventListener('keyup', function(){
    const keyword = this.value.toLowerCase();
    document.querySelectorAll('#examFormTable tr').forEach(row=>{
        const text = Array.from(row.querySelectorAll('td')).map(td=>td.textContent.toLowerCase()).join(' ');
        row.style.display = text.includes(keyword) ? '' : 'none';
    });
});

/* ===== Utils ===== */
async function safeJson(res){
    const text = await res.text();
    try { return JSON.parse(text); } catch { return { success:false, message:'Phản hồi không phải JSON' }; }
}
const commonHeaders = {
    'Content-Type':'application/json',
    'Accept':'application/json',
    'X-Requested-With':'XMLHttpRequest',
    'X-CSRF-TOKEN':'{{ csrf_token() }}'
};

/* ===== CRUD: Loại kỳ thi ===== */
function openExamTypeModal(mode,id='',name='',status='1'){
    document.getElementById('examTypeMode').value = mode;
    document.getElementById('examTypeId').value   = id;      // mã cũ để dùng ở URL PUT
    document.getElementById('examTypeCode').value = id || '';
    document.getElementById('examTypeName').value = name || '';
    document.getElementById('examTypeStatus').value = status || '1';
    document.getElementById('examTypeModalTitle').textContent = mode==='add'?'Thêm Loại Kỳ Thi':'Sửa Loại Kỳ Thi';
    document.getElementById('examTypeModal').style.display='flex';
}
function closeExamTypeModal(){ document.getElementById('examTypeModal').style.display='none'; }

function saveExamType(){
    const mode = document.getElementById('examTypeMode').value;
    const oldCode = document.getElementById('examTypeId').value; // mã cũ
    const code = (document.getElementById('examTypeCode').value || '').trim() || ('exam_type_' + Date.now());
    const name = document.getElementById('examTypeName').value;
    const status_id = document.getElementById('examTypeStatus').value;

    const url = (mode === 'add')
      ? "{{ route('admin.thongtindotthi.storeConfig', ['type'=>'exam_types']) }}"
      : "{{ route('admin.thongtindotthi.updateConfig', ['type'=>'exam_types', 'code'=>'__CODE__']) }}".replace('__CODE__', encodeURIComponent(oldCode));

    const method = (mode === 'add') ? 'POST' : 'PUT';

    fetch(url, { method, headers: commonHeaders, body: JSON.stringify({ code, name, status_id }) })
      .then(safeJson)
      .then(d => { if (d.success) location.reload(); else alert(d.message || 'Lưu thất bại'); })
      .catch(()=>alert('Có lỗi xảy ra'));
}

/* ===== CRUD: Hình thức thi ===== */
function openExamFormModal(mode, id='', name='', note='', status='1'){
    document.getElementById('examFormMode').value = mode;
    document.getElementById('examFormId').value   = id;      // mã cũ
    document.getElementById('examFormCode').value = id || '';
    document.getElementById('examFormName').value = name || '';
    document.getElementById('examFormNote').value = note || '';
    document.getElementById('examFormStatus').value = status || '1';
    document.getElementById('examFormModalTitle').textContent = mode==='add'?'Thêm Hình Thức Thi':'Sửa Hình Thức Thi';
    document.getElementById('examFormModal').style.display='flex';
}
function closeExamFormModal(){ document.getElementById('examFormModal').style.display='none'; }

function saveExamForm(){
    const mode = document.getElementById('examFormMode').value;
    const oldCode = document.getElementById('examFormId').value; // mã cũ
    const code = (document.getElementById('examFormCode').value || '').trim() || ('exam_form_' + Date.now());
    const name = document.getElementById('examFormName').value;
    const note = document.getElementById('examFormNote').value;
    const status_id = document.getElementById('examFormStatus').value;

    const url = (mode === 'add')
      ? "{{ route('admin.thongtindotthi.storeConfig', ['type'=>'exam_forms']) }}"
      : "{{ route('admin.thongtindotthi.updateConfig', ['type'=>'exam_forms', 'code'=>'__CODE__']) }}".replace('__CODE__', encodeURIComponent(oldCode));

    const method = (mode === 'add') ? 'POST' : 'PUT';

    fetch(url, { method, headers: commonHeaders, body: JSON.stringify({ code, name, note, status_id }) })
      .then(safeJson)
      .then(d => { if (d.success) location.reload(); else alert(d.message || 'Lưu thất bại'); })
      .catch(()=>alert('Có lỗi xảy ra'));
}

/* ===== Xóa nhiều ===== */
function setupBulkDelete(tableSelector, checkAllSelector, rowCheckboxSelector, deleteBtnSelector, deleteUrl) {
    const checkAll = document.getElementById(checkAllSelector);
    const deleteBtn = document.getElementById(deleteBtnSelector);
    const tableRows = document.querySelectorAll(`#${tableSelector} .${rowCheckboxSelector}`);

    function updateDeleteBtn() {
        const checkedCount = document.querySelectorAll(`#${tableSelector} .${rowCheckboxSelector}:checked`).length;
        deleteBtn.textContent = `Xóa ${checkedCount} mục`;
        deleteBtn.disabled = checkedCount === 0;
        deleteBtn.classList.toggle('btn-disabled', checkedCount === 0);
    }

    checkAll.addEventListener('change', () => {
        tableRows.forEach(row => row.checked = checkAll.checked);
        updateDeleteBtn();
    });

    tableRows.forEach(row => {
        row.addEventListener('change', () => {
            const allChecked = Array.from(tableRows).every(r => r.checked);
            checkAll.checked = allChecked;
            updateDeleteBtn();
        });
    });

    deleteBtn.addEventListener('click', () => {
        const ids = Array.from(document.querySelectorAll(`#${tableSelector} .${rowCheckboxSelector}:checked`)).map(r => r.dataset.id);
        if(ids.length === 0) return;
        if(!confirm(`Bạn có chắc chắn muốn xóa ${ids.length} mục?`)) return;

        fetch(deleteUrl, {
            method:'POST',
            headers: commonHeaders,
            body: JSON.stringify({ids})
        })
        .then(safeJson)
        .then(d => { if(d.success) location.reload(); else alert(d.message || 'Xóa thất bại'); })
        .catch(()=>alert('Có lỗi xảy ra'));
    });
}

setupBulkDelete('examTypeTable', 'checkAllExamType', 'row-check-exam-type', 'deleteExamTypeBtn', "{{ route('admin.thongtindotthi.delete', ['type'=>'exam_types']) }}");
setupBulkDelete('examFormTable', 'checkAllExamForm', 'row-check-exam-form', 'deleteExamFormBtn', "{{ route('admin.thongtindotthi.delete', ['type'=>'exam_forms']) }}");
</script>
@endsection
