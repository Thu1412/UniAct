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
        Schema::table('exam_proctorings', function (Blueprint $table) {
            // Drop foreign key constraint
            $table->dropForeign(['lecture_id']);
            
            // Make lecture_id nullable
            $table->foreignId('lecture_id')->nullable()->change();
            
            // Re-add foreign key constraint (nullable)
            $table->foreign('lecture_id')
                  ->references('id')
                  ->on('lectures')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_proctorings', function (Blueprint $table) {
            // Drop foreign key
            $table->dropForeign(['lecture_id']);
            
            // Make lecture_id NOT NULL again
            $table->foreignId('lecture_id')->nullable(false)->change();
            
            // Re-add foreign key constraint (NOT NULL)
            $table->foreign('lecture_id')
                  ->references('id')
                  ->on('lectures')
                  ->onDelete('cascade');
        });
    }
};
