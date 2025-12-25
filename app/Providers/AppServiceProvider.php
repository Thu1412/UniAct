<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\University;
use App\Observers\AuditObserver;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\User;
use App\Models\Lecture;
use App\Models\ExamProctoring;
use App\Observers\ExamProctoringObserver;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('vi');

        // Observer
        ExamProctoring::observe(ExamProctoringObserver::class);
        University::observe(AuditObserver::class);
        Faculty::observe(AuditObserver::class);
        Department::observe(AuditObserver::class);
        Lecture::observe(AuditObserver::class);

        // Composer chung cho TẤT CẢ view
        View::composer('*', function ($view) {
            $shortName = 'Admin'; // mặc định
            $authUser  = Auth::user();

            // Tên viết tắt trường
            if ($authUser && $authUser->university_id) {
                $university = University::find($authUser->university_id);
                $shortName  = $university?->short_name ?? 'Admin';
            }

            // ===== Thống kê online =====
            $totalOnline    = 0;
            $teacherOnline  = 0; // giảng viên
            $managerOnline  = 0; // trưởng khoa + trưởng bộ môn

            if ($authUser) {
                $timeout = now()->subMinutes(10); // ai hoạt động 10 phút gần nhất coi là online

                $baseQuery = User::whereNotNull('last_activity_at')
                    ->where('last_activity_at', '>=', $timeout);

                // Nếu chỉ tính trong cùng trường
                if ($authUser->university_id) {
                    $baseQuery->where('university_id', $authUser->university_id);
                }

                // Tổng online
                $totalOnline = (clone $baseQuery)->count();

                // Giảng viên
                $teacherOnline = (clone $baseQuery)
                    ->where('role', 'giangvien')
                    ->count();

                // Trưởng khoa + Trưởng bộ môn
                $managerOnline = (clone $baseQuery)
                    ->whereIn('role', ['truongkhoa', 'truongbomon'])
                    ->count();
            }

            // Bơm biến cho view
            $view->with([
                'shortName'     => $shortName,
                'user'          => $authUser,
                'totalOnline'   => $totalOnline,
                'teacherOnline' => $teacherOnline,
                'managerOnline' => $managerOnline,
            ]);
        });
    }
}
