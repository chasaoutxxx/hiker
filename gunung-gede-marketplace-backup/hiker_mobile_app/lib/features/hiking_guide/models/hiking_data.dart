class TrailInfo {
  final String name;
  final String slug;
  final double distanceKm;
  final int elevationM;
  final String estimatedTime;
  final String difficulty;
  final String difficultyLabel;
  final int tempMin;
  final int tempMax;
  final String basecampName;
  final String description;
  final String coverImage;

  const TrailInfo({
    required this.name, required this.slug,
    required this.distanceKm, required this.elevationM,
    required this.estimatedTime, required this.difficulty,
    required this.difficultyLabel, required this.tempMin,
    required this.tempMax, required this.basecampName,
    required this.description, this.coverImage = '',
  });

  static List<TrailInfo> all() => [
    TrailInfo(
      name: 'Cibodas', slug: 'jalur-cibodas',
      distanceKm: 8.5, elevationM: 2958,
      estimatedTime: '7.5 Jam', difficulty: 'medium',
      difficultyLabel: 'Sedang', tempMin: 10, tempMax: 20,
      basecampName: 'Basecamp Cibodas',
      description: 'Jalur paling populer dan terawat. Melewati hutan hujan tropis, rawa, dan padang edelweiss. Tersedia shelter di beberapa titik.',
    ),
    TrailInfo(
      name: 'Gunung Putri', slug: 'jalur-gunung-putri',
      distanceKm: 7.5, elevationM: 2958,
      estimatedTime: '7.5 Jam', difficulty: 'hard',
      difficultyLabel: 'Sulit', tempMin: 10, tempMax: 20,
      basecampName: 'Basecamp Gunung Putri',
      description: 'Jalur terpendek tapi paling terjal. Medan berbatu dan tanjakan curam. Cocok untuk pendaki yang ingin tantangan.',
    ),
    TrailInfo(
      name: 'Selabintana', slug: 'jalur-selabintana',
      distanceKm: 11.0, elevationM: 3019,
      estimatedTime: '10 Jam', difficulty: 'extreme',
      difficultyLabel: 'Ekstrem', tempMin: 8, tempMax: 18,
      basecampName: 'Resort Selabintana',
      description: 'Jalur terpanjang dan paling alami dari Sukabumi. Medan curam dengan hutan hujan tropis yang rapat.',
    ),
  ];
}

class SafetyGuide {
  final String id;
  final String title;
  final String icon;
  final List<String> symptoms;
  final List<String> actions;

  const SafetyGuide({
    required this.id, required this.title, required this.icon,
    required this.symptoms, required this.actions,
  });

  static List<SafetyGuide> all() => [
    SafetyGuide(
      id: 'hipotermia', title: 'Hipotermia', icon: 'dangerous_terrain',
      symptoms: [
        'Menggigil hebat dan tidak terkendali',
        'Kebiruan pada ujung jari dan bibir',
        'Bicara tidak jelas / cadel',
        'Lemas dan mengantuk berlebihan',
        'Denyut nadi melemah',
      ],
      actions: [
        'Segera cari tempat berteduh dan hangat',
        'Lepas pakaian basah, ganti dengan pakaian kering dan hangat',
        'Berikan minuman hangat (bukan alkohol/kafein)',
        'Kompres area tubuh yang hangat (leher, ketiak, selangkangan)',
        'Jika memburuk, segera turunkan elevasi dan cari pertolongan',
        'Gunakan emergency blanket untuk mempertahankan suhu tubuh',
      ],
    ),
    SafetyGuide(
      id: 'ams', title: 'AMS (Altitude Sickness)', icon: 'warning',
      symptoms: [
        'Sakit kepala berat',
        'Mual dan muntah',
        'Pusing / vertigo',
        'Sulit tidur',
        'Napas pendek-pendek',
        'Kehilangan keseimbangan',
      ],
      actions: [
        'Jangan lanjutkan pendakian — turun atau bertahan di elevasi yang sama',
        'Minum air putih yang cukup',
        'Istirahat total hingga gejala mereda',
        'Jika gejala berat, segera turun minimal 500m',
        'Konsultasi dengan petugas pos terdekat',
        'Gejala HAPE/HACE: bibir biru, batuk berbusa — darurat medis',
      ],
    ),
    SafetyGuide(
      id: 'dehidrasi', title: 'Dehidrasi', icon: 'waterfall',
      symptoms: [
        'Haus berlebihan',
        'Mulut dan bibir kering',
        'Urin gelap / sedikit',
        'Pusing dan lemas',
        'Kram otot',
        'Kulit kering dan tidak elastis',
      ],
      actions: [
        'Segera minum air putih sedikit-sedikit tapi sering',
        'Minum oralit atau larutan elektrolit',
        'Hindari teh/kopi/alkohol (memperparah dehidrasi)',
        'Istirahat di tempat teduh',
        'Makan makanan ringan asin (kerupuk, kacang)',
      ],
    ),
    SafetyGuide(
      id: 'tersesat', title: 'Tersesat di Jalur', icon: 'navigation',
      symptoms: [],
      actions: [
        'Tetap tenang — jangan panik',
        'Ingat titik terakhir yang dikenali',
        'Cari shelter atau area terbuka',
        'Gunakan peluit — 3 tiupan pendek = sinyal darurat',
        'Jika ada sinyal, hubungi basecamp atau SAR',
        'Jika malam, tetap di tempat — cari tempat berteduh',
        'Jangan turun ke jurang atau mengikuti sungai tanpa tahu arah',
      ],
    ),
    SafetyGuide(
      id: 'p3k', title: 'P3K Dasar', icon: 'first_aid',
      symptoms: [],
      actions: [
        'Luka lecet / gores: Bersihkan dengan air bersih, beri antiseptik, tutup plester',
        'Keseleo / terkilir: Kompres es, balut elastis, jangan dipaksa jalan',
        'Gigitan serangga: Bersihkan, oleskan losion anti-gatal',
        'Luka bakar ringan: Aliri air dingin 10-15 menit',
        'Mata kemasukan debu: Bilas dengan air bersih mengalir',
        'Pingsan: Baringkan, longgarkan pakaian, angkat kaki lebih tinggi',
      ],
    ),
  ];
}

class Regulation {
  final String title;
  final String icon;
  final List<String> items;

  const Regulation({required this.title, required this.icon, required this.items});

  static List<Regulation> all() => [
    Regulation(
      title: 'Peraturan Umum Pendakian',
      icon: 'gavel',
      items: [
        'Pendakian hanya diperbolehkan dengan booking tiket resmi melalui platform atau basecamp terdaftar',
        'Wajib melakukan check-in fisik di basecamp sebelum memulai pendakian dengan menunjukkan e-ticket dan identitas',
        'Setiap pendaki wajib mengikuti jalur resmi yang telah ditentukan dan tidak diperkenankan membuat jalur baru',
        'Dilarang keras membuang sampah sembarangan - Terapkan prinsip Carry In Carry Out (bawa pulang semua sampah)',
        'Dilarang merusak flora dan fauna di area Taman Nasional Gunung Gede Pangrango',
        'Dilarang membawa dan mengonsumsi minuman beralkohol serta obat-obatan terlarang selama pendakian',
        'Dilarang membuat api unggun di luar area yang telah ditentukan oleh pengelola',
        'Wajib mematuhi batas waktu pendakian dan turun sebelum gelap (maksimal pkl 17.00 WIB)',
        'Pendaki wajib mengikuti instruksi petugas basecamp dan ranger TNGP',
        'Dilarang mencoret-coret pohon, batu, shelter, atau fasilitas umum lainnya',
        'Dilarang berburu, menangkap, atau membawa pulang satwa dan tumbuhan dari kawasan TNGP',
        'Pendaki yang membawa hewan peliharaan tidak diperkenankan naik ke area pendakian',
      ],
    ),
    Regulation(
      title: 'Persyaratan Dokumen & Kesehatan',
      icon: 'id_card',
      items: [
        'KTP / Kartu Identitas resmi yang masih berlaku (untuk WNI)',
        'Paspor yang masih berlaku (untuk Warga Negara Asing/WNA)',
        'E-ticket booking yang telah dikonfirmasi pembayarannya',
        'Surat Keterangan Sehat dari dokter (untuk pendakian di atas 2 hari atau usia di atas 60 tahun)',
        'SIMAKSI (Surat Ijin Masuk Kawasan Konservasi) yang diurus otomatis oleh basecamp',
        'Tidak dalam kondisi hamil, memiliki penyakit jantung, asma akut, atau gangguan pernapasan berat',
        'Anak di bawah 12 tahun wajib didampingi orang tua/wali dan mendapat persetujuan khusus dari basecamp',
        'Untuk rombongan sekolah/instansi wajib melampirkan surat tugas atau surat izin dari pihak sekolah/instansi',
        'Mengisi formulir data pendaki (tersedia di basecamp atau bisa diunduh dari platform)',
        'Menyertakan kontak darurat yang dapat dihubungi sewaktu-waktu',
        'Pendaki dengan kondisi khusus (disabilitas, lansia) wajib memberitahukan kondisi saat booking',
        'Wajib memiliki asuransi perjalanan atau ikut program asuransi yang ditawarkan basecamp',
      ],
    ),
    Regulation(
      title: 'Panduan Check-In di Basecamp',
      icon: 'check_in',
      items: [
        'Datang ke basecamp pilihan Anda minimal 1 jam sebelum waktu pendakian yang dijadwalkan',
        'Tunjukkan e-ticket booking dan KTP/identitas asli kepada petugas basecamp',
        'Isi formulir pendaki dan serahkan kepada petugas (jika belum diisi secara online)',
        'Petugas akan memvalidasi data Anda dan mencocokkan dengan sistem booking',
        'Anda akan menerima gelang identitas atau kartu masuk pendakian sebagai tanda bukti check-in',
        'Lakukan penimbangan barang bawaan jika diperlukan (untuk keamanan dan kenyamanan)',
        'Ikuti briefing keselamatan dan pengarahan jalur dari petugas basecamp',
        'Petugas akan memberikan informasi cuaca terkini, kondisi jalur, dan tips keselamatan',
        'Pastikan Anda memahami prosedur evakuasi darurat dan nomor kontak emergency',
        'Ambil peta jalur pendakian dan pastikan GPS/tracker Anda sudah aktif jika ada',
        'Lakukan pembayaran retribusi tambahan jika ada (porter, tenda, dll)',
        'Check-in dianggap selesai dan Anda diperbolehkan mulai mendaki sesuai jadwal',
      ],
    ),
    Regulation(
      title: 'Etika & Kelestarian Lingkungan',
      icon: 'etika',
      items: [
        'Terapkan prinsip Leave No Trace - jangan tinggalkan jejak selain tapak kaki',
        'Bawa kembali semua sampah pribadi termasuk puntung rokok, kemasan makanan, dan plastik',
        'Gunakan jalur yang sudah ada, jangan membuat jalan pintas yang merusak vegetasi',
        'Jangan memetik bunga, merusak tanaman, atau menebang pohon untuk apapun',
        'Buang air kecil/besar di area yang telah ditentukan atau minimal 50 meter dari sumber air',
        'Jika tidak ada toilet, kubur kotoran manusia minimal sedalam 15 cm',
        'Jangan mencuci peralatan makan dengan sabun di sungai atau mata air',
        'Hindari penggunaan produk berbahan kimia keras di area konservasi',
        'Jangan memberi makan satwa liar - biarkan mereka mencari makan secara alami',
        'Kurangi tingkat kebisingan untuk menjaga ketenangan alam dan satwa',
        'Jika berkemah, gunakan area camping yang telah ditentukan',
        'Api unggun hanya boleh dibuat di area yang telah disediakan dan wajib dipadamkan sepenuhnya',
        'Hormati budaya lokal dan adat istiadat masyarakat sekitar kawasan',
        'Jangan mengambil apapun dari alam kecuali foto dan kenangan',
      ],
    ),
    Regulation(
      title: 'Sanksi & Pelanggaran',
      icon: 'sanksi',
      items: [
        'Pelanggaran ringan: Teguran lisan dan pencatatan dalam sistem',
        'Membuang sampah sembarangan: Denda Rp 500.000 - Rp 2.000.000 dan wajib membersihkan area',
        'Merusak fasilitas umum: Denda sesuai nilai kerusakan + biaya perbaikan + sanksi administratif',
        'Membuat jalur baru atau merusak vegetasi: Denda Rp 1.000.000 - Rp 5.000.000',
        'Berburu atau menangkap satwa: Proses hukum sesuai UU No.5/1990 tentang Konservasi SDA Hayati',
        'Membawa narkoba atau miras: Dilaporkan ke pihak berwajib dan proses hukum pidana',
        'Vandalisme (coret-coret): Denda Rp 1.000.000 dan kerja sosial membersihkan area',
        'Pelanggaran berat dapat berakibat blacklist permanen dari seluruh basecamp TNGP',
        'Kerugian akibat kelalaian pendaki ditanggung sepenuhnya oleh yang bersangkutan',
        'Biaya evakuasi darurat akibat pelanggaran SOP menjadi tanggung jawab pendaki',
        'Booking tiket yang dibatalkan akibat pelanggaran tidak dapat di-refund',
        'Sanksi disesuaikan dengan tingkat pelanggaran dan keputusan pengelola TNGP',
      ],
    ),
    Regulation(
      title: 'Tips Persiapan Fisik & Logistik Musim Hujan',
      icon: 'perlengkapan',
      items: [
        'Gunakan dry bag atau pelapis plastik sealed di dalam carrier untuk menjaga pakaian dan sleeping bag tetap kering',
        'Gunakan jas hujan model stelan (baju & celana waterproof), hindari penggunaan ponco karena rawan tersangkut di ranting',
        'Bawa pakaian ganti ekstra minimal 2 pasang dan simpan di kantong kedap air',
        'Persiapkan makanan berkalori tinggi (cokelat, madu, biskuit, kacang-kacangan) dan minuman hangat',
        'Bawa emergency blanket atau alumunium foil selimut termal untuk mencegah bahaya hipotermia saat hujan badai',
        'Pasang flysheet tambahan di atas tenda untuk perlindungan ganda dari hujan deras di Suryakencana',
      ],
    ),
  ];
}

class FloraFauna {
  final String name;
  final String subtitle;
  final String description;
  final String icon;
  final String imageAsset;

  const FloraFauna({
    required this.name, required this.subtitle,
    required this.description, required this.icon,
    required this.imageAsset,
  });

  static List<FloraFauna> all() => [
    FloraFauna(
      name: 'Edelweiss Jawa', subtitle: 'Anaphalis javanica',
      description: 'Bunga abadi yang ikonik di Alun-alun Suryakencana. Dilindungi undang-undang — dilarang dipetik. Tumbuh di tanah vulkanik pada ketinggian 2000-3000 mdpl.',
      icon: 'pine_tree',
      imageAsset: 'assets/flora_fauna/edelweiss_real.jpg',
    ),
    FloraFauna(
      name: 'Lutung Jawa', subtitle: 'Trachypithecus auratus',
      description: 'Primata endemik Jawa yang sering terlihat di jalur pendakian. Berbulu hitam dengan ekor panjang. Hidup berkelompok di hutan tropis gunung.',
      icon: 'forest',
      imageAsset: 'assets/flora_fauna/lutung_jawa.jpg',
    ),
    FloraFauna(
      name: 'Elang Jawa', subtitle: 'Nisaetus bartelsi',
      description: 'Burung pemangsa endemik Jawa, maskot nasional. Dapat terlihat terbang di atas Suryakencana. Sayap lebar dengan jambul khas.',
      icon: 'mountain_peak',
      imageAsset: 'assets/flora_fauna/elang_jawa.jpg',
    ),
    FloraFauna(
      name: 'Hutan Hujan Tropis', subtitle: 'Ekosistem Gunung',
      description: 'Hutan lebat di jalur Cibodas dan Selabintana. Pohon tinggi, lumut, dan aneka anggrek. Udara lembap dengan kanopi rapat.',
      icon: 'tree',
      imageAsset: 'assets/flora_fauna/hutan_hujan_real.jpg',
    ),
    FloraFauna(
      name: 'Kawah Gede', subtitle: 'Kawah Aktif',
      description: 'Kawah aktif di puncak Gede dengan luas 600x400 meter. Mengeluarkan asap belerang. Waspada arah angin dan batas aman kawah.',
      icon: 'volcano',
      imageAsset: 'assets/flora_fauna/kawah_gede_real.jpg',
    ),
    FloraFauna(
      name: 'Savana Suryakencana', subtitle: 'Padang Edelweiss',
      description: 'Hamparan luas padang edelweiss di ketinggian 2750 mdpl. Pemandangan sunrise paling indah. Area camp utama pendaki Gede.',
      icon: 'trail',
      imageAsset: 'assets/flora_fauna/savana_suryakencana_real.jpg',
    ),
  ];
}
