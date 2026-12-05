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
        Schema::table('shares', function (Blueprint $table) {
            $table->unsignedInteger('download_count')->default(0)->after('description');
            $table->unsignedInteger('copy_count')->default(0)->after('download_count');
            $table->unsignedInteger('view_count')->default(0)->after('copy_count');
            $table->timestamp('last_downloaded_at')->nullable()->after('view_count');
            $table->timestamp('last_copied_at')->nullable()->after('last_downloaded_at');
            $table->timestamp('last_viewed_at')->nullable()->after('last_copied_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shares', function (Blueprint $table) {
            $table->dropColumn([
                'download_count',
                'copy_count', 
                'view_count',
                'last_downloaded_at',
                'last_copied_at',
                'last_viewed_at'
            ]);
        });
    }
};
