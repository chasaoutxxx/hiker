<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('basecamp_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('basecamp_id')->constrained()->onDelete('cascade');
            $table->foreignId('facility_id')->constrained()->onDelete('cascade');
            $table->boolean('is_available')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['basecamp_id', 'facility_id']);
            $table->index(['basecamp_id', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('basecamp_facilities');
    }
};