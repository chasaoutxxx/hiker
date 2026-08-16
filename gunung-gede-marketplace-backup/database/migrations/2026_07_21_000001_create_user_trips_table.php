<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('trail_name')->default('Pendakian Gunung Gede');
            $table->dateTime('start_time');
            $table->dateTime('end_time')->nullable();
            $table->decimal('total_distance_km', 8, 2)->default(0);
            $table->decimal('elevation_gain', 8, 2)->default(0);
            $table->decimal('elevation_loss', 8, 2)->default(0);
            $table->decimal('avg_speed_kmh', 8, 2)->default(0);
            $table->decimal('max_speed_kmh', 8, 2)->default(0);
            $table->longText('path_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_trips');
    }
};
