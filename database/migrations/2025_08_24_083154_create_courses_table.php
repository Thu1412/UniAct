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
        Schema::create('courses', function (Blueprint $table) {
            $table->id(); // AUTO_INCREMENT

            $table->string('course_code', 100)->unique();
            $table->string('course_name', 250);

            $table->unsignedBigInteger('course_group_id')->nullable();
            $table->string('course_group', 100)->nullable();

            /**
             * 👉 Tín chỉ tổng (cột cũ)
             */
            $table->integer('credit')->nullable();

            /**
             * 👉 Thêm 2 cột mới theo yêu cầu thầy:
             *    - theory_credits: tín chỉ lý thuyết (1 TC = 15 tiết)
             *    - practice_credits: tín chỉ thực hành (1 TC = 30 tiết)
             */
            $table->integer('theory_credits')->nullable()
                  ->comment('Số tín chỉ lý thuyết (1 TC = 15 tiết)');
            $table->integer('practice_credits')->nullable()
                  ->comment('Số tín chỉ thực hành (1 TC = 30 tiết)');

            $table->unsignedBigInteger('education_program_id');
            $table->unsignedBigInteger('department_id');

            // học kỳ gợi ý (có thể dùng như "HK trong CTĐT")
            $table->unsignedBigInteger('semester_id')->nullable();

            // thêm 2 cột quản lý người tạo & người sửa
            $table->foreignId('created_by')->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->foreignId('updated_by')->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // chỉ lưu ngày, không lưu giờ
            $table->timestamps();

            // foreign keys
            $table->foreign('education_program_id')
                  ->references('id')->on('education_programs')
                  ->onDelete('cascade');

            $table->foreign('department_id')
                  ->references('id')->on('departments')
                  ->onDelete('cascade');

            $table->index('course_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
