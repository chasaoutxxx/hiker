<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('reschedule_requested_to')->nullable()->after('rescheduled_at');
            $table->string('reschedule_status')->nullable()->after('reschedule_requested_to');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['reschedule_requested_to', 'reschedule_status']);
        });
    }
};
