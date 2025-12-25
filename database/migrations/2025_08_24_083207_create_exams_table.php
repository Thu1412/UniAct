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
        Schema::create('exams', function (Blueprint $table) {
    $table->id();

    // 🔹 Khóa ngoại liên kết môn học, năm học, học kỳ
    $table->foreignId('course_id')
      ->nullable()
      ->constrained('courses')
      ->cascadeOnDelete();

        $table->foreignId('academic_year_id')
      ->nullable()
      ->constrained('academic_years')
      ->cascadeOnDelete();

       $table->foreignId('semester_id')
      ->nullable()
      ->constrained('semesters')
      ->cascadeOnDelete();

    // 🔹 Mã kỳ thi (thêm dòng này)
    $table->string('exam_code', 50)->unique()->nullable();

    // 🔹 Thông tin cơ bản
    $table->string('exam_name', 250)->nullable();
    $table->string('exam_type', 50)->nullable(); // giữa kỳ, cuối kỳ,...
    $table->string('exam_batch', 50)->nullable();
    $table->string('exam_form', 100)->nullable(); // online/offline
    $table->longText('notes')->nullable();

    // 🔹 Thời gian
    $table->timestamp('exam_start')->useCurrent();
    $table->timestamp('exam_end')->useCurrent();

    // 🔹 Phòng thi
    $table->foreignId('room_id')
        ->nullable()
        ->constrained('rooms')
        ->nullOnDelete();

    // 🔹 Số lượng sinh viên dự kiến
    $table->integer('expected_students')->nullable();

    // 🔹 Số giám thị cần phân công
    $table->integer('required_proctors')->nullable();

    // 🔹 Trạng thái (liên kết với bảng status_codes)
    $table->foreignId('status_id')
        ->nullable()
        ->constrained('status_codes')
        ->nullOnDelete();

    // 🔹 Các index để truy vấn nhanh
    $table->index('exam_start');
    $table->index(['academic_year_id', 'semester_id']);
    $table->index('room_id');
    $table->index('status_id');

    // 🔹 Ngày tạo / sửa, chỉ lưu ngày
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
