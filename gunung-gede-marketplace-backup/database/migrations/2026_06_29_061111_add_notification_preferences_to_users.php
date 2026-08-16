<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notif_in_app')->default(true)->after('is_active');
            $table->boolean('notif_email')->default(false)->after('notif_in_app');
            $table->boolean('notif_whatsapp')->default(false)->after('notif_email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notif_in_app', 'notif_email', 'notif_whatsapp']);
        });
    }
};
