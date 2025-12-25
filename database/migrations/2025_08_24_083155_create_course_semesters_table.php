<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_semesters', function (Blueprint $table) {
            $table->id();

            // Liên kết môn học
            $table->foreignId('course_id')
                  ->constrained('courses')
                  ->cascadeOnDelete();

            // Liên kết học kỳ
            $table->foreignId('semester_id')
                  ->constrained('semesters')
                  ->cascadeOnDelete();

            // Liên kết năm học
            $table->foreignId('academic_year_id')
                  ->constrained('academic_years')
                  ->cascadeOnDelete();

            // 🔹 Giữ lại cột status TEXT cho script restore cũ (open/closed)
            $table->string('status', 50)
                  ->nullable()
                  ->comment('Legacy: open/closed từ bản cũ, chỉ dùng cho khôi phục dữ liệu cũ');

            // 🔹 Cột mới: status_id tham chiếu status_codes
            $table->foreignId('status_id')
                  ->nullable()
                  ->constrained('status_codes')
                  ->nullOnDelete();

            $table->timestamps();

            // Duy nhất theo course + semester + year
            $table->unique(
                ['course_id', 'semester_id', 'academic_year_id'],
                'course_semesters_unique_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_semesters');
    }
};
