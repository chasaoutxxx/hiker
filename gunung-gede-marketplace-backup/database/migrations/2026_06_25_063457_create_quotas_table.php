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
        Schema::create('quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('basecamp_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('quota_limit');
            $table->integer('quota_used')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['basecamp_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotas');
    }
};
