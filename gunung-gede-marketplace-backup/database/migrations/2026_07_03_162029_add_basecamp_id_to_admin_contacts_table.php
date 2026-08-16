<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_contacts', function (Blueprint $table) {
            // Tambah kolom basecamp_id untuk mengkaitkan kontak ke basecamp tertentu
            $table->unsignedBigInteger('basecamp_id')->nullable()->after('type');
            $table->string('label_type')->nullable()->after('basecamp_id'); // 'whatsapp' atau 'phone_owner'
            $table->foreign('basecamp_id')->references('id')->on('basecamps')->onDelete('cascade');
        });

        // Seed kontak WA dari semua basecamp yang sudah punya nomor WA
        $basecamps = DB::table('basecamps')->whereNotNull('whatsapp')->where('whatsapp', '!=', '')->get(['id', 'name', 'whatsapp']);
        foreach ($basecamps as $bc) {
            // Cek apakah sudah ada kontak untuk basecamp ini
            $exists = DB::table('admin_contacts')
                ->where('basecamp_id', $bc->id)
                ->where('label_type', 'whatsapp')
                ->exists();

            if (!$exists) {
                DB::table('admin_contacts')->insert([
                    'type'       => 'whatsapp',
                    'basecamp_id'=> $bc->id,
                    'label_type' => 'whatsapp',
                    'label'      => 'WA Basecamp: ' . $bc->name,
                    'value'      => $bc->whatsapp,
                    'is_active'  => true,
                    'is_cs_online' => false,
                    'is_hotline' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('admin_contacts', function (Blueprint $table) {
            $table->dropForeign(['basecamp_id']);
            $table->dropColumn(['basecamp_id', 'label_type']);
        });
    }
};
