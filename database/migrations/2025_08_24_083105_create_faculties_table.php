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
        Schema::create('faculties', function (Blueprint $table) {
            $table->id(); 
            $table->string('faculty_name', 250);
            $table->foreignId('university_id')
                  ->constrained('universities')
                  ->onDelete('cascade'); 
            $table->unsignedBigInteger('status_id')->nullable();

            // chỉ lưu ngày, không lưu giờ
            $table->timestamps();
             
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('faculties');
    }
};
