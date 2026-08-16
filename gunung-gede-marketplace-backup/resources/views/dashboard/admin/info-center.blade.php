@extends('layouts.app')

@section('title', 'Pusat Informasi & Legal - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Content -->
        <div class="admin-main-col">
            <div class="card space-y-6">
                <div>
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Pusat Informasi & Legal</h2>
                    <p class="text-xs text-slate-500 mt-1">Kelola konten halaman statis, FAQ, kebijakan privasi, serta syarat & ketentuan pendakian.</p>
                </div>

                <!-- Tabs Navigation -->
                <div class="flex border-b border-slate-200 overflow-x-auto gap-2">
                    <button type="button" onclick="switchInfoTab('about', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-circle-info"></i> Tentang Kami
                    </button>
                    <button type="button" onclick="switchInfoTab('terms', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-gavel"></i> Syarat & Ketentuan
                    </button>
                    <button type="button" onclick="switchInfoTab('privacy', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-user-shield"></i> Kebijakan Privasi
                    </button>
                    <button type="button" onclick="switchInfoTab('faqs', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-circle-question"></i> FAQ
                    </button>
                    <button type="button" onclick="switchInfoTab('why-us', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-star"></i> Mengapa Booking?
                    </button>
                    <button type="button" onclick="switchInfoTab('regulasi', this)" class="info-tab-btn py-3 px-4 text-xs sm:text-sm font-bold border-b-2 whitespace-nowrap focus:outline-none flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-scale-balanced"></i> Regulasi & Panduan
                    </button>
                </div>

                <!-- Tab Contents Container -->
                <div class="pt-4">
                    
                    <!-- Form for Text Settings (About, Terms, Privacy) -->
                    <form action="{{ route('admin.info-center.update') }}" method="POST" id="infoCenterTextForm">
                        @csrf
                        <input type="hidden" name="active_tab" id="activeTabInput" value="about">

                        @if($errors->any())
                            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold px-4 py-3 mb-4">
                                @foreach($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif

                        <!-- Tab 1: Tentang Kami -->
                        <div id="content-about" class="info-tab-content space-y-4 hidden">
                            <div class="bg-gede-50/50 p-4 border border-gray-150 ">
                                <h4 class="text-xs font-black uppercase text-gede-700 mb-3">Halaman Tentang Kami</h4>
                                <div class="space-y-4 text-xs text-slate-500">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Deskripsi Singkat (Hero)</label>
                                        <input type="text" name="settings[about_hero_desc]" 
                                            value="{{ $settings->where('key', 'about_hero_desc')->first()?->value ?? 'Platform booking terintegrasi untuk layanan Basecamp, paket pendakian, dan pemesanan logistik pendakian Gunung Gede.' }}"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Visi & Misi</label>
                                        <textarea name="settings[about_visi_misi]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'about_visi_misi')->first()?->value ?? 'Menjadi platform marketplace pendakian Gunung Gede nomor satu yang mengintegrasikan registrasi tiket basecamp, penyewaan alat outdoor, serta pemesanan jasa guide dan porter lokal secara aman, praktis, dan transparan.' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Nilai-Nilai Utama</label>
                                        <textarea name="settings[about_nilai_utama]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'about_nilai_utama')->first()?->value ?? 'Kami berkomitmen menjaga keamanan pendaki melalui integrasi asuransi, melakukan pemberdayaan ekonomi lokal bagi porter dan pemandu setempat, serta mengedukasi pendaki untuk aktif menjaga kelestarian alam dengan prinsip tanpa sampah plastik.' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Kemitraan Resmi</label>
                                        <textarea name="settings[about_kemitraan]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'about_kemitraan')->first()?->value ?? 'Seluruh transaksi dan pendaftaran tiket di platform ini terhubung langsung dengan sistem pengelola basecamp fisik di bawah naungan Balai Besar Taman Nasional Gunung Gede demi menjamin legalitas perjalanan Anda.' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 2: Syarat & Ketentuan -->
                        <div id="content-terms" class="info-tab-content space-y-4 hidden">
                            <div class="bg-gede-50/50 p-4 border border-gray-150 ">
                                <h4 class="text-xs font-black uppercase text-gede-700 mb-3">Halaman Syarat & Ketentuan</h4>
                                <div class="space-y-4 text-xs text-slate-500">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Ketentuan Umum Pendakian</label>
                                        <textarea name="settings[terms_umum]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'terms_umum')->first()?->value ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Persyaratan Dokumen & Kesehatan</label>
                                        <textarea name="settings[terms_dokumen]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'terms_dokumen')->first()?->value ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Kebijakan Tiket & Pembayaran</label>
                                        <textarea name="settings[terms_pembayaran]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'terms_pembayaran')->first()?->value ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Etika Lingkungan & Keselamatan</label>
                                        <textarea name="settings[terms_etika]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'terms_etika')->first()?->value ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 3: Kebijakan Privasi -->
                        <div id="content-privacy" class="info-tab-content space-y-4 hidden">
                            <div class="bg-gede-50/50 p-4 border border-gray-150 ">
                                <h4 class="text-xs font-black uppercase text-gede-700 mb-3">Halaman Kebijakan Privasi</h4>
                                <div class="space-y-4 text-xs text-slate-500">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Data yang Kami Kumpulkan</label>
                                        <textarea name="settings[privacy_pengumpulan]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'privacy_pengumpulan')->first()?->value ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Penggunaan Data Pendaki</label>
                                        <textarea name="settings[privacy_penggunaan]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'privacy_penggunaan')->first()?->value ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Perlindungan & Penyimpanan Informasi</label>
                                        <textarea name="settings[privacy_perlindungan]" rows="3"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'privacy_perlindungan')->first()?->value ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 6: Regulasi & Panduan Pendaki -->
                        <div id="content-regulasi" class="info-tab-content space-y-4 hidden">
                            <div class="bg-gede-50/50 p-4 border border-gray-150 ">
                                <h4 class="text-xs font-black uppercase text-gede-700 mb-1">Regulasi & Panduan Pendaki</h4>
                                <p class="text-[10px] text-slate-400 mb-4">Konten ini ditampilkan di halaman publik <strong>/regulasi-pendakian</strong> yang dapat diakses seluruh pendaki.</p>
                                <div class="space-y-5 text-xs text-slate-500">

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Peraturan Umum Pendakian</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap peraturan di baris baru. Contoh: Dilarang membuang sampah sembarangan.</p>
                                        <textarea name="settings[regulasi_peraturan_umum]" rows="6"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_peraturan_umum')->first()?->value ?? '' }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Persyaratan Dokumen & Kesehatan</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap persyaratan di baris baru.</p>
                                        <textarea name="settings[regulasi_persyaratan_dokumen]" rows="5"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_persyaratan_dokumen')->first()?->value ?? '' }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Panduan Check-In di Basecamp</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap langkah di baris baru. Akan otomatis diberi nomor urut.</p>
                                        <textarea name="settings[regulasi_panduan_checkin]" rows="5"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_panduan_checkin')->first()?->value ?? '' }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Etika & Kelestarian Lingkungan</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap poin di baris baru.</p>
                                        <textarea name="settings[regulasi_etika_lingkungan]" rows="5"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_etika_lingkungan')->first()?->value ?? '' }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Sanksi & Konsekuensi Pelanggaran</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap poin sanksi di baris baru.</p>
                                        <textarea name="settings[regulasi_sanksi]" rows="4"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_sanksi')->first()?->value ?? '' }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Perlengkapan Wajib Dibawa</label>
                                        <p class="text-[10px] text-slate-400 mb-1.5">Tulis setiap item di baris baru.</p>
                                        <textarea name="settings[regulasi_perlengkapan_wajib]" rows="5"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">{{ $settings->where('key', 'regulasi_perlengkapan_wajib')->first()?->value ?? '' }}</textarea>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Submit Button for text settings -->
                        <div class="flex justify-end pt-4" id="infoCenterSubmitContainer">
                            <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>

                    <!-- Tab 4: FAQ (Tanya Jawab) -->
                    <div id="content-faqs" class="info-tab-content space-y-4 hidden">
                        <div class="flex justify-between items-center mb-2">
                            <h4 class="text-sm font-bold text-gede-700">Daftar Pertanyaan Umum (FAQ)</h4>
                            <a href="{{ route('admin.faqs.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah FAQ
                            </a>
                        </div>
                        <div class="space-y-3">
                            @forelse($faqs as $faq)
                                <div class="border border-gray-150 p-5  bg-white flex justify-between items-start gap-4 shadow-sm">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2">
                                            <span class="bg-gede-100 text-gede-600 text-[9px] font-extrabold px-2 py-0.5  uppercase">
                                                {{ $faq->category }}
                                            </span>
                                            @if($faq->is_active)
                                                <span class="bg-gede-100 text-gede-800 text-[10px] font-bold px-2 py-0.5 ">AKTIF</span>
                                            @else
                                                <span class="bg-slate-100 text-slate-500 text-[10px] font-bold px-2 py-0.5 ">NONAKTIF</span>
                                            @endif
                                            <span class="text-[9px] text-slate-400 font-semibold font-mono">Urutan: {{ $faq->sort_order }}</span>
                                        </div>
                                        <h5 class="font-bold text-gede-700 text-sm">Q: {{ $faq->question }}</h5>
                                        <p class="text-slate-500 text-[11px] leading-relaxed">
                                            A: {{ $faq->answer }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('admin.faqs.edit', $faq->id) }}" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2.5 py-1.5  transition">Edit</a>
                                        <form action="{{ route('admin.faqs.delete', $faq->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus FAQ ini?')">
                                            @csrf
                                            <button type="submit" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2.5 py-1.5  transition">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="text-slate-400 text-xs text-center py-8">Belum ada data FAQ.</p>
                            @endforelse
                        </div>
                    </div>

                    <!-- Tab 5: Mengapa Booking? -->
                    <div id="content-why-us" class="info-tab-content space-y-4 hidden">
                        <div class="flex justify-between items-center mb-2">
                            <h4 class="text-sm font-bold text-gede-700">Daftar Kelebihan Kami</h4>
                            <a href="{{ route('admin.why-us.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                                <i class="fa-solid fa-plus mr-1"></i> Tambah Item
                            </a>
                        </div>
                        <div class="space-y-3">
                            @forelse($whyUs as $item)
                                <div class="border border-gray-150 p-5  bg-white flex justify-between items-start gap-4 shadow-sm">
                                    <div class="flex {{ $item->description ? 'items-start' : 'items-center' }} space-x-3">
                                        <div class="w-8 h-8 bg-gede-50 text-gede-600  flex items-center justify-center text-sm shrink-0">
                                            <i class="{{ $item->icon }}"></i>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h5 class="font-bold text-gede-700 text-sm">{{ $item->title }}</h5>
                                                @if($item->is_active)
                                                    <span class="bg-gede-100 text-gede-800 text-[10px] font-bold px-2 py-0.5 ">AKTIF</span>
                                                @else
                                                    <span class="bg-slate-100 text-slate-500 text-[10px] font-bold px-2 py-0.5 ">NONAKTIF</span>
                                                @endif
                                                <span class="text-[9px] text-slate-400 font-semibold font-mono">Urutan: {{ $item->sort_order }}</span>
                                            </div>
                                            @if($item->description)
                                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $item->description }}</p>
                                            @else
                                                <p class="text-[11px] text-slate-400 mt-0.5 italic">Tanpa deskripsi (tampilan horizontal di beranda)</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('admin.why-us.edit', $item->id) }}" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2.5 py-1.5  transition">Edit</a>
                                        <form action="{{ route('admin.why-us.delete', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item ini?')">
                                            @csrf
                                            <button type="submit" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2.5 py-1.5  transition">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="text-slate-400 text-xs text-center py-8">Belum ada data kelebihan.</p>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>

<script>
    function switchInfoTab(tabId, btnElement) {
        // Hide all tab contents
        document.querySelectorAll('.info-tab-content').forEach(el => el.classList.add('hidden'));
        
        // Show current tab content
        const targetContent = document.getElementById('content-' + tabId);
        if (targetContent) {
            targetContent.classList.remove('hidden');
        }

        // Deactivate all tab buttons
        document.querySelectorAll('.info-tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        // Activate current tab button
        if (btnElement) {
            btnElement.classList.add('active');
        }

        // Show/hide submit button for form-based tabs
        const submitBtnContainer = document.getElementById('infoCenterSubmitContainer');
        if (tabId === 'about' || tabId === 'terms' || tabId === 'privacy' || tabId === 'regulasi') {
            submitBtnContainer.classList.remove('hidden');
            document.getElementById('activeTabInput').value = tabId;
        } else {
            submitBtnContainer.classList.add('hidden');
        }

        // Update URL query parameter without page reload
        const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tab=' + tabId;
        window.history.pushState({ path: newUrl }, '', newUrl);
    }

    // On page load, switch to active tab or default to 'about'
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab') || '{{ $activeTab }}' || 'about';
        
        // Find corresponding button
        let targetBtn = null;
        const buttons = document.querySelectorAll('.info-tab-btn');
        buttons.forEach(btn => {
            if (btn.getAttribute('onclick').includes("'" + activeTab + "'")) {
                targetBtn = btn;
            }
        });

        if (!targetBtn && buttons.length > 0) {
            targetBtn = buttons[0];
        }

        switchInfoTab(activeTab, targetBtn);
    });
</script>
@endsection
