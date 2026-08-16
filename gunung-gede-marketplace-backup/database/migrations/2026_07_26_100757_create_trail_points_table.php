<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trail_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trail_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->string('identifier')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('elevation')->nullable();
            $table->decimal('distance_from_basecamp', 8, 2)->nullable();
            $table->string('estimated_time')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('trail_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trail_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('trails', function (Blueprint $table) {
            $table->string('route_color')->default('#16A34A');
            $table->integer('route_stroke_width')->default(4);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trail_routes');
        Schema::dropIfExists('trail_points');
        Schema::table('trails', function (Blueprint $table) {
            $table->dropColumn(['route_color', 'route_stroke_width']);
        });
    }
};
