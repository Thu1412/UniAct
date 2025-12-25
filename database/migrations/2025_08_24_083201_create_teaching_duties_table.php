<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('teaching_duties', function (Blueprint $table) {
            $table->id();

            // ===== Thuộc tính nhiệm vụ giảng dạy =====
            $table->string('duty_type', 50)->nullable();     // lecture/lab/makeup/exam...
            $table->decimal('hours', 5, 2)->nullable();      // số giờ
            $table->string('class_group', 100)->nullable();  // VD: CNTT-K19A
            $table->string('venue', 150)->nullable();        // ghi tay địa điểm

            // Ngày dạy
            $table->date('duty_date')->nullable();

            // Ghi chú
            $table->string('notes', 500)->nullable();

            // Thời gian dạy
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();

            /**
             * ✅ CỘT LEGACY – BẮT BUỘC để restore dữ liệu cũ
             * Script cũ đang insert field `status` (pending/approved/...)
             */
            $table->string('status', 50)
                  ->default('pending')
                  ->comment('Legacy status string for old restore scripts');

            /**
             * Trạng thái chuẩn (mới) – liên kết status_codes
             */
            $table->foreignId('status_id')->nullable()
                  ->constrained('status_codes')
                  ->nullOnDelete();

            // ===== Khoá ngoại chính =====
            $table->foreignId('lecture_id')->nullable()
                  ->constrained('lectures')
                  ->nullOnDelete();

            $table->foreignId('course_id')
                  ->constrained('courses')
                  ->cascadeOnDelete();

            $table->foreignId('academic_year_id')
                  ->constrained('academic_years')
                  ->cascadeOnDelete();

            $table->foreignId('semester_id')
                  ->constrained('semesters')
                  ->cascadeOnDelete();

            // Phòng học
            $table->foreignId('room_id')->nullable()
                  ->constrained('rooms')
                  ->nullOnDelete();

            $table->timestamps();

            // ===== Index tối ưu tra cứu =====
            $table->index(['room_id', 'start_time', 'end_time'], 'td_room_time_idx');
            $table->index(['lecture_id', 'start_time', 'end_time'], 'td_lecture_time_idx');
            $table->index(['academic_year_id', 'semester_id'], 'td_year_sem_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('teaching_duties');
    }
};
