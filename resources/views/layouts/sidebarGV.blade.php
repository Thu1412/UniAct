<div class="sidebar" id="sidebar">
  <div class="logo">
    <i class="bi bi-mortarboard-fill"></i>
    <span class="menu-text">
{{ auth()->user()?->university?->university_name ?? 'Chưa có trường' }} 

    </span>
    
    
  </div>

  <ul class="nav flex-column">

    <!-- Xem lịch giảng dạy & coi thi -->
    <ul class="nav flex-column">

    <!-- Xem lịch giảng dạy & coi thi -->
    <li class="nav-item">
      <a class="nav-link submenu-toggle" href="#lichGiangDay">
        <i class="bi bi-calendar3 menu-icon"></i>
        <span class="menu-text">Xem lịch giảng dạy & coi thi</span>
        <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
      </a>
      <ul class="submenu" id="lichGiangDay">
        <li>
          <a class="nav-link" href="{{ route('giangvien.thongtingiangdaycoithi.lichgiangday') }}">
            Lịch giảng dạy
          </a>
        </li>
        <li>
          <a class="nav-link" href="{{ route('giangvien.thongtingiangdaycoithi.lichcoithi') }}">
            Lịch coi thi
          </a>
        </li>
      </ul>
    </li>
</ul>


   

    <!-- Khai báo khối lượng công việc khác -->
    <li class="nav-item">
      <a class="nav-link submenu-toggle" href="#khoiLuongKhac">
        <i class="bi bi-list-task menu-icon"></i>
        <span class="menu-text">Khai báo khối lượng công việc khác</span>
        <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
      </a>
      <ul class="submenu" id="khoiLuongKhac">
        <li><a class="nav-link" href="{{ route('giangvien.khoiluongcongvieckhac.dscongviec') }}">Danh sách công việc</a></li>
        <li><a class="nav-link" href="{{ route('giangvien.khoiluongcongvieckhac.capnhattrangthai') }}">Cập nhật trạng thái</a></li>
      </ul>
    </li>

    
    

    <!-- Cập nhật tiến độ giảng dạy -->
    <li class="nav-item">
      <a class="nav-link submenu-toggle" href="#tienDoGiangDay">
        <i class="bi bi-graph-up menu-icon"></i>
        <span class="menu-text">Cập nhật tiến độ giảng dạy</span>
        <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
      </a>
      <ul class="submenu" id="tienDoGiangDay">
        <li><a class="nav-link" href="{{ route('giangvien.capnhattiendoGV.tiendohocphan') }}">Tiến độ học phần</a></li>
        <li><a class="nav-link" href="{{ route('giangvien.capnhattiendoGV.hoatdongchuyenmon') }}">
            Hoạt động chuyên môn
        </a></li>
      </ul>
    </li>

    <!-- Xem thông tin môn học/học phần -->
    <li class="nav-item">
      <a class="nav-link submenu-toggle" href="#monHocPhanCong">
        <i class="bi bi-journal-bookmark-fill menu-icon"></i>
        <span class="menu-text">Xem thông tin môn học/học phần</span>
        <i class="bi bi-chevron-down ms-auto submenu-icon"></i>
      </a>
      <ul class="submenu" id="monHocPhanCong">
        <li><a class="nav-link" href="{{ route('giangvien.thongtinmonhoc.dshocphan') }}">Danh sách môn học</a></li>
        
      </ul>
    </li>

    <!-- Nộp báo cáo kết thúc học phần -->
   
  </ul>
</div>

<style>
  .submenu {
    display: none;
    padding-left: 1.5rem;
  }

  .submenu.show {
    display: block;
  }

  .menu-icon {
    margin-right: 0.5rem;
  }
</style>

<script>
  // Toggle Submenu
  document.querySelectorAll('.submenu-toggle').forEach(item => {
    item.addEventListener('click', function(e) {
      e.preventDefault(); // ngăn scroll khi click href="#id"
      const submenu = this.nextElementSibling; // ul.submenu
      if(submenu) submenu.classList.toggle('show');
      this.querySelector('.submenu-icon').classList.toggle('bi-chevron-up');
      this.querySelector('.submenu-icon').classList.toggle('bi-chevron-down');
    });
  });

  // Toggle Sidebar (ẩn/hiện sidebar)
  const sidebar = document.getElementById('sidebar');
  const toggleBtn = document.getElementById('toggleSidebar'); 
  if(toggleBtn){
    toggleBtn.addEventListener('click', function() {
      sidebar.classList.toggle('collapsed');
    });
  }
</script>

<script>
  document.querySelectorAll('.submenu-toggle').forEach(item => {
    item.addEventListener('click', function(e) {
      e.preventDefault();
      const submenu = this.nextElementSibling;
      if(submenu) submenu.classList.toggle('show');
      const icon = this.querySelector('.submenu-icon');
      if(icon) icon.classList.toggle('rotate');
    });
  });
</script>
