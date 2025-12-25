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
        Schema::create('lectures', function (Blueprint $table) {
            $table->id();  
            $table->string('lecturer_code', 100)->nullable();
            $table->string('full_name', 250);
            $table->string('degree', 150)->nullable();
            $table->string('email', 200)->nullable();
            $table->string('phone', 50)->nullable();

            $table->foreignId('department_id')
                  ->constrained('departments')
                  ->onDelete('cascade');

            $table->foreignId('university_id')
                  ->constrained('universities')
                  ->onDelete('cascade');

            $table->foreignId('status_id')
                  ->nullable()
                  ->constrained('status_codes')
                  ->onDelete('set null');

            /**
             * 👉 Thêm cột max_standard_hours theo yêu cầu thầy:
             *    Giới hạn số tiết tối đa/năm của giảng viên.
             *    Mặc định 600 nhưng trưởng khoa có thể chỉnh tuỳ GV.
             */
            $table->float('max_standard_hours')
                  ->default(600)
                  ->comment('Định mức giờ chuẩn tối đa/năm của giảng viên');

            // chỉ lưu ngày, không lưu giờ
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lectures');
    }
};
