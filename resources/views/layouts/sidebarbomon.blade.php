<div class="sidebar" id="sidebar">
  <div class="logo">
    <i class="bi bi-mortarboard-fill"></i>
    <span class="menu-text">
      {{ auth()->user()?->university?->university_name ?? 'Chưa có trường' }}
    </span>
  </div>

  <ul class="nav flex-column">

      {{-- 1. TỔNG QUAN --}}
      <li class="nav-item">
          <a class="nav-link" href="{{ route('truongbomon.dashboard') }}">
              <i class="bi bi-speedometer2 menu-icon"></i>
              <span class="menu-text">Tổng quan</span>
          </a>
      </li>

      {{-- 2. CHƯƠNG TRÌNH ĐÀO TẠO (làm trước khi phân công) --}}
      <li class="nav-item">
          <a class="nav-link" href="#ctdtMenu" onclick="toggleSubmenu('ctdtMenu')">
              <i class="bi bi-diagram-3 menu-icon"></i>
              <span class="menu-text">Chương trình đào tạo</span>
              <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
          </a>
          <ul class="submenu" id="ctdtMenu">
              {{-- CTĐT theo khóa (K25, K26…) --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.chuongtrinhdaotao.index') }}">
                      CTĐT theo khóa
                  </a>
              </li>

              {{-- Học phần trong CTĐT (gán môn vào CTĐT, theo học kỳ gợi ý) --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.quanlyhocphan.dshocphan') }}">
                      Học phần trong CTĐT
                  </a>
              </li>

              {{-- Mở học phần theo Năm học + Học kỳ (course_semesters) --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.quanlyhocphan.mohocphan') }}">
                      Mở học phần theo năm học / học kỳ
                  </a>
              </li>
          </ul>
      </li>

      {{-- 3. PHÂN CÔNG CHUYÊN MÔN (dựa trên học phần đã mở) --}}
      <li class="nav-item">
          <a class="nav-link" href="#phanCongChuyenMon" onclick="toggleSubmenu('phanCongChuyenMon')">
              <i class="bi bi-people-fill menu-icon"></i>
              <span class="menu-text">Phân công chuyên môn</span>
              <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
          </a>
          <ul class="submenu" id="phanCongChuyenMon">
              {{-- Màn hình chính: chọn Năm học + Học kỳ → hiện các học phần đã mở → gán giảng viên --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.phancongchuyenmon.index') }}">
                      Lập phân công giảng dạy
                  </a>
              </li>

              {{-- Theo dõi tiến độ & giờ chuẩn (tính từ teaching_duties + workloads) --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.phancongchuyenmon.theodoitiendogiochuan') }}">
                      Theo dõi tiến độ & giờ chuẩn
                  </a>
              </li>
          </ul>
      </li>

      {{-- 4. QUẢN LÝ GIẢNG VIÊN (hồ sơ, định mức 600 tiết) --}}
      <li class="nav-item">
          <a class="nav-link" href="#giangVienMenu" onclick="toggleSubmenu('giangVienMenu')">
              <i class="bi bi-person-badge menu-icon"></i>
              <span class="menu-text">Giảng viên bộ môn</span>
              <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
          </a>
          <ul class="submenu" id="giangVienMenu">
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.quanlygiangvien.dsgiangvien') }}">
                      Danh sách giảng viên
                  </a>
              </li>
              {{-- Màn hình chỉnh max_standard_hours cho từng GV (nếu anh làm riêng) --}}
              <li>
                  <a class="nav-link"
                     href="{{ route('truongbomon.quanlygiangvien.dinhmucgiochuan') }}">
                      Định mức giờ chuẩn
                  </a>
              </li>
          </ul>
      </li>

      {{-- 5. ĐỀ XUẤT THI (giữ như anh đang làm) --}}
      <li class="nav-item">
          <a class="nav-link" href="#thiBoMon" onclick="toggleSubmenu('thiBoMon')">
              <i class="bi bi-calendar-check menu-icon"></i>
              <span class="menu-text">Đề xuất thi</span>
              <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
          </a>
          <ul class="submenu" id="thiBoMon">
              <li><a class="nav-link" href="{{ route('truongbomon.dexuathi.dexuatlichthi') }}">Đề xuất lịch thi</a></li>
              
          </ul>
      </li>

      {{-- 6. DUYỆT & BÁO CÁO (như cũ) --}}
      <li class="nav-item">
          <a class="nav-link" href="#duyetBaoCao" onclick="toggleSubmenu('duyetBaoCao')">
              <i class="bi bi-file-earmark-check menu-icon"></i>
              <span class="menu-text">Duyệt & Báo cáo</span>
              <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
          </a>
          <ul class="submenu" id="duyetBaoCao">
              <li><a class="nav-link" href="{{ route('truongbomon.duyetbaocao.hopchuyenmon') }}">Duyệt họp chuyên môn</a></li>
              <li><a class="nav-link" href="{{ route('truongbomon.duyetbaocao.klcongviec') }}">Duyệt khối lượng công việc</a></li>
              <li><a class="nav-link" href="{{ route('truongbomon.duyetbaocao.bcketthuchocphan') }}">Duyệt báo cáo kết thúc học phần</a></li>
          </ul>
      </li>

  </ul>
</div>

<style>
  .menu-icon {
    font-size: 1.3rem;
    margin-right: 10px;
    transition: transform 0.3s ease;
  }
  .nav-link:hover .menu-icon {
    transform: rotate(20deg) scale(1.2);
  }
  .submenu-icon {
    transition: transform 0.3s ease;
  }
  .nav-item.open > .nav-link .submenu-icon {
    transform: rotate(180deg);
  }
  .submenu {
    display: none;
    padding-left: 1.5rem;
  }
  .submenu.show {
    display: block;
  }
</style>

<script>
  function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    if (!submenu) return;
    const parentItem = submenu.parentElement;

    submenu.classList.toggle('show');
    parentItem.classList.toggle('open');
  }
</script>
