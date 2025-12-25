@extends('layouts.app')

@section('content')
<style>
    .pagination-wrapper {
        margin-top: 12px;
        display: flex;
        justify-content: flex-end;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f9fafb;
        margin: 0;
    }
    .dark-mode { background: #1f2937; color: #f3f4f6; }

    .container {
        max-width: 1200px;
        margin: 20px auto;
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    h1, h2 {
        font-weight: 600;
        color: #111827;
    }
    h1 { font-size: 22px; margin-bottom: 16px; }
    h2 { font-size: 18px; margin-top: 24px; margin-bottom: 12px; }
    .dark-mode h1, .dark-mode h2 { color: #f3f4f6; }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.2s;
        font-size: 14px;
    }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-primary:hover { background: #1d4ed8; }
    .btn-secondary { background: #f3f4f6; color: #111827; }
    .btn-secondary:hover { background: #e5e7eb; }
    .btn-disabled { background: #e5e7eb; color: #9ca3af; cursor: not-allowed; }

    .status {
        display:inline-block;
        padding:4px 10px;
        border-radius:12px;
        font-size:13px;
        font-weight:500;
    }
    .status.active {
        color:#22c55e;
        background:rgba(34,197,94,0.1);
        border:1px solid #22c55e;
    }
    .status.inactive {
        color:#ef4444;
        background:rgba(239,68,68,0.1);
        border:1px solid #ef4444;
    }

    table {
        width:100%;
        border-collapse:collapse;
        margin-top:8px;
    }
    table th, table td {
        padding:12px 10px;
        border-bottom:1px solid #e5e7eb;
        text-align:center;
        font-size:14px;
        vertical-align:middle;
    }
    table th {
        background:#f1f5f9;
        font-weight:600;
    }
    tbody tr:hover { background:rgba(148,163,184,.12); }

    .dark-mode table th { background:#374151; color:#f3f4f6; }
    .dark-mode table td { border-bottom:1px solid #374151; color:#f3f4f6; }
    .dark-mode tbody tr:hover { background:#2b3443; }

    .action-icon {
        background:none;
        border:none;
        font-size:18px;
        cursor:pointer;
    }

    .avatar {
        width:36px;
        height:36px;
        border-radius:999px;
        object-fit:cover;
        border:1px solid #e5e7eb;
    }
    .dark-mode .avatar { border-color:#374151; }

    body.modal-open { overflow: hidden; }

    .modal {
        display:none;
        position:fixed;
        top:0;
        left:0;
        width:100vw;
        height:100vh;
        background:rgba(0,0,0,0.5);
        justify-content:center;
        align-items:center;
        padding:16px;
        z-index:99999;
    }
    .modal.show { display:flex; }

    .modal-card {
        background:#fff;
        color:#111827;
        border-radius:14px;
        width:720px;
        max-width:95vw;
        max-height:90vh;
        box-shadow:0 16px 40px rgba(0,0,0,.2);
        overflow:hidden;
        display:flex;
        flex-direction:column;
        animation:fadeIn .25s ease;
        border:1px solid #e5e7eb;
        position:relative;
        z-index:100000;
    }
    .dark-mode .modal-card {
        background:#1f2937;
        color:#f3f4f6;
        border-color:#374151;
    }

    .modal-card.fullscreen {
        width:96vw;
        height:92vh;
        max-width:96vw;
        max-height:92vh;
        border-radius:10px;
    }

    @keyframes fadeIn {
        from { opacity:0; transform:translateY(8px); }
        to   { opacity:1; transform:translateY(0);   }
    }

    .modal-header {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:8px;
        padding:14px 16px;
        border-bottom:1px solid #e5e7eb;
        background:#f9fafb;
    }
    .dark-mode .modal-header {
        border-color:#374151;
        background:#111827;
    }

    .modal-title {
        font-size:18px;
        font-weight:800;
    }

    .modal-body {
        padding:16px;
        overflow:auto;
    }

    .modal-actions {
        display:flex;
        justify-content:flex-end;
        gap:12px;
        padding:12px 16px 16px 16px;
        border-top:1px solid #e5e7eb;
    }
    .dark-mode .modal-actions { border-color:#374151; }

    .icon-btn {
        background:transparent;
        border:1px solid #e5e7eb;
        color:#111827;
        border-radius:8px;
        height:34px;
        padding:0 10px;
        cursor:pointer;
        display:inline-flex;
        align-items:center;
        gap:8px;
        font-weight:600;
        font-size:13px;
    }
    .icon-btn:hover { background:#f3f4f6; }
    .dark-mode .icon-btn {
        border-color:#374151;
        color:#f3f4f6;
    }
    .dark-mode .icon-btn:hover { background:#374151; }

    .form-grid {
        display:grid;
        grid-template-columns:1fr 1fr;
        gap:14px;
    }
    .form-group {
        display:flex;
        flex-direction:column;
        gap:6px;
        margin-bottom:4px;
    }
    .form-group label {
        font-size:13px;
        font-weight:700;
    }
    .form-group .required {
        color:red;
        margin-left:2px;
    }
    .form-group input,
    .form-group select {
        width:100%;
        height:40px;
        padding:0 12px;
        border-radius:10px;
        border:1px solid #d1d5db;
        background:#fff;
        color:#111827;
        outline:none;
        transition:.2s;
        font-size:14px;
    }
    .form-group input:focus,
    .form-group select:focus {
        border-color:#2563eb;
        box-shadow:0 0 0 3px rgba(37,99,235,.25);
    }
    .dark-mode .form-group input,
    .dark-mode .form-group select {
        background:#374151;
        color:#f3f4f6;
        border:1px solid #6b7280;
    }
    .dark-mode .form-group input:focus,
    .dark-mode .form-group select:focus {
        border-color:#3b82f6;
        box-shadow:0 0 0 3px rgba(59,130,246,.28);
    }

    @media (max-width: 640px){
        .form-grid { grid-template-columns:1fr; }
    }
</style>

<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h1>Quản lý tài khoản</h1>
        <button onclick="openModal('addUserModal')" class="btn btn-primary">
            ➕ Thêm mới tài khoản
        </button>
    </div>

    {{-- ===== BẢNG 1: TRƯỞNG KHOA ===== --}}
    <h2>Tài khoản Trưởng khoa</h2>
    <table>
        <thead>
        <tr>
            <th>STT</th>
            <th>Avatar</th>
            <th>Tên</th>
            <th>Email</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Ngày cập nhật</th>
            <th style="width: 80px;">Hiệu chỉnh</th>
        </tr>
        </thead>
        <tbody>
        @forelse($truongkhoaUsers as $user)
            <tr>
                <td>{{ ($truongkhoaUsers->currentPage() - 1) * $truongkhoaUsers->perPage() + $loop->iteration }}</td>
                <td>
                    <img src="{{ $user->avatar ? asset($user->avatar) : asset('avatars/default.png') }}"
                         class="avatar" alt="avatar">
                </td>
                <td class="col-name">{{ $user->name }}</td>
                <td class="col-email">{{ $user->email }}</td>
                <td>
                    @if($user->status_id == 1)
                        <span class="status active">Hoạt động</span>
                    @else
                        <span class="status inactive">Không hoạt động</span>
                    @endif
                </td>
                <td>{{ optional($user->created_at)->format('Y-m-d') }}</td>
                <td>{{ optional($user->updated_at)->format('Y-m-d') }}</td>
                <td>
                    <button class="action-icon"
                            title="Sửa"
                            onclick="openEditModal(this)"
                            data-id="{{ $user->id }}"
                            data-role="{{ $user->role }}"
                            data-lecture_id="{{ $user->lecture_id }}"
                            data-name="{{ $user->name }}"
                            data-email="{{ $user->email }}"
                            data-user_type="{{ $user->user_type }}"
                            data-status_id="{{ $user->status_id }}">
                        ⚙️
                    </button>

                    <form action="{{ route('admin.taikhoan.destroy', $user->id) }}"
                          method="POST"
                          style="display:inline"
                          onsubmit="return confirm('Xác nhận xóa tài khoản {{ $user->email }} ?')">
                        @csrf
                        @method('DELETE')
                        <button class="action-icon" title="Xóa">🗑️</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">Không có tài khoản Trưởng khoa.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination-wrapper">
        {{ $truongkhoaUsers
            ->onEachSide(2)
            ->appends([
                'truongbomon_page' => $truongbomonUsers->currentPage(),
                'giangvien_page'   => $giangvienUsers->currentPage(),
            ])
            ->links('pagination::bootstrap-5') }}
    </div>

    {{-- ===== BẢNG 2: TRƯỞNG BỘ MÔN ===== --}}
    <h2>Tài khoản Bộ môn</h2>
    <table>
        <thead>
        <tr>
            <th>STT</th>
            <th>Avatar</th>
            <th>Tên</th>
            <th>Email</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Ngày cập nhật</th>
            <th style="width:80px;">Hiệu chỉnh</th>
        </tr>
        </thead>
        <tbody>
        @forelse($truongbomonUsers as $user)
            <tr>
                <td>{{ ($truongbomonUsers->currentPage() - 1) * $truongbomonUsers->perPage() + $loop->iteration }}</td>
                <td>
                    <img src="{{ $user->avatar ? asset($user->avatar) : asset('avatars/default.png') }}"
                         class="avatar" alt="avatar">
                </td>
                <td class="col-name">{{ $user->name }}</td>
                <td class="col-email">{{ $user->email }}</td>
                <td>
                    @if($user->status_id == 1)
                        <span class="status active">Hoạt động</span>
                    @else
                        <span class="status inactive">Không hoạt động</span>
                    @endif
                </td>
                <td>{{ optional($user->created_at)->format('Y-m-d') }}</td>
                <td>{{ optional($user->updated_at)->format('Y-m-d') }}</td>
                <td>
                    <button class="action-icon"
                            title="Sửa"
                            onclick="openEditModal(this)"
                            data-id="{{ $user->id }}"
                            data-role="{{ $user->role }}"
                            data-lecture_id="{{ $user->lecture_id }}"
                            data-name="{{ $user->name }}"
                            data-email="{{ $user->email }}"
                            data-user_type="{{ $user->user_type }}"
                            data-status_id="{{ $user->status_id }}">
                        ⚙️
                    </button>

                    <form action="{{ route('admin.taikhoan.destroy', $user->id) }}"
                          method="POST"
                          style="display:inline"
                          onsubmit="return confirm('Xác nhận xóa tài khoản {{ $user->email }} ?')">
                        @csrf
                        @method('DELETE')
                        <button class="action-icon" title="Xóa">🗑️</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">Không có tài khoản Trưởng bộ môn.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination-wrapper">
        {{ $truongbomonUsers
            ->onEachSide(2)
            ->appends([
                'truongkhoa_page' => $truongkhoaUsers->currentPage(),
                'giangvien_page'  => $giangvienUsers->currentPage(),
            ])
            ->links('pagination::bootstrap-5') }}
    </div>

    {{-- ===== BẢNG 3: GIẢNG VIÊN ===== --}}
    <h2>Tài khoản Giảng viên</h2>
    <table>
        <thead>
        <tr>
            <th>STT</th>
            <th>Avatar</th>
            <th>Tên</th>
            <th>Email</th>
            <th>Trạng thái</th>
            <th>Ngày tạo</th>
            <th>Ngày cập nhật</th>
            <th style="width:80px;">Hiệu chỉnh</th>
        </tr>
        </thead>
        <tbody>
        @forelse($giangvienUsers as $user)
            <tr>
                <td>{{ ($giangvienUsers->currentPage() - 1) * $giangvienUsers->perPage() + $loop->iteration }}</td>
                <td>
                    <img src="{{ $user->avatar ? asset($user->avatar) : asset('avatars/default.png') }}"
                         class="avatar" alt="avatar">
                </td>
                <td class="col-name">{{ $user->name }}</td>
                <td class="col-email">{{ $user->email }}</td>
                <td>
                    @if($user->status_id == 1)
                        <span class="status active">Hoạt động</span>
                    @else
                        <span class="status inactive">Không hoạt động</span>
                    @endif
                </td>
                <td>{{ optional($user->created_at)->format('Y-m-d') }}</td>
                <td>{{ optional($user->updated_at)->format('Y-m-d') }}</td>
                <td>
                    <button class="action-icon"
                            title="Sửa"
                            onclick="openEditModal(this)"
                            data-id="{{ $user->id }}"
                            data-role="{{ $user->role }}"
                            data-lecture_id="{{ $user->lecture_id }}"
                            data-name="{{ $user->name }}"
                            data-email="{{ $user->email }}"
                            data-user_type="{{ $user->user_type }}"
                            data-status_id="{{ $user->status_id }}">
                        ⚙️
                    </button>

                    <form action="{{ route('admin.taikhoan.destroy', $user->id) }}"
                          method="POST"
                          style="display:inline"
                          onsubmit="return confirm('Xác nhận xóa tài khoản {{ $user->email }} ?')">
                        @csrf
                        @method('DELETE')
                        <button class="action-icon" title="Xóa">🗑️</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">Không có tài khoản Giảng viên.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination-wrapper">
        {{ $giangvienUsers
            ->onEachSide(2)
            ->appends([
                'truongkhoa_page'  => $truongkhoaUsers->currentPage(),
                'truongbomon_page' => $truongbomonUsers->currentPage(),
            ])
            ->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- ===== MODAL THÊM & SỬA ===== --}}
<div id="addUserModal" class="modal" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="add-title">
        <div class="modal-header">
            <div class="modal-title" id="add-title">Thêm mới tài khoản</div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="icon-btn" onclick="toggleFullscreen('addUserModal')">⛶ Phóng to</button>
                <button type="button" class="icon-btn" onclick="closeModal('addUserModal')">✕ Đóng</button>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.taikhoan.store') }}">
            @csrf
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="role">Vai trò <span class="required">*</span></label>
                        <select name="role" id="role" required>
                            <option value="">-- Chọn role --</option>
                            <option value="truongkhoa">Trưởng khoa</option>
                            <option value="truongbomon">Trưởng bộ môn</option>
                            <option value="giangvien">Giảng viên</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="lecture_id">Giảng viên (ID)</label>
                        <input type="number" name="lecture_id" id="lecture_id" placeholder="ID giảng viên">
                    </div>
                    <div class="form-group">
                        <label for="name">Họ và tên <span class="required">*</span></label>
                        <input type="text" name="name" id="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" name="email" id="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Mật khẩu <span class="required">*</span></label>
                        <input type="password" name="password" id="password" required>
                    </div>
                    <div class="form-group">
                        <label for="user_type">Loại tài khoản <span class="required">*</span></label>
                        <input type="text" name="user_type" id="user_type" placeholder="staff / admin / ..." required>
                    </div>
                    <div class="form-group">
                        <label for="status_id">Trạng thái <span class="required">*</span></label>
                        <select name="status_id" id="status_id" required>
                            <option value="1">Hoạt động</option>
                            <option value="0">Không hoạt động</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<div id="editUserModal" class="modal" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="edit-title">
        <div class="modal-header">
            <div class="modal-title" id="edit-title">Sửa tài khoản</div>
            <div style="display:flex; gap:8px;">
                <button type="button" class="icon-btn" onclick="toggleFullscreen('editUserModal')">⛶ Phóng to</button>
                <button type="button" class="icon-btn" onclick="closeModal('editUserModal')">✕ Đóng</button>
            </div>
        </div>
        <form id="editForm" method="POST" action="#">
            @csrf
            @method('PUT')
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_role">Vai trò <span class="required">*</span></label>
                        <select name="role" id="edit_role" required>
                            <option value="truongkhoa">Trưởng khoa</option>
                            <option value="truongbomon">Trưởng bộ môn</option>
                            <option value="giangvien">Giảng viên</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_lecture_id">Giảng viên (ID)</label>
                        <input type="number" name="lecture_id" id="edit_lecture_id" placeholder="ID giảng viên">
                    </div>
                    <div class="form-group">
                        <label for="edit_name">Họ và tên <span class="required">*</span></label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_email">Email <span class="required">*</span></label>
                        <input type="email" name="email" id="edit_email" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_user_type">Loại tài khoản <span class="required">*</span></label>
                        <input type="text" name="user_type" id="edit_user_type" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_status_id">Trạng thái <span class="required">*</span></label>
                        <select name="status_id" id="edit_status_id" required>
                            <option value="1">Hoạt động</option>
                            <option value="0">Không hoạt động</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const m = document.getElementById(id);
        if (!m) return;
        m.classList.add('show');
        m.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
    }

    function closeModal(id) {
        const m = document.getElementById(id);
        if (!m) return;
        m.classList.remove('show');
        m.setAttribute('aria-hidden', 'true');
        const card = m.querySelector('.modal-card');
        if (card) card.classList.remove('fullscreen');

        const anyOpen = document.querySelector('.modal.show');
        if (!anyOpen) {
            document.body.classList.remove('modal-open');
        }
    }

    document.addEventListener('click', function (e) {
        const modal = e.target.closest('.modal');
        if (modal && e.target === modal) {
            closeModal(modal.id);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.show').forEach(m => closeModal(m.id));
        }
    });

    function toggleFullscreen(id) {
        const card = document.querySelector('#' + id + ' .modal-card');
        if (card) card.classList.toggle('fullscreen');
    }

    function getUpdateUrl(id) {
        return "{{ url('admin/taikhoan') }}/" + id;
    }

    function openEditModal(btn) {
        const id = btn.getAttribute('data-id');
        if (!id) return;

        const form = document.getElementById('editForm');
        form.setAttribute('action', getUpdateUrl(id));

        document.getElementById('edit_role').value       = btn.getAttribute('data-role') || '';
        document.getElementById('edit_lecture_id').value = btn.getAttribute('data-lecture_id') || '';
        document.getElementById('edit_name').value       = btn.getAttribute('data-name') || '';
        document.getElementById('edit_email').value      = btn.getAttribute('data-email') || '';
        document.getElementById('edit_user_type').value  = btn.getAttribute('data-user_type') || '';
        document.getElementById('edit_status_id').value  = btn.getAttribute('data-status_id') || '1';

        openModal('editUserModal');
    }
</script>
@endsection
