<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use App\Domain\Trail\Models\Trail;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Package\Models\Package;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\Quota\Models\Quota;
use App\Domain\FAQ\Models\FAQ as FAQModel;

use App\Domain\Settings\Models\Setting;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingMember;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Review\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Roles
        $adminRole = Role::create([
            'name' => 'super_admin',
            'guard_name' => 'web',
            'description' => 'Super Administrator Platform',
            'is_system' => true,
        ]);

        $basecampRole = Role::create([
            'name' => 'admin_basecamp',
            'guard_name' => 'web',
            'description' => 'Admin / Owner Basecamp',
            'is_system' => true,
        ]);

        $userRole = Role::create([
            'name' => 'pendaki',
            'guard_name' => 'web',
            'description' => 'Pendaki / Regular User',
            'is_system' => true,
        ]);

        // 2. Seed Users
        $adminUser = User::create([
            'role_id' => $adminRole->id,
            'name' => 'Admin Gede',
            'email' => 'admin@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567890',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        $ownerCibodas = User::create([
            'role_id' => $basecampRole->id,
            'name' => 'Budi Cibodas',
            'email' => 'owner_cibodas@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567891',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        $ownerPutri = User::create([
            'role_id' => $basecampRole->id,
            'name' => 'Andi Putri',
            'email' => 'owner_putri@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567892',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        $pendakiUser = User::create([
            'role_id' => $userRole->id,
            'name' => 'Rian Pendaki',
            'email' => 'pendaki@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567893',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        // 3. Seed Trails
        $trailCibodas = Trail::create([
            'code' => 'TR-CBD',
            'name' => 'Jalur Cibodas',
            'slug' => 'jalur-cibodas',
            'description' => 'Jalur klasik dengan pemandangan air terjun Cibeureum, sumber air panas, dan rawa denok. Memiliki trek yang teratur berupa batu yang tertata namun cenderung basah dan licin.',
            'difficulty' => 'moderate',
            'starting_point' => 'Cibodas, Cianjur',
            'ending_point' => 'Alun-alun Suryakencana / Puncak Gede',
            'distance_km' => 9.7,
            'estimated_hours' => 8,
            'sort_order' => 1,
            'is_active' => true,
            'latitude' => -6.739775,
            'longitude' => 106.996163,
            'google_maps_url' => 'https://maps.app.goo.gl/K812vSndj3tGfF7f8',
        ]);

        $trailPutri = Trail::create([
            'code' => 'TR-GPR',
            'name' => 'Jalur Gunung Putri',
            'slug' => 'jalur-gunung-putri',
            'description' => 'Jalur tercepat menuju Alun-alun Suryakencana. Trek berupa tanah merah berakar dan didominasi oleh perkebunan warga di awal pendakian, lalu menanjak terjal melewati hutan pinus.',
            'difficulty' => 'hard',
            'starting_point' => 'Gunung Putri, Cianjur',
            'ending_point' => 'Alun-alun Suryakencana',
            'distance_km' => 6.8,
            'estimated_hours' => 6,
            'elevation_m' => 2958,
            'temperature_min' => 5,
            'temperature_max' => 15,
            'sort_order' => 2,
            'is_active' => true,
            'latitude' => -6.758410,
            'longitude' => 107.009385,
            'google_maps_url' => 'https://maps.app.goo.gl/4N3u8j2wzK2T6b6X8',
        ]);

        $trailSelabintana = Trail::create([
            'code' => 'TR-SBT',
            'name' => 'Jalur Selabintana',
            'slug' => 'jalur-selabintana',
            'description' => 'Jalur terpanjang dan paling menantang dari arah Sukabumi. Melewati hutan lebat, rawa-rawa, serta lintah. Sangat cocok bagi pendaki berpengalaman yang menyukai petualangan liar.',
            'difficulty' => 'expert',
            'starting_point' => 'Selabintana, Sukabumi',
            'ending_point' => 'Puncak Gunung Gede',
            'distance_km' => 12.5,
            'estimated_hours' => 11,
            'sort_order' => 3,
            'is_active' => true,
            'latitude' => -6.837882,
            'longitude' => 106.973418,
            'google_maps_url' => 'https://maps.app.goo.gl/cWnCeaJk4eR9r2b6A',
        ]);

        // 3b. Seed Trail Points & Routes
        $this->call(TrailPointSeeder::class);

        // 4. Seed Basecamps
        $bcCibodas = Basecamp::create([
            'trail_id' => $trailCibodas->id,
            'owner' => 'Budi Cibodas',
            'code' => 'BC-CBD-01',
            'name' => 'Basecamp Cibodas Berkah',
            'slug' => 'basecamp-cibodas-berkah',
            'description' => 'Basecamp ramah pendaki yang terletak tepat sebelum gerbang TNGGP Jalur Cibodas. Menyediakan tempat istirahat nyaman, warung makan, toilet bersih, dan perlengkapan sewa outdoor.',
            'address' => 'Jl. Kebun Raya Cibodas No.12, Cipanas, Cianjur',
            'phone' => '082188889999',
            'phone_owner' => '081234567891',
            'whatsapp' => '082188889999',
            'email' => 'cibodasberkah@gede.com',
            'website' => 'https://cibodasberkah.com',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'Budi Cibodas',
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => $adminUser->id,
            'rating_average' => 4.8,
            'rating_count' => 15,
            'is_featured' => true,
        ]);

        $bcPutri = Basecamp::create([
            'trail_id' => $trailPutri->id,
            'owner' => 'Andi Putri',
            'code' => 'BC-GPR-01',
            'name' => 'Basecamp Gunung Putri Asri',
            'slug' => 'basecamp-gunung-putri-asri',
            'description' => 'Lokasi strategis dekat dengan pos pendaftaran resmi Gunung Putri. Menyediakan tempat parkir roda empat dan roda dua yang aman dan luas, kamar mandi hangat, serta layanan porter.',
            'address' => 'Kampung Gunung Putri, RT 02/RW 08, Sukatani, Pacet, Cianjur',
            'phone' => '082177778888',
            'phone_owner' => '081234567892',
            'whatsapp' => '082177778888',
            'email' => 'gunungputriasri@gede.com',
            'website' => 'https://gunungputriasri.com',
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
            'account_holder' => 'Andi Putri',
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => $adminUser->id,
            'rating_average' => 4.7,
            'rating_count' => 22,
            'is_featured' => true,
        ]);


        // Link basecamp_id to users who own them
        $ownerCibodas->update(['basecamp_id' => $bcCibodas->id]);
        $ownerPutri->update(['basecamp_id' => $bcPutri->id]);

        // 5. Seed Facilities
        $facilities = [
            ['code' => 'MUSHOLA', 'name' => 'Mushola', 'slug' => 'mushola', 'icon' => 'fas fa-mosque', 'category' => 'utility'],
            ['code' => 'TOILET', 'name' => 'Toilet & Shower', 'slug' => 'toilet-shower', 'icon' => 'fas fa-bath', 'category' => 'sanitation'],
            ['code' => 'PARKIR_MTR', 'name' => 'Parkir Motor', 'slug' => 'parkir-motor', 'icon' => 'fas fa-motorcycle', 'category' => 'transport'],
            ['code' => 'PARKIR_MBL', 'name' => 'Parkir Mobil', 'slug' => 'parkir-mobil', 'icon' => 'fas fa-car', 'category' => 'transport'],
            ['code' => 'ISTIRAHAT', 'name' => 'Tempat Istirahat', 'slug' => 'tempat-istirahat', 'icon' => 'fas fa-bed', 'category' => 'accommodation'],
            ['code' => 'CHARGING', 'name' => 'Charging Station', 'slug' => 'charging-station', 'icon' => 'fas fa-battery-three-quarters', 'category' => 'utility'],
            ['code' => 'SEWA_ALAT', 'name' => 'Penyewaan Alat Pendakian', 'slug' => 'penyewaan-alat-pendakian', 'icon' => 'fas fa-campground', 'category' => 'other'],
            ['code' => 'PORTER', 'name' => 'Layanan Porter', 'slug' => 'layanan-porter', 'icon' => 'fas fa-luggage-cart', 'category' => 'other'],
            ['code' => 'WARUNG', 'name' => 'Warung / Toko', 'slug' => 'warung-toko', 'icon' => 'fas fa-store', 'category' => 'utility'],
        ];

        $facilityModels = [];
        foreach ($facilities as $facility) {
            $facilityModels[] = Facility::create($facility);
        }

        // Attach facilities to basecamps
        $bcCibodas->facilities()->attach([1, 2, 3, 4, 5, 6, 7, 9]);
        $bcPutri->facilities()->attach([1, 2, 3, 4, 5, 6, 8, 9]);

        // 6. Seed Packages
        // Cibodas Packages
        $pkgCibodas1 = Package::create([
            'basecamp_id' => $bcCibodas->id,
            'code' => 'TIKET_CIBODAS',
            'name' => 'Tiket Basecamp Resmi Cibodas',
            'slug' => 'tiket-basecamp-resmi-cibodas',
            'type' => 'reguler',
            'description' => 'Paket dasar berisi Tiket Masuk TNGGP, Surat Izin Pendakian Basecamp resmi, serta Asuransi Pendakian Jiwa.',
            'price' => 35000,
            'original_price' => 30000,
            'min_participants' => 1,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $pkgCibodas1->facilities()->attach([1, 2, 5, 6]);

        $pkgCibodas2 = Package::create([
            'basecamp_id' => $bcCibodas->id,
            'code' => 'LENGKAP_CIBODAS',
            'name' => 'Paket Pendakian Lengkap (Basecamp + Porter + Alat)',
            'slug' => 'paket-pendakian-lengkap-cibodas',
            'type' => 'lengkap',
            'description' => 'Fasilitas premium termasuk Izin Pendakian Basecamp, Porter pengangkut logistik kelompok, sewa tenda kapasitas 4 orang, sleeping bag, matras, kompor portable, nesting, dan sarapan pagi di basecamp.',
            'price' => 450000,
            'original_price' => 400000,
            'min_participants' => 3,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 2,
        ]);
        $pkgCibodas2->facilities()->attach([1, 2, 3, 4, 5, 6, 7, 8]);

        // Putri Packages
        $pkgPutri1 = Package::create([
            'basecamp_id' => $bcPutri->id,
            'code' => 'TIKET_PUTRI',
            'name' => 'Tiket Basecamp Resmi Putri',
            'slug' => 'tiket-basecamp-resmi-putri',
            'type' => 'reguler',
            'description' => 'Paket tiket dasar berisi Tiket Masuk TNGGP lewat jalur Gunung Putri, Izin Pendakian Basecamp resmi, dan asuransi jiwa.',
            'price' => 35000,
            'original_price' => 30000,
            'min_participants' => 1,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $pkgPutri1->facilities()->attach([1, 2, 5, 6]);

        $pkgPutri2 = Package::create([
            'basecamp_id' => $bcPutri->id,
            'code' => 'HEMAT_PUTRI',
            'name' => 'Paket Hemat Basecamp + Porter',
            'slug' => 'paket-hemat-basecamp-porter-putri',
            'type' => 'hemat',
            'description' => 'Paket mendaki bebas repot lewat Jalur Putri. Termasuk Izin Pendakian Basecamp resmi, asuransi, serta layanan Porter yang membimbing Anda menuju Alun-alun Suryakencana.',
            'price' => 250000,
            'original_price' => 220000,
            'min_participants' => 2,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 2,
        ]);
        $pkgPutri2->facilities()->attach([1, 2, 3, 5, 6, 8]);

        // 7. Seed Daily Quotas (for next 14 days)
        $today = now()->startOfDay();
        for ($i = 0; $i < 30; $i++) {
            $date = $today->copy()->addDays($i);
            Quota::create([
                'basecamp_id' => $bcCibodas->id,
                'date' => $date,
                'quota_limit' => 100,
                'quota_used' => rand(10, 40),
                'is_active' => true,
            ]);
            Quota::create([
                'basecamp_id' => $bcPutri->id,
                'date' => $date,
                'quota_limit' => 100,
                'quota_used' => rand(15, 60),
                'is_active' => true,
            ]);
        }

        // 7b. Seed exactly 2 more basecamps (Cibodas and Putri) so we have exactly 2 per trail, and 0 for Selabintana
        $ownerCibodas2 = User::create([
            'role_id' => $basecampRole->id,
            'name' => 'Owner Cibodas Adventure',
            'email' => 'owner_cibodas2@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567894',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        $ownerPutri2 = User::create([
            'role_id' => $basecampRole->id,
            'name' => 'Owner Putri Mandiri',
            'email' => 'owner_putri2@gede.com',
            'password' => Hash::make('password'),
            'phone' => '081234567895',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'is_active' => true,
        ]);

        $bcCibodas2 = Basecamp::create([
            'trail_id' => $trailCibodas->id,
            'owner' => 'Owner Cibodas Adventure',
            'code' => 'BC-CBD-02',
            'name' => 'Basecamp Cibodas Adventure',
            'slug' => 'basecamp-cibodas-adventure',
            'description' => 'Basecamp alternatif di dekat area parkir utama Cibodas. Menyediakan fasilitas pemandu lokal, sewa perlengkapan berkemah lengkap, dan area peristirahatan yang nyaman.',
            'address' => 'Jl. Kebun Raya Cibodas No.24, Cipanas, Cianjur',
            'phone' => '082166667777',
            'phone_owner' => '081234567894',
            'whatsapp' => '082166667777',
            'email' => 'cibodasadventure@gede.com',
            'website' => 'https://cibodasadventure.com',
            'bank_name' => 'BRI',
            'account_number' => '5544332211',
            'account_holder' => 'Owner Cibodas Adventure',
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => $adminUser->id,
            'rating_average' => 4.6,
            'rating_count' => 8,
            'is_featured' => false,
        ]);

        $bcPutri2 = Basecamp::create([
            'trail_id' => $trailPutri->id,
            'owner' => 'Owner Putri Mandiri',
            'code' => 'BC-GPR-02',
            'name' => 'Basecamp Putri Mandiri',
            'slug' => 'basecamp-putri-mandiri',
            'description' => 'Basecamp pendakian dengan area istirahat bersih dan luas, dekat jalur air bersih, pelayanan cepat, dan tersedia porter berpengalaman.',
            'address' => 'Kampung Gunung Putri, Pacet, Cianjur',
            'phone' => '082155556666',
            'phone_owner' => '081234567895',
            'whatsapp' => '082155556666',
            'email' => 'putrimandiri@gede.com',
            'website' => 'https://putrimandiri.com',
            'bank_name' => 'BNI',
            'account_number' => '4433221100',
            'account_holder' => 'Owner Putri Mandiri',
            'status' => 'active',
            'approved_at' => now(),
            'approved_by' => $adminUser->id,
            'rating_average' => 4.5,
            'rating_count' => 12,
            'is_featured' => false,
        ]);

        $ownerCibodas2->update(['basecamp_id' => $bcCibodas2->id]);
        $ownerPutri2->update(['basecamp_id' => $bcPutri2->id]);

        $bcCibodas2->facilities()->attach([1, 2, 3, 5, 6, 9]);
        $bcPutri2->facilities()->attach([1, 2, 3, 4, 5, 6, 7]);

        // Create Packages for bcCibodas2
        $pkgCibodas2_1 = Package::create([
            'basecamp_id' => $bcCibodas2->id,
            'code' => 'TIKET_CIBODAS_ADV',
            'name' => 'Tiket Basecamp Cibodas Adventure',
            'slug' => 'tiket-basecamp-cibodas-adventure',
            'type' => 'reguler',
            'description' => 'Paket dasar masuk Jalur Cibodas melalui basecamp Cibodas Adventure. Sudah termasuk asuransi pendakian.',
            'price' => 35000,
            'min_participants' => 1,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $pkgCibodas2_1->facilities()->attach([1, 2, 5, 6]);

        $pkgCibodas2_2 = Package::create([
            'basecamp_id' => $bcCibodas2->id,
            'code' => 'PAKET_CAMPING_CIBODAS_ADV',
            'name' => 'Paket Camping Praktis Cibodas Adventure',
            'slug' => 'paket-camping-praktis-cibodas-adventure',
            'type' => 'hemat',
            'description' => 'Termasuk tiket masuk, izin pendakian, sewa tenda kapasitas 3 orang, matras, dan sleeping bag per orang.',
            'price' => 180000,
            'min_participants' => 2,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 2,
        ]);
        $pkgCibodas2_2->facilities()->attach([1, 2, 3, 5, 6, 7]);

        // Create Packages for bcPutri2
        $pkgPutri2_1 = Package::create([
            'basecamp_id' => $bcPutri2->id,
            'code' => 'TIKET_PUTRI_MANDIRI',
            'name' => 'Tiket Basecamp Putri Mandiri',
            'slug' => 'tiket-basecamp-putri-mandiri',
            'type' => 'reguler',
            'description' => 'Paket dasar masuk Jalur Putri melalui basecamp Putri Mandiri. Sudah termasuk asuransi pendakian.',
            'price' => 35000,
            'min_participants' => 1,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);
        $pkgPutri2_1->facilities()->attach([1, 2, 5, 6]);

        $pkgPutri2_2 = Package::create([
            'basecamp_id' => $bcPutri2->id,
            'code' => 'PAKET_PORTER_PUTRI_MANDIRI',
            'name' => 'Paket Hemat Porter Putri Mandiri',
            'slug' => 'paket-hemat-porter-putri-mandiri',
            'type' => 'hemat',
            'description' => 'Termasuk tiket masuk, izin pendakian, dan layanan Porter penunjang logistik pendakian rombongan.',
            'price' => 240000,
            'min_participants' => 2,
            'max_participants' => 15,
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 2,
        ]);
        $pkgPutri2_2->facilities()->attach([1, 2, 3, 5, 6, 8]);

        // Daily Quota for 30 days
        for ($i = 0; $i < 30; $i++) {
            $date = $today->copy()->addDays($i);
            Quota::create([
                'basecamp_id' => $bcCibodas2->id,
                'date' => $date,
                'quota_limit' => 100,
                'quota_used' => rand(5, 20),
                'is_active' => true,
            ]);
            Quota::create([
                'basecamp_id' => $bcPutri2->id,
                'date' => $date,
                'quota_limit' => 100,
                'quota_used' => rand(8, 25),
                'is_active' => true,
            ]);
        }


        // 9. Seed FAQs
        FAQModel::create([
            'question' => 'Bagaimana cara mendaftar Izin Pendakian / Basecamp Gunung Gede?',
            'answer' => 'Anda bisa memilih jalur pendakian dan basecamp yang tersedia di marketplace kami, memilih paket Basecamp, menentukan tanggal pendakian, mengisi biodata semua anggota kelompok, dan menyelesaikan pembayaran secara online.',
            'category' => 'basecamp',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        FAQModel::create([
            'question' => 'Bagaimana sistem pembayaran tiket pendakian?',
            'answer' => 'Kami mendukung pembayaran otomatis via Payment Gateway resmi yang didukung oleh iPaymu (QRIS, DANA, OVO, ShopeePay, Virtual Account BCA/Mandiri/BNI/BRI, Indomaret/Alfamart) serta Transfer Bank Manual dengan mengunggah foto bukti transfer.',
            'category' => 'pembayaran',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        FAQModel::create([
            'question' => 'Apa saja persyaratan kesehatan yang dibutuhkan?',
            'answer' => 'Pendaki wajib menyertakan Surat Keterangan Sehat dari dokter yang berlaku maksimal 3 hari sebelum tanggal pendakian. Berkas ini diunggah saat checkout atau diserahkan di basecamp.',
            'category' => 'persyaratan',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        FAQModel::create([
            'question' => 'Apakah pemesanan tiket bisa dibatalkan?',
            'answer' => 'Kebijakan pembatalan bergantung pada aturan masing-masing basecamp dan ketentuan TNGGP. Umumnya reschedule dapat dilakukan H-3 sebelum pendakian.',
            'category' => 'pembatalan',
            'is_active' => true,
            'sort_order' => 4,
        ]);

        FAQModel::create([
            'question' => 'Bagaimana prosedur pengembalian dana (refund)?',
            'answer' => 'Pengajuan refund dapat dilakukan dengan menghubungi admin basecamp atau CS resmi sesuai kebijakan basecamp terpilih. Apabila refund disetujui, admin akan memproses pengembalian dana dan rincian refund dapat dipantau di halaman Detail Booking pada aplikasi ini.',
            'category' => 'refund',
            'is_active' => true,
            'sort_order' => 5,
        ]);

        // 11. Seed Settings
        $settings = [
            ['key' => 'site_name', 'value' => 'GEDEBOOKING', 'group' => 'general', 'type' => 'text', 'description' => 'Nama situs / platform'],
            ['key' => 'currency', 'value' => 'IDR', 'group' => 'general', 'type' => 'text', 'description' => 'Mata uang default'],
            ['key' => 'hotline', 'value' => '0812-8888-9999', 'group' => 'general', 'type' => 'text', 'description' => 'WhatsApp CS / Kontak darurat'],
            ['key' => 'support_email', 'value' => 'support@gede.com', 'group' => 'general', 'type' => 'text', 'description' => 'Email support'],
            ['key' => 'max_group_size', 'value' => '15', 'group' => 'policy', 'type' => 'number', 'description' => 'Jumlah maksimal anggota kelompok'],
            ['key' => 'min_age', 'value' => '10', 'group' => 'policy', 'type' => 'number', 'description' => 'Batas usia minimal pendaki'],
            ['key' => 'default_daily_quota', 'value' => '100', 'group' => 'policy', 'type' => 'number', 'description' => 'Batas kuota standar harian'],
            ['key' => 'mountain_status', 'value' => 'open', 'group' => 'policy', 'type' => 'select', 'description' => 'Status buka/tutup pendakian Gunung Gede'],
            ['key' => 'weather_temperature', 'value' => '18', 'group' => 'policy', 'type' => 'number', 'description' => 'Suhu udara hari ini (°C)'],
            ['key' => 'weather_condition', 'value' => 'Kabut Tipis', 'group' => 'policy', 'type' => 'text', 'description' => 'Kondisi cuaca (Cerah, Berawan, Kabut Tipis, dll)'],
            ['key' => 'weather_humidity', 'value' => '88', 'group' => 'policy', 'type' => 'number', 'description' => 'Kelembaban udara (%)'],
            ['key' => 'weather_wind', 'value' => '9', 'group' => 'policy', 'type' => 'number', 'description' => 'Kecepatan angin (km/jam)'],
            ['key' => 'trail_map_image', 'value' => '', 'group' => 'policy', 'type' => 'image', 'description' => 'Gambar peta jalur pendakian (ditampilkan di halaman utama)'],
            ['key' => 'tax_percent', 'value' => '1', 'group' => 'finance', 'type' => 'number', 'description' => 'Biaya administrasi (persen)'],
            ['key' => 'payment_expiration_hours', 'value' => '24', 'group' => 'finance', 'type' => 'number', 'description' => 'Batas kedaluwarsa pembayaran (jam)'],
            ['key' => 'payment_bca_active', 'value' => '1', 'group' => 'finance', 'type' => 'boolean', 'description' => 'BCA Virtual Account aktif'],
            ['key' => 'payment_bca_number', 'value' => '1234567890', 'group' => 'finance', 'type' => 'text', 'description' => 'Nomor Rekening BCA'],
            ['key' => 'payment_bca_name', 'value' => 'PT Gunung Gede Mandiri', 'group' => 'finance', 'type' => 'text', 'description' => 'Nama Rekening BCA'],
            ['key' => 'payment_dana_active', 'value' => '1', 'group' => 'finance', 'type' => 'boolean', 'description' => 'DANA Wallet aktif'],
            ['key' => 'payment_dana_number', 'value' => '081234567890', 'group' => 'finance', 'type' => 'text', 'description' => 'Nomor DANA'],
            ['key' => 'payment_dana_name', 'value' => 'Gede Marketplace', 'group' => 'finance', 'type' => 'text', 'description' => 'Nama Akun DANA'],
            ['key' => 'payment_gopay_active', 'value' => '1', 'group' => 'finance', 'type' => 'boolean', 'description' => 'GoPay QRIS aktif'],
            ['key' => 'payment_gopay_number', 'value' => '081234567890', 'group' => 'finance', 'type' => 'text', 'description' => 'Nomor GoPay / QRIS'],
            ['key' => 'payment_gopay_name', 'value' => 'Gede Marketplace', 'group' => 'finance', 'type' => 'text', 'description' => 'Nama Akun GoPay'],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }

        // 12. Create Hiker Users Pool for Reviews
        $hikerNames = [
            'Budi Pendaki', 'Siti Lestari', 'Dewi Sartika', 'Joko Purwanto', 'Andi Wijaya',
            'Rina Melati', 'Fajar Pratama', 'Eka Saputra', 'Mega Utami', 'Adi Nugroho',
            'Santi Rahayu', 'Yudi Darmawan'
        ];
        $hikerUsers = [];
        foreach ($hikerNames as $index => $name) {
            $hikerUsers[] = User::create([
                'role_id' => $userRole->id,
                'name' => $name,
                'email' => 'pendaki' . ($index + 1) . '@gede.com',
                'password' => Hash::make('password'),
                'phone' => '08129999' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);
        }
        $userPool = array_merge([$pendakiUser], $hikerUsers);

        // Positive review comments pool (20 unique comments)
        $positiveComments = [
            'Fasilitas sangat lengkap, tempat istirahatnya bersih dan nyaman sekali.',
            'Pelayanan ramah sekali, porter sangat profesional dan membantu perjalanan kami.',
            'Tempat parkir luas dan aman, kamar mandi bersih dan airnya melimpah.',
            'Sangat merekomendasikan basecamp ini, koordinasi dengan pihak pengelola sangat mudah.',
            'Makanannya enak-enak di warung sekitar basecamp, harga juga terjangkau.',
            'Petugas ramah, penjelasan sebelum mendaki sangat detail dan membantu sekali.',
            'Suasana basecamp tenang dan nyaman untuk istirahat sebelum mendaki esok hari.',
            'Sewa alat di sini lengkap dan kualitasnya bagus, tidak mengecewakan.',
            'Proses check-in cepat dan tidak ribet. Sangat profesional!',
            'Basecamp terbaik yang pernah saya kunjungi, fasilitas mushola dan toilet sangat bersih.',
            'Pelayanan luar biasa, staf sigap membantu saat kami butuh informasi tambahan.',
            'Air hangat tersedia dan tempatnya sangat rapi. Cocok untuk istirahat.',
            'Sangat puas dengan fasilitas di sini, porter dan guide ramah-ramah.',
            'Akses mudah, parkir motor dan mobil aman dengan penjagaan yang baik.',
            'Tempatnya strategis dekat jalur pendakian resmi, respon admin juga cepat.',
            'Lokasinya bersih, asri, dan udaranya segar sekali. Betah berlama-lama.',
            'Peralatan sewa dalam kondisi prima dan bersih. Sangat direkomendasikan!',
            'Terima kasih atas pelayanannya yang luar biasa, membuat pendakian kami lebih berkesan.',
            'Pengalaman menginap yang luar biasa, seluruh area bersih dan tertata rapi.',
            'Tempat istirahat nyaman sekali, warganya ramah, dan pemandangannya sangat indah.'
        ];

        // Seed 10 positive reviews for each basecamp
        $basecamps = Basecamp::all();
        foreach ($basecamps as $bc) {
            // Pick a random set of 10 comments
            $comments = $positiveComments;
            shuffle($comments);
            $selectedComments = array_slice($comments, 0, 10);
            
            // Get packages for this basecamp
            $packages = $bc->packages;
            if ($packages->isEmpty()) {
                continue;
            }
            
            foreach ($selectedComments as $commentIndex => $comment) {
                // Select a random user from pool
                $reviewer = $userPool[array_rand($userPool)];
                
                // Select a random package
                $pkg = $packages->random();
                
                // Generate completed booking
                $subtotal = $pkg->price;
                $tax = $subtotal * 0.01;
                $total = $subtotal + $tax;
                $date = now()->subDays(rand(5, 60));
                
                $booking = Booking::create([
                    'user_id' => $reviewer->id,
                    'basecamp_id' => $bc->id,
                    'package_id' => $pkg->id,
                    'check_in_date' => $date,
                    'subtotal' => $subtotal,
                    'discount' => 0,
                    'tax' => $tax,
                    'total_amount' => $total,
                    'status' => 'completed',
                    'notes' => 'Booking demo untuk ulasan seeder.',
                ]);
                
                // Add leader booking member
                BookingMember::create([
                    'booking_id' => $booking->id,
                    'name' => $reviewer->name,
                    'nik' => '320101' . rand(100000, 999999) . '0001',
                    'phone' => $reviewer->phone,
                    'gender' => rand(0, 1) ? 'male' : 'female',
                    'is_leader' => true,
                ]);
                
                // Create review
                Review::create([
                    'booking_id' => $booking->id,
                    'user_id' => $reviewer->id,
                    'basecamp_id' => $bc->id,
                    'rating' => rand(4, 5),
                    'comment' => $comment,
                    'is_published' => true,
                ]);
            }
        }

        // 13. Seed Example Bookings for Default Pendaki (Rian Pendaki)
        $rianUser = User::where('email', 'pendaki@gede.com')->first();
        
        if ($rianUser) {
            $pkgCibodasReg = Package::where('code', 'TIKET_CIBODAS')->first() ?: Package::first();
            $bcCibodasId = $pkgCibodasReg->basecamp_id;
            
            // Booking 1: PENDING (Menunggu Pembayaran)
            $b1 = Booking::create([
                'user_id' => $rianUser->id,
                'basecamp_id' => $bcCibodasId,
                'package_id' => $pkgCibodasReg->id,
                'check_in_date' => now()->addDays(5),
                'subtotal' => $pkgCibodasReg->price,
                'unit_cost' => $pkgCibodasReg->original_price ?? $pkgCibodasReg->price,
                'discount' => 0,
                'tax' => $pkgCibodasReg->price * 0.01,
                'total_amount' => $pkgCibodasReg->price * 1.01,
                'status' => 'pending',
                'notes' => 'Contoh pemesanan yang menunggu pembayaran.',
            ]);
            BookingMember::create([
                'booking_id' => $b1->id,
                'name' => $rianUser->name,
                'nik' => '3201011212950001',
                'phone' => $rianUser->phone,
                'gender' => 'male',
                'is_leader' => true,
            ]);
            \App\Domain\Payment\Models\Payment::create([
                'booking_id' => $b1->id,
                'payment_method' => 'BCA Virtual Account',
                'amount' => $b1->total_amount,
                'status' => 'pending',
                'expired_at' => now()->addHours(24),
            ]);

            // Booking 2: CONFIRMED (Lunas & Tiket Aktif)
            $pkgPutriReg = Package::where('code', 'TIKET_PUTRI')->first() ?: Package::first();
            $bcPutriId = $pkgPutriReg->basecamp_id;
            
            $b2 = Booking::create([
                'user_id' => $rianUser->id,
                'basecamp_id' => $bcPutriId,
                'package_id' => $pkgPutriReg->id,
                'check_in_date' => now()->addDays(2),
                'subtotal' => $pkgPutriReg->price * 2,
                'unit_cost' => $pkgPutriReg->original_price ?? $pkgPutriReg->price,
                'discount' => 0,
                'tax' => ($pkgPutriReg->price * 2) * 0.01,
                'total_amount' => ($pkgPutriReg->price * 2) * 1.01,
                'status' => 'confirmed',
                'notes' => 'Contoh pemesanan lunas dengan tiket aktif.',
            ]);
            $bm1 = BookingMember::create([
                'booking_id' => $b2->id,
                'name' => $rianUser->name,
                'nik' => '3201011212950001',
                'phone' => $rianUser->phone,
                'gender' => 'male',
                'is_leader' => true,
            ]);
            $bm2 = BookingMember::create([
                'booking_id' => $b2->id,
                'name' => 'Agus Hiker',
                'nik' => '3201010808940003',
                'phone' => '085712345678',
                'gender' => 'male',
                'is_leader' => false,
            ]);
            \App\Domain\Payment\Models\Payment::create([
                'booking_id' => $b2->id,
                'payment_method' => 'DANA Wallet',
                'amount' => $b2->total_amount,
                'status' => 'paid',
                'paid_at' => now()->subHours(2),
            ]);
            Ticket::create([
                'booking_id' => $b2->id,
                'booking_member_id' => $bm1->id,
                'status' => 'active',
            ]);
            Ticket::create([
                'booking_id' => $b2->id,
                'booking_member_id' => $bm2->id,
                'status' => 'active',
            ]);

            // Booking 3: COMPLETED & UNREVIEWED (Selesai & Belum Diulas)
            $pkgCibodasLengkap = Package::where('code', 'LENGKAP_CIBODAS')->first() ?: Package::first();
            $checkInDate3 = now()->subDays(10)->toDateString();
            $b3 = Booking::create([
                'user_id' => $rianUser->id,
                'basecamp_id' => $bcCibodasId,
                'package_id' => $pkgCibodasLengkap->id,
                'check_in_date' => $checkInDate3,
                'subtotal' => $pkgCibodasLengkap->price,
                'unit_cost' => $pkgCibodasLengkap->original_price ?? $pkgCibodasLengkap->price,
                'discount' => 0,
                'tax' => $pkgCibodasLengkap->price * 0.01,
                'total_amount' => $pkgCibodasLengkap->price * 1.01,
                'status' => 'completed',
                'notes' => 'Contoh pemesanan selesai yang belum diberi ulasan.',
                'created_at' => now()->subDays(14),
                'updated_at' => now()->subDays(10),
            ]);
            $bm3 = BookingMember::create([
                'booking_id' => $b3->id,
                'name' => $rianUser->name,
                'nik' => '3201011212950001',
                'phone' => $rianUser->phone,
                'gender' => 'male',
                'is_leader' => true,
            ]);
            \App\Domain\Payment\Models\Payment::create([
                'booking_id' => $b3->id,
                'payment_method' => 'GoPay QRIS',
                'amount' => $b3->total_amount,
                'status' => 'paid',
                'paid_at' => now()->subDays(10)->subHours(5),
            ]);
            Ticket::create([
                'booking_id' => $b3->id,
                'booking_member_id' => $bm3->id,
                'status' => 'checked_in',
                'checked_in_at' => now()->subDays(10)->addHours(8),
            ]);

            // Booking 4: COMPLETED & REVIEWED (Selesai & Sudah Diulas)
            $pkgPutriHemat = Package::where('code', 'HEMAT_PUTRI')->first() ?: Package::first();
            $checkInDate4 = now()->subDays(15)->toDateString();
            $b4 = Booking::create([
                'user_id' => $rianUser->id,
                'basecamp_id' => $bcPutriId,
                'package_id' => $pkgPutriHemat->id,
                'check_in_date' => $checkInDate4,
                'subtotal' => $pkgPutriHemat->price,
                'unit_cost' => $pkgPutriHemat->original_price ?? $pkgPutriHemat->price,
                'discount' => 0,
                'tax' => $pkgPutriHemat->price * 0.01,
                'total_amount' => $pkgPutriHemat->price * 1.01,
                'status' => 'completed',
                'notes' => 'Contoh pemesanan selesai dan sudah diulas.',
                'created_at' => now()->subDays(18),
                'updated_at' => now()->subDays(15),
            ]);
            $bm4 = BookingMember::create([
                'booking_id' => $b4->id,
                'name' => $rianUser->name,
                'nik' => '3201011212950001',
                'phone' => $rianUser->phone,
                'gender' => 'male',
                'is_leader' => true,
            ]);
            \App\Domain\Payment\Models\Payment::create([
                'booking_id' => $b4->id,
                'payment_method' => 'BCA Virtual Account',
                'amount' => $b4->total_amount,
                'status' => 'paid',
                'paid_at' => now()->subDays(15)->subHours(4),
            ]);
            Ticket::create([
                'booking_id' => $b4->id,
                'booking_member_id' => $bm4->id,
                'status' => 'checked_in',
                'checked_in_at' => now()->subDays(15)->addHours(7),
            ]);
            Review::create([
                'booking_id' => $b4->id,
                'user_id' => $rianUser->id,
                'basecamp_id' => $bcPutriId,
                'rating' => 5,
                'comment' => 'Fasilitas di basecamp ini sangat luar biasa bersih, pengelola ramah, dan porter sangat membantu kami selama perjalanan ke Alun-alun Suryakencana.',
                'is_published' => true,
            ]);
        }

        // 14. Seed Why Us items
        $this->call(WhyUsSeeder::class);

        // 15. Seed Regulasi & Panduan Pendaki
        $this->call(RegulasiPendakiSeeder::class);

        // 18. Seed Merchandise
        $this->call(MerchandiseSeeder::class);


        // 20. Seed Wishlists for demo user
        $rian = User::where('email', 'pendaki@gede.com')->first();
        if ($rian) {
            $bcIds = Basecamp::pluck('id')->take(3);
            foreach ($bcIds as $bId) {
                \App\Domain\Wishlist\Models\Wishlist::firstOrCreate([
                    'user_id' => $rian->id,
                    'basecamp_id' => $bId,
                ]);
            }

            // 21. Seed Notifications for demo user
            \App\Domain\Notification\Models\Notification::create([
                'user_id' => $rian->id,
                'title' => 'Pembayaran Berhasil!',
                'message' => 'Pembayaran Anda untuk Booking #GEDE-2026-0001 telah diverifikasi. E-tiket telah terbit.',
                'type' => 'booking_success',
                'is_read' => false,
            ]);
            \App\Domain\Notification\Models\Notification::create([
                'user_id' => $rian->id,
                'title' => 'Pengingat Pendakian',
                'message' => 'Jadwal pendakian Anda melalui Jalur Cibodas akan dimulai dalam 3 hari. Jangan lupa bawa E-KTP.',
                'type' => 'reminder',
                'is_read' => true,
            ]);
            \App\Domain\Notification\Models\Notification::create([
                'user_id' => $rian->id,
                'title' => 'Promo Diskon Tiket',
                'message' => 'Gunakan kode promo PROMO-GEDE10 untuk potongan 10% untuk semua pendakian bulan ini.',
                'type' => 'promo',
                'is_read' => false,
            ]);
        }

        // 22. Seed Coupons
        \Illuminate\Support\Facades\DB::table('coupons')->insertOrIgnore([
            [
                'code' => 'PROMO-GEDE10',
                'name' => 'Promo Diskon 10% All Trail',
                'description' => 'Diskon 10% untuk pemesanan tiket pendakian Gunung Gede',
                'type' => 'percentage',
                'value' => 10,
                'min_order' => 100000,
                'max_discount' => 50000,
                'usage_limit' => 100,
                'used_count' => 5,
                'is_active' => true,
                'starts_at' => now()->subDays(5),
                'expires_at' => now()->addDays(30),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'HEBAT20',
                'name' => 'Potongan 20rb Khusus Rombongan',
                'description' => 'Potongan langsung Rp 20.000 untuk grup minimal 4 orang',
                'type' => 'fixed',
                'value' => 20000,
                'min_order' => 150000,
                'max_discount' => 20000,
                'usage_limit' => 50,
                'used_count' => 12,
                'is_active' => true,
                'starts_at' => now()->subDays(10),
                'expires_at' => now()->addDays(20),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);
    }
}


