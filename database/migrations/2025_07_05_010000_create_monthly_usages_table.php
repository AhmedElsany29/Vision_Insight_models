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
        Schema::create('monthly_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('month_year'); // Format: YYYY-MM
            $table->integer('storage_used')->default(0); // in bytes
            $table->integer('files_uploaded')->default(0);
            $table->integer('ai_operations')->default(0);
            $table->integer('models_used')->default(0);
            $table->timestamps();
            
            // Ensure one record per user per month
            $table->unique(['user_id', 'month_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_usages');
    }
}; 