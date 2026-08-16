<?php

namespace Database\Seeders;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Package\Models\Package;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingMember;
use App\Domain\Review\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $basecamps = Basecamp::all();
        $packages = Package::all();
        $users = User::all();

        if ($basecamps->isEmpty() || $packages->isEmpty() || $users->isEmpty()) {
            return;
        }

        $testimonials = [
            [
                'name' => 'Aditya Pratama',
                'email' => 'aditya@gede.com',
                'rating' => 5,
                'comment' => 'Booking lewat GEDEBOOKING gampang banget! E-tiket langsung keluar setelah pembayaran diverifikasi. Pas nyampe basecamp tinggal scan QR code. Rekomendasi buat pendaki lain!',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@gede.com',
                'rating' => 5,
                'comment' => 'Kemarin coba sewa alat tenda premium sekalian booking tiket di basecamp Cibodas. Barangnya bersih, kualitas oke, dan pelayanannya ramah banget. Sangat memudahkan!',
            ],
            [
                'name' => 'Rian Hidayat',
                'email' => 'rian@gede.com',
                'rating' => 4,
                'comment' => 'Sistem SIMAKSI online di sini sangat membantu. Nggak perlu ribet ngantre atau ngurus administrasi manual lagi. Semua serba praktis.',
            ],
            [
                'name' => 'Dewi Lestari',
                'email' => 'dewi@gede.com',
                'rating' => 5,
                'comment' => 'Pertama kali mendaki Gunung Gede ditemani guide dari platform ini. Pemandunya sangat berpengalaman dan tahu jalur dengan sangat baik. Jalur Putri menantang tapi seru!',
            ],
            [
                'name' => 'Fajar Nugraha',
                'email' => 'fajar@gede.com',
                'rating' => 5,
                'comment' => 'Sangat puas dengan layanan reservasi di sini. CS responsif waktu tanya-tanya soal cuaca rute terkini. Terima kasih banyak!',
            ],
        ];

        foreach ($testimonials as $t) {
            // Find or create a hiker user
            $user = User::firstOrCreate(
                ['email' => $t['email']],
                [
                    'role_id' => $users->first()->role_id, // Use standard role
                    'name' => $t['name'],
                    'password' => bcrypt('password'),
                    'phone' => '0812' . rand(10000000, 99999999),
                    'is_active' => true,
                ]
            );

            $basecamp = $basecamps->random();
            $package = $packages->where('basecamp_id', $basecamp->id)->first() ?? $packages->random();
            $totalAmount = $package->price;

            // Create completed booking
            $booking = Booking::create([
                'uuid' => (string) Str::uuid(),
                'booking_code' => 'BK-' . strtoupper(Str::random(8)),
                'user_id' => $user->id,
                'basecamp_id' => $basecamp->id,
                'package_id' => $package->id,
                'check_in_date' => now()->subDays(rand(2, 30))->toDateString(),
                'subtotal' => $totalAmount,
                'unit_cost' => $package->price,
                'total_amount' => $totalAmount,
                'status' => 'completed',
                'created_at' => now()->subDays(30),
                'updated_at' => now()->subDays(2),
            ]);

            // Create booking member (leader)
            BookingMember::create([
                'booking_id' => $booking->id,
                'name' => $user->name,
                'nik' => '3201' . rand(100000000000, 999999999999),
                'phone' => $user->phone,
                'gender' => rand(0, 1) ? 'male' : 'female',
                'is_leader' => true,
            ]);

            // Create review
            Review::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'basecamp_id' => $basecamp->id,
                'rating' => $t['rating'],
                'comment' => $t['comment'],
                'is_published' => true,
                'created_at' => now()->subDays(rand(1, 25)),
                'updated_at' => now()->subDays(rand(1, 25)),
            ]);
        }
    }
}
