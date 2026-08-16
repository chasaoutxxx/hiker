<?php

namespace Database\Seeders;

use App\Domain\Trail\Models\Trail;
use App\Domain\Trail\Models\TrailPoint;
use App\Domain\Trail\Models\TrailRoute;
use Illuminate\Database\Seeder;

class TrailPointSeeder extends Seeder
{
    public function run(): void
    {
        $trails = Trail::all()->keyBy('slug');

        $pointsData = [
            'jalur-cibodas' => [
                ['name' => 'Basecamp Cibodas', 'type' => 'basecamp', 'identifier' => 'basecamp', 'lat' => -6.757, 'lng' => 106.996, 'elevation' => 1367, 'distance' => 0, 'time' => '0 menit', 'desc' => 'Gerbang utama pendakian Gunung Gede Pangrango via Cibodas. Lokasi registrasi dan pengecekan SIMAKSI.', 'sort' => 1],
                ['name' => 'Tarentong', 'type' => 'pos1', 'identifier' => 'tarentong', 'lat' => -6.758, 'lng' => 106.997, 'elevation' => 1400, 'distance' => 0.3, 'time' => '15 menit', 'desc' => 'Jalur setapak awal melewati hutan hujan tropis.', 'sort' => 2],
                ['name' => 'Telaga Biru', 'type' => 'telaga', 'identifier' => 'telaga_biru', 'lat' => -6.760, 'lng' => 106.998, 'elevation' => 1525, 'distance' => 0.8, 'time' => '35 menit', 'desc' => 'Danau kecil berair hijau kebiruan. Spot foto favorit pendaki.', 'sort' => 3],
                ['name' => 'Rawa Gayonggong', 'type' => 'rawa', 'identifier' => 'rawa_gayonggong', 'lat' => -6.763, 'lng' => 107.000, 'elevation' => 1600, 'distance' => 1.3, 'time' => '55 menit', 'desc' => 'Area rawa dengan jembatan papan kayu di beberapa titik. Disebut juga Rawa Panyangcangan.', 'sort' => 4],
                ['name' => 'Rawa Denok I', 'type' => 'rawa', 'identifier' => 'rawa_denok_1', 'lat' => -6.767, 'lng' => 107.003, 'elevation' => 1700, 'distance' => 1.8, 'time' => '1 jam 5 menit', 'desc' => 'Rawa pertama dari dua rawa berurutan. Licin saat musim hujan.', 'sort' => 5],
                ['name' => 'Rawa Denok II', 'type' => 'rawa', 'identifier' => 'rawa_denok_2', 'lat' => -6.770, 'lng' => 107.005, 'elevation' => 1750, 'distance' => 2.3, 'time' => '1 jam 15 menit', 'desc' => 'Rawa kedua. Medan mulai berbatu setelah titik ini.', 'sort' => 6],
                ['name' => 'Batu Kukus I', 'type' => 'pos1', 'identifier' => 'batu_kukus_1', 'lat' => -6.773, 'lng' => 107.007, 'elevation' => 1800, 'distance' => 2.8, 'time' => '1 jam 30 menit', 'desc' => 'Trek berbatu pertama. Medan mulai menanjak konsisten.', 'sort' => 7],
                ['name' => 'Batu Kukus II', 'type' => 'pos2', 'identifier' => 'batu_kukus_2', 'lat' => -6.775, 'lng' => 107.009, 'elevation' => 1850, 'distance' => 3.3, 'time' => '1 jam 45 menit', 'desc' => 'Trek berbatu kedua. Tenaga mulai terkuras.', 'sort' => 8],
                ['name' => 'Batu Kukus III', 'type' => 'pos3', 'identifier' => 'batu_kukus_3', 'lat' => -6.777, 'lng' => 107.010, 'elevation' => 1875, 'distance' => 3.8, 'time' => '2 jam', 'desc' => 'Trek berbatu ketiga dan terakhir sebelum area peristirahatan.', 'sort' => 9],
                ['name' => 'Pondok Pemandangan', 'type' => 'shelter', 'identifier' => 'pondok_pemandangan', 'lat' => -6.778, 'lng' => 107.011, 'elevation' => 2000, 'distance' => 4.2, 'time' => '2 jam 10 menit', 'desc' => 'Shelter dengan pemandangan lembah. Cocok untuk istirahat sejenak.', 'sort' => 10],
                ['name' => 'Air Panas', 'type' => 'air_panas', 'identifier' => 'air_panas', 'lat' => -6.780, 'lng' => 107.013, 'elevation' => 2150, 'distance' => 4.8, 'time' => '3 jam', 'desc' => 'Sumber air panas geothermal dengan kandungan belerang. Jalur sempit dan licin.', 'sort' => 11],
                ['name' => 'Kandang Batu', 'type' => 'shelter', 'identifier' => 'kandang_batu', 'lat' => -6.782, 'lng' => 107.015, 'elevation' => 2250, 'distance' => 5.5, 'time' => '3 jam 55 menit', 'desc' => 'Area lapang berbatu. Tempat rehat favorit sebelum segmen akhir ke Kandang Badak.', 'sort' => 12],
                ['name' => 'Panca Weuleuh', 'type' => 'shelter', 'identifier' => 'panca_weuleuh', 'lat' => -6.783, 'lng' => 107.016, 'elevation' => 2300, 'distance' => 5.8, 'time' => '4 jam 5 menit', 'desc' => 'Air terjun kecil di pinggir jalur. Suara air yang menenangkan.', 'sort' => 13],
                ['name' => 'Kandang Badak', 'type' => 'camping_ground', 'identifier' => 'kandang_badak', 'lat' => -6.785, 'lng' => 107.018, 'elevation' => 2406, 'distance' => 6.5, 'time' => '5 jam', 'desc' => 'Camp utama sebelum puncak. Persimpangan jalur ke Puncak Gede (kanan) dan Pangrango (kiri). Basecamp strategis.', 'sort' => 14],
                ['name' => 'Alun-alun Surya Kencana', 'type' => 'camping_ground', 'identifier' => 'alun_alun', 'lat' => -6.787, 'lng' => 107.020, 'elevation' => 2750, 'distance' => 7.5, 'time' => '6 jam', 'desc' => 'Padang edelweiss luas yang ikonik. Camping ground utama dengan pemandangan spektakuler.', 'sort' => 15],
                ['name' => 'Puncak Gede', 'type' => 'puncak', 'identifier' => 'puncak_gede', 'lat' => -6.793, 'lng' => 107.028, 'elevation' => 2958, 'distance' => 8.5, 'time' => '7.5 jam', 'desc' => 'Puncak tertinggi Gunung Gede (2.958 mdpl). Kawah aktif: Kawah Ratu, Kawah Wadon, Kawah Lanang, Kawah Baru. Pemandangan 360°.', 'sort' => 16],
                ['name' => 'Puncak Pangrango', 'type' => 'puncak', 'identifier' => 'puncak_pangrango', 'lat' => -6.800, 'lng' => 107.035, 'elevation' => 3019, 'distance' => 11.0, 'time' => '11 jam', 'desc' => 'Puncak tertinggi Gunung Pangrango (3.019 mdpl). Medan lebih berat. Via Kandang Badak +3-4 jam.', 'sort' => 17],
            ],
            'jalur-gunung-putri' => [
                ['name' => 'Basecamp Gunung Putri', 'type' => 'basecamp', 'identifier' => 'basecamp', 'lat' => -6.751, 'lng' => 107.012, 'elevation' => 1500, 'distance' => 0, 'time' => '0 menit', 'desc' => 'Gerbang pendakian jalur Gunung Putri. Jalur terpendek menuju puncak Gede.', 'sort' => 1],
                ['name' => 'Tanah Merah', 'type' => 'pos1', 'identifier' => 'tanah_merah', 'lat' => -6.756, 'lng' => 107.015, 'elevation' => 1750, 'distance' => 1.0, 'time' => '30 menit', 'desc' => 'Area tanah merah khas. Titik awal pemanasan sebelum tanjakan.', 'sort' => 2],
                ['name' => 'Legok Leunca', 'type' => 'pos2', 'identifier' => 'legok_leunca', 'lat' => -6.762, 'lng' => 107.018, 'elevation' => 1900, 'distance' => 2.0, 'time' => '1 jam', 'desc' => 'Dataran kecil yang memberi ruang istirahat. Dinamai dari tanaman leunca liar.', 'sort' => 3],
                ['name' => 'Buntut Lutung', 'type' => 'pos3', 'identifier' => 'buntut_lutung', 'lat' => -6.768, 'lng' => 107.020, 'elevation' => 2250, 'distance' => 3.5, 'time' => '2.5 jam', 'desc' => 'Zona vegetasi pegunungan. Medan mulai terjal dan curam.', 'sort' => 4],
                ['name' => 'Lawang Saketeng', 'type' => 'pos4', 'identifier' => 'lawang_saketeng', 'lat' => -6.773, 'lng' => 107.021, 'elevation' => 2450, 'distance' => 4.5, 'time' => '4 jam', 'desc' => '"Gerbang batu" yang menandai transisi ke zona berbatu dan terjal.', 'sort' => 5],
                ['name' => 'Simpang Maleber', 'type' => 'pos5', 'identifier' => 'simpang_maleber', 'lat' => -6.778, 'lng' => 107.020, 'elevation' => 2675, 'distance' => 5.5, 'time' => '5.5 jam', 'desc' => 'Pertigaan jalur sebelum Suryakencana. Pemandangan padang edelweiss mulai terbuka.', 'sort' => 6],
                ['name' => 'Alun-alun Suryakencana Timur', 'type' => 'camping_ground', 'identifier' => 'suryakencana_timur', 'lat' => -6.783, 'lng' => 107.022, 'elevation' => 2750, 'distance' => 6.5, 'time' => '6.5 jam', 'desc' => 'Hamparan padang edelweiss luas bagian timur. Favorit untuk camping.', 'sort' => 7],
                ['name' => 'Alun-alun Suryakencana Barat', 'type' => 'camping_ground', 'identifier' => 'suryakencana_barat', 'lat' => -6.785, 'lng' => 107.020, 'elevation' => 2750, 'distance' => 6.8, 'time' => '6.5 jam', 'desc' => 'Padang edelweiss bagian barat. Menyusuri tepian dataran.', 'sort' => 8],
                ['name' => 'Puncak Gede', 'type' => 'puncak', 'identifier' => 'puncak_gede', 'lat' => -6.793, 'lng' => 107.028, 'elevation' => 2958, 'distance' => 7.5, 'time' => '7.5 jam', 'desc' => 'Puncak tertinggi Gunung Gede (2.958 mdpl). Jalur tercepat via Gunung Putri.', 'sort' => 9],
                ['name' => 'Kandang Badak', 'type' => 'camping_ground', 'identifier' => 'kandang_badak', 'lat' => -6.785, 'lng' => 107.018, 'elevation' => 2406, 'distance' => 9.0, 'time' => '9 jam', 'desc' => 'Camp utama. Persimpangan lanjutan ke Puncak Pangrango (turun dari Gede via Tanjakan Setan).', 'sort' => 10],
                ['name' => 'Puncak Pangrango', 'type' => 'puncak', 'identifier' => 'puncak_pangrango', 'lat' => -6.800, 'lng' => 107.035, 'elevation' => 3019, 'distance' => 12.0, 'time' => '12 jam', 'desc' => 'Puncak Pangrango (3.019 mdpl). Via Tanjakan Setan + Kandang Badak.', 'sort' => 11],
            ],
            'jalur-selabintana' => [
                ['name' => 'Resort Selabintana', 'type' => 'basecamp', 'identifier' => 'basecamp', 'lat' => -6.820, 'lng' => 107.010, 'elevation' => 1100, 'distance' => 0, 'time' => '0 menit', 'desc' => 'Gerbang pendakian jalur Selabintana dari sisi Sukabumi. Jalur terpanjang dan tersepi.', 'sort' => 1],
                ['name' => 'Citingar', 'type' => 'shelter', 'identifier' => 'citingar', 'lat' => -6.816, 'lng' => 107.009, 'elevation' => 1300, 'distance' => 1.5, 'time' => '40 menit', 'desc' => 'Shelter awal peristirahatan. Hutan masih rapat dan alami.', 'sort' => 2],
                ['name' => 'Cigeber', 'type' => 'shelter', 'identifier' => 'cigeber', 'lat' => -6.809, 'lng' => 107.012, 'elevation' => 1800, 'distance' => 4.0, 'time' => '3 jam', 'desc' => 'Shelter di tengah hutan hujan tropis. Medan landai menanjak. Tempat istirahat utama.', 'sort' => 3],
                ['name' => 'Cileutik', 'type' => 'shelter', 'identifier' => 'cileutik', 'lat' => -6.801, 'lng' => 107.016, 'elevation' => 2350, 'distance' => 7.0, 'time' => '6 jam', 'desc' => 'Shelter dengan medan curam. Akar dan tanah lembap mendominasi trek.', 'sort' => 4],
                ['name' => 'Simpang Gumuruh', 'type' => 'shelter', 'identifier' => 'simpang_gumuruh', 'lat' => -6.795, 'lng' => 107.018, 'elevation' => 2700, 'distance' => 8.5, 'time' => '7 jam', 'desc' => 'Simpang sebelum keluar ke zona terbuka. Mulai meninggalkan hutan bawah.', 'sort' => 5],
                ['name' => 'Alun-alun Suryakencana Barat', 'type' => 'camping_ground', 'identifier' => 'suryakencana_barat', 'lat' => -6.785, 'lng' => 107.020, 'elevation' => 2750, 'distance' => 9.5, 'time' => '8.5 jam', 'desc' => 'Padang edelweiss luas. Camping ground utama setelah perjalanan panjang dari Selabintana.', 'sort' => 6],
                ['name' => 'Puncak Gede', 'type' => 'puncak', 'identifier' => 'puncak_gede', 'lat' => -6.793, 'lng' => 107.028, 'elevation' => 2958, 'distance' => 11.0, 'time' => '10 jam', 'desc' => 'Puncak Gede (2.958 mdpl). +1.5-2 jam dari Suryakencana via jalur berbatu.', 'sort' => 7],
                ['name' => 'Kandang Badak', 'type' => 'camping_ground', 'identifier' => 'kandang_badak', 'lat' => -6.785, 'lng' => 107.018, 'elevation' => 2406, 'distance' => 12.5, 'time' => '11.5 jam', 'desc' => 'Camp utama. Persimpangan ke Puncak Pangrango. Turun dari Gede via Tanjakan Setan.', 'sort' => 8],
                ['name' => 'Puncak Pangrango', 'type' => 'puncak', 'identifier' => 'puncak_pangrango', 'lat' => -6.800, 'lng' => 107.035, 'elevation' => 3019, 'distance' => 15.0, 'time' => '14 jam', 'desc' => 'Puncak Pangrango (3.019 mdpl). Via Kandang Badak +3-4 jam menembus hutan lebat ke Mandalawangi.', 'sort' => 9],
            ],
        ];

        $routesData = [
            'jalur-cibodas' => [
                [-6.757, 106.996], [-6.758, 106.997], [-6.760, 106.998], [-6.762, 106.999],
                [-6.763, 107.000], [-6.765, 107.001], [-6.767, 107.003], [-6.769, 107.004],
                [-6.770, 107.005], [-6.772, 107.006], [-6.773, 107.007], [-6.774, 107.008],
                [-6.775, 107.009], [-6.776, 107.010], [-6.777, 107.010], [-6.778, 107.011],
                [-6.779, 107.012], [-6.780, 107.013], [-6.781, 107.014], [-6.782, 107.015],
                [-6.783, 107.016], [-6.784, 107.017], [-6.785, 107.018], [-6.786, 107.019],
                [-6.787, 107.020], [-6.789, 107.023], [-6.791, 107.025], [-6.793, 107.028],
                [-6.795, 107.030], [-6.797, 107.033], [-6.800, 107.035],
            ],
            'jalur-gunung-putri' => [
                [-6.751, 107.012], [-6.754, 107.014], [-6.756, 107.015], [-6.759, 107.017],
                [-6.762, 107.018], [-6.765, 107.019], [-6.768, 107.020], [-6.771, 107.021],
                [-6.773, 107.021], [-6.775, 107.021], [-6.778, 107.020], [-6.780, 107.021],
                [-6.783, 107.022], [-6.785, 107.020], [-6.788, 107.023], [-6.793, 107.028],
                [-6.790, 107.024], [-6.787, 107.020], [-6.785, 107.018], [-6.788, 107.023],
                [-6.793, 107.028], [-6.795, 107.030], [-6.797, 107.033], [-6.800, 107.035],
            ],
            'jalur-selabintana' => [
                [-6.820, 107.010], [-6.818, 107.009], [-6.816, 107.009], [-6.813, 107.010],
                [-6.809, 107.012], [-6.805, 107.014], [-6.801, 107.016], [-6.798, 107.017],
                [-6.795, 107.018], [-6.790, 107.019], [-6.785, 107.020], [-6.788, 107.023],
                [-6.793, 107.028], [-6.790, 107.024], [-6.787, 107.020], [-6.785, 107.018],
                [-6.788, 107.023], [-6.793, 107.028], [-6.795, 107.030], [-6.797, 107.033],
                [-6.800, 107.035],
            ],
        ];

        foreach ($pointsData as $slug => $points) {
            $trail = $trails->get($slug);
            if (!$trail) continue;

            foreach ($points as $p) {
                TrailPoint::create([
                    'trail_id' => $trail->id,
                    'name' => $p['name'],
                    'type' => $p['type'],
                    'identifier' => $p['identifier'],
                    'latitude' => $p['lat'],
                    'longitude' => $p['lng'],
                    'elevation' => $p['elevation'],
                    'distance_from_basecamp' => $p['distance'],
                    'estimated_time' => $p['time'],
                    'description' => $p['desc'],
                    'sort_order' => $p['sort'],
                ]);
            }
        }

        foreach ($routesData as $slug => $routeCoords) {
            $trail = $trails->get($slug);
            if (!$trail) continue;

            foreach ($routeCoords as $i => $coord) {
                TrailRoute::create([
                    'trail_id' => $trail->id,
                    'latitude' => $coord[0],
                    'longitude' => $coord[1],
                    'sort_order' => $i + 1,
                ]);
            }
        }

        Trail::whereIn('slug', ['jalur-cibodas', 'jalur-gunung-putri', 'jalur-selabintana'])
            ->update(['route_color' => '#16A34A', 'route_stroke_width' => 4]);
    }
}
