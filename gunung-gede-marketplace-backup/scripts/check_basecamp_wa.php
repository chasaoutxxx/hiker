<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== BASEcamp WA CONTACT ===\n\n";
$basecamps = \App\Domain\Basecamp\Models\Basecamp::all();
foreach ($basecamps as $bc) {
    echo "ID: {$bc->id}\n";
    echo "Nama: {$bc->name}\n";
    echo "whatsapp: " . ($bc->whatsapp ?? '(kosong)') . "\n";
    echo "phone_owner: " . ($bc->phone_owner ?? '(kosong)') . "\n";
    echo "phone: " . ($bc->phone ?? '(kosong)') . "\n\n";
}

echo "\n=== ALUR KIRIM WA KE BASEcamp ===\n\n";
echo "1. Booking baru → notifikasi ke super_admin + admin_basecamp (via in-app)\n";
echo "2. WA dikirim ke nomor WA di tabel basecamps (kolom whatsapp)\n";
echo "3. Prioritas: whatsapp → phone_owner → phone\n";
echo "4. Admin_basecamp juga dapet notifikasi via akun user mereka (in-app)\n";
echo "5. Harga/ nominal pembayaran OTOMATIS DISEMBUNYIKAN untuk admin_basecamp\n";
