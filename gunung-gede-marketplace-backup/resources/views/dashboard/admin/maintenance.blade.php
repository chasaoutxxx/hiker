@extends('layouts.app')

@section('title', 'Maintenance & Prune - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

    <div class="admin-layout-grid">

        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Main -->
        <div class="admin-main-col space-y-6">

            <div class="card shadow-sm p-4 sm:p-6 bg-white  border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-lg font-bold font-outfit text-gede-600 flex items-center gap-2">
                            <i class="fa-solid fa-broom text-gede-accent"></i> Pembersihan & Retensi Data System
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">Kelola pembersihan data lama, log aktivitas, notifikasi, dan cache aplikasi untuk menghemat penyimpanan server.</p>
                    </div>
                </div>

                <div class="pt-6 space-y-6">
                    <!-- Panel 1: Form Pembersihan Data Manual (Prune) -->
                    <div class="p-6 border border-slate-200 bg-white  space-y-5 shadow-sm">
                        <div class="flex items-center gap-2">
                            <span class="p-2 bg-amber-50 text-gede-600  text-sm font-bold">
                                <i class="fa-solid fa-filter"></i>
                            </span>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800">1. Eksekusi Pembersihan Data Terpilih (Manual Prune)</h4>
                                <p class="text-xs text-slate-500">Pilih kategori data yang ingin dihapus serta batas umur retensi data.</p>
                            </div>
                        </div>

                        <form action="{{ route('admin.maintenance.run-prune') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menjalankan pembersihan data terpilih? Pastikan backup database telah tersedia.');" class="space-y-4 pt-2">
                            @csrf

                            <!-- Kategori Data Checkbox -->
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Pilih Kategori Data yang Ingin Dihapus:</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <label class="flex items-start gap-3 p-3 border border-slate-200  hover:bg-slate-50 cursor-pointer transition">
                                        <input type="checkbox" name="targets[]" value="bookings" checked class="mt-0.5 h-4 w-4 text-gede-600  border-gray-300 focus:ring-gede-500">
                                        <div>
                                            <span class="block text-xs font-bold text-slate-800"><i class="fa-solid fa-ticket text-gede-600 mr-1"></i> Data Booking & Pendakian</span>
                                            <span class="block text-[11px] text-slate-500">Pesanan lama, tiket, anggota, payment & foto KTP/bukti bayar</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 border border-slate-200  hover:bg-slate-50 cursor-pointer transition">
                                        <input type="checkbox" name="targets[]" value="notifications" checked class="mt-0.5 h-4 w-4 text-gede-600  border-gray-300 focus:ring-gede-500">
                                        <div>
                                            <span class="block text-xs font-bold text-slate-800"><i class="fa-solid fa-bell text-blue-600 mr-1"></i> Notifikasi System & User</span>
                                            <span class="block text-[11px] text-slate-500">Pemberitahuan lama yang tersimpan di database</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 border border-slate-200  hover:bg-slate-50 cursor-pointer transition">
                                        <input type="checkbox" name="targets[]" value="rental_orders" class="mt-0.5 h-4 w-4 text-gede-600  border-gray-300 focus:ring-gede-500">
                                        <div>
                                            <span class="block text-xs font-bold text-slate-800"><i class="fa-solid fa-toolbox text-amber-600 mr-1"></i> Pesanan Rental Alat</span>
                                            <span class="block text-[11px] text-slate-500">Pesanan sewa perlengkapan & barang rusak yang sudah lama</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 border border-slate-200  hover:bg-slate-50 cursor-pointer transition">
                                        <input type="checkbox" name="targets[]" value="activity_logs" checked class="mt-0.5 h-4 w-4 text-gede-600  border-gray-300 focus:ring-gede-500">
                                        <div>
                                            <span class="block text-xs font-bold text-slate-800"><i class="fa-solid fa-clock-rotate-left text-purple-600 mr-1"></i> Log Aktivitas (Audit Trail)</span>
                                            <span class="block text-[11px] text-slate-500">Catatan aktivitas pengguna & perubahan sistem</span>
                                        </div>
                                    </label>

                                    <label class="flex items-start gap-3 p-3 border border-slate-200  hover:bg-slate-50 cursor-pointer transition">
                                        <input type="checkbox" name="targets[]" value="log_files" class="mt-0.5 h-4 w-4 text-gede-600  border-gray-300 focus:ring-gede-500">
                                        <div>
                                            <span class="block text-xs font-bold text-slate-800"><i class="fa-solid fa-file-lines text-rose-600 mr-1"></i> File Log System (.log)</span>
                                            <span class="block text-[11px] text-slate-500">Mengosongkan file log Laravel di storage/logs/</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Filter Retensi & Parameter -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Batas Retensi Umur Data</label>
                                    <select name="months" class="w-full text-xs  border-slate-200 focus:border-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="1">Lebih lama dari 1 Bulan (> 30 hari)</option>
                                        <option value="3">Lebih lama dari 3 Bulan (> 90 hari)</option>
                                        <option value="6">Lebih lama dari 6 Bulan (> 180 hari)</option>
                                        <option value="12" selected>Lebih lama dari 12 Bulan / 1 Tahun (Default)</option>
                                        <option value="24">Lebih lama dari 24 Bulan / 2 Tahun</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Cakupan Status Booking</label>
                                    <select name="scope" class="w-full text-xs  border-slate-200 focus:border-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="soft_deleted" selected>Hanya Soft-Deleted (Sudah dihapus sementara)</option>
                                        <option value="cancelled_completed">Hanya Selesai / Batal (Status Dibatalkan/Selesai)</option>
                                        <option value="all_old">Semua Booking Lama (Semua Status)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tindakan Terhadap Berkas & PII</label>
                                    <select name="action" class="w-full text-xs  border-slate-200 focus:border-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="delete">Hapus Data Database Saja</option>
                                        <option value="cascade" selected>Cascade (Hapus Database + Berkas Foto KTP & Bukti Transfer)</option>
                                        <option value="anonymize">Anonymize PII (Hapus Berkas & Kosongkan Nama/NIK/HP)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Dry-Run Option & Action Button -->
                            <div class="pt-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-t border-slate-100">
                                <label class="inline-flex items-center gap-2 cursor-pointer bg-amber-50/70 border border-gede-200 px-3.5 py-2 ">
                                    <input type="checkbox" name="dry_run" value="1" checked class="h-4 w-4 text-gede-600  border-amber-300 focus:ring-gede-500">
                                    <span class="text-xs font-bold text-gede-800"><i class="fa-solid fa-flask text-gede-600 mr-1"></i> Mode Simulasi (Dry-Run)</span>
                                    <span class="text-[10px] text-gede-700 hidden sm:inline">� Hanya menghitung & melaporkan tanpa menghapus nyata</span>
                                </label>

                                <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs  shadow-sm transition flex items-center gap-2">
                                    <i class="fa-solid fa-trash-can"></i> Jalankan Pembersihan Data
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Panel 2: Quick Maintenance & Cache Management -->
                    <div class="p-6 border border-slate-200 bg-white  space-y-4 shadow-sm">
                        <div class="flex items-center justify-between flex-wrap gap-4">
                            <div class="flex items-center gap-2">
                                <span class="p-2 bg-blue-50 text-blue-600  text-sm font-bold">
                                    <i class="fa-solid fa-bolt"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800">2. Pembersihan Cache Aplikasi (Quick Cache Reset)</h4>
                                    <p class="text-xs text-slate-500">Refresh cache konfigurasi, rute, view tampilan blade, dan application cache.</p>
                                </div>
                            </div>

                            <form action="{{ route('admin.maintenance.clear-cache') }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs  shadow-sm transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-rotate"></i> Bersihkan Cache Sekarang
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Panel 3: Penjadwalan Prune Otomatis (Automatic Scheduler) -->
                    <div class="p-6 border border-slate-200 bg-white  space-y-4 shadow-sm">
                        <form action="{{ route('admin.maintenance.update-schedule') }}" method="POST">
                            @csrf

                            <div class="flex items-center justify-between flex-wrap gap-3">
                                <div class="flex items-center gap-2">
                                    <span class="p-2 bg-gede-50 text-gede-600  text-sm font-bold">
                                        <i class="fa-solid fa-calendar-check"></i>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-800">3. Penjadwalan Prune Otomatis (Cron Scheduler)</h4>
                                        <p class="text-xs text-slate-500">Atur penjadwalan pembersihan otomatis di latar belakang.</p>
                                    </div>
                                </div>

                                <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                    <i class="fa-solid fa-floppy-disk"></i> Simpan Penjadwalan
                                </button>
                            </div>

                            @php
                                $pruneMonths = $settings->where('key','booking_prune_months')->first()?->value ?? config('cleanup.booking_retention_months', 12);
                                $pruneScope = $settings->where('key','booking_prune_scope')->first()?->value ?? 'soft_deleted';
                                $pruneAction = $settings->where('key','booking_prune_action')->first()?->value ?? 'delete';
                                $pruneScheduleEnabled = $settings->where('key','booking_prune_schedule_enabled')->first()?->value ?? '0';
                                $pruneScheduleMode = $settings->where('key','booking_prune_schedule_mode')->first()?->value ?? 'dry-run';
                            @endphp

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100 mt-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Default Retensi Otomatis (Bulan)</label>
                                    <input type="number" name="settings[booking_prune_months]" value="{{ $pruneMonths }}" min="1" class="w-full text-xs  border-slate-200 focus:border-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                                    <span class="text-[10px] text-slate-400">Default: {{ config('cleanup.booking_retention_months', 12) }} bulan</span>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Penjadwalan Otomatis System</label>
                                    <label class="inline-flex items-center gap-2 mt-2 cursor-pointer">
                                        <input type="checkbox" name="settings[booking_prune_schedule_enabled]" value="1" {{ $pruneScheduleEnabled == '1' ? 'checked' : '' }} class="h-4 w-4 text-gede-600  border-gray-300">
                                        <span class="text-xs font-semibold text-slate-700">Aktifkan Scheduler Prune Periodic</span>
                                    </label>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-500 mb-1.5">Mode Eksekusi Penjadwalan</label>
                                    <select name="settings[booking_prune_schedule_mode]" class="w-full text-xs  border-slate-200 py-2.5 px-3 text-slate-700 bg-white">
                                        <option value="dry-run" {{ $pruneScheduleMode=='dry-run' ? 'selected' : '' }}>Dry-Run (Simulasi / Laporan Saja)</option>
                                        <option value="active" {{ $pruneScheduleMode=='active' ? 'selected' : '' }}>Aktif (Hapus Nyata secara Otomatis)</option>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
