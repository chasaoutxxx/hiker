<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->onDelete('cascade');
            $table->foreignId('facility_id')->constrained()->onDelete('cascade');
            $table->boolean('is_included')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['package_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_facilities');
    }
};