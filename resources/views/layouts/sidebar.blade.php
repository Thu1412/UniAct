<!-- ==================== SIDEBAR ==================== -->
<div class="sidebar" id="sidebar">

    <style>
        /* ===== Sidebar Stats ===== */
        .sidebar-stats {
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }

        .stats-title {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 10px;
        }

        .stats-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .stat-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #e0efff;
            border-radius: 999px;
            padding: 6px 12px;
            font-size: 13px;
        }

        .stat-label {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #0b4f6c;
            font-weight: 500;
        }

        .stat-badge {
            min-width: 55px;
            text-align: center;
            background: #007bff;
            color: #fff;
            border-radius: 999px;
            padding: 4px 12px;
            font-weight: 600;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }

        /* Dark mode */
        .dark-mode .stat-item {
            background: #111827;
        }

        .dark-mode .stat-label {
            color: #e5e7eb;
        }

        .dark-mode .stat-badge {
            background: #2563eb;
        }
    </style>

    <!-- ===== Logo ===== -->
    <div class="logo">
        <i class="bi bi-mortarboard-fill"></i>
        <span class="menu-text">
            {{ auth()->user()?->university?->university_name ?? 'Chưa có trường' }}
        </span>
    </div>

    <!-- ===== MENU ===== -->
    <ul class="nav flex-column">

        <!-- 1. Trường / Khoa / Bộ môn -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-building menu-icon"></i>
                <span class="menu-text">Trường / Khoa / Bộ môn</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.dashboard') }}">Thông tin trường</a></li>
                <li><a class="nav-link" href="{{ route('admin.khoa.index') }}">Khoa / Viện</a></li>
                <li><a class="nav-link" href="{{ route('admin.bomon.index') }}">Bộ môn</a></li>
                <li><a class="nav-link" href="{{ route('admin.giangvien.index') }}">Giảng viên</a></li>
                <li><a class="nav-link" href="{{ route('admin.namhochocky.index') }}">Học kỳ / Năm học</a></li>
            </ul>
        </li>

        <!-- 3. Chương trình đào tạo -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-journal-bookmark menu-icon"></i>
                <span class="menu-text">Chương trình đào tạo</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.chuongtrinhdaotao.index') }}">Chương trình đào tạo</a></li>
                <li><a class="nav-link" href="{{ route('admin.hedaotao.index') }}">Hệ đào tạo</a></li>
            </ul>
        </li>

        <!-- 4. Phòng học / Phòng thi -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-door-open menu-icon"></i>
                <span class="menu-text">Phòng học & Phòng thi</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.phonghoc.index') }}">Danh sách phòng</a></li>
                <li><a class="nav-link" href="{{ route('admin.phonghoc.phonggiangday') }}">Phòng giảng dạy</a></li>
                <li><a class="nav-link" href="{{ route('admin.phongthi.index') }}">Phòng thi</a></li>
            </ul>
        </li>

        <!-- 5. Học phần -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-collection menu-icon"></i>
                <span class="menu-text">Học phần / Nhóm học phần</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.hocphan.index') }}">Học phần</a></li>
                
            </ul>
        </li>
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-pencil-square menu-icon"></i>
                <span class="menu-text">Phân công chuyên môn</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.phancong.index') }}">Phân công chuyên môn</a></li>
            </ul>
        </li>
        <!-- Thông tin giảng dạy -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-pencil-square menu-icon"></i>
                <span class="menu-text">Thông tin giảng dạy</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.thongtingiangday.dsgiangday') }}">Danh sách giảng dạy</a></li>
            </ul>
        </li>

        <!-- 6. Thi -->
        <li class="nav-item">
            <a class="nav-link submenu-toggle">
                <i class="bi bi-pencil-square menu-icon"></i>
                <span class="menu-text">Thông tin thi</span>
                <i class="bi bi-chevron-down ms-auto arrow-icon"></i>
            </a>
            <ul class="submenu">
                <li><a class="nav-link" href="{{ route('admin.thongtindotthi.index') }}">Loại kỳ thi & Hình thức thi</a></li>
                <li><a class="nav-link" href="{{ route('admin.kythi.index') }}">Kỳ Thi</a></li>
                <li><a class="nav-link" href="{{ route('admin.thongtindotthi.lichgacthi') }}">Lịch gác thi</a></li>
                <li><a class="nav-link" href="{{ route('admin.thongtindotthi.phanconggacthi') }}">Bầu thư ký quản thi</a></li>
            </ul>
        </li>

        <!-- 8. Tài khoản -->
        <li class="nav-item">
            <a class="nav-link" href="{{ route('admin.taikhoan.index') }}">
                <i class="bi bi-person-badge menu-icon"></i>
                <span class="menu-text">Quản lý tài khoản</span>
            </a>
        </li>

        
    </ul>

    

</div>


<!-- ===== JS Toggle ===== -->
<script>
    document.querySelectorAll('.submenu-toggle').forEach(item => {
        item.addEventListener('click', function () {
            this.parentElement.classList.toggle('open');
        });
    });

    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggleSidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            const container = document.querySelector('.container');
            if (container) {
                if (sidebar.classList.contains('collapsed')) {
                    container.style.marginLeft = '60px';
                    container.style.maxWidth = 'calc(100% - 60px)';
                } else {
                    container.style.marginLeft = '250px';
                    container.style.maxWidth = 'calc(100% - 250px)';
                }
            }
        });
    }
</script>
