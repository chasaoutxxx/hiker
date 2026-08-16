<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\Merchandise\Models\Merchandise;
use Illuminate\Support\Str;

class MerchandiseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $samples = [
            [
                'name' => 'Kaos Pendaki Gunung Gede (Official)',
                'slug' => 'kaos-pendaki-gunung-gede-official',
                'description' => 'Kaos pendaki premium dengan desain eksklusif siluet Gunung Gede Pangrango. Bahan Cotton Combed 30s super soft, adem, menyerap keringat, dan sangat nyaman digunakan baik saat mendaki maupun aktivitas harian. Menggunakan tinta sablon plastisol premium yang elastis dan tahan lama.',
                'price' => 135000,
                'stock' => 50,
                'cover_image' => 'merchandise/covers/kaos-gede.webp',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Topi Rimba Gede Pangrango',
                'slug' => 'topi-rimba-gede-pangrango',
                'description' => 'Topi rimba berkualitas tinggi yang dirancang untuk melindungi Anda dari paparan sinar matahari terik saat melakukan trekking. Dilengkapi tali pengikat dagu yang dapat diatur ukurannya dan lubang ventilasi udara samping agar kepala tetap sejuk. Menggunakan bahan ripstop tebal dan antipanas.',
                'price' => 85000,
                'stock' => 30,
                'cover_image' => 'merchandise/covers/topi-rimba.webp',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Gantungan Kunci Kayu Edelweiss',
                'slug' => 'gantungan-kunci-kayu-edelweiss',
                'description' => 'Cinderamata gantungan kunci estetik dari kayu pinus daur ulang dengan grafir laser logo resmi Taman Nasional Gunung Gede Pangrango. Dilengkapi replika bunga Edelweiss imitasi di dalamnya sebagai kenang-kenangan ramah lingkungan yang bernilai seni tinggi.',
                'price' => 15000,
                'stock' => 100,
                'cover_image' => 'merchandise/covers/gantungan-kunci.webp',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Stiker Pendaki Gede Pangrango (Pack)',
                'slug' => 'stiker-pendaki-gede-pangrango-pack',
                'description' => 'Satu paket berisi 6 buah stiker outdoor premium dengan bahan Vinyl Glossy Waterproof (tahan air & panas matahari). Desain ilustrasi eksklusif bertema Gunung Gede, Alun-alun Surya Kencana, Lembah Mandalawangi, dan Pos Kandang Badak. Sangat cocok ditempel di tumbler, laptop, helm, atau carrier.',
                'price' => 25000,
                'stock' => 150,
                'cover_image' => 'merchandise/covers/stiker-pack.webp',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Tumbler Stainless Gede Pangrango 500ml',
                'slug' => 'tumbler-stainless-gede-pangrango-500ml',
                'description' => 'Botol minum thermal vacuum tumbler stainless steel Food Grade tipe 304, tahan karat dan bebas BPA. Mampu menjaga suhu air panas atau dingin hingga 12 jam. Tampil dengan finishing matte hitam yang kokoh dan grafir laser logo Gunung Gede Pangrango.',
                'price' => 120000,
                'stock' => 25,
                'cover_image' => 'merchandise/covers/tumbler-stainless.webp',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($samples as $sample) {
            Merchandise::updateOrCreate(
                ['slug' => $sample['slug']],
                $sample
            );
        }
    }
}
