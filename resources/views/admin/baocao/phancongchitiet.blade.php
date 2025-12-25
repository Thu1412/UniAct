@extends('layouts.app')

@section('title', 'Quản lý Bộ môn & Trưởng Bộ Môn')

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
        padding: 20px 20px 40px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }

    h1 {
        font-size: 22px;
        font-weight: 600;
        margin-bottom: 16px;
        color: #333;
    }

    h2 {
        font-size: 18px;
        font-weight: 600;
        margin: 24px 0 12px;
    }

    .dark-mode h1,
    .dark-mode h2 { color: #f3f4f6; }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.2s;
        font-size: 14px;
    }

    .btn-primary {
        background: #2563eb;
        color: #fff;
    }

    .btn-primary:hover { background: #1d4ed8; }

    .btn-secondary {
        background: #e5e7eb;
        color: #111827;
    }

    .btn-secondary:hover { background: #d1d5db; }

    .btn-disabled {
        background: #e5e7eb;
        color: #9ca3af;
        cursor: not-allowed;
    }

    .tag-primary { background-color: #2563eb; color:#fff; padding:2px 8px; border-radius:999px; font-size:12px;}
    .tag-green   { background-color: #22c55e; color:#fff; padding:2px 8px; border-radius:999px; font-size:12px;}
    .tag-gray    { background-color: #6b7280; color:#fff; padding:2px 8px; border-radius:999px; font-size:12px;}

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    table td {
        vertical-align: middle;
    }

    table th, table td {
        padding: 10px 8px;
        border-bottom: 1px solid #e5e7eb;
        text-align: center;
        font-size: 14px;
    }

    table th {
        background: #f1f5f9;
        font-weight: 600;
    }

    .dark-mode table th { background: #374151; color: #f3f4f6; }
    .dark-mode table td { border-bottom: 1px solid #374151; color: #f3f4f6; }
    .dark-mode table tbody tr:hover { background: #2b3443; }

    .table-toolbar {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: center;
        margin-bottom: 4px;
        flex-wrap: wrap;
    }

    .search-input {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 6px 10px;
        min-width: 220px;
        font-size: 14px;
    }

    .search-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 1px rgba(37,99,235,0.25);
    }

    .action-icon {
        background: none;
        border: none;
        font-size: 18px;
        cursor: pointer;
        padding: 2px 4px;
    }

    .action-icon.edit { color: #2563eb; }
    .action-icon.delete { color: #dc2626; }

    /* =============== Modal =============== */
    .modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.45);
        justify-content: center;
        align-items: center;
        z-index: 1000;
    }

    .modal-content {
        background: #fff;
        border-radius: 12px;
        padding: 20px 20px 16px;
        width: 600px;
        max-width: 90%;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        animation: fadeIn 0.25s ease;
    }

    .dark-mode .modal-content { background: #1f2937; color: #f3f4f6; }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0);  }
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .modal-header h2 {
        margin: 0;
        font-size: 18px;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 16px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 4px;
    }

    .form-group label .required { color: red; }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 8px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
    }

    .dark-mode .form-group input,
    .dark-mode .form-group select {
        background: #374151;
        color: #f3f4f6;
        border: 1px solid #6b7280;
    }

    .modal-actions {
        margin-top: 10px;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    body.dark-mode .container { background: #2c2c3e; color: #f1f1f1; box-shadow: 0 6px 18px rgba(0,0,0,0.35); }

    /* =============== Bảng phân công kiểu Excel =============== */
    .sheet-title {
        text-align: center;
        font-weight: 600;
        margin-top: 32px;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .sheet-wrapper {
        margin-top: 8px;
        background: #fff;
        border-radius: 8px;
        padding: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        overflow-x: auto;
    }

    .excel-table {
        width: 100%;
        min-width: 1400px;
        border-collapse: collapse;
        font-size: 13px;
    }

    .excel-table th,
    .excel-table td {
        border: 1px solid #d1d5db;
        padding: 6px 8px;
        text-align: center;
        white-space: nowrap;
    }

    .excel-table thead th {
        background: #f5f5f5;
        font-weight: 600;
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .filter-icon {
        font-size: 10px;
        margin-left: 4px;
        color: #6b7280;
        cursor: default;
    }

    .excel-table tbody tr:nth-child(even) {
        background: #f9fafb;
    }

    .excel-table tbody tr:hover {
        background: #e5f1ff;
    }

    .row-highlight {
        background: #fee2e2 !important;
        color: #b91c1c;
        font-weight: 500;
    }
</style>

<div class="container">
    
    {{-- ======================= BẢNG PHÂN CÔNG CHI TIẾT (KIỂU EXCEL) ======================= --}}
    <h2 class="sheet-title">Bảng phân công chi tiết</h2>

    <div class="sheet-wrapper">
        <table class="excel-table">
            <thead>
                <tr>
                    <th>Mã GV <span class="filter-icon">▼</span></th>
                    <th>Họ và tên <span class="filter-icon">▼</span></th>
                    <th>Khối lớp <span class="filter-icon">▼</span></th>
                    <th>Mã môn học <span class="filter-icon">▼</span></th>
                    <th>Tên môn học</th>
                    <th>Học phần cốt lõi</th>
                    <th>Số tiết lý thuyết</th>
                    <th>Số tiết thực hành</th>
                    <th>Học kỳ</th>
                    <th>Số nhóm</th>
                    <th>Số giờ</th>
                    <th>Môn học thuộc Chương trình</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments ?? [] as $row)
                    <tr class="{{ !empty($row['is_highlight']) ? 'row-highlight' : '' }}">
                        <td>{{ $row['ma_gv'] ?? '' }}</td>
                        <td>{{ $row['ho_ten'] ?? '' }}</td>
                        <td>{{ $row['khoi_lop'] ?? '' }}</td>
                        <td>{{ $row['ma_mon'] ?? '' }}</td>
                        <td style="text-align:left">{{ $row['ten_mon'] ?? '' }}</td>
                        <td>{{ $row['hoc_phan_cot_loi'] ?? '' }}</td>
                        <td>{{ $row['so_tiet_ly_thuyet'] ?? '' }}</td>
                        <td>{{ $row['so_tiet_thuc_hanh'] ?? '' }}</td>
                        <td>{{ $row['hoc_ky'] ?? '' }}</td>
                        <td>{{ $row['so_nhom'] ?? '' }}</td>
                        <td>{{ $row['so_gio'] ?? '' }}</td>
                        <td>{{ $row['mon_thuoc_ct'] ?? '' }}</td>
                        <td>{{ $row['ghi_chu'] ?? '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13">Chưa có dữ liệu phân công.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ======================= JS ======================= --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    /* ===================== BỘ MÔN ===================== */
    const checkAllDepartment   = document.getElementById('checkAllDepartment');
    const deleteDepartmentBtn  = document.getElementById('deleteDepartmentBtn');

    function updateDeleteDepartmentBtn(){
        if (!deleteDepartmentBtn) return;
        const n = document.querySelectorAll('.row-check-department:checked').length;
        deleteDepartmentBtn.disabled = n === 0;
        deleteDepartmentBtn.classList.toggle('btn-disabled', n === 0);
        deleteDepartmentBtn.classList.toggle('btn-secondary', n > 0);
        deleteDepartmentBtn.textContent = `Xóa ${n} mục`;
    }

    document.querySelectorAll('.row-check-department').forEach(cb => {
        cb.addEventListener('change', updateDeleteDepartmentBtn);
    });

    if (checkAllDepartment) {
        checkAllDepartment.addEventListener('change', function(){
            document.querySelectorAll('.row-check-department').forEach(cb => cb.checked = this.checked);
            updateDeleteDepartmentBtn();
        });
    }

    if (deleteDepartmentBtn) {
        deleteDepartmentBtn.addEventListener('click', function(){
            const ids = Array.from(document.querySelectorAll('.row-check-department:checked')).map(cb => cb.dataset.id);
            if (!ids.length || !confirm(`Xóa ${ids.length} bộ môn?`)) return;

            fetch("{{ route('admin.bomon.destroyMultiple') }}", {
                method:'POST',
                headers: {
                    'Content-Type':'application/json',
                    'X-CSRF-TOKEN':'{{ csrf_token() }}'
                },
                body: JSON.stringify({ ids })
            })
            .then(r => r.json())
            .then(d => { if(d.success) location.reload(); else alert(d.message || 'Không thể xóa'); });
        });
    }

    window.deleteSingleDepartment = function(id) {
        fetch("{{ route('admin.bomon.destroyMultiple') }}", {
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':'{{ csrf_token() }}'
            },
            body: JSON.stringify({ ids: [id] })
        })
        .then(r=>r.json())
        .then(d=>{ if(d.success) location.reload(); else alert(d.message || 'Không thể xóa'); });
    };

    window.openDepartmentModal = function(type,id='',code='',name='',faculty='',status='11'){
        document.getElementById('departmentModalTitle').textContent =
            type === 'add' ? 'Thêm Bộ môn' : 'Sửa Bộ môn';
        document.getElementById('departmentId').value       = id;
        document.getElementById('departmentCode').value     = code;
        document.getElementById('departmentName').value     = name;
        document.getElementById('departmentFaculty').value  = faculty;
        document.getElementById('departmentStatus').value   = status || '11';
        document.getElementById('departmentModal').style.display = 'flex';
    };

    window.closeDepartmentModal = function(){
        document.getElementById('departmentModal').style.display = 'none';
    };

    window.saveDepartment = function(){
        const id          = document.getElementById('departmentId').value;
        const code        = document.getElementById('departmentCode').value;
        const name        = document.getElementById('departmentName').value;
        const faculty_id  = document.getElementById('departmentFaculty').value;
        const status_id   = document.getElementById('departmentStatus').value;

        if (!code || !name || !faculty_id) {
            alert('Vui lòng nhập đầy đủ Mã, Tên Bộ môn và Khoa.');
            return;
        }

        fetch("{{ route('admin.bomon.store') }}", {
            method:'POST',
            headers:{
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':'{{ csrf_token() }}'
            },
            body: JSON.stringify({ id, department_code: code, department_name: name, faculty_id, status_id })
        })
        .then(r => r.json())
        .then(d => {
            if(d.success) location.reload();
            else alert(d.message || 'Lưu thất bại');
        });
    };

    const searchDepartment = document.getElementById('searchDepartment');
    if (searchDepartment) {
        searchDepartment.addEventListener('keyup', function(){
            const keyword = this.value.toLowerCase();
            const rows = document.querySelectorAll('#departmentTable tr');

            rows.forEach(row => {
                const codeCell    = row.querySelector('td:nth-child(2)');
                const nameCell    = row.querySelector('td:nth-child(3)');
                const facultyCell = row.querySelector('td:nth-child(4)');

                const text = (
                    (codeCell?.textContent || '') + ' ' +
                    (nameCell?.textContent || '') + ' ' +
                    (facultyCell?.textContent || '')
                ).toLowerCase();

                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    }

    /* ===================== TRƯỞNG BỘ MÔN ===================== */
    const checkAllHead  = document.getElementById('checkAllHead');
    const deleteHeadBtn = document.getElementById('deleteHeadBtn');

    function updateDeleteHeadBtn() {
        if (!deleteHeadBtn) return;
        const n = document.querySelectorAll('.row-check-head:checked').length;
        deleteHeadBtn.disabled = n === 0;
        deleteHeadBtn.classList.toggle('btn-disabled', n === 0);
        deleteHeadBtn.classList.toggle('btn-secondary', n > 0);
        deleteHeadBtn.textContent = `Xóa ${n} mục`;
    }

    document.querySelectorAll('.row-check-head').forEach(cb => {
        cb.addEventListener('change', updateDeleteHeadBtn);
    });

    if (checkAllHead) {
        checkAllHead.addEventListener('change', function() {
            document.querySelectorAll('.row-check-head').forEach(cb => cb.checked = this.checked);
            updateDeleteHeadBtn();
        });
    }

    if (deleteHeadBtn) {
        deleteHeadBtn.addEventListener('click', function() {
            const ids = Array.from(document.querySelectorAll('.row-check-head:checked'))
                .map(cb => cb.dataset.id);
            if (!ids.length || !confirm(`Xóa ${ids.length} Trưởng Bộ Môn?`)) return;

            fetch("{{ route('admin.truongbomon.destroyMultiple') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ ids })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) location.reload();
                else alert('Không thể xóa!');
            })
            .catch(err => console.error(err));
        });
    }

    window.deleteSingleHead = function(id) {
        fetch("{{ route('admin.truongbomon.destroyMultiple') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ ids: [id] })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) location.reload();
            else alert('Không thể xóa!');
        });
    };

    window.openHeadModal = function(type, id = '') {
        const isEdit = type === 'edit' && id;

        document.getElementById('headModalTitle').textContent =
            isEdit ? 'Sửa Trưởng Bộ Môn' : 'Thêm Trưởng Bộ Môn';

        document.getElementById('headId').value          = '';
        document.getElementById('headLecture').value     = '';
        document.getElementById('headLectureId').value   = '';
        document.getElementById('headFaculty').value     = '';
        document.getElementById('headDepartment').value  = '';
        document.getElementById('headDepartmentDisabled').innerHTML = '';
        document.getElementById('headStatus').value      = '11';

        const lectureSelectGroup   = document.getElementById('lectureSelectGroup');
        const lectureInputGroup    = document.getElementById('lectureInputGroup');
        const facultySelectGroup   = document.getElementById('facultySelectGroup');
        const facultyInputGroup    = document.getElementById('facultyInputGroup');
        const departmentSelectGroup= document.getElementById('departmentSelectGroup');
        const departmentInputGroup = document.getElementById('departmentInputGroup');

        if (!isEdit) {
            lectureSelectGroup.style.display    = 'block';
            facultySelectGroup.style.display    = 'block';
            departmentSelectGroup.style.display = 'block';

            lectureInputGroup.style.display     = 'none';
            facultyInputGroup.style.display     = 'none';
            departmentInputGroup.style.display  = 'none';

            document.getElementById('headModal').style.display = 'flex';
            return;
        }

        // EDIT: load dữ liệu
        fetch(`/admin/bomon/getTruongBoMon/${id}`, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(d => {
            if (!d.success) { alert(d.message || 'Không load được dữ liệu'); return; }
            const h = d.data;

            document.getElementById('headId').value         = h.id;
            document.getElementById('headLectureName').value= h.lecture?.full_name ?? '';
            document.getElementById('headLectureId').value  = h.lecture_id;
            document.getElementById('headStatus').value     = h.status_id;

            lectureSelectGroup.style.display    = 'none';
            lectureInputGroup.style.display     = 'block';
            facultySelectGroup.style.display    = 'block';
            facultyInputGroup.style.display     = 'none';
            departmentSelectGroup.style.display = 'block';
            departmentInputGroup.style.display  = 'none';

            const depSelect   = document.getElementById('headDepartmentDisabled');
            depSelect.innerHTML = '';
            const facultyId   = h.faculty_id || (h.department ? h.department.faculty_id : null);
            const departmentsOfFaculty = @json($departments->groupBy('faculty_id'));

            if (departmentsOfFaculty[facultyId]) {
                departmentsOfFaculty[facultyId].forEach(dep => {
                    const opt = document.createElement('option');
                    opt.value      = dep.id;
                    opt.textContent= dep.department_name;
                    if (dep.id === h.department_id) opt.selected = true;
                    depSelect.appendChild(opt);
                });
            }

            document.getElementById('headDepartment').value = h.department_id;
            document.getElementById('headFaculty').value    = facultyId;

            document.getElementById('headModal').style.display = 'flex';
        })
        .catch(err => alert("Không load được dữ liệu: " + err.message));
    };

    window.closeHeadModal = function() {
        document.getElementById('headModal').style.display = 'none';
    };

    document.getElementById('headDepartmentDisabled')
        ?.addEventListener('change', function(){
            document.getElementById('headDepartment').value = this.value;
        });

    document.getElementById('headLecture')
        ?.addEventListener('change', function() {
            const sel = this.selectedOptions[0];
            const dep = sel?.dataset?.department || '';
            const fac = sel?.dataset?.faculty || '';
            document.getElementById('headFaculty').value         = fac;
            document.getElementById('headDepartment').value      = dep;
            document.getElementById('headDepartmentDisabled').value = dep;
        });

    window.saveHead = function() {
        const id = document.getElementById('headId').value;

        let lecture_id = document.getElementById('headLecture').value ||
                         document.getElementById('headLectureId').value;

        const department_id = document.getElementById('headDepartment').value;
        const faculty_id    = document.getElementById('headFaculty').value;
        const status_id     = document.getElementById('headStatus').value;

        if (!lecture_id) {
            alert('Vui lòng chọn giảng viên.');
            return;
        }

        fetch("{{ route('admin.truongbomon.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ id, lecture_id, department_id, faculty_id, status_id })
        })
        .then(res => res.json())
        .then(d => {
            if(d.success) location.reload();
            else alert(d.message || 'Lưu thất bại');
        })
        .catch(err => alert("Lỗi: " + err.message));
    };

    const searchHead = document.getElementById('searchHead');
    if (searchHead) {
        searchHead.addEventListener('keyup', function() {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('#headTable tr').forEach(row => {
                const text = Array
                    .from(row.querySelectorAll('td'))
                    .slice(1, 5)
                    .map(td => td.textContent.toLowerCase())
                    .join(' ');
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });
    }
});
</script>
@endsection
