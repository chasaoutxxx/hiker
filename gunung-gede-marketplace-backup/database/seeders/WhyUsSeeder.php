<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\WhyUs\Models\WhyUs;

class WhyUsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $whyUsItems = [
            [
                'title' => 'Kemitraan Resmi & Simaksi 100% Valid',
                'description' => 'Kami terhubung langsung dengan sistem Balai Besar TNGGP. Tiket SIMAKSI Anda dijamin legal, aman, dan terdaftar resmi di pintu masuk.',
                'icon' => 'fa-solid fa-shield-halved',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Layanan Terintegrasi & Praktis',
                'description' => 'Tidak perlu pusing mencari secara terpisah. Booking tiket basecamp, sewa alat camping premium, hingga pesan Guide & Porter dalam satu platform terpadu.',
                'icon' => 'fa-solid fa-wand-magic-sparkles',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Guide & Porter Lokal Bersertifikasi',
                'description' => 'Didampingi oleh porter dan pemandu lokal berlisensi yang ramah, profesional, serta terlatih untuk mengutamakan keselamatan dan kenyamanan Anda.',
                'icon' => 'fa-solid fa-user-check',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Transaksi Transparan & Instan',
                'description' => 'Nikmati kemudahan transaksi dengan berbagai metode pembayaran aman. Tanpa biaya tersembunyi, lengkap dengan e-invoice instan yang dikirim langsung.',
                'icon' => 'fa-solid fa-credit-card',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Dukungan Emergency & CS 24/7',
                'description' => 'Tim support kami siap mendampingi perjalanan Anda 24/7 untuk membantu kendala sebelum mendaki, saat di lapangan, hingga kepulangan Anda.',
                'icon' => 'fa-solid fa-headset',
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($whyUsItems as $item) {
            WhyUs::updateOrCreate(['title' => $item['title']], $item);
        }
    }
}
