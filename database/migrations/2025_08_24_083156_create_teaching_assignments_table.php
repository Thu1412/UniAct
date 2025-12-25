<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();

            // 🔗 Giảng viên
            $table->foreignId('lecture_id')
                  ->constrained('lectures')
                  ->cascadeOnDelete();

            // 🔗 Môn học mở theo học kỳ + năm học
            $table->foreignId('course_semester_id')
                  ->constrained('course_semesters')
                  ->cascadeOnDelete();

            // Số nhóm lý thuyết / thực hành của giảng viên này
            $table->unsignedInteger('theory_groups')->default(0);
            $table->unsignedInteger('practice_groups')->default(0);

            // Tổng số tiết tính ra (15/tín chỉ LT, 30/tín chỉ TH * số nhóm)
            $table->unsignedInteger('total_periods')->default(0);

            // ✅ Admin tự phân công thì auto duyệt
            $table->string('dean_status')->default('pending'); // approved | pending | rejected...
            $table->string('dean_note', 500)->nullable();

            // Có thể thêm:
            $table->string('note', 500)->nullable();

            // Để sau này còn check xem gán vượt định mức không
            $table->foreignId('academic_year_id')
                  ->constrained('academic_years')
                  ->cascadeOnDelete();

            $table->foreignId('semester_id')
                  ->constrained('semesters')
                  ->cascadeOnDelete();

            $table->timestamps();

            // 1 giảng viên – 1 môn mở – 1 HK/NH chỉ có 1 dòng (tuỳ anh)
            $table->unique(
                ['lecture_id', 'course_semester_id'],
                'ta_lecture_course_sem_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
    }
};
