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
        Schema::create('visionais', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('file_id'); // Link to the file (image)
            $table->unsignedBigInteger('user_id'); // Link to the user
            $table->text('result')->nullable(); // Result of the Vision AI analysis
            $table->timestamps();

            // Foreign keys
            $table->foreign('file_id')->references('id')->on('files')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visionais');
    }
};