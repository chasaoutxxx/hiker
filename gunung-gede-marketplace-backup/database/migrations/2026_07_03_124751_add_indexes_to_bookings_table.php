<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index('check_in_date');
            $table->index('status');
            $table->index(['basecamp_id', 'check_in_date']);
            $table->index(['basecamp_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['check_in_date']);
            $table->dropIndex(['status']);
            $table->dropIndex(['basecamp_id', 'check_in_date']);
            $table->dropIndex(['basecamp_id', 'status']);
        });
    }
};
