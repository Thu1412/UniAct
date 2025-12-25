@extends('layouts.app')

@section('title', 'Quản lý Phòng thi')

@section('content')
<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f9fafb; margin: 0; }
    .dark-mode { background: #1f2937; color: #f3f4f6; }
    .container { max-width: 1200px; margin: 20px auto; background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
    h1 { font-size: 22px; font-weight: 600; margin-bottom: 16px; color: #333; }
    .dark-mode h1 { color: #f3f4f6; }

    .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 500; transition: 0.2s; }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary { background: #f3f4f6; color: #111827; }
    .btn-secondary:hover { background: #e5e7eb; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    .status.active { display:inline-block; padding:4px 10px; border-radius:12px; font-size:13px; font-weight:500; color:#22c55e; background:rgba(34,197,94,0.1); border:1px solid #22c55e; }
    .status.inactive { display:inline-block; padding:4px 10px; border-radius:12px; font-size:13px; font-weight:500; color:#ef4444; background:rgba(239,68,68,0.1); border:1px solid #ef4444; }

    table { width:100%; border-collapse:collapse; margin-top:16px; }
    table th, table td { padding:12px 10px; border-bottom:1px solid #e5e7eb; text-align:center; font-size:14px; vertical-align:middle; }
    table th { background:#f1f5f9; font-weight:600; }
    .dark-mode table th { background:#374151; color:#f3f4f6; }
    .dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }
    body.dark-mode table tbody tr:hover { background: #2b3443; }

    .action-icon { background:none; border:none; font-size:18px; cursor:pointer; }

    /* Modal */
    .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:1000; }
    .modal-content { background:#fff; border-radius:12px; padding:20px; width:560px; max-width:92%; box-shadow:0 6px 12px rgba(0,0,0,0.15); animation:fadeIn 0.3s ease; }
    @keyframes fadeIn { from{opacity:0;transform:translateY(-10px);} to{opacity:1;transform:translateY(0);} }
    .dark-mode .modal-content { background:#1f2937; color:#f3f4f6; }

    .modal-content h2 { margin-bottom:16px; font-size:20px; }

    .form-group { display:flex; flex-direction:column; margin-bottom:12px; }
    .form-group label { font-size:14px; font-weight:500; margin-bottom:6px; }
    .form-group input, .form-group select { width:100%; padding:10px; border-radius:8px; border:1px solid #d1d5db; }
    .dark-mode .form-group input, .dark-mode .form-group select { background:#374151; color:#f3f4f6; border:1px solid #6b7280; }

    .form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:12px; }

    body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
</style>

<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Quản lý Phòng thi</h1>
        <input type="text" id="searchInput" placeholder="🔍 Tìm kiếm Phòng thi..."
               style="padding:8px 12px; border-radius:8px; border:1px solid #d1d5db;">
    </div>

    <div style="display:flex; gap:10px; margin-bottom:15px;">
        <button class="btn btn-primary" onclick="openRoomModal()">➕ Thêm mới</button>
        <button id="deleteRoomBtn" class="btn btn-disabled" disabled>🗑 Xóa 0 mục</button>
        <button class="btn btn-primary" onclick="openAutoAssignModal()">⚙️ Xếp phòng thi tự động</button>
    </div>

    <table>
        <thead>
        <tr>
            <th><input type="checkbox" id="checkAllRoom"></th>
            <th>Tên Phòng</th>
            <th>Loại Phòng</th>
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
            <tr data-name="{{ strtolower($room->name) }}">
                <td><input type="checkbox" class="row-check-room" data-id="{{ $room->id }}"></td>
                <td>{{ $room->name }}</td>
                <td>{{ $room->type }}</td>
                <td>{{ $room->capacity }}</td>
                <td>{{ $room->location }}</td>
                <td>
                    <span class="status {{ $room->status_id==1?'active':'inactive' }}">
                        {{ $room->status_id==1?'Hoạt động':'Không hoạt động' }}
                    </span>
                </td>
                <td>{{ optional($room->updated_at)->format('d-m-Y') }}</td>
                <td>{{ optional($room->created_at)->format('d-m-Y') }}</td>
                <td>
                    <button class="action-icon" onclick="openRoomModal('edit', {{ $room->id }})">✏️</button>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<!-- Modal CRUD -->
<div id="roomCrudModal" class="modal">
    <div class="modal-content">
        <h2 id="roomModalTitle">Thêm phòng thi</h2>

        <form id="roomForm" onsubmit="event.preventDefault(); saveRoom();">
            <input type="hidden" id="roomId">

            <div class="form-group">
                <label for="roomSelect">Chọn phòng có sẵn *</label>
                <select id="roomSelect" required>
                    <option value="">-- Chọn phòng --</option>
                    @foreach($availableRoomsForSelect as $room)
                        <option value="{{ $room->id }}">
                            {{ $room->name }}
                        </option>
                    @endforeach
                </select>
                <small style="color:#6b7280; margin-top:6px;">
                    Chỉ hiện phòng trống (chưa gán phòng học/thi).
                </small>
            </div>

            {{-- ✅ BỎ 3 INPUT: Loại phòng / Sức chứa / Vị trí --}}

            <div class="form-group">
                <label for="examStart">Ngày bắt đầu *</label>
                <input type="datetime-local" id="examStart" required>
            </div>

            <div class="form-group">
                <label for="examEnd">Ngày kết thúc *</label>
                <input type="datetime-local" id="examEnd" required>
            </div>

            <div class="form-group">
                <label for="roomStatus">Trạng thái *</label>
                <select id="roomStatus" required>
                    <option value="1">Hoạt động</option>
                    <option value="0">Không hoạt động</option>
                </select>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu</button>
                <button type="button" class="btn btn-secondary" onclick="closeRoomModal()">Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal AUTO ASSIGN ROOMS -->
<div id="autoAssignModal" class="modal">
    <div class="modal-content">
        <h2>Xếp phòng thi tự động</h2>
        <form id="autoAssignForm" onsubmit="event.preventDefault(); autoAssignRooms();">
            <div class="form-group">
                <label for="autoRoomCount">Số lượng phòng cần xếp *</label>
                <input type="number" id="autoRoomCount" min="1" placeholder="VD: 5" required>
            </div>
            <div class="form-group">
                <label for="autoAssignDate">Ngày muốn xếp *</label>
                <input type="date" id="autoAssignDate" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Thực hiện</button>
                <button type="button" class="btn btn-secondary" onclick="closeAutoAssignModal()">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // =========================
    // 🔹 AUTO ASSIGN MODAL OPEN/CLOSE
    // =========================
    window.openAutoAssignModal = function () {
        const modal = document.getElementById('autoAssignModal');
        const form = document.getElementById('autoAssignForm');
        if (form) form.reset();
        modal.style.display = 'flex';
    };
    window.closeAutoAssignModal = function () {
        document.getElementById('autoAssignModal').style.display = 'none';
    };

    // =========================
    // 🔹 CRUD MODAL OPEN/CLOSE
    // =========================
    window.openRoomModal = function(mode='add', id=null) {
        const form = document.getElementById('roomForm');
        form.reset();

        document.getElementById('roomId').value = id ?? '';
        document.getElementById('roomModalTitle').innerText = (mode === 'edit' ? 'Sửa phòng thi' : 'Thêm phòng thi');
        document.getElementById('roomCrudModal').style.display = 'flex';

        if (mode === 'edit' && id) {
            fetch(`{{ url('admin/phongthi') }}/${id}`, { headers: { 'Accept': 'application/json' }})
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const r = data.room;
                        document.getElementById('roomSelect').value = r.id; // r.id = room_id
                        document.getElementById('examStart').value = r.exam_start || '';
                        document.getElementById('examEnd').value = r.exam_end || '';
                        document.getElementById('roomStatus').value = r.status_id;
                    } else {
                        alert("❌ " + (data.message || "Không tải được dữ liệu phòng thi"));
                    }
                })
                .catch(err => {
                    console.error('❌ Lỗi tải dữ liệu phòng:', err);
                    alert("⚠️ Lỗi tải dữ liệu phòng. Kiểm tra console!");
                });
        }
    };

    window.closeRoomModal = function() {
        document.getElementById('roomCrudModal').style.display = 'none';
    };

    // =========================
    // 🔹 SAVE ROOM
    // =========================
    window.saveRoom = function() {
        const id        = document.getElementById('roomId').value;
        const room_id   = document.getElementById('roomSelect').value;
        const exam_start= document.getElementById('examStart').value;
        const exam_end  = document.getElementById('examEnd').value;
        const status_id = document.getElementById('roomStatus').value;

        if (!room_id) return alert("⚠️ Vui lòng chọn phòng!");
        if (new Date(exam_end) <= new Date(exam_start)) {
            alert("⏰ Ngày kết thúc phải sau ngày bắt đầu!");
            return;
        }

        fetch(`{{ route('admin.phongthi.store') }}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ id, room_id, exam_start, exam_end, status_id })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert("✅ Lưu phòng thi thành công!");
                location.reload();
            } else {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : "Lỗi không xác định");
                alert("❌ " + msg);
            }
        })
        .catch(err => {
            console.error('❌ Lỗi lưu phòng:', err);
            alert("⚠️ Lỗi lưu phòng. Kiểm tra console!");
        });
    };

    // =========================
    // 🔹 SEARCH ROOM
    // =========================
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('#roomTable tr').forEach(tr => {
                tr.style.display = (tr.dataset.name || '').includes(q) ? '' : 'none';
            });
        });
    }

    // =========================
    // 🔹 AUTO ASSIGN
    // =========================
    window.autoAssignRooms = function() {
        const roomCount = Number(document.getElementById('autoRoomCount').value || 0);
        const assignDate = document.getElementById('autoAssignDate').value;

        if (!roomCount || roomCount <= 0) return alert("⚠️ Vui lòng nhập số lượng phòng hợp lệ!");
        if (!assignDate) return alert("⚠️ Vui lòng chọn ngày muốn xếp phòng!");
        if (!confirm(`⚙️ Xếp tự động ${roomCount} phòng cho ngày ${assignDate}?`)) return;

        fetch(`{{ route('admin.phongthi.autoAssign') }}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ room_count: roomCount, assign_date: assignDate })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message || "✅ Xếp phòng thi tự động thành công!");
                closeAutoAssignModal();
                location.reload();
            } else {
                alert("❌ " + (data.message || "Không thể xếp phòng thi tự động!"));
            }
        })
        .catch(err => {
            console.error('❌ Lỗi xếp phòng thi:', err);
            alert("❌ Đã xảy ra lỗi khi xếp phòng thi!");
        });
    };

    // =========================
    // 🔹 DELETE MULTIPLE
    // =========================
    const checkAllRoom = document.getElementById('checkAllRoom');
    const deleteRoomBtn = document.getElementById('deleteRoomBtn');

    function updateDeleteRoomBtn() {
        const n = document.querySelectorAll('.row-check-room:checked').length;
        if (!deleteRoomBtn) return;
        deleteRoomBtn.disabled = n === 0;
        deleteRoomBtn.textContent = `🗑 Xóa ${n} mục`;
        deleteRoomBtn.classList.toggle('btn-disabled', n === 0);
        deleteRoomBtn.classList.toggle('btn-secondary', n > 0);
    }

    if (checkAllRoom) {
        checkAllRoom.addEventListener('change', function() {
            document.querySelectorAll('.row-check-room').forEach(cb => cb.checked = this.checked);
            updateDeleteRoomBtn();
        });
    }
    document.querySelectorAll('.row-check-room').forEach(cb => {
        cb.addEventListener('change', updateDeleteRoomBtn);
    });

    if (deleteRoomBtn) {
        deleteRoomBtn.addEventListener('click', function() {
            const ids = Array.from(document.querySelectorAll('.row-check-room:checked')).map(cb => cb.dataset.id);
            if (!ids.length || !confirm(`🗑 Bạn có chắc muốn xóa ${ids.length} phòng thi?`)) return;

            fetch(`{{ route('admin.phongthi.destroyMultiple') }}`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ ids })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert("✅ Đã xóa thành công!");
                    location.reload();
                } else {
                    alert("❌ " + (data.message || "Không thể xóa phòng thi!"));
                }
            })
            .catch(err => {
                console.error('❌ Lỗi xóa phòng:', err);
                alert("⚠️ Lỗi xóa phòng. Kiểm tra console!");
            });
        });
    }

    updateDeleteRoomBtn();
});
</script>

@endsection
