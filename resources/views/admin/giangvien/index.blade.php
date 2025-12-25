@extends('layouts.app')

@section('title', 'Quản lý Giảng viên')

@section('content')
@php
    use Illuminate\Support\Str;
@endphp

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
    }
    table th {
        background: #f1f5f9;
        font-weight: 600;
        text-align: center;
    }

    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }

    .action-icon { background: none; border: none; font-size: 18px; cursor: pointer; }

    .modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgba(0,0,0,0.5);
    justify-content: center;
    align-items: center;
    z-index: 99999; /* đè lên mọi thứ trong layout */
}

.modal-content {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    width: 900px;
    max-width: 95%;
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    animation: fadeIn 0.3s ease;
    position: relative;
    z-index: 100000; /* đảm bảo nằm trên backdrop */
}


    .dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

    .modal-content h2 { margin-bottom: 16px; font-size: 20px; }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr; 
        gap: 30px;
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

    .form-group input,
    .form-group select {
        width: 100%;  
        padding: 12px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 15px;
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

    .create-acc-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .create-acc-header h3 {
        font-size: 18px;
        margin: 0;
    }

    .create-acc-search {
        position: relative;
        width: 260px;
    }

    .create-acc-search input {
        width: 100%;
        padding: 8px 10px 8px 30px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 14px;
    }

    .create-acc-search span {
        position: absolute;
        left: 8px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
        font-size: 13px;
    }

    .create-acc-body {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        max-height: 320px;
        overflow-y: auto;
        padding: 8px;
        background: #f9fafb;
    }

    .lecturer-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 8px;
        border-radius: 8px;
        margin-bottom: 4px;
        background: #ffffff;
        transition: background 0.2s, transform 0.1s;
    }

    .lecturer-item:hover {
        background: #eff6ff;
        transform: translateY(-1px);
    }

    .lecturer-main {
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .lecturer-name {
        font-weight: 600;
        font-size: 14px;
    }

    .lecturer-meta {
        font-size: 12px;
        color: #6b7280;
    }

    .lecturer-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        font-size: 11px;
    }

    .badge-small {
        padding: 2px 6px;
        border-radius: 999px;
        background: #e5e7eb;
        color: #374151;
    }

    .create-acc-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 12px;
        font-size: 13px;
    }

    .create-acc-footer-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .dark-mode .create-acc-body {
        background: #111827;
        border-color: #374151;
    }

    .dark-mode .lecturer-item {
        background: #1f2937;
    }

    .dark-mode .lecturer-item:hover {
        background: #111827;
    }

    .dark-mode .badge-small {
        background: #374151;
        color: #e5e7eb;
    }
    .action-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px;
    background: #f1f5f9;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-bottom: 20px;
    align-items: center;
    }

    .dark-mode .action-bar {
        background: #1f2937;
        border-color: #374151;
    }

    .btn-main {
        background: #16a34a;
        color: #fff;
        font-weight: 600;
    }

    .btn-main:hover {
        background: #15803d;
    }

    .custom-btn {
        font-weight: 500;
        border-radius: 8px;
    }

    .upload-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .upload-label {
        padding: 8px 14px;
        background: #e5e7eb;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        color: #374151;
        border: 1px solid #d1d5db;
    }

    .upload-label:hover {
        background: #d1d5db;
    }

    .upload-label input {
        display: none;
    }

    .btn-highlight {
        background: #3b82f6;
        color: white;
        font-weight: 600;
    }

    .btn-highlight:hover {
        background: #2563eb;
    }

    /* dark mode hỗ trợ */
    .dark-mode .upload-label {
        background: #374151;
        border-color: #4b5563;
        color: #f3f4f6;
    }
    .dark-mode .upload-label:hover {
        background: #4b5563;
    }

    body.dark-mode .modal-content { background: #2c2c3e; color: #f1f1f1; border: 1px solid #3b3b52; }
    body.dark-mode .form-group label { color: #e5e7eb; }
    body.dark-mode .form-group input, body.dark-mode .form-group select { background: #1f2937; color: #e5e7eb; border-color: #4b5563; }
    body.dark-mode .form-group input::placeholder { color: #9ca3af; }
    body.dark-mode .form-group input:focus, body.dark-mode .form-group select:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96,165,250,.2); }
</style>

<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="container">
    
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1>Giảng Viên</h1>
        <form method="GET" action="{{ route('admin.giangvien.index') }}" style="display:flex; gap:10px; align-items:center;">
    <select name="faculty_id" id="facultyFilter"
            style="padding:8px 12px; border:1px solid #d1d5db; border-radius:8px; min-width:240px;">
        <option value="">-- Tất cả khoa/viện --</option>
        @foreach($faculties as $f)
            <option value="{{ $f->id }}" {{ ($facultyId == $f->id) ? 'selected' : '' }}>
                {{ $f->faculty_name }}
            </option>
        @endforeach
    </select>

    <button type="submit" class="btn btn-secondary">Lọc</button>

    <a href="{{ route('admin.giangvien.index') }}" class="btn btn-secondary">
        Reset
    </a>
</form>
        <div style="position:relative; width:250px;">
            <span style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#9ca3af;">🔍</span>
            <input type="text" id="searchInput" placeholder="Tìm kiếm giảng viên..." style="width:100%; padding:8px 12px 8px 32px; border:1px solid #d1d5db; border-radius:8px; transition:all 0.3s;">
        </div>
    </div>

    <div class="action-bar">
    <button class="btn btn-main" onclick="openModal('add')">+ Thêm mới</button>

    <button id="deleteBtn" class="btn btn-danger custom-btn" disabled>
        Xóa 0 mục
    </button>

    <div class="upload-group">
        <label class="upload-label">
            Chọn file Excel
            <input type="file" name="file" form="importForm" accept=".xlsx,.xls" required>
        </label>

        <form id="importForm" action="{{ route('admin.giangvien.import') }}"
              method="POST" enctype="multipart/form-data">
            @csrf
            <button type="submit" class="btn btn-primary">📥 Import</button>
        </form>

        <a href="{{ route('admin.giangvien.export') }}" class="btn btn-secondary">
            📤 Export
        </a>
    </div>

    <button id="btn-create-lecturer-accounts" class="btn btn-highlight">
        Tạo tài khoản thủ công
    </button>

    <button id="btn-auto-create-accounts" class="btn btn-secondary custom-btn">
        Auto tạo tài khoản
    </button>
</div>


    {{-- Thông báo lỗi / thành công --}}
    @if(session('errors') && count(session('errors')) > 0)
        <div class="alert alert-warning" style="margin-top:15px;">
            <h5>⚠️ Một số dòng bị lỗi:</h5>
            <ul>
                @foreach(session('errors') as $error)
                    @if(is_array($error))
                        <li>Dòng {{ $error['row'] }}: {{ $error['message'] }}</li>
                    @else
                        <li>{{ $error }}</li>
                    @endif
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success" style="margin-top: 15px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Bảng dữ liệu -->
    <table>
        <thead>
            <tr>
                <th style="width:48px;"><input type="checkbox" id="checkAll"></th>
                <th>Mã GV</th>
                <th>Họ tên</th>
                <th>Học vị</th>
                <th>Email</th>
                <th>SĐT</th>
                <th>Bộ môn</th>
                <th>Trạng thái</th>
                <th>Hiệu chỉnh</th>
            </tr>
        </thead>
        <tbody id="GiangvienTable">
            @foreach ($lectures as $lecture)
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $lecture->id }}"></td>
                    <td>{{ $lecture->lecturer_code }}</td>
                    <td>{{ $lecture->full_name }}</td>
                    <td>{{ $lecture->degree }}</td>
                    <td>{{ $lecture->email }}</td>
                    <td>{{ $lecture->phone }}</td>
                    <td>{{ $lecture->department?->department_name }}</td>
                    <td>
                        @php
                            $statusId = $lecture->status?->id ?? null;
                        @endphp
                        <span class="badge 
                            @if($statusId == 8) bg-success       {{-- Đang công tác --}}
                            @elseif($statusId == 9) bg-danger   {{-- Tạm nghỉ --}}
                            @elseif($statusId == 10) bg-danger  {{-- Chuyển công tác --}}
                            @else bg-secondary                  {{-- Khác --}}
                            @endif">
                            {{ $lecture->status?->name ?? 'Chưa xác định' }}
                        </span>
                    </td>
                    <td>
                        <button class="action-icon" onclick='openModal("edit", @json($lecture))'>⚙️</button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="mt-3">
    {{ $lectures->links('pagination::bootstrap-5') }}
</div>

<!-- Modal thêm/sửa -->
<div id="giangvienModal" class="modal" style="display:none;">
    <div class="modal-dialog">
        <form id="giangvienForm" method="POST" action="{{ route('admin.giangvien.store') }}">
            @csrf
            <input type="hidden" name="id" id="giangvienId">

            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm/Sửa Giảng viên</h5>
                    <button type="button" class="btn-close" onclick="closeModal()"></button>
                </div>
                <div class="modal-body">
                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="form-group" style="display:flex; align-items:center; gap:10px;">
                                <label style="flex:1;">Mã Giảng viên <span class="required">*</span></label>
                                <input type="text" name="lecturer_code" id="lecturer_code" class="form-control" required style="flex:2;">
                            </div>
                            <div class="form-group">
                                <label>(Nhấn để lấy mã GV)<span class="required">*</span></label>
                                <button type="button" class="btn btn-secondary" onclick="generateLecturerCode()">Auto</button>
                            </div>
                            <div class="form-group">
                                <label>Họ tên <span class="required">*</span></label>
                                <input type="text" name="full_name" id="full_name" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Email <span class="required">*</span></label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Số điện thoại <span class="required">*</span></label>
                                <input type="text" name="phone" id="phone" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Học vị</label>
                                <input type="text" name="degree" id="degree" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>Bộ môn <span class="required">*</span></label>
                                <select name="department_id" id="department_id" class="form-control" required>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->department_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Trạng thái <span class="required">*</span></label>
                                <select name="status_id" id="status_id" class="form-control" required>
                                    <option value="8">Đang công tác</option>
                                    <option value="9">Tạm nghỉ</option>
                                    <option value="10">Chuyển công tác</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal chọn giảng viên để tạo tài khoản -->
<div id="createAccountModal" class="modal" style="display:none;">
    <div class="modal-content">
        <form id="createAccountForm">
            @csrf

            <div class="create-acc-header">
                <h3>Tạo tài khoản cho giảng viên</h3>
                <div class="create-acc-search">
                    <span>🔍</span>
                    <input 
                        type="text" 
                        id="searchLecturerInput" 
                        placeholder="Tìm theo tên, mã GV, email..."
                    >
                </div>
            </div>

            <div class="create-acc-body" id="createAccList">
                @php
                    $totalLecturers = count($lecturersCanCreateAccount ?? []);
                @endphp

                @forelse($lecturersCanCreateAccount ?? [] as $lec)
                    <label 
                        class="lecturer-item" 
                        data-search="{{ Str::lower(
                            ($lec->full_name ?? '') . ' ' .
                            ($lec->lecturer_code ?? '') . ' ' .
                            ($lec->email ?? '') . ' ' .
                            ($lec->department?->department_name ?? '')
                        ) }}"
                    >
                        <input 
                            type="checkbox" 
                            class="lecturer-checkbox" 
                            value="{{ $lec->id }}"
                            style="margin-right: 8px;"
                        >
                        <div class="lecturer-main">
                            <span class="lecturer-name">
                                {{ $lec->full_name }}
                            </span>
                            <span class="lecturer-meta">
                                {{ $lec->lecturer_code }} • {{ $lec->email }}
                            </span>
                            <div class="lecturer-tags">
                                <span class="badge-small">
                                    Bộ môn: {{ $lec->department?->department_name ?? 'Chưa cập nhật' }}
                                </span>
                                <span class="badge-small">
                                    Chưa có tài khoản
                                </span>
                            </div>
                        </div>
                    </label>
                @empty
                    <p style="padding: 8px; font-size: 14px;">
                        🎉 Tất cả giảng viên đã có tài khoản. Không còn ai cần tạo thêm.
                    </p>
                @endforelse
            </div>

            <div class="create-acc-footer">
                <div class="create-acc-footer-left">
                    <span id="lecturerTotal">
                        Tổng: {{ $totalLecturers }} giảng viên
                    </span>
                    <span id="lecturerSelected">
                        Đã chọn: 0
                    </span>
                    @if(($totalLecturers ?? 0) > 0)
                        <button 
                            type="button" 
                            class="btn btn-secondary" 
                            id="btnSelectAllLecturers"
                        >
                            Chọn tất cả
                        </button>
                    @endif
                </div>

                <div class="form-actions">
                    <button 
                        type="button" 
                        class="btn btn-secondary" 
                        id="btnCancelCreateAccount"
                    >
                        Đóng
                    </button>
                    <button 
                        type="submit" 
                        class="btn btn-primary" 
                        id="btnSubmitCreateAccount"
                        @if(($totalLecturers ?? 0) == 0) disabled @endif
                    >
                        Tạo 0 tài khoản
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // ================== Modal tạo account cho giảng viên (chọn tay) ==================
    const createAccountModal        = document.getElementById('createAccountModal');
    const btnOpenCreateAccounts     = document.getElementById('btn-create-lecturer-accounts');
    const btnCancelCreateAccount    = document.getElementById('btnCancelCreateAccount');
    const createAccountForm         = document.getElementById('createAccountForm');
    const searchLecturerInput       = document.getElementById('searchLecturerInput');
    const lecturerItems             = document.querySelectorAll('#createAccList .lecturer-item');
    const lecturerCheckboxes        = document.querySelectorAll('.lecturer-checkbox');
    const lecturerSelectedEl        = document.getElementById('lecturerSelected');
    const btnSelectAllLecturers     = document.getElementById('btnSelectAllLecturers');
    const btnSubmitCreateAccount    = document.getElementById('btnSubmitCreateAccount');

    // Mở modal
    if (btnOpenCreateAccounts) {
        btnOpenCreateAccounts.addEventListener('click', function () {
            createAccountModal.style.display = 'flex';
        });
    }

    // Đóng modal
    if (btnCancelCreateAccount) {
        btnCancelCreateAccount.addEventListener('click', function () {
            createAccountModal.style.display = 'none';
        });
    }

    // Click ra ngoài để đóng modal
    window.addEventListener('click', function (e) {
        if (e.target === createAccountModal) {
            createAccountModal.style.display = 'none';
        }
    });

    // Cập nhật số lượng đã chọn + text button
    function updateSelectedCount() {
        const checked = Array.from(lecturerCheckboxes).filter(cb => cb.checked);
        const count   = checked.length;

        if (lecturerSelectedEl) {
            lecturerSelectedEl.textContent = `Đã chọn: ${count}`;
        }
        if (btnSubmitCreateAccount) {
            btnSubmitCreateAccount.disabled = (count === 0);
            btnSubmitCreateAccount.textContent = count === 0
                ? 'Tạo 0 tài khoản'
                : `Tạo ${count} tài khoản`;
        }
    }

    // Lắng nghe thay đổi trên từng checkbox
    lecturerCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });

    // Nút "Chọn tất cả" / "Bỏ chọn tất cả"
    if (btnSelectAllLecturers) {
        btnSelectAllLecturers.addEventListener('click', function () {
            const allChecked = Array.from(lecturerCheckboxes).every(cb => cb.checked);

            lecturerCheckboxes.forEach(cb => cb.checked = !allChecked);
            updateSelectedCount();

            this.textContent = allChecked ? 'Chọn tất cả' : 'Bỏ chọn tất cả';
        });
    }

    // Tìm kiếm trong danh sách giảng viên
    if (searchLecturerInput) {
        searchLecturerInput.addEventListener('input', function () {
            const keyword = this.value.toLowerCase().trim();

            lecturerItems.forEach(item => {
                const text = (item.getAttribute('data-search') || '').toLowerCase();
                item.style.display = text.includes(keyword) ? 'flex' : 'none';
            });
        });
    }

    // Submit tạo tài khoản
    if (createAccountForm) {
        createAccountForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const selectedIds = Array.from(lecturerCheckboxes)
                .filter(cb => cb.checked)
                .map(cb => cb.value);

            if (!selectedIds.length) {
                alert('Vui lòng chọn ít nhất một giảng viên.');
                return;
            }

            if (!confirm(`Tạo tài khoản cho ${selectedIds.length} giảng viên?`)) return;

            fetch("{{ route('admin.giangvien.createAccountsManual') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ lecturer_ids: selectedIds })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message || 'Đã xử lý xong.');

                if (data.success) {
                    location.reload();
                }
            })
            .catch(err => {
                console.error(err);
                alert('Đã xảy ra lỗi khi tạo tài khoản.');
            });
        });
    }

    // Khởi tạo trạng thái ban đầu
    updateSelectedCount();
</script>

<script>
    // ================== Nút AUTO tạo tài khoản cho tất cả giảng viên chưa có ==================
    const btnAutoCreateAccounts = document.getElementById('btn-auto-create-accounts');

    if (btnAutoCreateAccounts) {
        btnAutoCreateAccounts.addEventListener('click', function () {
            if (!confirm('Anh có chắc muốn tự động tạo tài khoản cho TẤT CẢ giảng viên chưa có tài khoản (trong trường của anh)?')) {
                return;
            }

            fetch("{{ route('admin.giangvien.createAccounts') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content'),
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message || `Đã tạo ${data.created ?? 0} tài khoản.`);

                if (data.success) {
                    location.reload();
                }
            })
            .catch(err => {
                console.error(err);
                alert('Đã xảy ra lỗi khi auto tạo tài khoản.');
            });
        });
    }
</script>

<script>
    // ================== Modal thêm/sửa giảng viên & xóa nhiều ==================
    const modal      = document.getElementById('giangvienModal');
    const form       = document.getElementById('giangvienForm');
    const checkAll   = document.getElementById('checkAll');
    const checkboxes = document.querySelectorAll('.row-check');
    const deleteBtn  = document.getElementById('deleteBtn');

    function openModal(mode, data = null) {
        modal.style.display = 'block';

        const oldMethod = form.querySelector('input[name=\"_method\"]');
        if (oldMethod) oldMethod.remove();
        form.method = "POST";
        form.action = "{{ route('admin.giangvien.store') }}";

        if (mode === 'edit' && data) {
            document.querySelector('.modal-title').innerText = 'Sửa Giảng viên';

            document.getElementById('giangvienId').value   = data.id;
            document.getElementById('lecturer_code').value = data.lecturer_code ?? '';
            document.getElementById('full_name').value     = data.full_name ?? '';
            document.getElementById('email').value         = data.email ?? '';
            document.getElementById('phone').value         = data.phone ?? '';
            document.getElementById('degree').value        = data.degree ?? '';
            document.getElementById('department_id').value = data.department_id ?? '';
            document.getElementById('status_id').value     = data.status_id ?? '';
        } else {
            document.querySelector('.modal-title').innerText = 'Thêm Giảng viên';
            form.reset();
            document.getElementById('giangvienId').value = '';
        }
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    function generateLecturerCode() {
        fetch("{{ route('admin.giangvien.generateCode') }}")
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('lecturer_code').value = data.code;
                } else {
                    alert("Không thể tạo mã tự động: " + (data.message || ""));
                }
            })
            .catch(err => {
                console.error(err);
                alert("Có lỗi xảy ra khi tạo mã tự động.");
            });
    }

    // Tìm kiếm trong bảng
    document.getElementById('searchInput').addEventListener('keyup', function () {
        const keyword = this.value.toLowerCase().trim();
        document.querySelectorAll('#GiangvienTable tr').forEach(row => {
            const nameCell = row.querySelector('td:nth-child(3)');
            row.style.display = (nameCell && nameCell.textContent.toLowerCase().includes(keyword)) ? '' : 'none';
        });
    });

    // Chọn tất cả
    if (checkAll) {
        checkAll.addEventListener('change', function () {
            checkboxes.forEach(cb => cb.checked = this.checked);
            toggleDeleteBtn();
        });
    }

    checkboxes.forEach(cb => cb.addEventListener('change', toggleDeleteBtn));

    function toggleDeleteBtn() {
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        deleteBtn.disabled = !anyChecked;
        deleteBtn.textContent = anyChecked
            ? `Xóa ${Array.from(checkboxes).filter(cb => cb.checked).length} mục`
            : "Xóa 0 mục";
    }

    // Xóa nhiều
    deleteBtn.addEventListener('click', () => {
        const ids = Array.from(checkboxes).filter(cb => cb.checked).map(cb => cb.value);
        if (ids.length === 0) return;
        if (!confirm(`Bạn có chắc muốn xóa ${ids.length} giảng viên?`)) return;

        fetch("{{ route('admin.giangvien.destroyMultiple') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ ids })
        })
        .then(res => res.json())
        .then(r => {
            if (r.success) location.reload();
            else alert(r.message || 'Xóa thất bại');
        })
        .catch(err => {
            console.error("Lỗi fetch:", err);
            alert("Có lỗi xảy ra khi gọi API xóa.");
        });
    });
</script>

@endsection
