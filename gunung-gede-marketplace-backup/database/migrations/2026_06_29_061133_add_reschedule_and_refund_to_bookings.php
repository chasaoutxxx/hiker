<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->date('rescheduled_to')->nullable()->after('check_in_date');
            $table->timestamp('rescheduled_at')->nullable()->after('rescheduled_to');
            $table->decimal('refund_amount', 15, 2)->default(0)->after('total_amount');
            $table->timestamp('refunded_at')->nullable()->after('refund_amount');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['rescheduled_to', 'rescheduled_at', 'refund_amount', 'refunded_at']);
        });
    }
};
