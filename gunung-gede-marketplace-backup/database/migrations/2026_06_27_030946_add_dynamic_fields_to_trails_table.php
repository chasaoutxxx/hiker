<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->json('gallery_images')->nullable()->after('cover_image');
            $table->integer('elevation_m')->nullable()->after('estimated_hours');
            $table->integer('temperature_min')->nullable()->after('elevation_m');
            $table->integer('temperature_max')->nullable()->after('temperature_min');
        });
    }

    public function down(): void
    {
        Schema::table('trails', function (Blueprint $table) {
            $table->dropColumn(['gallery_images', 'elevation_m', 'temperature_min', 'temperature_max']);
        });
    }
};
