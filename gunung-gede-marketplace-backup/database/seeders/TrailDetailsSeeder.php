<?php

namespace Database\Seeders;

use App\Domain\Trail\Models\Trail;
use Illuminate\Database\Seeder;

class TrailDetailsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Update Jalur Cibodas
        $trailCibodas = Trail::where('code', 'TR-CBD')->first();
        if ($trailCibodas) {
            $trailCibodas->update([
                'latitude' => -6.739775,
                'longitude' => 106.996163,
                'google_maps_url' => 'https://maps.app.goo.gl/K812vSndj3tGfF7f8',
                'difficulty' => 'moderate',
                'route_description' => 'Basecamp Cibodas -> Tarentong -> Telaga Biru -> Rawa Gayonggong -> Rawa Denok I -> Rawa Denok II -> Batu Kukus I -> Batu Kukus II -> Batu Kukus III -> Pondok Pemandangan -> Air Panas -> Kandang Batu -> Panca Weuleuh -> Kandang Badak -> Alun-alun Surya Kencana -> Puncak Gede (2.958 MDPL)',
                'highlights' => json_encode([
                    'Air Terjun Cibeureum yang jernih dan indah',
                    'Telaga Biru dengan air biru kehijauan yang eksotis',
                    'Jembatan Rawa Gayonggong yang menakjubkan',
                    'Sumber Air Panas alami di tengah jalur pendakian',
                    'Hutan hujan tropis yang lebat dan asri'
                ]),
                'precautions' => json_encode([
                    'Waspada tanjakan licin di area aliran Air Panas',
                    'Gunakan alas kaki anti-slip karena jalur batu basah',
                    'Dilarang mandi atau berendam terlalu lama di area Air Panas',
                    'Persiapkan jas hujan/raincoat karena cuaca sangat lembap'
                ])
            ]);
        }

        // 2. Update Jalur Gunung Putri
        $trailPutri = Trail::where('code', 'TR-GPR')->first();
        if ($trailPutri) {
            $trailPutri->update([
                'latitude' => -6.758410,
                'longitude' => 107.009385,
                'elevation_m' => 2958,
                'temperature_min' => 5,
                'temperature_max' => 15,
                'google_maps_url' => 'https://maps.app.goo.gl/4N3u8j2wzK2T6b6X8',
                'difficulty' => 'hard',
                'route_description' => 'Basecamp Gunung Putri -> Pos 1 (Tanah Merah) -> Pos 2 (Legok Leunca) -> Pos 3 (Buntut Lutung) -> Pos 4 (Lawang Saketeng) -> Pos 5 (Simpang Maleber) -> Alun-alun Suryakencana -> Puncak Gede (2.958 MDPL)',
                'highlights' => json_encode([
                    'Jalur tercepat menuju Alun-alun Suryakencana',
                    'Padang Bunga Edelweiss Alun-alun Suryakencana yang sangat luas',
                    'Pemandangan hamparan kebun sayur warga di awal rute',
                    'Kawasan Hutan Pinus yang rindang dan estetik'
                ]),
                'precautions' => json_encode([
                    'Trek didominasi tanah merah berakar, sangat licin saat hujan',
                    'Persiapkan fisik prima karena tanjakan terjal langsung dimulai sejak awal',
                    'Gunakan gaiter atau pelindung kaki untuk menghindari tanah masuk sepatu',
                    'Bawa persediaan air minum yang cukup karena minim sumber air di tengah jalur'
                ])
            ]);
        }

        // 3. Update Jalur Selabintana
        $trailSelabintana = Trail::where('code', 'TR-SBT')->first();
        if ($trailSelabintana) {
            $trailSelabintana->update([
                'latitude' => -6.837882,
                'longitude' => 106.973418,
                'google_maps_url' => 'https://maps.app.goo.gl/cWnCeaJk4eR9r2b6A',
                'difficulty' => 'expert',
                'route_description' => 'Resort Selabintana -> Citingar -> Cigeber -> Cileutik -> Simpang Gumuruh -> Alun-alun Suryakencana Barat -> Puncak Gunung Gede (2.958 MDPL)',
                'highlights' => json_encode([
                    'Jalur terpanjang dengan petualangan alam yang sangat liar',
                    'Kawasan hutan rimba tropis Sukabumi yang masih sangat asri',
                    'Menyusuri sungai dan sungai kecil pegunungan alami',
                    'Suasana pendakian yang tenang, sunyi, dan jauh dari keramaian'
                ]),
                'precautions' => json_encode([
                    'Hanya direkomendasikan bagi pendaki berpengalaman (Jalur Expert)',
                    'Waspada serangan lintah (pacet) di sepanjang jalur hutan lembap',
                    'Siapkan perlengkapan navigasi cadangan (kompas/GPS offline)',
                    'Estimasi perjalanan panjang (10-12 jam), wajib membawa logistik ekstra'
                ])
            ]);
        }
    }
}
