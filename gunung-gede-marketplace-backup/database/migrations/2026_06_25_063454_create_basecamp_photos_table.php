<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('basecamp_photos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->index();
            $table->foreignId('basecamp_id')->constrained()->onDelete('cascade');
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->string('caption')->nullable();
            $table->enum('type', ['gallery', 'facility', 'room', 'food', 'view', 'other'])->default('gallery');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['basecamp_id', 'type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('basecamp_photos');
    }
};