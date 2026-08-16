<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\Settings\Models\Setting;

class RegulasiPendakiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regulasiData = [
            // 1. Peraturan Umum Pendakian
            'regulasi_peraturan_umum' => "Pendakian hanya diperbolehkan dengan booking tiket resmi melalui platform atau basecamp terdaftar
Wajib melakukan check-in fisik di basecamp sebelum memulai pendakian dengan menunjukkan e-ticket dan identitas
Setiap pendaki wajib mengikuti jalur resmi yang telah ditentukan dan tidak diperkenankan membuat jalur baru
Dilarang keras membuang sampah sembarangan - Terapkan prinsip Carry In Carry Out (bawa pulang semua sampah)
Dilarang merusak flora dan fauna di area Taman Nasional Gunung Gede Pangrango
Dilarang membawa dan mengonsumsi minuman beralkohol serta obat-obatan terlarang selama pendakian
Dilarang membuat api unggun di luar area yang telah ditentukan oleh pengelola
Wajib mematuhi batas waktu pendakian dan turun sebelum gelap (maksimal pkl 17.00 WIB)
Pendaki wajib mengikuti instruksi petugas basecamp dan ranger TNGP
Dilarang mencoret-coret pohon, batu, shelter, atau fasilitas umum lainnya
Dilarang berburu, menangkap, atau membawa pulang satwa dan tumbuhan dari kawasan TNGP
Pendaki yang membawa hewan peliharaan tidak diperkenankan naik ke area pendakian",

            // 2. Persyaratan Dokumen & Kesehatan
            'regulasi_persyaratan_dokumen' => "KTP / Kartu Identitas resmi yang masih berlaku (untuk WNI)
Paspor yang masih berlaku (untuk Warga Negara Asing/WNA)
E-ticket booking yang telah dikonfirmasi pembayarannya
Surat Keterangan Sehat dari dokter (untuk pendakian di atas 2 hari atau usia di atas 60 tahun)
SIMAKSI (Surat Ijin Masuk Kawasan Konservasi) yang diurus otomatis oleh basecamp
Tidak dalam kondisi hamil, memiliki penyakit jantung, asma akut, atau gangguan pernapasan berat
Anak di bawah 12 tahun wajib didampingi orang tua/wali dan mendapat persetujuan khusus dari basecamp
Untuk rombongan sekolah/instansi wajib melampirkan surat tugas atau surat izin dari pihak sekolah/instansi
Mengisi formulir data pendaki (tersedia di basecamp atau bisa diunduh dari platform)
Menyertakan kontak darurat yang dapat dihubungi sewaktu-waktu
Pendaki dengan kondisi khusus (disabilitas, lansia) wajib memberitahukan kondisi saat booking
Wajib memiliki asuransi perjalanan atau ikut program asuransi yang ditawarkan basecamp",

            // 3. Panduan Check-In di Basecamp
            'regulasi_panduan_checkin' => "Datang ke basecamp pilihan Anda minimal 1 jam sebelum waktu pendakian yang dijadwalkan
Tunjukkan e-ticket booking dan KTP/identitas asli kepada petugas basecamp
Isi formulir pendaki dan serahkan kepada petugas (jika belum diisi secara online)
Petugas akan memvalidasi data Anda dan mencocokkan dengan sistem booking
Anda akan menerima gelang identitas atau kartu masuk pendakian sebagai tanda bukti check-in
Lakukan penimbangan barang bawaan jika diperlukan (untuk keamanan dan kenyamanan)
Ikuti briefing keselamatan dan pengarahan jalur dari petugas basecamp
Petugas akan memberikan informasi cuaca terkini, kondisi jalur, dan tips keselamatan
Pastikan Anda memahami prosedur evakuasi darurat dan nomor kontak emergency
Ambil peta jalur pendakian dan pastikan GPS/tracker Anda sudah aktif jika ada
Lakukan pembayaran retribusi tambahan jika ada (porter, tenda, dll)
Check-in dianggap selesai dan Anda diperbolehkan mulai mendaki sesuai jadwal",

            // 4. Etika & Kelestarian Lingkungan
            'regulasi_etika_lingkungan' => "Terapkan prinsip Leave No Trace - jangan tinggalkan jejak selain tapak kaki
Bawa kembali semua sampah pribadi termasuk puntung rokok, kemasan makanan, dan plastik
Gunakan jalur yang sudah ada, jangan membuat jalan pintas yang merusak vegetasi
Jangan memetik bunga, merusak tanaman, atau menebang pohon untuk apapun
Buang air kecil/besar di area yang telah ditentukan atau minimal 50 meter dari sumber air
Jika tidak ada toilet, kubur kotoran manusia minimal sedalam 15 cm
Jangan mencuci peralatan makan dengan sabun di sungai atau mata air
Hindari penggunaan produk berbahan kimia keras di area konservasi
Jangan memberi makan satwa liar - biarkan mereka mencari makan secara alami
Kurangi tingkat kebisingan untuk menjaga ketenangan alam dan satwa
Jika berkemah, gunakan area camping yang telah ditentukan
Api unggun hanya boleh dibuat di area yang telah disediakan dan wajib dipadamkan sepenuhnya
Hormati budaya lokal dan adat istiadat masyarakat sekitar kawasan
Jangan mengambil apapun dari alam kecuali foto dan kenangan",

            // 5. Sanksi & Konsekuensi Pelanggaran
            'regulasi_sanksi' => "Pelanggaran ringan: Teguran lisan dan pencatatan dalam sistem
Membuang sampah sembarangan: Denda Rp 500.000 - Rp 2.000.000 dan wajib membersihkan area
Merusak fasilitas umum: Denda sesuai nilai kerusakan + biaya perbaikan + sanksi administratif
Membuat jalur baru atau merusak vegetasi: Denda Rp 1.000.000 - Rp 5.000.000
Berburu atau menangkap satwa: Proses hukum sesuai UU No.5/1990 tentang Konservasi SDA Hayati
Membawa narkoba atau miras: Dilaporkan ke pihak berwajib dan proses hukum pidana
Vandalisme (coret-coret): Denda Rp 1.000.000 dan kerja sosial membersihkan area
Pelanggaran berat dapat berakibat blacklist permanen dari seluruh basecamp TNGP
Kerugian akibat kelalaian pendaki ditanggung sepenuhnya oleh yang bersangkutan
Biaya evakuasi darurat akibat pelanggaran SOP menjadi tanggung jawab pendaki
Booking tiket yang dibatalkan akibat pelanggaran tidak dapat di-refund
Sanksi disesuaikan dengan tingkat pelanggaran dan keputusan pengelola TNGP",

            // 6. Perlengkapan Wajib Dibawa
            'regulasi_perlengkapan_wajib' => "Tas carrier atau daypack dengan kapasitas sesuai durasi pendakian
Sepatu tracking/hiking dengan sol yang baik (dilarang sandal gunung atau sepatu casual)
Jaket windproof dan waterproof untuk menghadapi cuaca dingin dan hujan
Sleeping bag dengan suhu rating minimal -5°C (untuk pendakian menginap)
Matras atau sleeping pad untuk alas tidur
Tenda (jika tidak menyewa di basecamp)
Headlamp atau senter dengan baterai cadangan
Power bank untuk charging perangkat komunikasi
Ponco atau jas hujan yang menutupi badan dan tas
Sarung tangan dan kaus kaki tebal untuk melindungi dari dingin
Topi atau buff untuk melindungi dari terik matahari dan angin
Makanan dan snack berenergi tinggi sesuai durasi pendakian
Air minum minimal 2 liter per orang (atau water purification tablet)
Kotak P3K pribadi (obat pribadi, plester, perban, antiseptik)
Perlengkapan mandi dan toiletries secukupnya
Trash bag atau kantong sampah untuk membawa pulang sampah
Alat komunikasi (HP dengan sinyal, HT untuk grup, GPS tracker jika ada)
Peta jalur atau aplikasi offline map
Korek api atau lighter dalam wadah waterproof
Pisau lipat multifungsi atau survival tool
Dokumen penting (fotokopi KTP, e-ticket) dalam plastik waterproof
Uang tunai secukupnya untuk keperluan darurat"
        ];

        // Insert or update each regulation setting
        foreach ($regulasiData as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        $this->command->info('✅ Regulasi & Panduan Pendaki berhasil di-seed!');
        $this->command->info('📋 Total 6 kategori regulasi telah diisi dengan konten lengkap.');
    }
}
