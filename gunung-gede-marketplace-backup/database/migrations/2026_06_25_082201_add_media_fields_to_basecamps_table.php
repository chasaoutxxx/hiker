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
        Schema::table('basecamps', function (Blueprint $table) {
            $table->string('video_url')->nullable()->after('website');
            $table->boolean('is_video_active')->default(true)->after('is_active');
            $table->boolean('is_gallery_active')->default(true)->after('is_video_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropColumn(['video_url', 'is_video_active', 'is_gallery_active']);
        });
    }
};
