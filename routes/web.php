<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\FirstLoginController;

// ADMIN Controllers
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\TruongController;
use App\Http\Controllers\Admin\KhoaController;
use App\Http\Controllers\Admin\PhanCongChuyenMonController as AdminPhanCongChuyenMonController;
use App\Http\Controllers\Admin\BoMonController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\ExamProctoringController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\PhanCongCoiThiController;
use App\Http\Controllers\Admin\GiangVienController;
use App\Http\Controllers\Admin\NamHocHocKyController;
use App\Http\Controllers\Admin\PhongHocController;
use App\Http\Controllers\Admin\KyThiController;
use App\Http\Controllers\Admin\HinhThucThiController;
use App\Http\Controllers\Admin\LoaiKyThiController;
use App\Http\Controllers\Admin\HocPhanController;
use App\Http\Controllers\Admin\HeDaoTaoController;
use App\Http\Controllers\Admin\ThongTinDotThiController;
use App\Http\Controllers\Admin\PhongThiController;
use App\Http\Controllers\Admin\TaiKhoanController;
use App\Http\Controllers\Admin\CourseSyllabusController;
use App\Http\Controllers\Admin\ExamRoomController;
use App\Http\Controllers\Admin\ThongTinGiangDayController;
use App\Http\Controllers\Admin\BaoCaoController as AdminBaoCaoController;
use App\Http\Controllers\Admin\ExamAssignmentController;
use App\Models\CourseSemester;

// SUPERADMIN Controllers
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\UniversityController;
use App\Http\Controllers\SuperAdmin\UniversityAdminController;
use App\Http\Controllers\SuperAdmin\SystemController;
use App\Http\Controllers\SuperAdmin\UserController;
use App\Http\Controllers\SuperAdmin\RoleController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\ReportController;
use App\Http\Controllers\SuperAdmin\SystemNotificationController;

// OTHER ROLES
use App\Http\Controllers\TruongKhoa\DashboardController as TruongKhoaDashboardController;
use App\Http\Controllers\TruongKhoa\BoMonController as TruongKhoaBoMonController;
use App\Http\Controllers\TruongKhoa\GiangVienController as TruongKhoaGiangVienController;
use App\Http\Controllers\TruongKhoa\ChuongTrinhHocPhanController;
use App\Http\Controllers\TruongKhoa\PhanCongKhoiLuongController;
use App\Http\Controllers\TruongKhoa\LichGiangDayCoiThiController;
use App\Http\Controllers\TruongKhoa\KhoiLuongController;
use App\Http\Controllers\TruongKhoa\PhanCongController;
use App\Http\Controllers\TruongKhoa\CuocHopController;
use App\Http\Controllers\TruongKhoa\BaoCaoController;

use App\Http\Controllers\TruongBoMon\DashboardController as TruongBoMonDashboardController;
use App\Http\Controllers\TruongBoMon\QLGiangVienController;
use App\Http\Controllers\TruongBoMon\CurriculumController as TBM_CurriculumController;
use App\Http\Controllers\TruongBoMon\QLHocPhanController;
use App\Http\Controllers\TruongBoMon\PhanCongChuyenMonController;
use App\Http\Controllers\TruongBoMon\DeXuatThiController;
use App\Http\Controllers\TruongBoMon\DuyetBaoCaoController;

use App\Http\Controllers\GiangVien\DashboardController as GiangVienDashboardController;
use App\Http\Controllers\GiangVien\ThongTinGiangDayCoiThi;
use App\Http\Controllers\GiangVien\KhoiLuongCongViecKhac;
use App\Http\Controllers\GiangVien\ThongTinHocPhan;
use App\Http\Controllers\GiangVien\CapNhatTienDoGVController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

// ====================== AUTH ======================
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->name('login.post');
});

Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/first-login/change-password', [FirstLoginController::class, 'showChangeForm'])
        ->name('first-login.form');
    Route::post('/first-login/change-password', [FirstLoginController::class, 'updatePassword'])
        ->name('first-login.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
});

// ====================== ADMIN ======================
Route::prefix('admin')
    ->middleware(['auth', 'role:admin', 'check.first.login'])
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'dashboard'])->name('dashboard');

        // Phân công chuyên môn
        Route::get('/phancong-chuyenmon', [AdminPhanCongChuyenMonController::class, 'index'])->name('phancong.index');
        Route::post('/phancong-chuyenmon/save', [AdminPhanCongChuyenMonController::class, 'save'])->name('phancong.save');

        Route::get('/phancong-chuyenmon/{assignment}/xep-lich', [ThongTinGiangDayController::class, 'scheduleFromAssignmentForm'])
            ->name('phancongchuyenmon.schedule.form');
        Route::post('/phancong-chuyenmon/{assignment}/xep-lich', [ThongTinGiangDayController::class, 'scheduleFromAssignmentStore'])
            ->name('phancongchuyenmon.schedule.store');

        // Báo cáo
        Route::get('/baocao/phancongchitiet', [AdminBaoCaoController::class, 'phancongchitiet'])
            ->name('baocao.phancongchitiet');

        // Update info trường
        Route::put('/truong/{id}', [AdminDashboardController::class, 'updateUniversity'])->name('truong.update');

        // Thông tin giảng dạy (dsgiangday)
        Route::get('/thongtingiangday/dsgiangday', [ThongTinGiangDayController::class, 'dsgiangday'])
            ->name('thongtingiangday.dsgiangday');

        Route::post('/thongtingiangday/dsgiangday/store', [ThongTinGiangDayController::class, 'storeTeaching'])
            ->name('thongtingiangday.dsgiangday.store');

        Route::post('/thongtingiangday/bulk-delete', [ThongTinGiangDayController::class, 'bulkDelete'])
            ->name('thongtingiangday.bulkDelete');

        Route::get('/thongtingiangday/dsgiangday/semesters-by-year/{yearId}', [ThongTinGiangDayController::class, 'semestersByYear'])
            ->name('thongtingiangday.dsgiangday.semestersByYear');

        Route::get('/thongtingiangday/dsgiangday/{id}', [ThongTinGiangDayController::class, 'getDuty'])
            ->whereNumber('id')
            ->name('thongtingiangday.dsgiangday.show');

        Route::put('/thongtingiangday/dsgiangday/{id}', [ThongTinGiangDayController::class, 'updateTeaching'])
            ->whereNumber('id')
            ->name('thongtingiangday.dsgiangday.update');

        Route::delete('/thongtingiangday/dsgiangday/{id}', [ThongTinGiangDayController::class, 'destroyTeaching'])
            ->whereNumber('id')
            ->name('thongtingiangday.dsgiangday.destroy');

        Route::post('/thongtingiangday/dsgiangday/delete-multiple', [ThongTinGiangDayController::class, 'bulkDelete'])
            ->name('thongtingiangday.dsgiangday.destroyMultiple');

        Route::post('/thongtingiangday/dsgiangday/auto-assign', [ThongTinGiangDayController::class, 'autoAssignTeaching'])
            ->name('thongtingiangday.dsgiangday.autoAssign');

        Route::post('thongtingiangday/auto-assign', [ThongTinGiangDayController::class, 'autoAssignTeaching'])
            ->name('thongtingiangday.autoAssign');

        // Các route cũ anh có (giữ lại)
        Route::get('thongtingiangday/{id}/get-duty', [ThongTinGiangDayController::class, 'getDuty'])
            ->name('thongtingiangday.getDuty');
        Route::put('thongtingiangday/{id}', [ThongTinGiangDayController::class, 'updateTeaching'])
            ->name('thongtingiangday.update');
        Route::delete('thongtingiangday/{id}', [ThongTinGiangDayController::class, 'destroyTeaching'])
            ->name('thongtingiangday.destroy');

        // Extra remove lecture alias
        Route::delete('/lichgacthi/{id}/lecture', [ThongTinDotThiController::class, 'removeLectureFromProctoring'])
            ->name('lichgacthi.removeLectureFromProctoring');

        // ======================= TRƯỜNG =======================
        Route::get('/truong', [TruongController::class, 'index'])->name('truong.index');
        Route::get('/truong/create', [TruongController::class, 'create'])->name('truong.create');
        Route::post('/truong', [TruongController::class, 'store'])->name('truong.store');
        Route::get('/truong/{id}/edit', [TruongController::class, 'edit'])->name('truong.edit');
        Route::delete('/truong/{id}', [TruongController::class, 'destroy'])->name('truong.destroy');

        // ======================= KHOA =======================
        Route::get('/khoa', [KhoaController::class, 'index'])->name('khoa.index');
        Route::post('/khoa/store', [KhoaController::class, 'store'])->name('khoa.store');
        Route::delete('/khoa/{id}', [KhoaController::class, 'destroy'])->name('khoa.destroy');
        Route::delete('/khoa', [KhoaController::class, 'destroyMultiple'])->name('khoa.destroyMultiple');
        Route::post('/truongkhoa/store', [KhoaController::class, 'storeTruongKhoa'])->name('truongkhoa.store');
        Route::post('/truongkhoa/delete-multiple', [KhoaController::class, 'destroyMultipleTruongKhoa'])->name('truongkhoa.deleteMultiple');

        // ======================= BỘ MÔN =======================
        Route::get('/bomon', [BoMonController::class, 'index'])->name('bomon.index');
        Route::post('/bomon/store', [BoMonController::class, 'store'])->name('bomon.store');
        Route::delete('/bomon/{id}', [BoMonController::class, 'destroy'])->name('bomon.destroy');
        Route::post('/bomon/destroy-multiple', [BoMonController::class, 'destroyMultiple'])->name('bomon.destroyMultiple');

        Route::get('/bomon/random-code', [BoMonController::class, 'randomDepartmentCode'])->name('bomon.randomCode');
        Route::post('/truongbomon/store', [BoMonController::class, 'storeTruongBoMon'])->name('truongbomon.store');
        Route::delete('/truongbomon/{id}', [BoMonController::class, 'destroyTruongBoMon'])->name('truongbomon.destroy');
        Route::post('/truongbomon/destroy-multiple', [BoMonController::class, 'destroyMultipleTruongBoMon'])
            ->name('truongbomon.destroyMultiple');
        Route::get('/bomon/getTruongBoMon/{id}', [BoMonController::class, 'getTruongBoMon'])
            ->name('bomon.getTruongBoMon');

        // ======================= CHƯƠNG TRÌNH ĐÀO TẠO =======================
        Route::get('/chuongtrinhdaotao', [CurriculumController::class, 'index'])->name('chuongtrinhdaotao.index');
        Route::get('/chuongtrinhdaotao/create', [CurriculumController::class, 'create'])->name('chuongtrinhdaotao.create');
        Route::post('/chuongtrinhdaotao', [CurriculumController::class, 'store'])->name('chuongtrinhdaotao.store');
        Route::get('/chuongtrinhdaotao/{id}/edit', [CurriculumController::class, 'edit'])->name('chuongtrinhdaotao.edit');
        Route::put('/chuongtrinhdaotao/{id}', [CurriculumController::class, 'update'])->name('chuongtrinhdaotao.update');
        Route::delete('/chuongtrinhdaotao/{id}', [CurriculumController::class, 'destroy'])->name('chuongtrinhdaotao.destroy');
        Route::post('/chuongtrinhdaotao/destroy-multiple', [CurriculumController::class, 'destroyMultiple'])->name('chuongtrinhdaotao.destroyMultiple');
        Route::get('/chuongtrinhdaotao/generate-code', [CurriculumController::class, 'generateCode'])->name('chuongtrinhdaotao.generateCode');

        // ======================= HỆ ĐÀO TẠO =======================
        Route::get('/hedaotao', [HeDaoTaoController::class, 'index'])->name('hedaotao.index');
        Route::post('/hedaotao', [HeDaoTaoController::class, 'store'])->name('hedaotao.store');
        Route::put('/hedaotao/{code}', [HeDaoTaoController::class, 'update'])->name('hedaotao.update');
        Route::delete('/hedaotao/{code}', [HeDaoTaoController::class, 'destroy'])->name('hedaotao.destroy');

        Route::get('/chuongtrinhdaotao/hedaotao', [CurriculumController::class, 'hedaotao'])->name('chuongtrinhdaotao.hedaotao');
        Route::post('/chuongtrinhdaotao/hedaotao', [CurriculumController::class, 'hedaotao/storeHDT'])->name('chuongtrinhdaotao.hedaotao.store');
        Route::put('/chuongtrinhdaotao/hedaotao/{code}', [CurriculumController::class, 'hedaotao/updateHDT'])->name('chuongtrinhdaotao.hedaotao.update');
        Route::delete('/chuongtrinhdaotao/hedaotao/{code}', [CurriculumController::class, 'hedaotao/destroyHDT'])->name('chuongtrinhdaotao.hedaotao.destroy');

        // ======================= HỌC PHẦN =======================
        Route::get('/hocphan', [HocPhanController::class, 'index'])->name('hocphan.index');
        Route::post('/hocphan', [HocPhanController::class, 'store'])->name('hocphan.store');
        Route::put('/hocphan/{id}', [HocPhanController::class, 'store'])->name('hocphan.update');
        Route::delete('/hocphan/{id}', [HocPhanController::class, 'destroy'])->name('hocphan.destroy');
        Route::delete('/hocphan-multiple', [HocPhanController::class, 'destroyMultiple'])->name('hocphan.destroyMultiple');
        Route::post('/hocphan/open-bulk', [HocPhanController::class, 'openBulk'])->name('hocphan.openBulk');
        Route::post('/hocphan/close-bulk', [HocPhanController::class, 'closeBulk'])->name('hocphan.closeBulk');
        Route::post('/hocphan/open-suggested', [HocPhanController::class, 'openBySuggestedSemester'])->name('hocphan.openSuggested');
        Route::post('/hocphan/store-course', [HocPhanController::class, 'storeCourse'])
            ->name('hocphan.storeCourse');
        // Đề cương học phần
        Route::get('/decuonghocphan', [CourseSyllabusController::class, 'index'])->name('decuonghocphan.index');
        Route::post('/decuonghocphan/store', [CourseSyllabusController::class, 'store'])->name('decuonghocphan.store');
        Route::delete('/decuonghocphan/{id}/delete', [CourseSyllabusController::class, 'destroy'])->name('decuonghocphan.delete');
        Route::delete('/decuonghocphan/delete-multiple', [CourseSyllabusController::class, 'destroyMultiple'])->name('decuonghocphan.deleteMultiple');

        // ======================= PHÒNG HỌC =======================
        Route::get('/phonghoc', [PhongHocController::class, 'index'])->name('phonghoc.index');
        Route::post('/phonghoc', [PhongHocController::class, 'store'])->name('phonghoc.store');
        Route::delete('/phonghoc/{id}', [PhongHocController::class, 'destroy'])->name('phonghoc.destroy');
        Route::delete('/phonghoc', [PhongHocController::class, 'destroyMultiple'])->name('phonghoc.destroyMultiple');

        // Phòng giảng dạy
        Route::get('/phonghoc/phonggiangday', [PhongHocController::class, 'phonggiangday'])->name('phonghoc.phonggiangday');
        Route::get('/phonghoc/phonggiangday/{id}', [PhongHocController::class, 'show'])->name('phonghoc.phonggiangday.show');
        Route::post('/phonghoc/phonggiangday', [PhongHocController::class, 'store'])->name('phonghoc.phonggiangday.store');
        Route::delete('/phonghoc/phonggiangday/{id}', [PhongHocController::class, 'destroy'])->name('phonghoc.phonggiangday.destroy');
        Route::delete('/phonghoc/phonggiangday', [PhongHocController::class, 'destroyMultiple'])->name('phonghoc.phonggiangday.destroyMultiple');
        Route::post('/phonghoc/phonggiangday/auto-create', [PhongHocController::class, 'autoCreate'])->name('phonghoc.phonggiangday.autoCreate');
        Route::post('/phonghoc/phonggiangday/unassign-multiple', [PhongHocController::class, 'unassignMultiple'])->name('phonghoc.phonggiangday.unassignMultiple');
        Route::post('/phonghoc/phonggiangday/assign', [PhongHocController::class, 'assignToTeaching'])->name('phonghoc.phonggiangday.assign');

        // ======================= PHÒNG THI =======================
        Route::get('/phongthi', [PhongThiController::class, 'index'])->name('phongthi.index');
        Route::post('/phongthi/store', [PhongThiController::class, 'store'])->name('phongthi.store');
        Route::post('/phongthi/auto-assign', [PhongThiController::class, 'autoAssign'])->name('phongthi.autoAssign');
        Route::get('/phongthi/{id}', [PhongThiController::class, 'show'])->name('phongthi.show');
        Route::delete('/phongthi/{id}', [PhongThiController::class, 'destroy'])->name('phongthi.destroy');
        Route::post('/phongthi/destroy-multiple', [PhongThiController::class, 'destroyMultiple'])->name('phongthi.destroyMultiple');

        // ======================= NĂM HỌC & HỌC KỲ =======================
        Route::get('/namhochocky', [NamHocHocKyController::class, 'index'])->name('namhochocky.index');
        Route::post('/year/store', [NamHocHocKyController::class, 'storeYear'])->name('years.store');
        Route::delete('/year/{id}', [NamHocHocKyController::class, 'destroyYear'])->name('years.destroy');
        Route::post('/semester/store', [NamHocHocKyController::class, 'storeSemester'])->name('semesters.store');
        Route::delete('/semester/{id}', [NamHocHocKyController::class, 'destroySemester'])->name('semesters.destroy');
        Route::delete('/years/delete-multiple', [NamHocHocKyController::class, 'deleteYears'])->name('years.deleteMultiple');
        Route::delete('/semesters/delete-multiple', [NamHocHocKyController::class, 'deleteSemesters'])->name('semesters.deleteMultiple');

        // ======================= THÔNG TIN ĐỢT THI / CẤU HÌNH =======================
        Route::get('/thongtindotthi', [ThongTinDotThiController::class, 'index'])->name('thongtindotthi.index');

        Route::get('/thongtindotthi/list/{type}', [ThongTinDotThiController::class, 'listConfig'])->name('thongtindotthi.listConfig');
        Route::post('/thongtindotthi/store/{type}', [ThongTinDotThiController::class, 'storeConfig'])->name('thongtindotthi.storeConfig');
        Route::put('/thongtindotthi/update/{type}/{code}', [ThongTinDotThiController::class, 'updateConfig'])->name('thongtindotthi.updateConfig');
        Route::delete('/thongtindotthi/destroy/{type}/{code}', [ThongTinDotThiController::class, 'destroyConfig'])->name('thongtindotthi.destroyConfig');
        Route::post('/thongtindotthi/delete/{type}', [ThongTinDotThiController::class, 'destroyConfigs'])->name('thongtindotthi.delete');

        // ====================== LỊCH GÁC THI ======================
        Route::get('/thongtindotthi/lichgacthi', [ThongTinDotThiController::class, 'lichgacthi'])
            ->name('thongtindotthi.lichgacthi');

        // ✅ IMPORTANT: dùng examProctoringId (ID số) để tránh model binding lỗi No query results
        Route::get('/thongtindotthi/lichgacthi/available-lectures/{examProctoringId}', [ThongTinDotThiController::class, 'getAvailableLectures'])
            ->whereNumber('examProctoringId');

        Route::get('/thongtindotthi/lichgacthi/available-users/{examProctoringId}', [ThongTinDotThiController::class, 'getAvailableUsers'])
            ->whereNumber('examProctoringId');

        Route::get('/thongtindotthi/lichgacthi/get/{id}', [ThongTinDotThiController::class, 'getProctoringDetail'])
            ->whereNumber('id');

        Route::post('/thongtindotthi/lichgacthi/{id}/add-lecture', [ThongTinDotThiController::class, 'addLectureToProctoring'])
            ->whereNumber('id');

        Route::delete('/thongtindotthi/lichgacthi/{id}/remove-lecture', [ThongTinDotThiController::class, 'removeLectureFromProctoring'])
            ->whereNumber('id');

        Route::post('/thongtindotthi/lichgacthi/store', [ThongTinDotThiController::class, 'store'])
            ->name('thongtindotthi.lichgacthi.store');

        Route::post('/thongtindotthi/lichgacthi/update/{id}', [ThongTinDotThiController::class, 'updateProctoring'])
            ->whereNumber('id')
            ->name('thongtindotthi.lichgacthi.update');

        Route::delete('/thongtindotthi/lichgacthi/destroy-multiple', [ThongTinDotThiController::class, 'destroyMultiple'])
            ->name('thongtindotthi.lichgacthi.destroyMultiple');

        Route::post('/thongtindotthi/lichgacthi/send-email-notifications', [ThongTinDotThiController::class, 'sendEmailNotifications'])
            ->name('thongtindotthi.lichgacthi.sendEmailNotifications');

        Route::post('/thongtindotthi/lichgacthi/autoSchedule', [ThongTinDotThiController::class, 'autoSchedule'])
            ->name('thongtindotthi.lichgacthi.autoSchedule');

        Route::get('/thongtindotthi/phanconggacthi', [ThongTinDotThiController::class, 'phanconggacthi'])
            ->name('thongtindotthi.phanconggacthi');
Route::post('/thongtindotthi/lichgacthi/update-secretary-user/{id}',
  [ThongTinDotThiController::class, 'updateSecretaryUser']
  
);
Route::post('/thongtindotthi/lichgacthi/update-secretary/{id}', [ThongTinDotThiController::class, 'updateSecretaryAssignments'])
    ->name('thongtindotthi.lichgacthi.updateSecretary');
        Route::get('/thongtindotthi/{id}/details', [ThongTinDotThiController::class, 'getExamDetails'])
            ->whereNumber('id')
            ->name('thongtindotthi.details');

        Route::get('/thongtindotthi/course-info/{id}', [ThongTinDotThiController::class, 'getCourseInfo'])
            ->whereNumber('id');

        // ⚠️ Các route này anh đang để "lạc" (không có /admin prefix rõ ràng trong code cũ).
        // Nếu không dùng, nên xóa để tránh gọi nhầm URL.
        // Route::get('thongtingiangday.dsgiangday/get/{id}', [ThongTinDotThiController::class, 'getProctoringJson']);
        // Route::get('thongtingiangday.dsgiangday/available-lectures/{id}', [ThongTinDotThiController::class, 'getAvailableLectures']);
        // Route::get('thongtingiangday.dsgiangday/available-users/{id}', [ThongTinDotThiController::class, 'getAvailableUsers']);
        // Route::post('store', [ThongTinDotThiController::class, 'saveSecretaryAssignments']);
        // Route::post('update/{id}', [ThongTinDotThiController::class, 'saveSecretaryAssignments']);

        // ===================== KỲ THI =====================
        Route::get('/kythi', [KyThiController::class, 'index'])->name('kythi.index');
        Route::post('/kythi/store', [KyThiController::class, 'store'])->name('kythi.store');
        Route::put('/kythi/{id}', [KyThiController::class, 'update'])->name('kythi.update');
        Route::delete('/kythi/{id}', [KyThiController::class, 'destroy'])->name('kythi.destroy');
        Route::post('/kythi/delete-multiple', [KyThiController::class, 'destroyMultiple'])->name('kythi.destroyMultiple');

        Route::post('/phongthi/auto-create-assign', [PhongThiController::class, 'autoCreateAndAssign'])->name('phongthi.autoCreateAssign');

        Route::post('/kythi/autoSchedule', [KyThiController::class, 'autoSchedule'])->name('kythi.autoSchedule');
        Route::post('/kythi/autoScheduleByTerm', [KyThiController::class, 'autoScheduleByTerm'])->name('kythi.autoScheduleByTerm');
        Route::post('/kythi/autoKyThiTheoKy', [KyThiController::class, 'autoKyThiTheoKy'])->name('kythi.autoKyThiTheoKy');

        Route::get('/courses/{course}/semesters', function ($courseId) {
            $items = CourseSemester::where('course_id', $courseId)
                ->where('status', 'open')
                ->with(['semester', 'academicYear'])
                ->get()
                ->map(function ($item) {
                    return [
                        'semester_id'      => $item->semester_id,
                        'semester_name'    => $item->semester->semester_name ?? '',
                        'academic_year_id' => $item->academic_year_id,
                        'year_name'        => $item->academicYear->start_date->format('Y') . ' - ' . $item->academicYear->end_date->format('Y'),
                    ];
                });

            return response()->json($items);
        });

        Route::get('/kythi/{id}/assign', [KyThiController::class, 'assignLectures'])->name('kythi.assign');
        Route::post('/kythi/{id}/assign', [KyThiController::class, 'storeAssignment'])->name('kythi.assign.store');
        Route::get('/kythi/generate-code', [KyThiController::class, 'generateCode'])->name('kythi.generateCode');

        // Show giảng viên theo id (admin)
        Route::get('/thongtingiangday/giangvien/{id}', [ThongTinGiangDayController::class, 'show'])
            ->name('thongtingiangday.giangvien.show');

        // ======================= GIẢNG VIÊN =======================
        Route::post('/giangvien/create-accounts', [GiangVienController::class, 'createAccounts'])->name('giangvien.createAccounts');

        Route::get('/giangvien', [GiangVienController::class, 'index'])->name('giangvien.index');
        Route::post('/giangvien/store', [GiangVienController::class, 'store'])->name('giangvien.store');
        Route::put('/giangvien/{id}', [GiangVienController::class, 'update'])->name('giangvien.update');
        Route::get('/giangvien/generate-code', [GiangVienController::class, 'generateCode'])->name('giangvien.generateCode');
        Route::delete('/giangvien/{id}', [GiangVienController::class, 'destroy'])->name('giangvien.destroy');
        Route::post('/giangvien/delete-multiple', [GiangVienController::class, 'destroyMultiple'])->name('giangvien.destroyMultiple');

        Route::post('/giangvien/create-accounts-manual', [GiangVienController::class, 'createAccountsManual'])->name('giangvien.createAccountsManual');
        Route::post('/giangvien/import', [GiangVienController::class, 'import'])->name('giangvien.import');
        Route::get('/giangvien/export', [GiangVienController::class, 'export'])->name('giangvien.export');
        Route::get('/giangvien/template', [GiangVienController::class, 'template'])->name('giangvien.template');

        // ======================= TÀI KHOẢN / PHÂN CÔNG THI =======================
        Route::resource('/exam-assignments', ExamAssignmentController::class);
        Route::post('/exam-assignments/multi-delete', [ExamAssignmentController::class, 'multiDelete']);

        Route::get('/taikhoan', [TaiKhoanController::class, 'index'])->name('taikhoan.index');
        Route::post('/taikhoan', [TaiKhoanController::class, 'store'])->name('taikhoan.store');
        Route::put('/taikhoan/{id}', [TaiKhoanController::class, 'update'])->name('taikhoan.update');
        Route::delete('/taikhoan/{id}', [TaiKhoanController::class, 'destroy'])->name('taikhoan.destroy');

        // PROFILE (ADMIN)
        Route::get('/profile', function () { return view('profile.edit'); })->name('profile.edit');
        Route::get('/profile/update', function () { return view('profile.update'); })->name('profile.update');
        Route::get('/profile/destroy', function () { return view('profile.destroy'); })->name('profile.destroy');
    });


// ====================== SUPERADMIN ======================
Route::prefix('superadmin')
    ->middleware(['auth', 'role:superadmin', 'check.first.login'])
    ->name('superadmin.')
    ->group(function () {

        Route::get('/dashboard', [SuperAdminDashboardController::class, 'dashboard'])->name('dashboard');

        // Quản lý trường
        Route::get('/university', [UniversityController::class, 'index'])->name('university.index');
        Route::post('/university/store', [UniversityController::class, 'store'])->name('university.store');
        Route::delete('/university/{id}', [UniversityController::class, 'destroy'])->name('university.destroy');
        Route::delete('/university', [UniversityController::class, 'destroyMultiple'])->name('university.destroyMultiple');

        // Quản lý Admin trường
        Route::get('/university_admins', [UniversityAdminController::class, 'index'])->name('university_admins.index');
        Route::post('/university_admins/store', [UniversityAdminController::class, 'store'])->name('university_admins.store');
        Route::delete('/university_admins/{id}', [UniversityAdminController::class, 'destroy'])->name('university_admins.destroy');
        Route::delete('/university_admins', [UniversityAdminController::class, 'destroyMultiple'])->name('university_admins.destroyMultiple');

        Route::get('settings/roles', [SystemController::class, 'roles'])->name('settings.roles');
        Route::post('settings/roles/store', [SystemController::class, 'storeRole'])->name('settings.roles.store');
        Route::delete('settings/roles/destroy-multiple', [SystemController::class, 'destroyMultipleRoles'])->name('settings.roles.destroyMultiple');

        Route::get('settings/backup/download', [SystemController::class, 'downloadBackup'])->name('backup.download');
        Route::get('settings/backup', [SystemController::class, 'backup'])->name('settings.backup');
        Route::post('settings/backup/restore', [SystemController::class, 'restoreBackup'])->name('backup.restore');

        // Reports / logs / notifications
        Route::get('reports/universities', [ReportController::class, 'byUniversity'])->name('reports.universities');
        Route::get('reports/audit-logs', [ReportController::class, 'auditLogs'])->name('reports.audit');

        Route::get('notifications/index', [SystemNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/store', [SystemNotificationController::class, 'store'])->name('notifications.store');
        Route::post('notifications/update', [SystemNotificationController::class, 'update'])->name('notifications.update');
        Route::post('notifications/delete', [SystemNotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::post('notifications/delete-multiple', [SystemNotificationController::class, 'destroyMultiple'])->name('notifications.destroyMultiple');
    });


// ====================== TRƯỞNG KHOA ======================
Route::prefix('truongkhoa')
    ->middleware(['auth', 'role:truongkhoa', 'check.first.login'])
    ->name('truongkhoa.')
    ->group(function () {

        Route::get('/dashboard', [TruongKhoaDashboardController::class, 'dashboard'])->name('dashboard');

        Route::get('/lichgiangdaycoithi/lichgiangday', [LichGiangDayCoiThiController::class, 'lichgiangday'])
            ->name('lichgiangdaycoithi.lichgiangday');

        Route::get('/lichgiangdaycoithi/lichthitheokhoa', [LichGiangDayCoiThiController::class, 'lichthi'])
            ->name('lichgiangdaycoithi.lichthitheokhoa');

        Route::get('/bomon', [TruongKhoaBoMonController::class, 'index'])->name('bomon.index');
        Route::get('/giangvien', [TruongKhoaGiangVienController::class, 'index'])->name('giangvien.index');

        Route::put('/phancongkhoiluong/assignments/{assignment}/approve', [PhanCongKhoiLuongController::class, 'approveAssignment'])
            ->name('phancongkhoiluong.assignments.approve');

        Route::put('/phancongkhoiluong/assignments/{assignment}/reject', [PhanCongKhoiLuongController::class, 'rejectAssignment'])
            ->name('phancongkhoiluong.assignments.reject');

        Route::post('/khoiluong/recompute', [PhanCongKhoiLuongController::class, 'recomputeWorkloads'])
            ->name('workloads.recompute');

        Route::get('/chuongtrinhhocphan/chuongtrinh', [ChuongTrinhHocPhanController::class, 'chuongtrinh'])
            ->name('chuongtrinhhocphan.chuongtrinh');

        Route::post('/chuongtrinhhocphan/store', [ChuongTrinhHocPhanController::class, 'store'])
            ->name('chuongtrinhhocphan.store');

        Route::post('/chuongtrinhhocphan/destroy-multiple', [ChuongTrinhHocPhanController::class, 'destroyMultiple'])
            ->name('chuongtrinhhocphan.destroyMultiple');

        Route::get('/chuongtrinhhocphan/hocphan', [ChuongTrinhHocPhanController::class, 'hocphan'])
            ->name('chuongtrinhhocphan.hocphan');

        Route::delete('/chuongtrinhhocphan/hocphan/destroy-multiple', [ChuongTrinhHocPhanController::class, 'destroyMultiple'])
            ->name('hocphan.destroyMultiple');

        Route::get('/phancongkhoiluong/phanconggiangday', [PhanCongKhoiLuongController::class, 'phanconggiangday'])
            ->name('phancongkhoiluong.phanconggiangday');

        Route::get('/phancongkhoiluong/khoiluongcongviec', [PhanCongKhoiLuongController::class, 'khoiluongcongviec'])
            ->name('phancongkhoiluong.khoiluongcongviec');

        Route::get('/cuochopkhoa/cuochop', [CuocHopController::class, 'cuochop'])
            ->name('cuochopkhoa.cuochopkhoa');

        Route::post('/cuochopkhoa/cuochop', [CuocHopController::class, 'store'])
            ->name('cuochopkhoa.store');

        Route::put('/cuochopkhoa/cuochop/{id}', [CuocHopController::class, 'update'])
            ->name('cuochopkhoa.update');

        Route::delete('/cuochopkhoa/cuochop/{id}', [CuocHopController::class, 'destroy'])
            ->name('cuochopkhoa.destroy');

        Route::get('/lich-giang-day-coi-thi/lich-ca-nhan', [LichGiangDayCoiThiController::class, 'lichCaNhan'])
            ->name('lichgiangdaycoithi.lichcanhan');

        Route::get('/baocaothongke/baocao', [BaoCaoController::class, 'baocao'])
            ->name('baocaothongke.baocao');
    });


// ====================== TRƯỞNG BỘ MÔN ======================
Route::prefix('truongbomon')
    ->middleware(['auth', 'role:truongbomon'])
    ->name('truongbomon.')
    ->group(function () {

        Route::get('/dashboard', [TruongBoMonDashboardController::class, 'dashboard'])->name('dashboard');

        Route::get('/chuong-trinh-dao-tao', [TBM_CurriculumController::class, 'index'])
            ->name('chuongtrinhdaotao.index');

        Route::post('/chuong-trinh-dao-tao/store', [TBM_CurriculumController::class, 'store'])
            ->name('chuongtrinhdaotao.store');

        Route::post('/chuong-trinh-dao-tao/delete-multiple', [TBM_CurriculumController::class, 'destroyMultiple'])
            ->name('chuongtrinhdaotao.destroyMultiple');

        Route::get('/quanlyhocphan/dshocphan', [QLHocPhanController::class, 'dshocphan'])
            ->name('quanlyhocphan.dshocphan');

        Route::get('/quanlygiangvien/dsgiangvien', [QLGiangVienController::class, 'dsgiangvien'])
            ->name('quanlygiangvien.dsgiangvien');

        Route::get('/quanlygiangvien/phanconggiangday', [QLGiangVienController::class, 'phanconggiangday'])
            ->name('quanlygiangvien.phanconggiangday');

        Route::post('/quanlygiangvien/phanconggiangday/save', [QLGiangVienController::class, 'saveAssignment'])
            ->name('quanlygiangvien.phanconggiangday.save');

        Route::delete('/quanlygiangvien/phanconggiangday/{id}', [QLGiangVienController::class, 'deleteAssignment'])
            ->name('quanlygiangvien.phanconggiangday.delete');

        Route::get('/quanlygiangvien/theodoitiendo', [QLGiangVienController::class, 'theodoitiendo'])
            ->name('quanlygiangvien.theodoitiendo');

        Route::get('hoc-phan/mo-hoc-phan', [QLHocPhanController::class, 'mohocphan'])
            ->name('quanlyhocphan.mohocphan');

        Route::post('hoc-phan/mo-hoc-phan', [QLHocPhanController::class, 'mohocphanStore'])
            ->name('quanlyhocphan.mohocphan.store');

        Route::get('phancongchuyenmon/theo-doi-gio-chuan', [PhanCongChuyenMonController::class, 'theodoitiendogiochuan'])
            ->name('phancongchuyenmon.theodoitiendogiochuan');

        Route::get('/giangvien/dinhmuc-gio-chuan', [QLGiangVienController::class, 'dinhmucGioChuan'])
            ->name('quanlygiangvien.dinhmucgiochuan');

        Route::post('/giangvien/dinhmuc-gio-chuan', [QLGiangVienController::class, 'dinhmucGioChuanUpdate'])
            ->name('quanlygiangvien.dinhmucgiochuan.update');

        // alias không đặt name
        Route::get('giangvien/phancong-giangday', [QLGiangVienController::class, 'phanconggiangday']);
        Route::post('giangvien/phancong-giangday/save', [QLGiangVienController::class, 'saveAssignment']);
        Route::delete('giangvien/phancong-giangday/{id}', [QLGiangVienController::class, 'deleteAssignment']);

        Route::get('/phan-cong-chuyen-mon', [PhanCongChuyenMonController::class, 'index'])
            ->name('phancongchuyenmon.index');

        Route::post('/phan-cong-chuyen-mon', [PhanCongChuyenMonController::class, 'store'])
            ->name('phancongchuyenmon.store');

        Route::get('/dexuathi/dexuatlichthi', [DeXuatThiController::class, 'dexuatlichthi'])
            ->name('dexuathi.dexuatlichthi');

        Route::post('dexuathi', [DeXuatThiController::class, 'store'])
            ->name('dexuathi.store');

        Route::delete('dexuathi/{id}', [DeXuatThiController::class, 'destroy'])
            ->name('dexuathi.destroy');

        Route::get('/duyetbaocao/hopchuyenmon', [DuyetBaoCaoController::class, 'hopchuyenmon'])
            ->name('duyetbaocao.hopchuyenmon');

        Route::get('/duyetbaocao/klcongviec', [DuyetBaoCaoController::class, 'klcongviec'])
            ->name('duyetbaocao.klcongviec');

        Route::get('/duyetbaocao/bcketthuchocphan', [DuyetBaoCaoController::class, 'bcketthuchocphan'])
            ->name('duyetbaocao.bcketthuchocphan');
    });


// ====================== GIẢNG VIÊN ======================
Route::prefix('giangvien')
    ->middleware(['auth', 'role:giangvien'])
    ->name('giangvien.')
    ->group(function () {
        Route::get('/capnhattiendo/hoatdongchuyenmon',
    [CapNhatTienDoGVController::class, 'hoatDongChuyenMon']
)->name('capnhattiendoGV.hoatdongchuyenmon');
        Route::get('/dashboard', [GiangVienDashboardController::class, 'dashboard'])->name('dashboard');

        Route::get('/thongtingiangdaycoithi/lich-giang-day', [ThongTinGiangDayCoiThi::class, 'lichgiangday'])
            ->name('thongtingiangdaycoithi.lichgiangday');

        Route::get('/thongtingiangdaycoithi/lich-coi-thi', [ThongTinGiangDayCoiThi::class, 'lichcoithi'])
            ->name('thongtingiangdaycoithi.lichcoithi');
            Route::get('/thongtingiangdaycoithilichcoithi/{id}/attendance', [ThongTinGiangDayCoiThi::class, 'getMyAttendance'])
            ->name('giangvien.thongtingiangdaycoithi.lichcoithi.attendance.get');

        // API cập nhật điểm danh (JSON)
        Route::post('/thongtingiangdaycoithi/lichcoithi/{id}/attendance', [ThongTinGiangDayCoiThi::class, 'submitMyAttendance'])
            ->name('giangvien.thongtingiangdaycoithi.lichcoithi.attendance.submit');

        Route::get('/khoiluongcongvieckhac/danh-sach', [KhoiLuongCongViecKhac::class, 'dscongviec'])
            ->name('khoiluongcongvieckhac.dscongviec');

        Route::match(['get', 'post'], '/khoiluongcongvieckhac/cap-nhat-trang-thai', [KhoiLuongCongViecKhac::class, 'capnhattrangthai'])
            ->name('khoiluongcongvieckhac.capnhattrangthai');

        Route::get('/thongtinmonhoc/dshocphan', [ThongTinHocPhan::class, 'dshocphan'])
            ->name('thongtinmonhoc.dshocphan');

        Route::get('/thongtinmonhoc/chitiethocphan/{id}', [ThongTinHocPhan::class, 'chitiethocphan'])
            ->name('thongtinmonhoc.chitiethocphan');

        Route::get('/capnhat-tiendo/hoc-phan', [CapNhatTienDoGVController::class, 'tiendoHocPhan'])
            ->name('capnhattiendoGV.tiendohocphan');

        Route::get('/capnhattiendo/tien-do-hoc-phan', [ThongTinHocPhan::class, 'tiendohocphan'])
            ->name('capnhattiendo.tiendohocphan');

        Route::get('/capnhat-tiendo/hoat-dong-chuyen-mon', [ThongTinHocPhan::class, 'hoatdongchuyenmon'])
            ->name('capnhattiendoGV.hoatdongchuyenmon');
    });
