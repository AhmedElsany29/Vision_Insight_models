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
        Schema::create('model_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('model_id')->constrained('ai_models')->onDelete('cascade');
            $table->string('month_year'); // Format: YYYY-MM
            $table->integer('usage_count')->default(0);
            $table->timestamps();
            
            // Ensure one record per user per model per month
            $table->unique(['user_id', 'model_id', 'month_year']);
            
            // Indexes for better performance
            $table->index(['user_id', 'month_year']);
            $table->index(['model_id', 'month_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_usages');
    }
};
