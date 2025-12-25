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
        Schema::create('exam_lectures', function (Blueprint $table) {
            $table->id();

            // 🔗 Ca thi
            $table->foreignId('exam_proctoring_id')
                  ->constrained('exam_proctorings')
                  ->cascadeOnDelete();

            // 🔗 Giảng viên / thanh tra
            $table->foreignId('lecture_id')
                  ->constrained('lectures')
                  ->cascadeOnDelete();

            // 🔹 Vai trò: giangvien | trothong
            $table->string('assignment_type', 20);

            // ================== ĐIỂM DANH ==================
            // pending | in_progress | completed | absent
            $table->enum('attendance_status', [
                'pending',
                'in_progress',
                'completed',
                'absent'
            ])->default('pending')
              ->comment('Trạng thái điểm danh của từng giảng viên trong ca thi');

            // Ghi chú khi điểm danh
            $table->text('attendance_note')->nullable();

            // Thời điểm thực hiện điểm danh
            $table->timestamp('attendance_time')->nullable();
            // =================================================

            $table->timestamps();

            // Không cho trùng người – ca – vai trò
            $table->unique(
                ['exam_proctoring_id', 'lecture_id', 'assignment_type'],
                'exam_lectures_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_lectures');
    }
};
