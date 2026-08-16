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
        Schema::table('basecamps', function (Blueprint $table) {
            $table->boolean('is_phone_active')->default(true)->after('phone');
            $table->boolean('is_whatsapp_active')->default(true)->after('whatsapp');
            $table->boolean('is_email_active')->default(true)->after('email');
            $table->boolean('is_website_active')->default(true)->after('website');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('basecamps', function (Blueprint $table) {
            $table->dropColumn(['is_phone_active', 'is_whatsapp_active', 'is_email_active', 'is_website_active']);
        });
    }
};
