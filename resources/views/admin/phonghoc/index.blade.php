@extends('layouts.app')

@section('title', 'Quản lý Phòng học / Lớp học')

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
    .tag {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 500;
        color: #fff;
    }

    .btn-primary { background: #2563eb; color: #fff; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary { background: #f3f4f6; color: #111827; }
    .btn-secondary:hover { background: #e5e7eb; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    .tag-primary { background-color: #2563eb; }  
    .tag-green { background-color: #22c55e; }   
    .tag-blue { background-color: #3b82f6; }    
    .tag-gray { background-color: #6b7280; } 
.status.active {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
    color: #22c55e;
    background: rgba(34,197,94,0.1);
    border: 1px solid #22c55e;
}

.status.inactive {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
    color: #ef4444;
    background: rgba(239,68,68,0.1);
    border: 1px solid #ef4444;
}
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
    table th {
        background: #f1f5f9;
        font-weight: 600;
        text-align: center;
    }

    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }

    .action-icon { background: none; border: none; font-size: 18px; cursor: pointer; }

    /* ===== Overlay Modal ===== */
    .modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
        z-index: 1000;
    }

    .modal-content {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        width: 600px;
        max-width: 90%;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        animation: fadeIn 0.3s ease;
    }

    .dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    .modal-content h2 { margin-bottom: 16px; font-size: 20px; }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 12px;
    }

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

    .form-actions {
        margin-top: 16px;
        display: flex;
        justify-content: flex-end;
        gap: 12px;
    }

    body.dark-mode .container {
        background: #2c2c3e;
        color: #f1f1f1;
        box-shadow: 0 6px 18px rgba(0,0,0,0.35);
    }
    body.dark-mode h1 { color: #f3f4f6; }
    body.dark-mode table { color: #e5e7eb; }
    body.dark-mode table th { background: #1f2937; color: #e5e7eb; border-bottom-color: #374151; }
    body.dark-mode table td { border-bottom-color: #374151; color: #f3f4f6; }
    body.dark-mode table tbody tr:hover { background: #2b3443; }
    tbody tr:hover { background-color: #f3f4f6; }
    body.dark-mode .action-icon { color: #e5e7eb; }
    body.dark-mode .btn-secondary { background: #374151; color: #e5e7eb; }
    body.dark-mode .btn-secondary:hover { background: #4b5563; }
    body.dark-mode .status.active { background: rgba(34,197,94,.15); color: #22c55e; }
    body.dark-mode .status.inactive { background: rgba(239,68,68,.15); color: #ef4444; }
    body.dark-mode .modal-content { background: #2c2c3e; color: #f1f1f1; border: 1px solid #3b3b52; }
    body.dark-mode .form-group label { color: #e5e7eb; }
    body.dark-mode .form-group input, body.dark-mode .form-group select { background: #1f2937; color: #e5e7eb; border-color: #4b5563; }
    body.dark-mode .form-group input::placeholder { color: #9ca3af; }
    body.dark-mode .form-group input:focus, body.dark-mode .form-group select:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96,165,250,.2); }
</style>
<div class="container">
    <div id="notification" style="position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); padding:16px 24px; border-radius:12px; display:none; font-weight:600; font-size:16px; z-index:9999;"></div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Phòng học / Lớp học</h1>
        <input type="text" id="searchInput" placeholder="Tìm kiếm Phòng học..." style="width:250px; padding:8px 12px; border-radius:8px; border:1px solid #d1d5db;">
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
        <button class="btn btn-primary" onclick="openModal('add')">+ Thêm mới</button>
        <button id="deleteBtn" class="btn btn-disabled" disabled>Xóa 0 mục</button>
    </div>

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAll"></th>
                <th>Tên Phòng</th>
                <th>Loại</th>
                <th>Sức chứa</th>
                <th>Vị trí</th>
                <th>Trạng thái</th>
                <th>Ngày cập nhật</th>
                <th>Ngày tạo</th>
                <th>Hiệu chỉnh</th>
            </tr>
        </thead>
        <tbody id="roomTable">
            @foreach($rooms as $room)
            <tr>
                <td><input type="checkbox" class="row-check" data-id="{{ $room->id }}"></td>
                <td>{{ $room->name }}</td>
                <td>{{ $room->type }}</td>
                <td>{{ $room->capacity }}</td>
                <td>{{ $room->location }}</td>
                <td><span class="status {{ $room->status_id==1?'active':'inactive' }}">{{ $room->status_id==1?'Hoạt động':'Không hoạt động' }}</span></td>
                <td>{{ $room->updated_at->format('d-m-Y') }}</td>
                <td>{{ $room->created_at->format('d-m-Y') }}</td>
                <td>
                    <button class="action-icon" onclick="openModal('edit','{{ $room->name }}','{{ $room->type }}','{{ $room->capacity }}','{{ $room->location }}','{{ $room->status_id }}','{{ $room->id }}')">⚙️</button>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-3">{{ $rooms->links('pagination::bootstrap-5') }}</div>
</div>

<!-- Modal -->
<div id="roomModal" class="modal">
    <div class="modal-content">
        <h2 id="modalTitle">Thêm Phòng Học</h2>
        <form id="roomForm" onsubmit="event.preventDefault(); saveRoom();">
            <input type="hidden" id="roomId">
            <div class="form-group">
                <label for="roomName">Tên Phòng *</label>
                <input type="text" id="roomName" required placeholder="Nhập tên phòng">
            </div>
            <div class="form-group">
                <label for="roomType">Loại *</label>
                <input type="text" id="roomType" required placeholder="Nhập loại phòng">
            </div>
            <div class="form-group">
                <label for="roomCapacity">Sức chứa *</label>
                <input type="number" id="roomCapacity" required placeholder="Nhập sức chứa">
            </div>
            <div class="form-group">
                <label for="roomLocation">Vị trí *</label>
                <input type="text" id="roomLocation" required placeholder="Nhập vị trí">
            </div>
            <div class="form-group">
                <label for="roomStatus">Trạng thái *</label>
                <select id="roomStatus" required>
                    <option value="1">Hoạt động</option>
                    <option value="0">Không hoạt động</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<script>
// Hiển thị thông báo
function showNotification(msg,type='success'){
    const notif=document.getElementById('notification');
    notif.textContent=msg;
    notif.style.background = type==='success'?'#22c55e':'#ef4444';
    notif.style.display='block';
    setTimeout(()=>{ notif.style.display='none'; },3000);
}

// AJAX Lưu Phòng
function saveRoom(){
    const id=document.getElementById('roomId').value;
    const name=document.getElementById('roomName').value;
    const type=document.getElementById('roomType').value;
    const capacity=document.getElementById('roomCapacity').value;
    const location=document.getElementById('roomLocation').value;
    const status_id=document.getElementById('roomStatus').value;

    fetch("{{ route('admin.phonghoc.store') }}",{
        method:'POST',
        headers:{
            'Content-Type':'application/json',
            'X-CSRF-TOKEN':'{{ csrf_token() }}',
            'X-Requested-With':'XMLHttpRequest'
        },
        body: JSON.stringify({id,name,type,capacity,location,status_id})
    })
    .then(res=>res.json())
    .then(data => {
        if(data.success){
            closeModal();
            showNotification('Thành công!');
            const tbody = document.getElementById('roomTable');
            const r = data.room;
            const existingRow = document.querySelector(`.row-check[data-id='${r.id}']`)?.closest('tr');
            const rowHTML = `
                <td><input type="checkbox" class="row-check" data-id="${r.id}"></td>
                <td>${r.name}</td>
                <td>${r.type}</td>
                <td>${r.capacity}</td>
                <td>${r.location}</td>
                <td><span class="status ${r.status_id==1?'active':'inactive'}">${r.status_id==1?'Hoạt động':'Không hoạt động'}</span></td>
                <td>${r.updated_at}</td>
                <td>${r.created_at}</td>
                <td>
                    <button class="action-icon" onclick="openModal('edit','${r.name}','${r.type}','${r.capacity}','${r.location}','${r.status_id}','${r.id}')">⚙️</button>
                </td>
            `;
            if(existingRow){
                existingRow.innerHTML = rowHTML;
            } else {
                const tr = document.createElement('tr');
                tr.innerHTML = rowHTML;
                tbody.appendChild(tr);
            }
        } else if(data.errors){
            showNotification(Object.values(data.errors).flat().join(', '),'error');
        } else if(data.message){
            showNotification(data.message,'error');
        }
    })
    .catch(err=>{ console.error(err); showNotification('Lỗi xảy ra','error'); });
}

// Mở / Đóng Modal
function openModal(mode,name='',typeValue='',capacity='',location='',status_id='',id=''){
    const modal=document.getElementById('roomModal');
    const title=document.getElementById('modalTitle');
    const inputs={
        name: document.getElementById('roomName'),
        type: document.getElementById('roomType'),
        capacity: document.getElementById('roomCapacity'),
        location: document.getElementById('roomLocation'),
        status: document.getElementById('roomStatus'),
        id: document.getElementById('roomId')
    };
    if(mode==='add'){
        title.textContent='Thêm Phòng Học';
        inputs.name.value=''; inputs.type.value=''; inputs.capacity.value=''; inputs.location.value=''; inputs.status.value='1'; inputs.id.value='';
    } else {
        title.textContent='Sửa Phòng Học';
        inputs.name.value=name; inputs.type.value=typeValue; inputs.capacity.value=capacity; inputs.location.value=location; inputs.status.value=status_id; inputs.id.value=id;
    }
    modal.style.display='flex';
}
function closeModal(){ document.getElementById('roomModal').style.display='none'; }

// Check / Uncheck tất cả
document.getElementById('checkAll').addEventListener('change',function(){
    const checked = this.checked;
    document.querySelectorAll('.row-check').forEach(cb=>{
        cb.checked = checked;
    });
    updateDeleteBtn();
});
// Xóa nhiều phòng
document.getElementById('deleteBtn').addEventListener('click', function(){
    const ids = Array.from(document.querySelectorAll('.row-check:checked'))
                     .map(cb => cb.dataset.id);

    if(ids.length === 0) return;

    if(!confirm(`Bạn có chắc muốn xóa ${ids.length} phòng này?`)) return;

    fetch("{{ route('admin.phonghoc.destroyMultiple') }}",{
        method:'POST',
        headers:{
            'Content-Type':'application/json',
            'X-CSRF-TOKEN':'{{ csrf_token() }}'
        },
        body: JSON.stringify({ids})
    })
    .then(res => res.json())
    .then(data => {
        if(data.success){
            ids.forEach(id => {
                const row = document.querySelector(`.row-check[data-id='${id}']`)?.closest('tr');
                if(row) row.remove();
            });
            updateDeleteBtn();
            showNotification('Xóa thành công!');
        } else if(data.message){
            showNotification(data.message,'error');
        }
    })
    .catch(err=>{ console.error(err); showNotification('Lỗi khi xóa','error'); });
});

// Xóa 1 phòng riêng lẻ (nếu cần thêm nút trong table)
function deleteRoom(id){
    if(!confirm('Bạn có chắc muốn xóa phòng này?')) return;

    fetch(`{{ url('admin/phonghoc') }}/${id}`,{
        method:'DELETE',
        headers:{
            'Content-Type':'application/json',
            'X-CSRF-TOKEN':'{{ csrf_token() }}'
        }
    })
    .then(res=>res.json())
    .then(data=>{
        if(data.success){
            const row = document.querySelector(`.row-check[data-id='${id}']`)?.closest('tr');
            if(row) row.remove();
            updateDeleteBtn();
            showNotification('Xóa phòng thành công!');
        } else if(data.message){
            showNotification(data.message,'error');
        }
    })
    .catch(err=>{ console.error(err); showNotification('Lỗi khi xóa','error'); });
}

document.addEventListener('change',function(e){
    if(e.target.classList.contains('row-check')){
        updateDeleteBtn();
    }
});
function updateDeleteBtn(){
    const checkedCount = document.querySelectorAll('.row-check:checked').length;
    const btn = document.getElementById('deleteBtn');
    if(checkedCount>0){
        btn.classList.remove('btn-disabled');
        btn.disabled = false;
        btn.textContent = `Xóa ${checkedCount} mục`;
    } else {
        btn.classList.add('btn-disabled');
        btn.disabled = true;
        btn.textContent = 'Xóa 0 mục';
    }
}

// Tìm kiếm toàn bảng, không phân biệt hoa thường, bỏ dấu
function normalizeString(str) {
    return str
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
}
document.getElementById('searchInput').addEventListener('input', function(){
    const keyword = normalizeString(this.value);
    document.querySelectorAll('#roomTable tr').forEach(row=>{
        let match = false;
        row.querySelectorAll('td').forEach(cell=>{
            if(normalizeString(cell.textContent).includes(keyword)) match = true;
        });
        row.style.display = match ? '' : 'none';
    });
});
</script>
@endsection