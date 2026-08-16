<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_of_transfer')->nullable()->after('payment_details');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('confirmed_by')->nullable()->after('cancelled_by');
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('proof_of_transfer');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['confirmed_by', 'confirmed_at']);
        });
    }
};
