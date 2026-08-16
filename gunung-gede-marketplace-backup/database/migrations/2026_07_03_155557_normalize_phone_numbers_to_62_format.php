<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function normalize(string $phone): string
    {
        // Hapus semua karakter non-digit
        $phone = preg_replace('/\D/', '', $phone);

        // 08xxx → 628xxx
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        return $phone;
    }

    public function up(): void
    {
        // 1. Tabel users — kolom phone
        $users = DB::table('users')->whereNotNull('phone')->where('phone', '!=', '')->get(['id', 'phone']);
        foreach ($users as $u) {
            $normalized = $this->normalize($u->phone);
            if ($normalized !== $u->phone) {
                DB::table('users')->where('id', $u->id)->update(['phone' => $normalized]);
            }
        }

        // 2. Tabel basecamps — kolom phone, phone_owner, whatsapp
        $basecamps = DB::table('basecamps')->get(['id', 'phone', 'phone_owner', 'whatsapp']);
        foreach ($basecamps as $b) {
            $update = [];
            if (!empty($b->phone)) {
                $n = $this->normalize($b->phone);
                if ($n !== $b->phone) $update['phone'] = $n;
            }
            if (!empty($b->phone_owner)) {
                $n = $this->normalize($b->phone_owner);
                if ($n !== $b->phone_owner) $update['phone_owner'] = $n;
            }
            if (!empty($b->whatsapp)) {
                $n = $this->normalize($b->whatsapp);
                if ($n !== $b->whatsapp) $update['whatsapp'] = $n;
            }
            if (!empty($update)) {
                DB::table('basecamps')->where('id', $b->id)->update($update);
            }
        }

        // 3. Tabel booking_members — kolom phone
        $members = DB::table('booking_members')->whereNotNull('phone')->where('phone', '!=', '')->get(['id', 'phone']);
        foreach ($members as $m) {
            $normalized = $this->normalize($m->phone);
            if ($normalized !== $m->phone) {
                DB::table('booking_members')->where('id', $m->id)->update(['phone' => $normalized]);
            }
        }

        // 4. Tabel admin_contacts — kolom value (untuk type whatsapp)
        $contacts = DB::table('admin_contacts')->where('type', 'whatsapp')->get(['id', 'value']);
        foreach ($contacts as $c) {
            if (!empty($c->value)) {
                $normalized = $this->normalize($c->value);
                if ($normalized !== $c->value) {
                    DB::table('admin_contacts')->where('id', $c->id)->update(['value' => $normalized]);
                }
            }
        }

        // 5. Tabel settings — whatsapp_admin_number
        $setting = DB::table('settings')->where('key', 'whatsapp_admin_number')->first();
        if ($setting && !empty($setting->value)) {
            $normalized = $this->normalize($setting->value);
            if ($normalized !== $setting->value) {
                DB::table('settings')->where('key', 'whatsapp_admin_number')->update(['value' => $normalized]);
            }
        }
    }

    public function down(): void
    {
        // Tidak bisa di-rollback karena kita tidak menyimpan nilai aslinya
    }
};
