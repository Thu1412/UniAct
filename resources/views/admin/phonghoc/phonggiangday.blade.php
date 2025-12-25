@extends('layouts.app')

@section('title', 'Phòng Giảng Dạy')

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
    .btn-danger { background: #ef4444; color: #fff; }
    .btn-danger:hover { background: #dc2626; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    .status.active { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: 500; color: #22c55e; background: rgba(34,197,94,0.1); border: 1px solid #22c55e; }
    .status.inactive { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 13px; font-weight: 500; color: #ef4444; background: rgba(239,68,68,0.1); border: 1px solid #ef4444; }

    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    table th, table td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: center; font-size: 14px; vertical-align: middle; }
    table th { background: #f1f5f9; font-weight: 600; text-align: center; }

    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }

    tbody tr:hover { background-color: #f3f4f6; }
    body.dark-mode table tbody tr:hover { background: #2b3443; }

    /* Modal */
    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
    .modal-content { background: #fff; border-radius: 12px; padding: 20px; width: 520px; max-width: 92%; box-shadow: 0 6px 12px rgba(0,0,0,0.15); animation: fadeIn 0.3s ease; }
    .dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    .form-group { display: flex; flex-direction: column; margin-bottom: 12px; }
    .form-group label { font-size: 14px; font-weight: 500; margin-bottom: 6px; }
    .form-group select, .form-group input { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #d1d5db; }
    .dark-mode .form-group select, .dark-mode .form-group input { background: #374151; color: #f3f4f6; border: 1px solid #6b7280; }
    .form-actions { margin-top: 16px; display: flex; justify-content: flex-end; gap: 12px; }

    body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }
</style>

<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Phòng Giảng Dạy</h1>
        <input type="text" id="searchInput" placeholder="🔍 Tìm kiếm phòng..."
               style="padding:8px 12px; border-radius:8px; border:1px solid #d1d5db;">
    </div>

    <div style="display:flex; gap:10px; margin-bottom:15px; flex-wrap: wrap;">
        <button class="btn btn-primary" onclick="openAssignModal()">➕ Thêm phòng giảng dạy</button>

        {{-- ✅ BỎ GÁN: set category='' (KHÔNG NULL) --}}
        <button id="deleteRoomBtn" class="btn btn-disabled" disabled>🗑️ Xóa 0 mục</button>

        <button class="btn btn-primary" onclick="openAutoCreateModal()">⚙️ Tạo phòng tự động</button>
    </div>

    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="checkAllRoom"></th>
                <th>Tên Phòng</th>
                <th>Loại</th>
                <th>Sức chứa</th>
                <th>Vị trí</th>
                <th>Trạng thái</th>
                <th>Ngày cập nhật</th>
                <th>Ngày tạo</th>
            </tr>
        </thead>
        <tbody id="roomTable">
            @foreach($lectureRooms as $room)
            <tr data-name="{{ strtolower($room->name) }}">
                <td><input type="checkbox" class="row-check-room" data-id="{{ $room->id }}"></td>
                <td>{{ $room->name }}</td>
                <td>{{ $room->type }}</td>
                <td>{{ $room->capacity }}</td>
                <td>{{ $room->location }}</td>
                <td>
                    <span class="status {{ $room->status_id == 1 ? 'active' : 'inactive' }}">
                        {{ $room->status_id == 1 ? 'Hoạt động' : 'Không hoạt động' }}
                    </span>
                </td>
                <td>{{ optional($room->updated_at)->format('d-m-Y') }}</td>
                <td>{{ optional($room->created_at)->format('d-m-Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- ================= Modal: ASSIGN phòng trống -> phòng học ================= --}}
<div id="assignModal" class="modal">
    <div class="modal-content">
        <h2>Thêm phòng giảng dạy</h2>

        <form id="assignForm" onsubmit="event.preventDefault(); assignRoom();">
            <div class="form-group">
                <label for="roomId">Chọn phòng*</label>
                <select id="roomId" required>
                    <option value="">-- Chọn phòng --</option>
                    @foreach($availableRooms as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
                
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Lưu</button>
                <button type="button" class="btn btn-secondary" onclick="closeAssignModal()">Hủy</button>
            </div>
        </form>
    </div>
</div>

{{-- ================= Modal: AUTO CREATE ================= --}}
<div id="autoCreateModal" class="modal">
    <div class="modal-content">
        <h2>Tạo phòng giảng dạy tự động</h2>
        <form id="autoCreateForm" onsubmit="event.preventDefault(); autoCreateRooms();">
            <div class="form-group">
                <label for="autoRoomCount">Số lượng phòng cần tạo *</label>
                <input type="number" id="autoRoomCount" min="1" placeholder="VD: 10" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Thực hiện</button>
                <button type="button" class="btn btn-secondary" onclick="closeAutoCreateModal()">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // ================= MODAL ASSIGN =================
    window.openAssignModal = function () {
        const modal = document.getElementById('assignModal');
        const form  = document.getElementById('assignForm');
        if (form) form.reset();
        modal.style.display = 'flex';
    };
    window.closeAssignModal = function () {
        document.getElementById('assignModal').style.display = 'none';
    };

    // ✅ Assign: phòng trống -> category='hoc'
    window.assignRoom = function () {
        const room_id = Number(document.getElementById('roomId').value || 0);
        if (!room_id) return alert("⚠️ Vui lòng chọn phòng!");

        fetch(`{{ route('admin.phonghoc.phonggiangday.assign') }}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ room_id })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message || "✅ Đã gán phòng học!");
                closeAssignModal();
                location.reload();
            } else {
                alert("❌ " + (data.message || "Không gán được phòng!"));
            }
        })
        .catch(err => {
            console.error(err);
            alert("⚠️ Lỗi khi gán phòng. Kiểm tra console!");
        });
    };

    // ================= MODAL AUTO CREATE =================
    window.openAutoCreateModal = function () {
        const modal = document.getElementById('autoCreateModal');
        const form = document.getElementById('autoCreateForm');
        if (form) form.reset();
        modal.style.display = 'flex';
    };
    window.closeAutoCreateModal = function () {
        document.getElementById('autoCreateModal').style.display = 'none';
    };

    window.autoCreateRooms = function () {
        const roomCount = Number(document.getElementById('autoRoomCount').value);

        if (!roomCount || roomCount <= 0) return alert("⚠️ Vui lòng nhập số lượng phòng hợp lệ!");
        if (!confirm(`⚙️ Bạn có chắc muốn tạo tự động ${roomCount} phòng?`)) return;

        fetch(`{{ route('admin.phonghoc.phonggiangday.autoCreate') }}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ room_count: roomCount })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message || "✅ Đã tạo phòng tự động thành công!");
                closeAutoCreateModal();
                location.reload();
            } else {
                alert("❌ " + (data.message || "Không thể tạo phòng tự động!"));
            }
        })
        .catch(err => {
            console.error('❌ Lỗi tạo phòng tự động:', err);
            alert("⚠️ Lỗi tạo phòng. Kiểm tra console!");
        });
    };

    // ================= SEARCH =================
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase();
            document.querySelectorAll('#roomTable tr').forEach(tr => {
                tr.style.display = (tr.dataset.name || '').includes(q) ? '' : 'none';
            });
        });
    }

    // ================= SELECT + UNASSIGN MULTIPLE =================
    const checkAllRoom  = document.getElementById('checkAllRoom');
    const deleteRoomBtn = document.getElementById('deleteRoomBtn');

    function getSelectedIds() {
        return Array.from(document.querySelectorAll('.row-check-room:checked'))
            .map(cb => Number(cb.dataset.id))
            .filter(Boolean);
    }

    function setBtnState(btn, enabled, text) {
        btn.disabled = !enabled;
        btn.textContent = text;
        btn.classList.toggle('btn-disabled', !enabled);
        btn.classList.toggle('btn-danger', enabled);
    }

    function updateActionButtons() {
        const n = getSelectedIds().length;
        setBtnState(deleteRoomBtn, n > 0, `🗑️ Xóa ${n} mục`);
    }

    if (checkAllRoom) {
        checkAllRoom.addEventListener('change', function() {
            document.querySelectorAll('.row-check-room').forEach(cb => cb.checked = this.checked);
            updateActionButtons();
        });
    }

    document.querySelectorAll('.row-check-room').forEach(cb => {
        cb.addEventListener('change', updateActionButtons);
    });

    // ✅ Xóa = BỎ GÁN: set category=''
    if (deleteRoomBtn) {
        deleteRoomBtn.addEventListener('click', function() {
            const ids = getSelectedIds();
            if (!ids.length) return;

            if (!confirm(`Hủy ${ids.length} phòng khỏi danh sách giảng dạy?\n`)) return;

            fetch(`{{ route('admin.phonghoc.phonggiangday.unassignMultiple') }}`, {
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
                    alert(data.message || "✅ Đã bỏ gán thành công!");
                    location.reload();
                } else {
                    alert("❌ " + (data.message || "Không thể bỏ gán!"));
                }
            })
            .catch(err => {
                console.error('❌ Lỗi bỏ gán:', err);
                alert("⚠️ Lỗi bỏ gán. Kiểm tra console!");
            });
        });
    }

    updateActionButtons();
});
</script>

@endsection
