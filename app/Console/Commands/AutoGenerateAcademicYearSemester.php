<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use App\Models\University;
use App\Models\AcademicYear;
use App\Models\Semester;

class AutoGenerateAcademicYearSemester extends Command
{
    protected $signature = 'school:auto-generate-years-semesters';
    protected $description = 'Tự động sinh Năm học và Học kỳ dựa vào thời gian máy chủ';

    public function handle()
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $startYear = ($now->month >= 9) ? $now->year : ($now->year - 1);
        $endYear   = $startYear + 1;

        $yearCode  = "{$startYear} - {$endYear}";
        $startDate = Carbon::create($startYear, 9, 1, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();
        $endDate   = Carbon::create($endYear, 8, 31, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();

        $universities = University::query()->whereIn('status_id', [1])->get(); 

        foreach ($universities as $uni) {

            $academicYear = AcademicYear::updateOrCreate(
                [
                    'university_id' => $uni->id,
                    'year_code'     => $yearCode,
                ],
                [
                    'start_date'    => $startDate,
                    'end_date'      => $endDate,
                ]
            );
            $s1Start = Carbon::create($startYear, 9, 1, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();
            $s1End   = Carbon::create($startYear, 12, 31, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();

            $s2Start = Carbon::create($endYear, 1, 1, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();
            $s2End   = Carbon::create($endYear, 4, 30, 0, 0, 0, 'Asia/Ho_Chi_Minh')->toDateString();


            Semester::updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'order_number' => 1],
                ['semester_name' => 'Học kỳ 1']
            );

            if ($now->greaterThanOrEqualTo(Carbon::create($endYear, 1, 1, 0, 0, 0, 'Asia/Ho_Chi_Minh'))) {
                Semester::updateOrCreate(
                    ['academic_year_id' => $academicYear->id, 'order_number' => 2],
                    ['semester_name' => 'Học kỳ 2']
                );
            }

        }

        $this->info("Auto-generate done for {$yearCode} at {$now}");
        return 0;
    }
}
