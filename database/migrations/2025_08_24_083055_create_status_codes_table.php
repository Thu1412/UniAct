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
        Schema::create('status_codes', function (Blueprint $table) {
            $table->id(); 
            $table->string('name', 100);
            $table->string('description', 300)->nullable();

            // chỉ lưu ngày, không lưu giờ
            $table->timestamps();
             
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_codes');
    }
};
