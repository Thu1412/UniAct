<div class="sidebar" id="sidebar">
  <div class="logo">
    <i class="bi bi-mortarboard-fill"></i>
    <span class="menu-text">
        {{ auth()->user()?->university?->university_name ?? 'Chưa có trường' }}
    </span>
  </div>

  <ul class="nav flex-column">
    {{-- 1. Tổng quan --}}
    <li class="nav-item">
        <a class="nav-link" href="{{ route('truongkhoa.dashboard') }}">
            <i class="bi bi-speedometer2 menu-icon"></i>
            <span class="menu-text">Tổng quan khoa</span>
        </a>
    </li>

    {{-- 2. Cơ cấu & Nhân sự khoa --}}
    <li class="nav-item">
      <a class="nav-link submenu-toggle">
        <i class="bi bi-people-fill menu-icon"></i>
        <span class="menu-text">Cơ cấu & Giảng viên</span>
        <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
      </a>
      <ul class="submenu">
        <li>
            <a class="nav-link" href="{{ route('truongkhoa.bomon.index') }}">
                Bộ môn trực thuộc
            </a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('truongkhoa.giangvien.index') }}">
                Danh sách giảng viên
            </a>
        </li>
        {{-- Sau này nếu anh làm thêm ma trận đóng góp thì mở cái này ra --}}
        {{-- <li><a class="nav-link" href="#">Ma trận đóng góp</a></li> --}}
      </ul>
    </li>

    {{-- 3. Chương trình đào tạo & Học phần --}}
    <li class="nav-item">
      <a class="nav-link submenu-toggle">
        <i class="bi bi-journal-bookmark menu-icon"></i>
        <span class="menu-text">Chương trình & Học phần</span>
        <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
      </a>
      <ul class="submenu">
        <li>
            <a class="nav-link" href="{{ route('truongkhoa.chuongtrinhhocphan.chuongtrinh') }}">
                Chương trình đào tạo
            </a>
        </li>
        <li>
            <a class="nav-link" href="{{ route('truongkhoa.chuongtrinhhocphan.hocphan') }}">
                Danh sách học phần
            </a>
        </li>
      </ul>
    </li>

    {{-- 4. Phân công & Khối lượng giảng dạy --}}
    {{-- 4. Phân công & Khối lượng giảng dạy --}}
<li class="nav-item">
  <a class="nav-link submenu-toggle">
     <i class="bi bi-person-check menu-icon"></i>
    <span class="menu-text">Phân công & Khối lượng</span>
    <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
  </a>
  <ul class="submenu">
    <li>
        <a class="nav-link" href="{{ route('truongkhoa.phancongkhoiluong.phanconggiangday') }}">
            Phân công giảng dạy (tổng hợp)
        </a>
    </li>
    <li>
        <a class="nav-link" href="{{ route('truongkhoa.phancongkhoiluong.khoiluongcongviec') }}">
            Khối lượng công việc giảng viên
        </a>
    </li>
  </ul>
</li>
  {{-- 5. Lịch giảng dạy & thi, coi thi --}}
<li class="nav-item">
  <a class="nav-link submenu-toggle">
     <i class="bi bi-calendar3 menu-icon"></i>
    <span class="menu-text">Lịch giảng dạy & thi</span>
    <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
  </a>
  <ul class="submenu">
    <li>
       <a class="nav-link" href="{{ route('truongkhoa.lichgiangdaycoithi.lichcanhan') }}">
           Lịch giảng dạy & coi thi (cá nhân)
        </a>
    </li>
    <li>
         <a class="nav-link" href="{{ route('truongkhoa.lichgiangdaycoithi.lichcanhan') }}">
            Lịch giảng dạy (tổng quan)
        </a>
    </li>
    <li>
            <a class="nav-link" href="{{ route('truongkhoa.lichgiangdaycoithi.lichthitheokhoa') }}">
                Lịch thi theo khoa
            </a>
        </li>
        
  </ul>
</li>


  
    
        

    {{-- 6. Hoạt động & Báo cáo khoa --}}
    <li class="nav-item">
      <a class="nav-link submenu-toggle">
         <i class="bi bi-bar-chart-line menu-icon"></i>
        <span class="menu-text">Hoạt động & Báo cáo</span>
        <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
      </a>
      <ul class="submenu">
        <li>
            <a class="nav-link" href="{{ route('truongkhoa.cuochopkhoa.cuochopkhoa') }}">
                Cuộc họp khoa
            </a>
        </li>
        
      </ul>
    </li>
  </ul>
</div>

<script>
const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const toggleBtn = document.getElementById('toggleSidebar');

if (toggleBtn) {
    toggleBtn.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        if (mainContent) {
            mainContent.classList.toggle('collapsed');
        }
    });
}
</script>
