@extends('layouts.app')

@section('title', 'Phân công thư ký coi thi')

@section('content')
<style>
  :root{ --primary:#2563eb; --muted:#6b7280; --bg:#f9fafb; --card:#fff; }
  body{ font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif; background:var(--bg); margin:0; }
  .container{ max-width:1200px; margin:20px auto; background:var(--card); border-radius:12px; padding:20px; box-shadow:0 4px 6px rgba(0,0,0,0.08); }
  h1{ font-size:20px; margin:0 0 8px; color:#111827; }
  .muted{ color:var(--muted); font-size:13px; }

  .actions{ display:flex; gap:8px; align-items:center; margin:12px 0; flex-wrap:wrap; }
  .search-input{ padding:8px 12px; border-radius:8px; border:1px solid #d1d5db; width:280px; }

  .btn{ padding:8px 14px; border-radius:8px; border:none; cursor:pointer; font-weight:600; }
  .btn-primary{ background:var(--primary); color:#fff; }
  .btn-secondary{ background:#f3f4f6; color:#111827; }
  .btn-senary{ background:#10b981; color:#fff; }
  .btn-disabled{ background:#e5e7eb; color:#9ca3af; cursor:not-allowed; }

  .table-wrap{ overflow:auto; margin-top:8px; }
  table{ width:100%; border-collapse:collapse; font-size:14px; }
  th, td{ padding:10px; border-bottom:1px solid #e6eef6; text-align:center; vertical-align:middle; }
  th{ background:#f1f5f9; font-weight:700; }
  td.left { text-align:left; }

  .badge{ display:inline-block; padding:6px 10px; border-radius:999px; font-weight:600; color:#fff; font-size:12px; }
  .badge-success{ background:#10b981; } .badge-danger{ background:#ef4444; } .badge-muted{ background:var(--muted); }

  .modal{ display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); justify-content:center; align-items:center; z-index:1000; padding:20px; }
  .modal-content{ background:#fff; border-radius:12px; padding:18px; width:820px; max-width:100%;
    box-shadow:0 8px 24px rgba(0,0,0,0.15); max-height:90vh; overflow:auto; }
  .form-grid{ display:grid; grid-template-columns:1fr 1fr; gap:12px; }
  .form-group{ display:flex; flex-direction:column; gap:6px; }
  label{ font-weight:600; font-size:14px; }
  input[type="text"], select, textarea{ padding:8px 10px; border-radius:8px; border:1px solid #d1d5db; }
  #lecturerList, #userList{ min-height:120px; border:1px solid #d1d5db; border-radius:8px; padding:8px; overflow:auto; }

  .modal-actions{ display:flex; justify-content:flex-end; gap:8px; margin-top:12px; }
  .row-actions button{ background:none; border:none; cursor:pointer; font-size:18px; margin-left:6px; }

  @media (max-width:720px){ .form-grid{ grid-template-columns:1fr; } }
</style>

<div class="container">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
    <div>
      <h1>Danh sách thư ký coi thi</h1>
      <div class="muted">
        Bầu <strong>giảng viên</strong> (nhiều người) và/hoặc <strong>user thư ký</strong> (1 người) cho từng <strong>ca thi</strong>.
      </div>
    </div>

    <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
      <input id="searchProctor" class="search-input" placeholder="Tìm môn, phòng, giảng viên, học kỳ, năm học..." />
      @if(isset($examProctorings) && $examProctorings->count())
        @php
          $semesterOptions = $examProctorings->pluck('exam.semester.semester_name')->filter()->unique();
          $yearOptions = $examProctorings->pluck('exam.exam_start')->filter()->map(function($d){
              return \Carbon\Carbon::parse($d)->format('Y');
          })->unique();
        @endphp
        <select id="filterSemester" class="search-input" style="width:170px;">
          <option value="">Tất cả học kỳ</option>
          @foreach($semesterOptions as $s)
            <option value="{{ $s }}">{{ $s }}</option>
          @endforeach
        </select>
        <select id="filterYear" class="search-input" style="width:130px;">
          <option value="">Tất cả năm học</option>
          @foreach($yearOptions as $y)
            <option value="{{ $y }}">{{ $y }}</option>
          @endforeach
        </select>
      @endif
    </div>
  </div>

  <div class="actions">
    <button class="btn btn-primary" onclick="openProctorModal('add')">+ Bầu thư ký</button>
    <button id="bulkDeleteBtn" class="btn btn-secondary btn-disabled" disabled>Xóa 0 mục</button>
    <button class="btn btn-senary" onclick="autoSchedule()">Sắp phân công tự động</button>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><input type="checkbox" id="checkAll"></th>
          <th style="min-width:240px;">Môn / Học kỳ / Năm học</th>
          <th>Phòng</th>
          <th>Ngày giờ</th>
          <th style="min-width:220px;">Thư ký (GV + User)</th>
          <th>Vai trò</th>
          <th>Trạng thái điểm danh</th>
          <th>Hiệu chỉnh</th>
        </tr>
      </thead>

      <tbody id="proctorTableBody">
        @if(isset($examProctorings) && $examProctorings->count())
          @foreach($examProctorings as $ep)
            @php
              $semesterName = optional($ep->exam->semester)->semester_name ?? '';
              $examYear = optional($ep->exam)->exam_start ? \Carbon\Carbon::parse($ep->exam->exam_start)->format('Y') : '';
            @endphp
            <tr data-semester="{{ $semesterName }}" data-year="{{ $examYear }}">
              <td><input type="checkbox" class="row-check" data-id="{{ $ep->id }}"></td>

              <td class="left">
                <div style="font-weight:600;">
                  {{ optional($ep->exam->course)->course_name ?? ($ep->exam->exam_name ?? '-') }}
                </div>
                <div class="muted" style="font-size:12px;">
                  @if($semesterName) Học kỳ: {{ $semesterName }} @endif
                  @if($examYear) @if($semesterName) · @endif Năm: {{ $examYear }} @endif
                </div>
              </td>

              <td>{{ optional($ep->exam->room)->name ?? '-' }}</td>

              <td>
                @if(optional($ep->exam)->exam_start)
                  {{ \Carbon\Carbon::parse($ep->exam->exam_start)->format('d/m/Y H:i') }}
                  <br>
                  @if(optional($ep->exam)->exam_end)
                    đến {{ \Carbon\Carbon::parse($ep->exam->exam_end)->format('d/m/Y H:i') }}
                  @endif
                @else - @endif
              </td>

              <td class="left">
                {{-- GV --}}
                @if(isset($ep->lectures) && $ep->lectures->count())
                  @foreach($ep->lectures as $l)
                    <div style="margin-bottom:4px;">• {{ $l->full_name }}</div>
                  @endforeach
                @else
                  <div class="muted">GV: Chưa bầu</div>
                @endif

                {{-- User thư ký (1 người) --}}
                @if(optional($ep->secretaryUser)->name)
                  <div style="margin-top:6px;">👤 <strong>User:</strong> {{ $ep->secretaryUser->name }}</div>
                @else
                  <div class="muted" style="margin-top:6px;">User: Chưa chọn</div>
                @endif
              </td>

              <td>
                @switch($ep->assignment_type)
                  @case('chinh') Giám thị chính @break
                  @case('phu') Giám thị phụ @break
                  @case('dubi') Dự bị @break
                  @case('thuky') Thư ký kỳ thi @break
                  @default - @endswitch
              </td>

              <td>
                @if(isset($ep->checked_in) && $ep->checked_in)
                  <span class="badge badge-success">Đã điểm danh</span>
                @else
                  <span class="badge badge-danger">Chưa điểm danh</span>
                @endif
              </td>

              <td class="row-actions">
                <button title="Chỉnh sửa" onclick="openProctorModal('edit', {{ $ep->id }})">⚙️</button>
                <button title="Xóa" onclick="deleteSingle({{ $ep->id }})">🗑️</button>
                <button title="Chi tiết" onclick="openDetailModal({{ $ep->id }})">🔍</button>
                <button title="Xem chi tiết GV" onclick="openGVDetail({{ $ep->id }})">👨‍🏫</button>
              </td>
            </tr>
          @endforeach
        @else
          <tr><td colspan="8" class="muted" style="padding:20px;">Chưa có phân công thư ký coi thi nào.</td></tr>
        @endif
      </tbody>
    </table>
  </div>

  <div style="margin-top:12px; display:flex; justify-content:flex-end;">
    @if(isset($examProctorings) && method_exists($examProctorings, 'links'))
      {{ $examProctorings->links('pagination::bootstrap-5') }}
    @endif
  </div>
</div>

{{-- Modal Add/Edit --}}
<div id="proctorModal" class="modal" aria-hidden="true">
  <div class="modal-content" role="dialog" aria-modal="true">
    <h2 id="proctorModalTitle">Bầu thư ký coi thi</h2>

    <form id="proctorForm" onsubmit="event.preventDefault(); saveProctor();">
      <input type="hidden" id="proctorId" value="">

      <div class="form-grid">
        <div class="form-group">
          <label for="proctorExam">Ca thi (phòng - ngày - giờ)</label>
          <select id="proctorExam" required onchange="loadAvailableParticipants(this.value)">
            <option value="">-- Chọn ca thi --</option>

            {{-- IMPORTANT: $caThis PHẢI là danh sách exam_proctorings --}}
            @foreach($caThis as $ca)
  @php
    $start = \Carbon\Carbon::parse($ca->exam_start_view ?? $ca->exam_start);
    $end   = \Carbon\Carbon::parse($ca->exam_end_view ?? $ca->exam_end);
  @endphp
  <option value="{{ $ca->id }}">
    {{ $ca->room_name }} - {{ $start->format('d/m/Y') }}
    ({{ $start->format('H:i') }} - {{ $end->format('H:i') }}) - Năm {{ $start->format('Y') }}
  </option>
@endforeach

          </select>
          <div class="muted" style="font-size:12px;">* Dropdown này là <strong>exam_proctorings.id</strong> (ID ca thi)</div>
        </div>

        <div class="form-group">
          <label>Chọn giảng viên (có thể nhiều người)</label>
          <div id="lecturerList">Vui lòng chọn ca thi để tải danh sách giảng viên...</div>
        </div>

        <div class="form-group">
          <label>Chọn User làm thư ký (chỉ 1 người)</label>
          <div id="userList">Vui lòng chọn ca thi để tải danh sách người dùng...</div>
        </div>

        <div class="form-group">
          <label>Vai trò (áp cho danh sách GV chọn)</label>
          <select id="proctorType" required>
            <option value="thuky">Thư ký kỳ thi</option>
            <option value="chinh">Giám thị chính</option>
            <option value="phu">Giám thị phụ</option>
            <option value="dubi">Dự bị</option>
          </select>
          <div class="muted" style="font-size:12px;">User thư ký luôn là <strong>thuky</strong> (lưu secretary_user_id)</div>
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="closeProctorModal()">Hủy</button>
        <button type="submit" class="btn btn-primary">Lưu</button>
      </div>
    </form>
  </div>
</div>

{{-- Detail Modal --}}
<div id="detailModal" class="modal">
  <div class="modal-content">
    <h2>Chi tiết phân công</h2>
    <div id="detailContent"><div class="muted">Đang tải...</div></div>
    <div style="text-align:right; margin-top:12px;">
      <button class="btn btn-secondary" onclick="closeDetailModal()">Đóng</button>
    </div>
  </div>
</div>

{{-- GV Detail Modal --}}
<div id="gvDetailModal" class="modal">
  <div class="modal-content" style="max-width:900px;">
    <h2>Danh sách giảng viên tham gia coi thi</h2>
    <div id="gvDetailContent" style="min-height:100px;">Đang tải...</div>
    <div style="text-align:right; margin-top:12px;">
      <button class="btn btn-secondary" onclick="closeGVDetail()">Đóng</button>
    </div>
  </div>
</div>

<script>
const csrfToken = '{{ csrf_token() }}';

function qs(selector, root = document) { return root.querySelector(selector); }
function qsa(selector, root = document) { return Array.from(root.querySelectorAll(selector)); }

/* ---------------------- Bulk check ---------------------- */
const checkAll = qs('#checkAll');
const bulkDeleteBtn = qs('#bulkDeleteBtn');

function updateBulkDeleteBtn(){
  const n = qsa('.row-check:checked').length;
  bulkDeleteBtn.disabled = n===0;
  bulkDeleteBtn.classList.toggle('btn-disabled', n===0);
  bulkDeleteBtn.textContent = `Xóa ${n} mục`;
}
document.addEventListener('change', function(e){
  if(e.target && e.target.matches('.row-check')) updateBulkDeleteBtn();
  if(e.target && e.target.matches('#checkAll')){
    qsa('.row-check').forEach(cb => cb.checked = e.target.checked);
    updateBulkDeleteBtn();
  }
});

/* Bulk delete */
if(bulkDeleteBtn){
  bulkDeleteBtn.addEventListener('click', function(){
    const ids = qsa('.row-check:checked').map(n=>n.dataset.id);
    if(!ids.length) return;
    if(!confirm(`Bạn có chắc muốn xóa ${ids.length} mục?`)) return;

    fetch("{{ route('admin.thongtindotthi.lichgacthi.destroyMultiple') }}", {
      method:'DELETE',
      headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': csrfToken },
      body: JSON.stringify({ ids })
    })
    .then(r=>r.json())
    .then(d=>{ if(d.success) location.reload(); else alert(d.message || 'Xóa thất bại'); })
    .catch(()=>alert('Có lỗi xảy ra'));
  });
}

function deleteSingle(id){
  if(!confirm('Xác nhận xóa?')) return;
  fetch("{{ route('admin.thongtindotthi.lichgacthi.destroyMultiple') }}", {
    method:'DELETE',
    headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': csrfToken },
    body: JSON.stringify({ ids:[id] })
  })
  .then(r=>r.json())
  .then(d=>{ if(d.success) location.reload(); else alert(d.message || 'Xóa thất bại'); })
  .catch(()=>alert('Có lỗi xảy ra'));
}

/* ---------------------- Modal Add/Edit ---------------------- */
function openProctorModal(mode, id=''){
  qs('#proctorModalTitle').textContent = mode==='add' ? 'Bầu thư ký coi thi' : 'Chỉnh sửa phân công';
  qs('#proctorId').value = id || '';
  qs('#proctorForm').reset();
  qs('#lecturerList').innerHTML = 'Vui lòng chọn ca thi để tải danh sách giảng viên...';
  qs('#userList').innerHTML = 'Vui lòng chọn ca thi để tải danh sách người dùng...';

  if(mode === 'edit' && id){
    fetch(`/admin/thongtindotthi/lichgacthi/get/${id}`, { headers:{ Accept:'application/json' } })
      .then(r=>r.json()).then(d=>{
        if(!d.success){ alert(d.message || 'Không tải được dữ liệu'); return; }
        const item = d.data;

        // item.id = exam_proctorings.id
        qs('#proctorExam').value = item.id ?? '';
        qs('#proctorType').value = item.assignment_type || 'thuky';

        loadAvailableParticipants(item.id, {
          lecture_ids: (item.lectures || []).map(x => parseInt(x.id)),
          secretary_user_id: item.secretary_user_id ? parseInt(item.secretary_user_id) : null
        });
      }).catch(()=>alert('Có lỗi khi tải dữ liệu'));
  }

  qs('#proctorModal').style.display = 'flex';
}
function closeProctorModal(){ qs('#proctorModal').style.display = 'none'; }

/* ---------------------- Detail Modal ---------------------- */
function openDetailModal(id){
  qs('#detailContent').innerHTML = '<div class="muted">Đang tải...</div>';
  qs('#detailModal').style.display = 'flex';

  fetch(`/admin/thongtindotthi/lichgacthi/get/${id}`, { headers:{ Accept:'application/json' } })
    .then(r=>r.json()).then(d=>{
      if(!d.success){ qs('#detailContent').innerHTML = `<div style="color:red">${d.message || 'Không tải được'}</div>`; return; }

      const it = d.data;
      let html = `<div style="display:flex; flex-direction:column; gap:8px;">`;
      html += `<div><strong>Môn:</strong> ${it.exam_name||'-'}</div>`;
      html += `<div><strong>Phòng:</strong> ${it.room_name||'-'}</div>`;
      html += `<div><strong>Thời gian:</strong> ${it.exam_start||'-'}${it.exam_end ? ' - '+it.exam_end : ''}</div>`;
      html += `<div><strong>User thư ký:</strong> ${it.secretary_user_name || '<span class="muted">Chưa chọn</span>'}</div>`;

      ['thuky','chinh','phu','dubi'].forEach(type=>{
        const list = (it.lectures || []).filter(l=>l.assignment_type === type);
        let label = (type==='thuky') ? 'Thư ký (GV)' : (type==='chinh'?'Giám thị chính': (type==='phu'?'Giám thị phụ':'Dự bị'));
        html += `<div><strong>${label}:</strong>`;
        if(list.length){
          html += '<ul style="padding-left:16px; margin:4px 0;">';
          list.forEach(l=>{
            const status = l.checked_in ? '<span class="badge badge-success">Đã điểm danh</span>' : '<span class="badge badge-danger">Chưa điểm danh</span>';
            html += `<li>${l.full_name} (${l.email||'-'}) ${status}</li>`;
          });
          html += '</ul>';
        } else html += ' <span class="muted">Chưa phân công</span>';
        html += '</div>';
      });

      html += `</div>`;
      qs('#detailContent').innerHTML = html;
    }).catch(()=>qs('#detailContent').innerHTML = '<div style="color:red">Lỗi tải dữ liệu</div>');
}
function closeDetailModal(){ qs('#detailModal').style.display = 'none'; }

/* ---------------------- GV Detail ---------------------- */
function openGVDetail(id) {
  qs('#gvDetailContent').innerHTML = '<div class="muted">Đang tải...</div>';
  qs('#gvDetailModal').style.display = 'flex';

  fetch(`/admin/thongtindotthi/lichgacthi/get/${id}`, { headers:{ Accept:'application/json' } })
    .then(r => r.json())
    .then(d => {
      if(!d.success){ qs('#gvDetailContent').innerHTML = `<div style="color:red">${d.message || 'Không tải được dữ liệu'}</div>`; return; }

      const rows = (d.data.lectures || []).map(l => {
        const roleLabel = ({thuky:'Thư ký (GV)', chinh:'Giám thị chính', phu:'Giám thị phụ', dubi:'Dự bị'})[l.assignment_type] || 'Khác';
        return `<tr>
          <td>${l.full_name || '-'}</td>
          <td>${l.lecturer_code||'-'}</td>
          <td>${l.email||'-'}</td>
          <td>${l.phone||'-'}</td>
          <td>${roleLabel}</td>
          <td>${l.checked_in ? '<span class="badge badge-success">Đã điểm danh</span>' : '<span class="badge badge-danger">Chưa điểm danh</span>'}</td>
          <td>${l.note || '-'}</td>
          <td>${l.checked_in_time || '-'}</td>
          <td><button class="btn btn-primary" onclick="alert('Điểm danh chức năng chưa cài')">Điểm danh</button></td>
        </tr>`;
      }).join('');

      const tbl = `<table style="width:100%; border-collapse:collapse;">
        <thead><tr><th>Họ và tên</th><th>Mã</th><th>Email</th><th>Phone</th><th>Vai trò</th><th>Trạng thái</th><th>Ghi chú</th><th>Thời gian</th><th>Hành động</th></tr></thead>
        <tbody>${rows || '<tr><td colspan="9" class="muted">Chưa có giảng viên</td></tr>'}</tbody></table>`;

      qs('#gvDetailContent').innerHTML = tbl;
    })
    .catch(()=>qs('#gvDetailContent').innerHTML = '<div style="color:red">Lỗi tải dữ liệu</div>');
}
function closeGVDetail(){ qs('#gvDetailModal').style.display = 'none'; }

/* ---------------------- Save (chuẩn theo controller updateSecretaryAssignments) ---------------------- */
/**
 * Controller updateSecretaryAssignments expects:
 * - URL: /update-secretary/{id}  (id = exam_proctorings.id)
 * - payload:
 *    exam_id = {id} (must equal URL id)
 *    lecture_ids = [{id: 1, type: "thuky"}, ...]  (object list)
 *    assignment_type = "thuky|chinh|phu|dubi"
 *
 * User thư ký (secretary_user_id) thường update riêng endpoint khác.
 * Nếu anh muốn update luôn secretary_user_id trong cùng endpoint -> controller phải bổ sung.
 */
function saveProctor(){
  const epId = (qs('#proctorId').value || qs('#proctorExam').value || '').toString(); // exam_proctorings.id
  const selectedEp = qs('#proctorExam').value;

  const assignment_type = qs('#proctorType').value;

  if(!selectedEp){ alert('Chọn ca thi'); return; }

  // GV
  const lectureIds = qsa('#lecturerList input[type=checkbox]:checked').map(i => parseInt(i.value));
  // User (1)
  const radioUser = qs('#userList input[type=radio]:checked');
  const secretary_user_id = (radioUser && radioUser.value) ? parseInt(radioUser.value) : null;

  if(lectureIds.length === 0 && !secretary_user_id){
    alert('Chọn ít nhất 1 giảng viên hoặc 1 user làm thư ký'); return;
  }

  const id = parseInt(selectedEp); // exam_proctorings.id
  const lecture_payload = lectureIds.map(x => ({ id: x, type: assignment_type }));

  // ✅ Endpoint cập nhật danh sách GV theo loại
  fetch(`/admin/thongtindotthi/lichgacthi/update-secretary/${id}`, {
    method:'POST',
    headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept':'application/json' },
    body: JSON.stringify({
      exam_id: id,
      assignment_type,
      lecture_ids: lecture_payload
    })
  })
  .then(r=>r.json())
  .then(d=>{
    if(!d.success){ alert(d.message || 'Lưu GV thất bại'); return; }

    // ✅ Nếu có chọn user thư ký thì gọi endpoint riêng (nếu anh có)
    if(secretary_user_id !== null){
      return fetch(`/admin/thongtindotthi/lichgacthi/update-secretary-user/${id}`,{
        method:'POST',
        headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept':'application/json' },
        body: JSON.stringify({ secretary_user_id })
      }).then(r=>r.json()).then(u=>{
        if(u && u.success) location.reload();
        else { alert(u.message || 'Lưu user thư ký thất bại'); }
      });
    }

    location.reload();
  })
  .catch(()=>alert('Có lỗi xảy ra khi lưu'));
}

/* ---------------------- Search + Filter ---------------------- */
const searchInput = qs('#searchProctor');
const filterSemester = qs('#filterSemester');
const filterYear = qs('#filterYear');

function filterRows(){
  const kw = (searchInput?.value || '').toLowerCase().trim();
  const sem = (filterSemester?.value || '').toLowerCase().trim();
  const year = (filterYear?.value || '').trim();

  qsa('#proctorTableBody tr').forEach(row=>{
    const text = Array.from(row.querySelectorAll('td')).map(td=>td.textContent.toLowerCase()).join(' ');
    const rowSem = (row.dataset.semester || '').toLowerCase();
    const rowYear = row.dataset.year || '';
    const matchKw = kw==='' || text.includes(kw);
    const matchSem = !sem || rowSem === sem;
    const matchYear = !year || rowYear === year;
    row.style.display = (matchKw && matchSem && matchYear) ? '' : 'none';
  });
}
if(searchInput) searchInput.addEventListener('keyup', filterRows);
if(filterSemester) filterSemester.addEventListener('change', filterRows);
if(filterYear) filterYear.addEventListener('change', filterRows);

/* ---------------------- Load available participants ---------------------- */
function loadAvailableParticipants(examProctoringId, pre = null){
  const lectureContainer = qs('#lecturerList');
  const userContainer = qs('#userList');
  if(!examProctoringId){ lectureContainer.innerHTML=''; userContainer.innerHTML=''; return; }

  lectureContainer.innerHTML = '<div class="muted">Đang tải giảng viên...</div>';
  userContainer.innerHTML = '<div class="muted">Đang tải người dùng...</div>';

  const preLectureIds = (pre && Array.isArray(pre.lecture_ids)) ? pre.lecture_ids.map(x=>parseInt(x)) : [];
  const preUserId = (pre && pre.secretary_user_id) ? parseInt(pre.secretary_user_id) : null;

  // ✅ Lectures by exam_proctorings.id (FIX lỗi "không có giảng viên phù hợp")
  fetch(`/admin/thongtindotthi/lichgacthi/available-lectures/${examProctoringId}`, { headers:{ Accept:'application/json' } })
    .then(async r=>{
      const data = await r.json().catch(()=>null);
      if(!r.ok) throw (data || {message:'HTTP '+r.status});
      return data;
    })
    .then(data=>{
      lectureContainer.innerHTML='';
      if(!Array.isArray(data) || data.length===0){
        lectureContainer.innerHTML='<div class="muted">Không có giảng viên phù hợp</div>'; return;
      }
      data.forEach(l=>{
        const isChecked = preLectureIds.includes(parseInt(l.id));
        const div = document.createElement('div');
        div.innerHTML = `<label style="font-weight:500;">
          <input type="checkbox" value="${l.id}" ${isChecked ? 'checked':''}>
          ${l.full_name} ${l.lecturer_code ? '('+l.lecturer_code+')' : ''}
        </label>`;
        lectureContainer.appendChild(div);
      });
    })
    .catch(err=>{
      lectureContainer.innerHTML = `<div style="color:red;">Không tải được giảng viên (${err?.message || 'lỗi'})</div>`;
    });

  // Users (radio - 1 người)
  fetch(`/admin/thongtindotthi/lichgacthi/available-users/${examProctoringId}`, { headers:{ Accept:'application/json' } })
    .then(async r=>{
      const data = await r.json().catch(()=>null);
      if(!r.ok) throw (data || {message:'HTTP '+r.status});
      return data;
    })
    .then(data=>{
      userContainer.innerHTML='';
      if(!Array.isArray(data) || data.length===0){
        userContainer.innerHTML='<div class="muted">Không có user phù hợp</div>'; return;
      }

      const none = document.createElement('div');
      none.innerHTML = `<label style="font-weight:500;">
        <input type="radio" name="secretary_user_id" value="" ${!preUserId ? 'checked' : ''}>
        (Không chọn user)
      </label>`;
      userContainer.appendChild(none);

      data.forEach(u=>{
        const checked = preUserId && parseInt(u.id) === parseInt(preUserId);
        const div = document.createElement('div');
        div.innerHTML = `<label style="font-weight:500;">
          <input type="radio" name="secretary_user_id" value="${u.id}" ${checked ? 'checked':''}>
          ${u.name || u.full_name || '-'} ${u.email ? '('+u.email+')' : ''}
        </label>`;
        userContainer.appendChild(div);
      });
    })
    .catch(err=>{
      userContainer.innerHTML = `<div style="color:red;">Không tải được người dùng (${err?.message || 'lỗi'})</div>`;
    });
}

/* ---------------------- Auto schedule ---------------------- */
function autoSchedule(){
  if(!confirm('Bạn có chắc muốn tự động phân công những ca còn trống?')) return;
  fetch("{{ route('admin.thongtindotthi.lichgacthi.autoSchedule') }}",{
    method:'POST',
    headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept':'application/json' }
  })
  .then(r=>r.json())
  .then(d=>{ if(d.success) location.reload(); else alert(d.message || 'Phân công tự động thất bại'); })
  .catch(()=>alert('Có lỗi xảy ra'));
}

/* close modal on outside click */
document.addEventListener('click', function(e){
  ['proctorModal','detailModal','gvDetailModal'].forEach(id=>{
    const el = qs('#'+id);
    if(!el) return;
    if(e.target === el) el.style.display = 'none';
  });
});
</script>
@endsection
