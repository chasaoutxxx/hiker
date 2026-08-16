@extends('layouts.app')

@section('title', 'Pengaturan Sistem - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    @php
        $telegramToken = \App\Domain\Settings\Models\Setting::getValue('telegram_bot_token');
        $telegramChat = \App\Domain\Settings\Models\Setting::getValue('telegram_chat_id');
        $pusherKey = config('broadcasting.connections.pusher.key');
        $telegramOk = $telegramToken && $telegramChat;
        $pusherOk = $pusherKey && config('broadcasting.connections.pusher.secret');
    @endphp
    @if(!$telegramOk || !$pusherOk)
    <div class="mb-6 p-4 bg-amber-50 border border-gede-200  flex flex-wrap items-center gap-3">
        <i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg"></i>
        <div class="flex-1 text-xs text-gede-800">
            <strong class="font-black">Notifikasi Belum Aktif</strong>
            @if(!$telegramOk)
                <span class="ml-2">Telegram: isi <strong>Bot Token</strong> & <strong>Chat ID</strong> di tab Notifikasi.</span>
            @endif
            @if(!$pusherOk)
                <span class="ml-2">Pusher: atur <strong>PUSHER_APP_KEY/ID/SECRET</strong> di file <code>.env</code> untuk notifikasi real-time.</span>
            @endif
        </div>
    </div>
    @endif

    <div class="admin-layout-grid">

        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

            <style>
                .settings-tab {
                    color: #475569;
                    border: 1px solid #e2e8f0;
                    background-color: #f8fafc;
                    border-radius: 0.5rem;
                }
                .settings-tab:hover {
                    color: #0f766e;
                    background-color: #f1f5f9;
                    border-color: #cbd5e1;
                }
                .settings-tab.active {
                    color: #0f766e !important;
                    border-color: #0d9488 !important;
                    background-color: #ccfbf1 !important;
                    font-weight: 800 !important;
                    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
                }
            </style>

        <div class="admin-main-col space-y-6">
            <div class="card shadow-sm p-4 sm:p-6">

                <!-- Tab Navigation Bar -->
                <div class="sticky top-0 bg-white z-10 pb-4 border-b border-slate-200" style="top: 60px;">
                    <div class="flex flex-wrap gap-2" id="settings-tabs">
                        <button type="button" onclick="switchTab('tab-umum')" data-tab-id="tab-umum" class="settings-tab active flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-circle-info text-sm text-teal-600"></i> Umum
                        </button>
                        <button type="button" onclick="switchTab('tab-aturan')" data-tab-id="tab-aturan" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-shield-halved text-sm text-emerald-600"></i> Aturan
                        </button>
                        <button type="button" onclick="switchTab('tab-pembayaran')" data-tab-id="tab-pembayaran" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-credit-card text-sm text-blue-600"></i> Pembayaran
                        </button>
                        <button type="button" onclick="switchTab('tab-notifikasi')" data-tab-id="tab-notifikasi" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-bell text-sm text-indigo-600"></i> Notifikasi
                        </button>
                        <button type="button" onclick="switchTab('tab-landing')" data-tab-id="tab-landing" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-house text-sm text-purple-600"></i> Landing
                        </button>
                        <button type="button" onclick="switchTab('tab-oauth')" data-tab-id="tab-oauth" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-brands fa-google text-sm text-red-500"></i> Google
                        </button>
                        <button type="button" onclick="switchTab('tab-tnggp')" data-tab-id="tab-tnggp" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-mountain-sun text-slate-400 w-4"></i> TNGGP Quota
                        </button>
                        <button type="button" onclick="switchTab('tab-pusher')" data-tab-id="tab-pusher" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-bolt text-sm text-amber-500"></i> Pusher
                        </button>
                        <button type="button" onclick="switchTab('tab-kontak-admin')" data-tab-id="tab-kontak-admin" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-brands fa-whatsapp text-sm text-emerald-600"></i> Kontak
                        </button>
                        <button type="button" onclick="switchTab('tab-maintenance')" data-tab-id="tab-maintenance" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-screwdriver-wrench text-sm text-cyan-600"></i> Pemeliharaan
                        </button>
                        <button type="button" onclick="switchTab('tab-sosial')" data-tab-id="tab-sosial" class="settings-tab flex items-center gap-1.5 px-3 py-2 text-xs font-bold transition">
                            <i class="fa-solid fa-share-nodes text-sm text-pink-600"></i> Sosial Media
                        </button>
                    </div>
                </div>

                <!-- ==================== MAIN FORM (tab 1-7) ==================== -->
                <form id="main-settings-form" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" onsubmit="document.getElementById('active_tab_input').value = (localStorage.getItem('settings_tab') || 'tab-umum')">
                    @csrf
                    <input type="hidden" id="active_tab_input" name="active_tab" value="tab-umum">

                    <!-- ============================== TAB: UMUM ============================== -->
                    <div id="tab-umum-content" class="settings-tab-pane pt-6 space-y-6">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-circle-info text-gede-accent"></i> Pengaturan Umum
                        </h3>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Identitas Platform</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Situs / Platform</label>
                                    <input type="text" name="settings[site_name]" value="{{ $settings->where('key', 'site_name')->first()?->value ?? 'Gede Booking' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Mata Uang</label>
                                    <input type="text" name="settings[currency]" value="{{ $settings->where('key', 'currency')->first()?->value ?? 'IDR' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                            <div class="border-t border-slate-200/60 pt-4">
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Logo Website (Format Gambar, Max 2MB)</label>
                                <input type="file" name="settings[web_logo]" accept="image/*"
                                    class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white file:mr-3 file:py-1 file:px-3 file: file:border-0 file:bg-gede-50 file:text-gede-700 file:text-[10px] file:font-bold hover:file:bg-gede-100 border"
                                    onchange="previewImage(this, 'preview_web_logo')">
                                <img id="preview_web_logo" class="mt-2 max-h-24  border border-slate-100 object-contain hidden">
                                @php $webLogo = $settings->where('key', 'web_logo')->first()?->value ?? ''; @endphp
                                @if($webLogo)
                                    <div class="mt-2 flex items-center gap-3 bg-slate-50 p-2.5  border border-slate-200">
                                        <img src="{{ asset('storage/' . $webLogo) }}" alt="Logo Preview" class="w-10 h-10 object-contain bg-white  border" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                        <span class="text-xs text-slate-600 font-medium truncate">{{ basename($webLogo) }}</span>
                                        <label class="inline-flex items-center text-[10px] text-slate-500 cursor-pointer ml-auto">
                                            <input type="checkbox" name="remove_settings[web_logo]" value="1" class="h-3.5 w-3.5 text-red-500 focus:ring-red-500 border-gray-300  mr-1">
                                            Hapus Logo
                                        </label>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">SEO & Meta Tags</h4>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Meta Description (Default)</label>
                                <textarea name="settings[meta_description]" rows="3"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">{{ $settings->where('key', 'meta_description')->first()?->value ?? 'Platform booking tiket pendakian Gunung Gede.' }}</textarea>
                                <span class="text-[10px] text-slate-500 mt-1 block">Deskripsi default untuk halaman SEO.</span>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Meta Keywords (Default)</label>
                                <input type="text" name="settings[meta_keywords]" value="{{ $settings->where('key', 'meta_keywords')->first()?->value ?? 'gunung gede, pendakian, booking tiket, basecamp, pangrango' }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                <span class="text-[10px] text-slate-500 mt-1 block">Kata kunci default, dipisahkan koma.</span>
                            </div>
                        </div>


                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Kontak & Bantuan Pendaki</h4>
                            <p class="text-[10px] text-slate-500">Kelola nomor hotline dan CS Online di tab <strong>Kontak</strong>.</p>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Email Layanan Pendaki</label>
                                <input type="email" name="settings[support_email]" value="{{ $settings->where('key', 'support_email')->first()?->value ?? '' }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Dokumen Formulir Pendaki</h4>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Upload Formulir Pernyataan Pendaki (PDF)</label>
                                <input type="file" name="settings[form_pendaki_pdf]" accept=".pdf,application/pdf"
                                    class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white file:mr-3 file:py-1 file:px-3 file: file:border-0 file:bg-gede-50 file:text-gede-700 file:text-[10px] file:font-bold hover:file:bg-gede-100 border">
                                @php $formPdf = $settings->where('key', 'form_pendaki_pdf')->first()?->value ?? ''; @endphp
                                @if($formPdf)
                                    <div class="mt-2 flex items-center gap-3 bg-slate-50 p-2.5  border border-slate-200">
                                        <i class="fa-solid fa-file-pdf text-red-500 text-lg"></i>
                                        <span class="text-xs text-slate-600 font-medium truncate">{{ basename($formPdf) }}</span>
                                        <a href="{{ asset('storage/' . $formPdf) }}" target="_blank" class="text-[10px] text-gede-600 hover:underline font-bold ml-auto">
                                            <i class="fa-solid fa-eye mr-0.5"></i> Lihat
                                        </a>
                                        <label class="inline-flex items-center text-[10px] text-slate-500 cursor-pointer ml-2">
                                            <input type="checkbox" name="remove_settings[form_pendaki_pdf]" value="1" class="h-3.5 w-3.5 text-red-500 focus:ring-red-500 border-gray-300  mr-1">
                                            Hapus
                                        </label>
                                    </div>
                                @endif
                                </div>
                        </div>
                        
                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Integrasi Aplikasi Mobile</h4>
                            <div class="space-y-3">
                                <label class="flex items-center text-xs text-slate-700 cursor-pointer">
                                    <input type="hidden" name="settings[show_playstore_button]" value="0">
                                    <input type="checkbox" name="settings[show_playstore_button]" value="1" {{ ($settings->where('key', 'show_playstore_button')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class="h-4 w-4 text-gede-600 focus:ring-gede-500 border-slate-350  mr-2">
                                    <span class="font-bold">Tampilkan Tombol Google Play Store di Web</span>
                                </label>
                                <p class="text-[10px] text-slate-400">Jika diaktifkan, lencana Google Play Store akan ditampilkan di footer website dan menu profil pengguna mobile.</p>
                                
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">URL Aplikasi di Play Store</label>
                                    <input type="url" name="settings[playstore_url]" value="{{ $settings->where('key', 'playstore_url')->first()?->value ?? 'https://play.google.com/store' }}" placeholder="https://play.google.com/store/apps/details?id=..."
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: ATURAN ============================== -->
                    <div id="tab-aturan-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-gede-accent"></i> Aturan & Kebijakan Pendakian
                        </h3>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Aturan Dasar Booking</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Batas Anggota Maksimal Per Kelompok</label>
                                    <input type="number" name="settings[max_group_size]" value="{{ $settings->where('key', 'max_group_size')->first()?->value ?? '10' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Batas Usia Minimal (Tahun)</label>
                                    <input type="number" name="settings[min_age]" value="{{ $settings->where('key', 'min_age')->first()?->value ?? '10' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Kuota Standar Harian (Default)</label>
                                    <input type="number" name="settings[default_daily_quota]" value="{{ $settings->where('key', 'default_daily_quota')->first()?->value ?? '100' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Status Gunung Gede</label>
                                    <select name="settings[mountain_status]" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        @php $mstatus = $settings->where('key', 'mountain_status')->first()?->value ?? 'open'; @endphp
                                        <option value="open" {{ $mstatus == 'open' ? 'selected' : '' }}>BUKA (Pendakian Aktif)</option>
                                        <option value="closed" {{ $mstatus == 'closed' ? 'selected' : '' }}>TUTUP (Pemulihan Ekosistem / Cuaca Buruk)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Teks Status (Saat BUKA)</label>
                                    <input type="text" name="settings[trail_status_text_open]" value="{{ $settings->where('key', 'trail_status_text_open')->first()?->value ?? 'Seluruh jalur pendakian Gunung Gede dibuka' }}"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Teks Status (Saat TUTUP)</label>
                                    <input type="text" name="settings[trail_status_text_closed]" value="{{ $settings->where('key', 'trail_status_text_closed')->first()?->value ?? 'Seluruh jalur pendakian ditutup sementara' }}"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Poin Status 1 (Kiri/Atas)</label>
                                    <input type="text" name="settings[trail_status_checklist_1]" value="{{ $settings->where('key', 'trail_status_checklist_1')->first()?->value ?? 'Jalur Cibodas' }}"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Poin Status 2 (Tengah)</label>
                                    <input type="text" name="settings[trail_status_checklist_2]" value="{{ $settings->where('key', 'trail_status_checklist_2')->first()?->value ?? 'Cuaca Bersahabat' }}"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Poin Status 3 (Kanan/Bawah)</label>
                                    <input type="text" name="settings[trail_status_checklist_3]" value="{{ $settings->where('key', 'trail_status_checklist_3')->first()?->value ?? 'Pos Lengkap' }}"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>


                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Kebijakan Kelengkapan Dokumen</h4>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Pemberitahuan Dokumen di Halaman Checkout</label>
                                <textarea name="settings[booking_notice]" rows="4"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">{{ $settings->where('key', 'booking_notice')->first()?->value ?? 'Pendaftaran online cukup diisi oleh Ketua Kelompok saja. Pengisian data/formulir detail untuk anggota kelompok lainnya dapat dilakukan secara langsung di basecamp saat kedatangan. Namun, seluruh anggota kelompok tetap wajib membawa dokumen fisik asli (KTP/KIA/Paspor) beserta Surat Keterangan Sehat asli dari dokter saat datang ke basecamp untuk proses pemeriksaan fisik dan check-in sebelum pendakian dimulai.' }}</textarea>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Batas Booking per Hari</h4>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Maksimal booking per user per hari</label>
                                <input type="number" name="settings[booking_daily_limit]" value="{{ $settings->where('key', 'booking_daily_limit')->first()?->value ?? '5' }}"
                                    min="1" max="100"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                <p class="text-[11px] text-slate-400 mt-1.5">Batas jumlah booking yang bisa dibuat oleh satu user dalam sehari. Berlaku untuk web & API. Default: 5.</p>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Prakiraan Cuaca Manual (Fallback)</h4>
                            <p class="text-[10px] text-slate-500">Digunakan apabila integrasi data cuaca Open-Meteo API mengalami kegagalan.</p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Suhu (°C)</label>
                                    <input type="number" name="settings[weather_temperature]" value="{{ $settings->where('key', 'weather_temperature')->first()?->value ?? '18' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Kondisi</label>
                                    <input type="text" name="settings[weather_condition]" value="{{ $settings->where('key', 'weather_condition')->first()?->value ?? 'Kabut Tipis' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Kelembaban (%)</label>
                                    <input type="number" name="settings[weather_humidity]" value="{{ $settings->where('key', 'weather_humidity')->first()?->value ?? '88' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Angin (km/jam)</label>
                                    <input type="number" name="settings[weather_wind]" value="{{ $settings->where('key', 'weather_wind')->first()?->value ?? '9' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: PEMBAYARAN ============================== -->
                    <div id="tab-pembayaran-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-credit-card text-gede-accent"></i> Pembayaran & Administrasi
                        </h3>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Parameter Finansial</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Biaya Administrasi Transaksi (%)</label>
                                    <input type="text" name="settings[tax_percent]" value="{{ $settings->where('key', 'tax_percent')->first()?->value ?? '1' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Aktifkan PPN</label>
                                    <select name="settings[ppn_active]"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="0" {{ ($settings->where('key', 'ppn_active')->first()?->value ?? '0') == '0' ? 'selected' : '' }}>Tidak Aktif</option>
                                        <option value="1" {{ ($settings->where('key', 'ppn_active')->first()?->value ?? '0') == '1' ? 'selected' : '' }}>Aktif</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Persentase PPN (%)</label>
                                    <input type="text" name="settings[ppn_percent]" value="{{ $settings->where('key', 'ppn_percent')->first()?->value ?? '11' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                    <p class="text-[10px] text-slate-400 mt-1">PPN dihitung dari Subtotal (harga paket × jumlah orang).</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Batas Kedaluwarsa Pembayaran (Jam)</label>
                                    <input type="number" name="settings[payment_deadline_hours]" value="{{ $settings->where('key', 'payment_deadline_hours')->first()?->value ?? '24' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>

                        <!-- Unified Reward, Cashback & Referral Card -->
                        <div id="referral-settings" class="p-5 border border-slate-200 bg-white rounded-xl space-y-4 shadow-sm">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h4 class="text-sm font-black uppercase tracking-wider text-gede-700">Pusat Reward, Cashback & Referral</h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Kelola persentase cashback booking dan komisi ajak teman pendaki.</p>
                                </div>
                                <span class="px-2.5 py-1 text-[10px] font-black uppercase bg-teal-50 text-teal-700 rounded-md border border-teal-200">Program Aktif</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-1">
                                <!-- Cashback Box -->
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-lg space-y-3">
                                    <h5 class="text-xs font-black uppercase tracking-wider text-gede-800 flex items-center gap-1.5">
                                        <i class="fa-solid fa-coins text-amber-500"></i> Cashback Booking
                                    </h5>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Status Cashback</label>
                                        <select name="settings[cashback_active]" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                            <option value="0" {{ ($settings->where('key', 'cashback_active')->first()?->value ?? '0') == '0' ? 'selected' : '' }}>Nonaktif</option>
                                            <option value="1" {{ ($settings->where('key', 'cashback_active')->first()?->value ?? '0') == '1' ? 'selected' : '' }}>Aktif</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Persentase Cashback (%)</label>
                                        <input type="number" step="0.1" min="0" max="100" name="settings[cashback_percent]" value="{{ $settings->where('key', 'cashback_percent')->first()?->value ?? '2' }}" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                        <p class="text-[10px] text-slate-400 mt-1">Persentase cashback dari total pembayaran (Default: 2%).</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Min. Pencairan ke Bank (Rp)</label>
                                        <input type="number" step="1000" min="0" name="settings[min_cashback_withdrawal]" value="{{ $settings->where('key', 'min_cashback_withdrawal')->first()?->value ?? '50000' }}" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                    </div>
                                </div>

                                <!-- Referral Box -->
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-lg space-y-3">
                                    <h5 class="text-xs font-black uppercase tracking-wider text-gede-800 flex items-center gap-1.5">
                                        <i class="fa-solid fa-gift text-teal-600"></i> Program Referral (Ajak Teman)
                                    </h5>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Status Referral</label>
                                        <select name="settings[referral_enabled]" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                            <option value="0" {{ ($settings->where('key', 'referral_enabled')->first()?->value ?? '1') == '0' ? 'selected' : '' }}>Nonaktif</option>
                                            <option value="1" {{ ($settings->where('key', 'referral_enabled')->first()?->value ?? '1') == '1' ? 'selected' : '' }}>Aktif</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Bonus Reward per Teman (Rp)</label>
                                        <input type="number" step="1000" min="0" name="settings[referral_reward_amount]" value="{{ $settings->where('key', 'referral_reward_amount')->first()?->value ?? '25000' }}" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                        <p class="text-[10px] text-slate-400 mt-1">Bonus otomatis cair saat teman melunasi booking pertamanya.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Konfigurasi Gateway Pembayaran iPaymu (Online Payment) -->
                        <div class="p-5 border border-slate-200 bg-white rounded-xl space-y-4 shadow-sm">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div>
                                    <h4 class="text-sm font-black uppercase tracking-wider text-gede-700 flex items-center gap-2">
                                        <i class="fa-solid fa-bolt text-amber-500"></i> Gateway iPaymu (Online Payment)
                                    </h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Integrasi pembayaran otomatis VA, QRIS, E-Wallet & Bank via iPaymu.</p>
                                </div>
                                <span class="px-2.5 py-1 text-[10px] font-black uppercase bg-teal-50 text-teal-700 rounded-md border border-teal-200">Aktif</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Status iPaymu</label>
                                    <select name="settings[ipaymu_active]" class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white rounded-lg">
                                        <option value="0" {{ ($settings->where('key', 'ipaymu_active')->first()?->value ?? '0') == '0' ? 'selected' : '' }}>Tidak Aktif</option>
                                        <option value="1" {{ ($settings->where('key', 'ipaymu_active')->first()?->value ?? '0') == '1' ? 'selected' : '' }}>Aktif</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Mode Environment</label>
                                    <select name="settings[ipaymu_is_production]" class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white rounded-lg">
                                        <option value="0" {{ ($settings->where('key', 'ipaymu_is_production')->first()?->value ?? '0') == '0' ? 'selected' : '' }}>Sandbox (Pengujian)</option>
                                        <option value="1" {{ ($settings->where('key', 'ipaymu_is_production')->first()?->value ?? '0') == '1' ? 'selected' : '' }}>Production (Live)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Sandbox Credentials -->
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl space-y-3 mt-3">
                                <h5 class="text-xs font-black uppercase tracking-wider text-slate-700">Kredensial Sandbox (Pengujian)</h5>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Sandbox VA (Virtual Account / Client ID)</label>
                                        <input type="text" name="settings[ipaymu_sandbox_va]" value="{{ $settings->where('key', 'ipaymu_sandbox_va')->first()?->value ?? '' }}" placeholder="000000xxxxxx" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Sandbox Api Key / Secret Key</label>
                                        <div class="relative">
                                            <input type="password" name="settings[ipaymu_sandbox_secret_key]" value="{{ $settings->where('key', 'ipaymu_sandbox_secret_key')->first()?->value ?? '' }}" placeholder="SANDBOX-SECRET-xxxx" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 pr-10 bg-white toggle-password">
                                            <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Production Credentials -->
                            <div class="p-4 bg-emerald-50/50 border border-emerald-200/80 rounded-xl space-y-3 mt-3">
                                <h5 class="text-xs font-black uppercase tracking-wider text-emerald-800">Kredensial Production (Live)</h5>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Production VA (Virtual Account / Client ID)</label>
                                        <input type="text" name="settings[ipaymu_production_va]" value="{{ $settings->where('key', 'ipaymu_production_va')->first()?->value ?? '' }}" placeholder="000000xxxxxx" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-600 mb-1">Production Api Key / Secret Key</label>
                                        <div class="relative">
                                            <input type="password" name="settings[ipaymu_production_secret_key]" value="{{ $settings->where('key', 'ipaymu_production_secret_key')->first()?->value ?? '' }}" placeholder="PRODUCTION-SECRET-xxxx" class="w-full text-xs rounded-lg border-slate-200 py-2 px-3 pr-10 bg-white toggle-password">
                                            <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 bg-slate-100 rounded-lg text-[11px] text-slate-600 space-y-1">
                                <p><strong>URL Webhook iPaymu:</strong> <code>{{ url('/payment/ipaymu/webhook') }}</code></p>
                                <p class="text-slate-400">Daftarkan URL Webhook ini pada dashboard akun iPaymu Anda.</p>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Metode Pembayaran Manual</h4>
                            <div class="grid grid-cols-3 gap-4 bg-slate-50/50 p-4 border border-slate-200 ">
                                <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="hidden" name="settings[payment_bca_active]" value="0">
                                    <input type="checkbox" name="settings[payment_bca_active]" value="1" {{ ($settings->where('key', 'payment_bca_active')->first()?->value ?? '1') == '1' ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                    <span>BCA Virtual Account</span>
                                </label>
                                <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="hidden" name="settings[payment_dana_active]" value="0">
                                    <input type="checkbox" name="settings[payment_dana_active]" value="1" {{ ($settings->where('key', 'payment_dana_active')->first()?->value ?? '1') == '1' ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                    <span>DANA Wallet</span>
                                </label>
                                <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="hidden" name="settings[payment_gopay_active]" value="0">
                                    <input type="checkbox" name="settings[payment_gopay_active]" value="1" {{ ($settings->where('key', 'payment_gopay_active')->first()?->value ?? '1') == '1' ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                    <span>GoPay Wallet</span>
                                </label>
                                <label class="flex items-center space-x-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="hidden" name="settings[payment_qris_active]" value="0">
                                    <input type="checkbox" name="settings[payment_qris_active]" value="1" {{ ($settings->where('key', 'payment_qris_active')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                    <span>QRIS Custom</span>
                                </label>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Detail Rekening Manual</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-slate-100 pb-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nomor Rekening BCA</label>
                                    <input type="text" name="settings[payment_bca_number]" value="{{ $settings->where('key', 'payment_bca_number')->first()?->value ?? '' }}" placeholder="1234567890"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Rekening BCA</label>
                                    <input type="text" name="settings[payment_bca_name]" value="{{ $settings->where('key', 'payment_bca_name')->first()?->value ?? '' }}" placeholder="PT Gunung Gede Mandiri"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-b border-slate-100 pb-4 pt-2">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nomor Akun DANA (HP)</label>
                                    <input type="text" name="settings[payment_dana_number]" value="{{ $settings->where('key', 'payment_dana_number')->first()?->value ?? '' }}" placeholder="081234567890"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Akun DANA</label>
                                    <input type="text" name="settings[payment_dana_name]" value="{{ $settings->where('key', 'payment_dana_name')->first()?->value ?? '' }}" placeholder="Gede Marketplace"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nomor Akun GoPay / Info QRIS</label>
                                    <input type="text" name="settings[payment_gopay_number]" value="{{ $settings->where('key', 'payment_gopay_number')->first()?->value ?? '' }}" placeholder="081234567890"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Akun GoPay</label>
                                    <input type="text" name="settings[payment_gopay_name]" value="{{ $settings->where('key', 'payment_gopay_name')->first()?->value ?? '' }}" placeholder="Gede Marketplace"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100 mt-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nomor NMID QRIS (Opsional)</label>
                                    <input type="text" name="settings[payment_qris_number]" value="{{ $settings->where('key', 'payment_qris_number')->first()?->value ?? '' }}" placeholder="NMID0123456789"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Usaha QRIS</label>
                                    <input type="text" name="settings[payment_qris_name]" value="{{ $settings->where('key', 'payment_qris_name')->first()?->value ?? '' }}" placeholder="Gede Booking"
                                        class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Gambar QR Code (QRIS)</label>
                                    <div class="flex items-start gap-4">
                                        @php
                                            $qrisImage = $settings->where('key', 'payment_qris_image')->first()?->value;
                                            $qrisImageUrl = $qrisImage ? \App\Helpers\ImageHelper::getUrl($qrisImage) : null;
                                        @endphp
                                        @if($qrisImageUrl)
                                            <div class="shrink-0 w-24 h-24 rounded-xl border border-slate-200 overflow-hidden bg-slate-50 p-2">
                                                <img src="{{ $qrisImageUrl }}" alt="QRIS" class="w-full h-full object-contain" id="previewQris">
                                            </div>
                                        @else
                                            <div class="shrink-0 w-24 h-24 rounded-xl border border-dashed border-slate-300 flex items-center justify-center bg-slate-50 text-slate-400" id="previewQrisContainer">
                                                <i class="fa-solid fa-qrcode text-2xl"></i>
                                            </div>
                                            <div class="shrink-0 w-24 h-24 rounded-xl border border-slate-200 overflow-hidden bg-slate-50 p-2 hidden" id="previewQrisContainerImg">
                                                <img src="" alt="QRIS" class="w-full h-full object-contain" id="previewQris">
                                            </div>
                                        @endif
                                        <div class="flex-1">
                                            <input type="file" name="settings[payment_qris_image]" accept="image/*"
                                                onchange="document.getElementById('previewQris').src = window.URL.createObjectURL(this.files[0]); if(document.getElementById('previewQrisContainer')) { document.getElementById('previewQrisContainer').classList.add('hidden'); document.getElementById('previewQrisContainerImg').classList.remove('hidden'); }"
                                                class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-gede-50 file:text-gede-700 hover:file:bg-gede-100">
                                            <p class="mt-1.5 text-[10px] text-slate-400">Upload gambar QRIS (PNG/JPG/WebP/SVG). Max 2MB.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: NOTIFIKASI ============================== -->
                    <div id="tab-notifikasi-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-bell text-gede-accent"></i> API Notifikasi & Email
                        </h3>
                        <p class="text-xs text-slate-500">Konfigurasi API notifikasi otomatis untuk transaksi dan registrasi tiket.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="space-y-4 p-5 border border-slate-200 bg-white ">
                                <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                    <i class="fa-brands fa-telegram text-sky-500"></i> Telegram Bot
                                </h4>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Bot Token</label>
                                    <div class="relative">
                                        <input type="password" name="settings[telegram_bot_token]" value="{{ $settings->where('key', 'telegram_bot_token')->first()?->value ?? '' }}" placeholder="123456789:ABCdef..."
                                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 pr-10 text-slate-700 bg-white toggle-password">
                                        <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Chat ID (Admin)</label>
                                    <input type="text" name="settings[telegram_chat_id]" value="{{ $settings->where('key', 'telegram_chat_id')->first()?->value ?? '' }}" placeholder="-100xxxxxxxxx"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <button type="button" onclick="submitTestRoute('{{ route('admin.settings.test-telegram') }}')" class="w-full text-xs font-bold bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200  py-2 transition flex items-center justify-center gap-1.5">
                                    <i class="fa-brands fa-telegram"></i> Test Telegram
                                </button>
                            </div>

                            <div class="space-y-4 p-5 border border-slate-200 bg-white shadow-sm rounded-lg">
                                <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center justify-between border-b border-slate-100 pb-2">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-brands fa-whatsapp text-emerald-600 text-sm"></i> WhatsApp Gateway (Teknorilis / Multi-Provider)
                                    </span>
                                    <span class="text-[10px] bg-emerald-50 text-emerald-700 font-bold px-2 py-0.5 rounded border border-emerald-200">v2.1 REST API</span>
                                </h4>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Provider Engine</label>
                                    @php $currentProvider = $settings->where('key', 'whatsapp_provider')->first()?->value ?? 'teknorilis'; @endphp
                                    <select name="settings[whatsapp_provider]" id="whatsapp_provider_select" class="w-full text-xs font-semibold border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-slate-50 rounded">
                                        <option value="teknorilis" {{ $currentProvider === 'teknorilis' ? 'selected' : '' }}>Teknorilis WA Gateway (Bearer Token & Device ID)</option>
                                        <option value="fonnte" {{ $currentProvider === 'fonnte' ? 'selected' : '' }}>Fonnte WA Gateway</option>
                                        <option value="generic" {{ $currentProvider === 'generic' ? 'selected' : '' }}>Generic HTTP API</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">API Endpoint URL</label>
                                    <input type="text" name="settings[whatsapp_api_url]" value="{{ $settings->where('key', 'whatsapp_api_url')->first()?->value ?? 'https://gateway.teknorilis.com/api/v1' }}" placeholder="https://gateway.teknorilis.com/api/v1"
                                        class="w-full text-xs font-mono border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white rounded">
                                    <span class="text-[10px] text-slate-400 block mt-1">Default Teknorilis: <code class="bg-slate-100 px-1 py-0.5 rounded text-slate-600">https://gateway.teknorilis.com/api/v1</code></span>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">API Bearer Token (API Key)</label>
                                    <div class="relative">
                                        <input type="password" name="settings[whatsapp_api_token]" value="{{ $settings->where('key', 'whatsapp_api_token')->first()?->value ?? '' }}" placeholder="wag_xxxxxxxxxxxxxxxxxxxx"
                                            class="w-full text-xs font-mono border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 pr-10 text-slate-700 bg-white rounded toggle-password">
                                        <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                    <span class="text-[10px] text-slate-400 block mt-1">Token API didapatkan dari Dashboard Teknorilis / Fonnte.</span>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Device ID (Teknorilis)</label>
                                        <input type="number" min="1" name="settings[whatsapp_device_id]" value="{{ $settings->where('key', 'whatsapp_device_id')->first()?->value ?? '1' }}" placeholder="1"
                                            class="w-full text-xs border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white rounded">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Webhook Secret (HMAC)</label>
                                        <input type="password" name="settings[whatsapp_webhook_secret]" value="{{ $settings->where('key', 'whatsapp_webhook_secret')->first()?->value ?? '' }}" placeholder="Secret min 16 karakter"
                                            class="w-full text-xs border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white rounded toggle-password">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">No. Admin (Penerima Notifikasi Utama)</label>
                                    <input type="text" name="settings[whatsapp_admin_number]" value="{{ $settings->where('key', 'whatsapp_admin_number')->first()?->value ?? '' }}" placeholder="6281234567890"
                                        class="w-full text-xs border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white rounded">
                                    <span class="text-[10px] text-slate-400 block mt-1">Nomor WA admin utama penerima alert sistem & fallback.</span>
                                </div>

                                <div class="p-3 bg-slate-50 border border-slate-200 rounded text-xs space-y-1.5">
                                    <div class="font-bold text-slate-700 flex items-center justify-between">
                                        <span><i class="fa-solid fa-link text-emerald-600 mr-1"></i> Webhook Event URL (Teknorilis):</span>
                                        <button type="button" onclick="navigator.clipboard.writeText('{{ url('/api/v1/whatsapp/teknorilis/webhook') }}'); alert('Webhook URL disalin!');" class="text-[10px] font-bold text-emerald-700 hover:underline">
                                            <i class="fa-regular fa-copy"></i> Salin URL
                                        </button>
                                    </div>
                                    <code class="block text-[11px] font-mono text-emerald-800 bg-emerald-50/70 p-1.5 rounded border border-emerald-200/60 break-all select-all">
                                        {{ url('/api/v1/whatsapp/teknorilis/webhook') }}
                                    </code>
                                    <p class="text-[10px] text-slate-500 leading-relaxed">
                                        Daftarkan URL di atas pada menu Perangkat / Webhook di dashboard Teknorilis. Engine akan mengirim event pesan masuk (didukung verifikasi signature header <code class="font-mono text-slate-700">X-OpenWA-Signature</code>).
                                    </p>
                                </div>

                                <button type="button" onclick="submitTestRoute('{{ route('admin.settings.test-whatsapp') }}')" class="w-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white py-2 px-4 rounded transition flex items-center justify-center gap-1.5 shadow-sm">
                                    <i class="fa-brands fa-whatsapp"></i> Test Kirim WhatsApp
                                </button>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <i class="fa-solid fa-shield-halved text-purple-600"></i> Verifikasi OTP WhatsApp
                            </h4>
                            <div>
                                <label class="toggle-switch">
                                    <input type="hidden" name="settings[otp_whatsapp_active]" value="0">
                                    <input type="checkbox" name="settings[otp_whatsapp_active]" value="1" {{ ($settings->where('key', 'otp_whatsapp_active')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class="toggle-switch-input">
                                    <span class="toggle-switch-slider"></span>
                                    <span class="ms-3 text-xs font-semibold text-slate-700">Aktifkan OTP WhatsApp</span>
                                </label>
                                <p class="text-[11px] text-slate-400 mt-1.5 ml-12">Jika aktif, pendaki harus verifikasi nomor WhatsApp via OTP saat daftar dan kirim OTP WA saat lupa password.</p>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <i class="fa-solid fa-envelope text-slate-600"></i> Email SMTP
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Mail Driver</label>
                                    <select name="settings[mail_mailer]" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="smtp" {{ ($settings->where('key', 'mail_mailer')->first()?->value ?? 'smtp') == 'smtp' ? 'selected' : '' }}>SMTP</option>
                                        <option value="sendmail" {{ ($settings->where('key', 'mail_mailer')->first()?->value ?? '') == 'sendmail' ? 'selected' : '' }}>Sendmail</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">SMTP Host</label>
                                    <input type="text" name="settings[mail_host]" value="{{ $settings->where('key', 'mail_host')->first()?->value ?? '' }}" placeholder="smtp.gmail.com"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">SMTP Port</label>
                                    <input type="text" name="settings[mail_port]" value="{{ $settings->where('key', 'mail_port')->first()?->value ?? '' }}" placeholder="587"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">SMTP Username</label>
                                    <input type="text" name="settings[mail_username]" value="{{ $settings->where('key', 'mail_username')->first()?->value ?? '' }}" placeholder="user@gmail.com"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">SMTP Password</label>
                                    <div class="relative">
                                        <input type="password" name="settings[mail_password]" value="{{ $settings->where('key', 'mail_password')->first()?->value ?? '' }}"
                                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 pr-10 text-slate-700 bg-white toggle-password">
                                        <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">SMTP Encryption</label>
                                    <select name="settings[mail_encryption]" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="tls" {{ ($settings->where('key', 'mail_encryption')->first()?->value ?? 'tls') == 'tls' ? 'selected' : '' }}>TLS</option>
                                        <option value="ssl" {{ ($settings->where('key', 'mail_encryption')->first()?->value ?? '') == 'ssl' ? 'selected' : '' }}>SSL</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">From Address</label>
                                    <input type="email" name="settings[mail_from_address]" value="{{ $settings->where('key', 'mail_from_address')->first()?->value ?? '' }}" placeholder="noreply@gununggede.com"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">From Name</label>
                                    <input type="text" name="settings[mail_from_name]" value="{{ $settings->where('key', 'mail_from_name')->first()?->value ?? 'Gede Booking' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-100 flex items-center gap-3 flex-wrap">
                                <input type="email" id="test_email_input" placeholder="Email tujuan test" class="w-full max-w-xs text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-slate-700 bg-white border">
                                <button type="button" onclick="submitTestEmail()" class="text-xs font-bold bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200  py-2 px-4 transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-envelope"></i> Test Email
                                </button>
                            </div>
                        </div>

                    </div>

                    <!-- ============================== TAB: LANDING ============================== -->
                    <div id="tab-landing-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-house text-gede-accent"></i> Landing Page
                        </h3>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Visibilitas Seksi Halaman Utama</h4>
                            <p class="text-[10px] text-slate-500">Atur bagian beranda mana yang ditampilkan ke pendaki.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @php
                                    $landingSections = [
                                        'show_section_hero'         => 'Hero Section (Banner Utama)',
                                        'show_section_basecamps'    => 'Basecamp Cards',
                                        'show_section_trails'       => 'Jalur Pendakian',
                                        'show_section_weather'      => 'Cuaca & Status Gunung',
                                        'show_section_testimonials' => 'Testimonial',

                                        'show_section_cta'          => 'CTA / WhatsApp',
                                    ];
                                @endphp
                                @foreach($landingSections as $key => $label)
                                    <label class="flex items-center justify-between p-3 bg-white  border border-slate-200 hover:border-gede-200 transition cursor-pointer">
                                        <span class="text-xs font-bold text-slate-700">{{ $label }}</span>
                                        <label class="toggle-switch">
                                            <input type="hidden" name="settings[{{ $key }}]" value="0">
                                            <input type="checkbox" name="settings[{{ $key }}]" value="1" {{ ($settings->where('key', $key)->first()?->value ?? '1') == '1' ? 'checked' : '' }} class="toggle-switch-input">
                                            <span class="toggle-switch-slider"></span>
                                        </label>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Banner Popup Pengumuman Awal (Popup Initial Modal) -->
                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-2">
                                        <i class="fa-solid fa-window-restore text-teal-600"></i> Banner Popup Pengumuman (Awal Aplikasi & Web)
                                    </h4>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Tampilkan modal gambar pengumuman / himbauan / promo saat user pertama kali membuka beranda aplikasi mobile atau web.</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="hidden" name="settings[popup_active]" value="0">
                                    <input type="checkbox" name="settings[popup_active]" value="1" {{ ($settings->where('key', 'popup_active')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class="toggle-switch-input">
                                    <span class="toggle-switch-slider"></span>
                                </label>
                            </div>

                            @php
                                $popupImgPath = $settings->where('key', 'popup_image')->first()?->value;
                            @endphp

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Upload Gambar Banner Popup (.PNG / .JPG)</label>
                                    <input type="file" name="settings[popup_image]" accept="image/png,image/jpeg,image/jpg"
                                        class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 border border-slate-200 p-1">
                                    <p class="text-[10px] text-slate-400 mt-1">Rekomendasi rasio potret / banner jernih (maksimal 5 MB).</p>
                                </div>
                                @if($popupImgPath)
                                <div class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200">
                                    <img src="{{ Storage::url($popupImgPath) }}" alt="Preview Popup" class="h-16 w-auto object-contain rounded border border-slate-300">
                                    <div>
                                        <span class="text-xs font-bold text-slate-700 block">Gambar Popup Aktif</span>
                                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 mt-1 cursor-pointer font-bold">
                                            <input type="checkbox" name="remove_settings[popup_image]" value="1" class="rounded text-red-600">
                                            Hapus Gambar Popup Ini
                                        </label>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: OAUTH ============================== -->
                    <div id="tab-oauth-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-brands fa-google text-red-500"></i> Integrasi Google OAuth
                        </h3>
                        <p class="text-xs text-slate-500">Konfigurasi Google SSO untuk login cepat pendaki.</p>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Status Google Login</h4>
                                </div>
                                <label class="toggle-switch">
                                    <input type="hidden" name="settings[google_auth_active]" value="0">
                                    <input type="checkbox" name="settings[google_auth_active]" value="1" {{ ($settings->where('key', 'google_auth_active')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class="toggle-switch-input">
                                    <span class="toggle-switch-slider"></span>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Google Client ID</label>
                                    <input type="text" name="settings[google_client_id]" value="{{ $settings->where('key', 'google_client_id')->first()?->value ?? '' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Google Client Secret</label>
                                    <div class="relative">
                                        <input type="password" name="settings[google_client_secret]" value="{{ $settings->where('key', 'google_client_secret')->first()?->value ?? '' }}"
                                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 pr-10 text-slate-700 bg-white border toggle-password">
                                        <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Redirect URI</label>
                                    <input type="text" readonly value="{{ route('auth.google.callback') }}"
                                        class="w-full text-sm  border-slate-200 py-2.5 px-3 text-slate-700 bg-slate-50 border cursor-not-allowed">
                                    <span class="text-[10px] text-slate-500 mt-1 block">Salin URL ini ke Google Developer Console.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: TNGGP QUOTA ============================== -->
                    <div id="tab-tnggp-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-mountain-sun text-green-500"></i> Kuota Real TNGGP
                        </h3>
                        <p class="text-xs text-slate-500">Ambil dan tampilkan sisa kuota harian langsung dari situs resmi TNGGP di aplikasi mobile pendaki.</p>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Gunakan Kuota Real TNGGP</h4>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Jika aktif, aplikasi mobile akan mengambil data kuota dari web booking resmi TNGGP. Jika nonaktif, aplikasi akan menyembunyikan widget kuota.</p>
                                </div>
                                <label class="toggle-switch">
                                    <input type="hidden" name="settings[tnggp_quota_active]" value="0">
                                    <input type="checkbox" name="settings[tnggp_quota_active]" id="toggle_tnggp_quota" value="1" {{ ($settings->where('key', 'tnggp_quota_active')->first()?->value ?? '0') == '1' ? 'checked' : '' }} class="toggle-switch-input">
                                    <span class="toggle-switch-slider"></span>
                                </label>
                            </div>

                            @if(($settings->where('key', 'tnggp_quota_active')->first()?->value ?? '0') == '1')
                            <div class="mt-5 p-4 sm:p-5 bg-slate-50 border border-slate-200 rounded-xl" id="tnggp-quota-preview-container">
                                <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-2">
                                        <i class="fa-solid fa-eye text-teal-600"></i> Pratinjau Real-Time Kuota TNGGP (30 Hari / 1 Bulan)
                                    </h4>
                                    <span class="text-[10px] font-extrabold px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center gap-1.5 shadow-2xs">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Terhubung Resmi TNGGP
                                    </span>
                                </div>
                                <div id="tnggp-quota-loading" class="text-xs text-slate-500 p-4 text-center bg-white rounded-xl border border-slate-200 shadow-2xs flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-circle-notch fa-spin text-gede-600"></i> Mengambil data dari server TNGGP...
                                </div>
                                <div id="tnggp-quota-results" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 hidden">
                                    <!-- Diisi via JS -->
                                </div>
                            </div>

                            <script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    fetch('/api/v1/tnggp-quota')
                                        .then(res => res.json())
                                        .then(res => {
                                            document.getElementById('tnggp-quota-loading')?.classList.add('hidden');
                                            const container = document.getElementById('tnggp-quota-results');
                                            if (!container) return;
                                            
                                            const active = res.data?.active || false;
                                            const data = res.data?.data || [];

                                            if (active && Array.isArray(data) && data.length > 0) {
                                                container.classList.remove('hidden');
                                                container.classList.add('grid');
                                                container.innerHTML = '';

                                                const now = new Date();
                                                const todayStr = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');

                                                data.slice(0, 30).forEach(item => {
                                                    const cb = item.cibodas ?? 0;
                                                    const gp = item.gunung_putri ?? 0;
                                                    const sb = item.selabintana ?? 0;
                                                    const isTutup = item.tutup;
                                                    const liburDesc = item.libur_desc;
                                                    const isToday = (item.raw_date === todayStr);
                                                    
                                                    let headerHtml = '';
                                                    if (isToday) {
                                                        headerHtml = `
                                                            <div style="background-color: #e0f2fe; border-bottom: 2px solid #38bdf8;" class="p-2.5 text-center">
                                                                <div style="color: #0369a1 !important;" class="text-xs font-black flex items-center justify-center gap-1">
                                                                    <i class="fa-solid fa-calendar-day text-sky-600"></i> ${item.tanggal || item.raw_date}
                                                                </div>
                                                                <span style="background-color: #0284c7; color: #ffffff !important;" class="inline-block text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full shadow-2xs mt-1">
                                                                    <i class="fa-solid fa-star text-amber-300 mr-1"></i>HARI INI
                                                                </span>
                                                            </div>
                                                        `;
                                                    } else if (isTutup) {
                                                        headerHtml = `
                                                            <div style="background-color: #f1f5f9; border-bottom: 1px solid #e2e8f0;" class="p-2.5 text-center">
                                                                <div style="color: #0f172a !important;" class="text-xs font-black">${item.tanggal || item.raw_date}</div>
                                                                <span style="color: #dc2626 !important; background-color: #fef2f2; border: 1px solid #fecaca;" class="inline-block text-[10px] font-black px-2 py-0.5 rounded-full mt-1">TUTUP</span>
                                                            </div>
                                                        `;
                                                    } else if (liburDesc) {
                                                        headerHtml = `
                                                            <div style="background-color: #fffbeb; border-bottom: 1px solid #fde68a;" class="p-2.5 text-center">
                                                                <div style="color: #78350f !important;" class="text-xs font-black">${item.tanggal || item.raw_date}</div>
                                                                <span style="color: #b45309 !important;" class="block text-[10px] font-extrabold truncate mt-0.5" title="${liburDesc}">${liburDesc}</span>
                                                            </div>
                                                        `;
                                                    } else {
                                                        headerHtml = `
                                                            <div style="background-color: #ecfdf5; border-bottom: 1px solid #a7f3d0;" class="p-2.5 text-center">
                                                                <div style="color: #064e3b !important;" class="text-xs font-black">${item.tanggal || item.raw_date}</div>
                                                                <span style="color: #047857 !important;" class="block text-[10px] font-black tracking-widest uppercase mt-0.5">BUKA</span>
                                                            </div>
                                                        `;
                                                    }

                                                    function renderBadge(val) {
                                                        if (isTutup) {
                                                            return `<span style="color: #dc2626 !important; background-color: #fef2f2; border: 1px solid #fecaca;" class="text-xs font-extrabold px-2.5 py-0.5 rounded-md shrink-0">Tutup</span>`;
                                                        }
                                                        if (val === 0 || val === '0') {
                                                            return `<span style="color: #dc2626 !important; background-color: #fef2f2; border: 1px solid #fecaca;" class="text-xs font-extrabold px-2.5 py-0.5 rounded-md shrink-0">Penuh</span>`;
                                                        }
                                                        return `<span style="color: #065f46 !important; background-color: #ecfdf5; border: 1px solid #a7f3d0;" class="text-xs font-extrabold px-2.5 py-0.5 rounded-md shrink-0">${val} <span style="color: #047857;" class="text-[10px] font-normal">Sisa</span></span>`;
                                                    }

                                                    const cardStyle = isToday 
                                                        ? 'style="border: 2.5px solid #0284c7 !important; box-shadow: 0 0 16px rgba(2, 132, 199, 0.35) !important;"' 
                                                        : '';

                                                    container.innerHTML += `
                                                        <div ${cardStyle} class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-2xs hover:shadow-md transition duration-200 flex flex-col justify-between relative">
                                                            ${headerHtml}
                                                            <div class="p-3.5 space-y-2 bg-white">
                                                                <div class="flex justify-between items-center pb-1.5 border-b border-slate-100">
                                                                    <span style="color: #334155 !important;" class="text-xs font-bold">Cibodas</span>
                                                                    ${renderBadge(cb)}
                                                                </div>
                                                                <div class="flex justify-between items-center pb-1.5 border-b border-slate-100">
                                                                    <span style="color: #334155 !important;" class="text-xs font-bold">Gunung Putri</span>
                                                                    ${renderBadge(gp)}
                                                                </div>
                                                                <div class="flex justify-between items-center">
                                                                    <span style="color: #334155 !important;" class="text-xs font-bold">Selabintana</span>
                                                                    ${renderBadge(sb)}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    `;
                                                });
                                            } else {
                                                container.classList.remove('hidden');
                                                container.classList.remove('grid');
                                                container.innerHTML = `<div class="p-3.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-xl text-xs font-bold">Status Kuota TNGGP saat ini non-aktif atau tidak ada data dari server TNGGP.</div>`;
                                            }
                                        })
                                        .catch(err => {
                                            document.getElementById('tnggp-quota-loading')?.classList.add('hidden');
                                            const container = document.getElementById('tnggp-quota-results');
                                            if (container) {
                                                container.classList.remove('hidden');
                                                container.classList.remove('grid');
                                                container.innerHTML = `<div class="p-3.5 bg-red-50 text-red-700 border border-red-200 rounded-xl text-xs font-bold">Error mengambil data: ${err.message}</div>`;
                                            }
                                        });
                                });
                            </script>
                            @endif
                        </div>
                    </div>

                    <!-- ============================== TAB: PUSHER ============================== -->
                    <div id="tab-pusher-content" class="settings-tab-pane pt-6 space-y-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-bolt text-purple-500"></i> Real-time (Pusher)
                        </h3>
                        <p class="text-xs text-slate-500">Konfigurasi Pusher untuk notifikasi real-time di dashboard pendaki.</p>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Aktifkan Pusher</label>
                                    <select name="settings[pusher_active]"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="0" {{ ($settings->where('key', 'pusher_active')->first()?->value ?? '0') == '0' ? 'selected' : '' }}>Tidak Aktif</option>
                                        <option value="1" {{ ($settings->where('key', 'pusher_active')->first()?->value ?? '0') == '1' ? 'selected' : '' }}>Aktif</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">App ID</label>
                                    <input type="text" name="settings[pusher_app_id]" value="{{ $settings->where('key', 'pusher_app_id')->first()?->value ?? '' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">App Key</label>
                                    <input type="text" name="settings[pusher_app_key]" value="{{ $settings->where('key', 'pusher_app_key')->first()?->value ?? '' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">App Secret</label>
                                    <div class="relative">
                                        <input type="password" name="settings[pusher_app_secret]" value="{{ $settings->where('key', 'pusher_app_secret')->first()?->value ?? '' }}"
                                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 pr-10 text-slate-700 bg-white toggle-password">
                                        <button type="button" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 toggle-password-btn">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">App Cluster</label>
                                    <input type="text" name="settings[pusher_app_cluster]" value="{{ $settings->where('key', 'pusher_app_cluster')->first()?->value ?? 'ap1' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: MAINTENANCE ============================== -->
                    <div id="tab-maintenance-content" class="settings-tab-pane space-y-6 mt-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-screwdriver-wrench text-gede-accent"></i> Pemeliharaan Database
                        </h3>
                        <p class="text-xs text-slate-500">Atur pembersihan otomatis data lama untuk menjaga performa database.</p>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <i class="fa-solid fa-calendar-clock text-slate-500"></i> Pembersihan Booking Lama
                            </h4>
                            <p class="text-[10px] text-slate-500">Booking dengan status selesai/dibatalkan akan otomatis dihapus berikut data terkait (pembayaran, anggota, tiket).</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Aktifkan</label>
                                    <input type="hidden" name="settings[booking_prune_schedule_enabled]" value="0">
                                    <input type="checkbox" name="settings[booking_prune_schedule_enabled]" value="1"
                                        {{ ($settings->where('key', 'booking_prune_schedule_enabled')->first()?->value ?? '0') == '1' ? 'checked' : '' }}
                                        class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Retensi (Bulan)</label>
                                    <input type="number" name="settings[booking_prune_months]" value="{{ $settings->where('key', 'booking_prune_months')->first()?->value ?? '12' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Mode</label>
                                    <select name="settings[booking_prune_schedule_mode]"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="dry-run" {{ ($settings->where('key', 'booking_prune_schedule_mode')->first()?->value ?? 'dry-run') == 'dry-run' ? 'selected' : '' }}>Dry-run (simulasi)</option>
                                        <option value="delete" {{ ($settings->where('key', 'booking_prune_schedule_mode')->first()?->value ?? '') == 'delete' ? 'selected' : '' }}>Hapus langsung</option>
                                    </select>
                                    <p class="text-[10px] text-slate-400 mt-1">Gunakan dry-run dulu untuk lihat data yang akan dihapus.</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <i class="fa-solid fa-broom text-slate-500"></i> Pembersihan Notifikasi Lama
                            </h4>
                            <p class="text-[10px] text-slate-500">Notifikasi sistem dan email yang sudah lama akan dihapus otomatis.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Aktifkan</label>
                                    <input type="hidden" name="settings[notification_prune_schedule_enabled]" value="0">
                                    <input type="checkbox" name="settings[notification_prune_schedule_enabled]" value="1"
                                        {{ ($settings->where('key', 'notification_prune_schedule_enabled')->first()?->value ?? '1') == '1' ? 'checked' : '' }}
                                        class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Retensi (Bulan)</label>
                                    <input type="number" name="settings[notification_retention_months]" value="{{ $settings->where('key', 'notification_retention_months')->first()?->value ?? '6' }}"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================== TAB: SOSIAL MEDIA ============================== -->
                    <div id="tab-sosial-content" class="settings-tab-pane space-y-6 mt-6 hidden">
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-share-nodes text-gede-accent"></i> Media Sosial
                        </h3>
                        <p class="text-xs text-slate-500">Tautan media sosial yang akan ditampilkan di footer website.</p>

                        <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">
                                        <i class="fa-brands fa-facebook text-blue-600 mr-1"></i> Facebook
                                    </label>
                                    <input type="url" name="settings[social_facebook]" value="{{ $settings->where('key', 'social_facebook')->first()?->value ?? '' }}"
                                        placeholder="https://facebook.com/gedebooking"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">
                                        <i class="fa-brands fa-instagram text-pink-600 mr-1"></i> Instagram
                                    </label>
                                    <input type="url" name="settings[social_instagram]" value="{{ $settings->where('key', 'social_instagram')->first()?->value ?? '' }}"
                                        placeholder="https://instagram.com/gedebooking"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">
                                        <i class="fa-brands fa-youtube text-red-600 mr-1"></i> YouTube
                                    </label>
                                    <input type="url" name="settings[social_youtube]" value="{{ $settings->where('key', 'social_youtube')->first()?->value ?? '' }}"
                                        placeholder="https://youtube.com/@gedebooking"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">
                                        <i class="fa-brands fa-tiktok text-slate-800 mr-1"></i> TikTok
                                    </label>
                                    <input type="url" name="settings[social_tiktok]" value="{{ $settings->where('key', 'social_tiktok')->first()?->value ?? '' }}"
                                        placeholder="https://tiktok.com/@gedebooking"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================== SAVE BUTTON ===================== -->
                    <div id="save-btn-wrapper" class="pt-6 border-t border-slate-200 mt-6 flex items-center justify-between">
                        <p class="text-xs text-slate-400">
                            <i class="fa-regular fa-clock mr-1"></i> Perubahan akan diterapkan secara otomatis.
                        </p>
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold px-6 py-3  shadow-sm hover:shadow-md transition-all duration-200 flex items-center gap-2 text-sm">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Simpan Pengaturan
                        </button>
                    </div>

                </form> {{-- END main form --}}

                {{-- Kontak Admin: separate from main form to avoid nested form issues --}}
                <div id="tab-kontak-admin-content" class="settings-tab-pane space-y-6 mt-6 hidden">
                    <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-gede-500"></i> Kontak WhatsApp Admin
                    </h3>
                    <p class="text-xs text-slate-500">
                        Daftar nomor admin untuk notifikasi WhatsApp (booking baru, upload bukti bayar, permintaan reschedule).
                        <strong>CS Online</strong> = tampil di widget WA & FAQ publik.
                        <strong>Hotline</strong> = tampil di footer & halaman publik sebagai kontak darurat.
                    </p>

                    <div class="p-5 border border-slate-200 bg-white rounded-xl shadow-sm space-y-4">
                        <h4 class="text-xs font-black uppercase tracking-wider text-gede-700">Tambah Kontak Baru</h4>
                        <form method="POST" action="{{ route('admin.settings.admin-contacts.store') }}" class="flex flex-wrap items-end gap-3">
                            @csrf
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Label</label>
                                <input type="text" name="label" required placeholder="Admin 1, Pak Andi, CS ..."
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                            </div>
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-xs font-bold text-slate-500 mb-1.5">Nomor WhatsApp</label>
                                <input type="text" name="value" required placeholder="081234567890"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                            </div>
                            <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                <i class="fa-solid fa-plus"></i> Tambah
                            </button>
                        </form>
                    </div>


                    @php
                        $adminContacts = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')
                            ->whereNull('basecamp_id')
                            ->orderBy('is_cs_online', 'desc')
                            ->orderBy('label')
                            ->get();

                        $basecampContacts = \App\Domain\Settings\Models\AdminContact::where('type', 'whatsapp')
                            ->whereNotNull('basecamp_id')
                            ->with('basecamp')
                            ->orderBy('label')
                            ->get();
                    @endphp

                    {{-- Kontak Basecamp (auto-sync) --}}
                    @if($basecampContacts->isNotEmpty())
                    <div class="mt-4">
                        <h4 class="text-xs font-black uppercase tracking-wider text-blue-700 mb-3 flex items-center gap-2">
                            <i class="fa-solid fa-rotate text-blue-500"></i>
                            Kontak WA Basecamp
                            <span class="text-[9px] bg-blue-100 text-blue-600 font-bold px-2 py-0.5  normal-case">Sync otomatis dari profil basecamp</span>
                        </h4>
                        <div class="overflow-x-auto border border-blue-100 ">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="bg-blue-50 border-b border-blue-100 text-blue-600 font-bold uppercase tracking-wider">
                                        <th class="text-left py-3 px-3">Basecamp</th>
                                        <th class="text-left py-3 px-3">Nomor WA</th>
                                        <th class="text-center py-3 px-3">Aktif (kirim notif)</th>
                                        <th class="text-center py-3 px-3">Edit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($basecampContacts as $contact)
                                    <tr class="border-b border-blue-50 hover:bg-blue-50/30 transition">
                                        <td class="py-3 px-3 font-medium text-slate-800">
                                            {{ $contact->basecamp?->name ?? $contact->label }}
                                        </td>
                                        <td class="py-3 px-3 text-slate-600 font-mono">{{ $contact->value }}</td>
                                        <td class="py-3 px-3 text-center">
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.toggle', $contact->id) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="field" value="is_active">
                                                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1  transition {{ $contact->is_active ? 'bg-gede-100 text-gede-700' : 'bg-slate-100 text-slate-400' }}">
                                                    <i class="fa-solid {{ $contact->is_active ? 'fa-toggle-on text-gede-500' : 'fa-toggle-off' }}"></i>
                                                    {{ $contact->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            @if($contact->basecamp)
                                            <a href="{{ route('admin.basecamps.edit', $contact->basecamp->id) }}"
                                               class="text-blue-400 hover:text-blue-600 px-2 py-1  transition text-[10px] font-bold"
                                               title="Edit di profil basecamp">
                                                <i class="fa-solid fa-arrow-up-right-from-square"></i> Edit Basecamp
                                            </a>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="text-[10px] text-blue-400 mt-2 flex items-center gap-1">
                            <i class="fa-solid fa-circle-info"></i>
                            Nomor WA ini otomatis diperbarui saat admin mengubah No. WA di halaman Edit Basecamp. Klik "Edit Basecamp" untuk mengubah nomor.
                        </p>
                    </div>
                    @endif

                    {{-- Kontak Admin Platform --}}
                    <div class="mt-6">
                        <h4 class="text-xs font-black uppercase tracking-wider text-gede-700 mb-3 flex items-center gap-2">
                            <i class="fa-brands fa-whatsapp text-gede-500"></i>
                            Kontak WA Admin Platform (Super Admin)
                        </h4>
                    @if($adminContacts->isEmpty())
                        <div class="text-center py-8 text-slate-400">
                            <i class="fa-solid fa-phone-slash text-3xl mb-3"></i>
                            <p class="text-sm font-semibold">Belum ada kontak admin.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto border border-slate-200 ">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider">
                                        <th class="text-left py-3 px-3">Label</th>
                                        <th class="text-left py-3 px-3">Nomor</th>
                                        <th class="text-center py-3 px-3">CS Online</th>
                                        <th class="text-center py-3 px-3">Hotline</th>
                                        <th class="text-center py-3 px-3">Aktif</th>
                                        <th class="text-center py-3 px-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($adminContacts as $contact)
                                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                                        <td class="py-3 px-3 font-medium text-slate-800">{{ $contact->label }}</td>
                                        <td class="py-3 px-3 text-slate-600">{{ $contact->value }}</td>
                                        <td class="py-3 px-3 text-center">
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.toggle', $contact->id) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="field" value="is_cs_online">
                                                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1  transition {{ $contact->is_cs_online ? 'bg-gede-100 text-gede-700' : 'bg-slate-100 text-slate-400' }}">
                                                    <i class="fa-solid {{ $contact->is_cs_online ? 'fa-toggle-on text-gede-500' : 'fa-toggle-off' }}"></i>
                                                    {{ $contact->is_cs_online ? 'Online' : 'Offline' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.toggle', $contact->id) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="field" value="is_hotline">
                                                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1  transition {{ $contact->is_hotline ? 'bg-gede-100 text-gede-700' : 'bg-slate-100 text-slate-400' }}">
                                                    <i class="fa-solid {{ $contact->is_hotline ? 'fa-toggle-on text-amber-500' : 'fa-toggle-off' }}"></i>
                                                    {{ $contact->is_hotline ? 'Ya' : 'Tidak' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.toggle', $contact->id) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="field" value="is_active">
                                                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1  transition {{ $contact->is_active ? 'bg-gede-100 text-gede-700' : 'bg-slate-100 text-slate-400' }}">
                                                    <i class="fa-solid {{ $contact->is_active ? 'fa-toggle-on text-gede-500' : 'fa-toggle-off' }}"></i>
                                                    {{ $contact->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <button type="button" onclick="toggleEditContact({{ $contact->id }})" class="text-blue-400 hover:text-blue-600 px-2 py-1  transition" title="Edit">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.delete', $contact->id) }}" onsubmit="return confirm('Hapus kontak {{ $contact->label }}?')" class="inline">
                                                @csrf
                                                <button type="submit" class="text-red-400 hover:text-red-600 px-2 py-1  transition" title="Hapus">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr id="edit-contact-{{ $contact->id }}" class="hidden bg-blue-50/50 border-b border-blue-100">
                                        <td colspan="6" class="py-3 px-3">
                                            <form method="POST" action="{{ route('admin.settings.admin-contacts.update', $contact->id) }}" class="flex flex-wrap items-end gap-3">
                                                @csrf
                                                <div class="flex-1 min-w-[150px]">
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Label</label>
                                                    <input type="text" name="label" value="{{ $contact->label }}" required
                                                        class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-2.5 text-slate-700 bg-white">
                                                </div>
                                                <div class="flex-1 min-w-[150px]">
                                                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Nomor</label>
                                                    <input type="text" name="value" value="{{ $contact->value }}" required
                                                        class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2 px-2.5 text-slate-700 bg-white">
                                                </div>
                                                <div class="flex gap-2">
                                                    <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white font-bold text-[10px] px-4 py-2  transition">
                                                        <i class="fa-solid fa-save"></i> Simpan
                                                    </button>
                                                    <button type="button" onclick="toggleEditContact({{ $contact->id }})" class="bg-gray-200 hover:bg-gray-300 text-slate-600 font-bold text-[10px] px-4 py-2  transition">
                                                        Batal
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    </div> {{-- END Kontak Admin Platform --}}



            </div> {{-- END card --}}
        </div> {{-- END lg:col-span-3 --}}
    </div> {{-- END grid --}}
</div> {{-- END max-w-7xl --}}

<script>
    function switchTab(tabId) {
        if (!tabId) tabId = 'tab-umum';

        // 1. Resolve target content element
        let contentId = tabId.endsWith('-content') ? tabId : tabId + '-content';
        let target = document.getElementById(contentId);

        // Fallback mappings if tabId parameter varies
        if (!target) {
            if (tabId === 'tab-google' || tabId === 'oauth') target = document.getElementById('tab-oauth-content');
            if (tabId === 'tab-kontak') target = document.getElementById('tab-kontak-admin-content');
            if (tabId === 'tab-pemeliharaan') target = document.getElementById('tab-maintenance-content');
        }

        // Ultimate fallback to tab-umum-content if target still missing
        if (!target) {
            target = document.getElementById('tab-umum-content');
            tabId = 'tab-umum';
        }

        // 2. Hide ALL settings tab panes explicitly
        document.querySelectorAll('.settings-tab-pane').forEach(el => {
            el.classList.add('hidden');
        });

        // 3. Un-hide target tab pane
        if (target) {
            target.classList.remove('hidden');
        }

        // 4. Handle Save button visibility (hide on kontak admin tab as it has its own forms)
        const saveWrapper = document.getElementById('save-btn-wrapper');
        if (saveWrapper) {
            if (tabId === 'tab-kontak-admin' || tabId === 'tab-kontak') {
                saveWrapper.classList.add('hidden');
            } else {
                saveWrapper.classList.remove('hidden');
            }
        }

        // 5. Update active button styles
        document.querySelectorAll('.settings-tab').forEach(btn => {
            btn.classList.remove('active');
        });

        const activeBtn = document.querySelector(`.settings-tab[data-tab-id="${tabId}"]`) || document.querySelector(`.settings-tab[onclick*="'${tabId}'"]`);
        if (activeBtn) {
            activeBtn.classList.add('active');
        }

        // 6. Persist URL Hash & Storage
        try {
            if (history.replaceState) {
                history.replaceState(null, null, '#' + tabId);
            } else {
                window.location.hash = tabId;
            }
        } catch (e) {}

        localStorage.setItem('settings_tab', tabId);

        const activeInput = document.getElementById('active_tab_input');
        if (activeInput) {
            activeInput.value = tabId;
        }
    }

    // Restore tab on page load & hash change
    function activateTabFromHash() {
        const hash = window.location.hash.substring(1);
        const saved = hash || localStorage.getItem('settings_tab') || '{{ session('settings_tab', 'tab-umum') }}';
        switchTab(saved);
    }

    document.addEventListener('DOMContentLoaded', activateTabFromHash);
    window.addEventListener('hashchange', activateTabFromHash);

    // Toggle inline edit contact form
    function toggleEditContact(id) {
        const row = document.getElementById('edit-contact-' + id);
        if (row) row.classList.toggle('hidden');
    }

    // Toggle password visibility
    document.querySelectorAll('.toggle-password-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.closest('.relative').querySelector('.toggle-password');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-regular', 'fa-eye');
                icon.classList.add('fa-regular', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-regular', 'fa-eye-slash');
                icon.classList.add('fa-regular', 'fa-eye');
            }
        });
    });

    // Test email helper
    function submitTestEmail() {
        const email = document.getElementById('test_email_input').value;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route('admin.settings.test-email') }}';
        const csrf = document.createElement('input');
        csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        const emailInput = document.createElement('input');
        emailInput.type = 'hidden'; emailInput.name = 'test_email'; emailInput.value = email;
        form.appendChild(emailInput);
        document.body.appendChild(form);
        form.submit();
    }

    function submitTestRoute(url) {
        const form = document.createElement('form');
        form.method = 'POST'; form.action = url;
        const csrf = document.createElement('input');
        csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }

    // Prune execution removed from UI. Use main Save button and scheduled task.
</script>
@endsection