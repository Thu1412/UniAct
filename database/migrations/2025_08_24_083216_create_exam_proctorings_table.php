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
        Schema::create('exam_proctorings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained('exams')
                ->cascadeOnDelete();

            // Giảng viên (có thể là giám thị chính/giám thị...)
            $table->foreignId('lecture_id')
                ->constrained('lectures')
                ->cascadeOnDelete();

            /**
             * ✅ NEW: User được bầu làm người quản lý kỳ thi (thư ký)
             * - nullable vì không phải ca nào cũng có user quản lý
             * - nullOnDelete để nếu user bị xóa thì ca thi vẫn còn
             */
            $table->foreignId('secretary_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            /**
             * ✅ NEW: Vai trò của user này trong ca thi (thuky/chinh/phu/dubi)
             * (nếu anh chỉ dùng thư ký thì cứ lưu 'thuky')
             */
            $table->string('secretary_assignment_type', 20)->nullable();

            $table->string('assignment_type', 20);
            $table->integer('proctor_order')->nullable();

            $table->foreignId('status_id')->nullable()
                ->constrained('status_codes')
                ->nullOnDelete();

            $table->string('course_name', 250)->nullable();

            $table->foreignId('room_id')->nullable()
                ->constrained('rooms')
                ->nullOnDelete();

            $table->string('exam_name', 250)->nullable();
            $table->string('exam_type', 50)->nullable();
            $table->string('exam_form', 100)->nullable();

            // Thời gian thi
            $table->timestamp('exam_start')->nullable();
            $table->timestamp('exam_end')->nullable();

            // Thời lượng tính theo phút
            $table->integer('duration_minutes')->nullable();

            // Số lượng / phân công
            $table->integer('expected_students')->nullable();
            $table->integer('required_proctors')->nullable();
            $table->integer('required_assistants')->nullable();
            $table->integer('assigned_proctors')->default(0);
            $table->integer('assigned_assistants')->default(0);

            // Trạng thái điểm danh
            $table->enum('attendance_status', ['pending', 'in_progress', 'completed', 'absent'])
                ->default('pending')
                ->comment('Trạng thái điểm danh giám thị: pending = chưa, in_progress = đang, completed = xong, absent = vắng');

            $table->timestamps();

            // Index hỗ trợ tra cứu nhanh
            $table->index(['exam_id', 'lecture_id']);
            $table->index(['room_id']);
            $table->index(['exam_start', 'exam_end']);

            // ✅ NEW index cho thư ký/user quản lý
            $table->index(['secretary_user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_proctorings');
    }
};
