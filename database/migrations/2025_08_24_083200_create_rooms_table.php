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
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);                    // Tên phòng
            $table->string('type', 50)->nullable();         // Loại phòng

            
            $table->string('category', 20)->nullable()->default(null);

            $table->integer('capacity')->nullable();        // Sức chứa
            $table->string('location', 200)->nullable();    // Vị trí

            $table->unsignedBigInteger('university_id');    // Trường/CSGD
            $table->unsignedBigInteger('status_id')->nullable();

            $table->boolean('is_locked')->default(false)
                  ->comment('Phòng đã bị khóa lịch thi (đã được xếp thi), không được xếp trùng');

            $table->text('description')->nullable();

            $table->timestamps();

            // 🔸 Khóa ngoại
            $table->foreign('university_id')
                  ->references('id')
                  ->on('universities')
                  ->onDelete('cascade');

            // (Tuỳ chọn) index cho category để lọc nhanh
            $table->index(['university_id', 'category'], 'rooms_university_category_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
