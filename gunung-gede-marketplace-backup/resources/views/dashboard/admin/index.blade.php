@extends('layouts.app')

@section('title', 'Admin Dashboard - Gede Booking')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
#adminLiveMap { width: 100%; height: 580px; z-index: 1; }
</style>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
    <div class="admin-layout-grid">

        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Admin Content -->
        <div class="admin-main-col space-y-6">

            <!-- Tab Switcher -->
            <div class="overflow-x-auto flex-nowrap -mx-4 px-4 mb-6">
                <div class="flex border-b border-slate-100 gap-2 min-w-max">
                    <button type="button" onclick="switchTab('overview')" id="tab-btn-overview" class="tab-btn shrink-0 border-b-2 border-gede-600 px-4 py-2.5 text-xs font-black text-slate-800 focus:outline-none transition-all duration-200">
                        <i class="fa-solid fa-chart-pie mr-1.5"></i> Ringkasan
                    </button>
                    <button type="button" onclick="switchTab('partners')" id="tab-btn-partners" class="tab-btn shrink-0 border-b-2 border-transparent px-4 py-2.5 text-xs font-bold text-slate-400 hover:text-slate-700 focus:outline-none transition-all duration-200">
                        <i class="fa-solid fa-campground mr-1.5"></i> Mitra & Approval
                    </button>
                    <button type="button" onclick="switchTab('finance')" id="tab-btn-finance" class="tab-btn shrink-0 border-b-2 border-transparent px-4 py-2.5 text-xs font-bold text-slate-400 hover:text-slate-700 focus:outline-none transition-all duration-200">
                        <i class="fa-solid fa-coins mr-1.5"></i> Laporan Keuangan
                    </button>
                    <button type="button" onclick="switchTab('bookings')" id="tab-btn-bookings" class="tab-btn shrink-0 border-b-2 border-transparent px-4 py-2.5 text-xs font-bold text-slate-400 hover:text-slate-700 focus:outline-none transition-all duration-200">
                        <i class="fa-solid fa-ticket mr-1.5"></i> Transaksi Terbaru
                    </button>
                    <button type="button" onclick="switchTab('tracking')" id="tab-btn-tracking" class="tab-btn shrink-0 border-b-2 border-transparent px-4 py-2.5 text-xs font-bold text-slate-400 hover:text-slate-700 focus:outline-none transition-all duration-200">
                        <i class="fa-solid fa-map-location-dot mr-1.5 text-emerald-600"></i> Live Monitoring Peta
                    </button>
                </div>
            </div>

            <!-- Tab 1: Overview -->
            <div id="tab-content-overview" class="tab-content space-y-6">

                {{-- ===================== WELCOME BANNER (Material 3 Redesign) ===================== --}}
                <div class="rounded-[28px] border border-gede-200/50 bg-gede-50/60 p-6 sm:p-8 text-gede-700 relative overflow-hidden">
                    <div class="absolute inset-0 pointer-events-none opacity-20">
                        <div class="absolute -top-10 -right-10 w-48 h-48  bg-gede-300 blur-[80px]"></div>
                        <div class="absolute bottom-0 left-0 w-64 h-32  bg-gede-400 blur-[100px]"></div>
                    </div>
                    <div class="relative z-10 space-y-5">
                        <div class="max-w-2xl">
                            <div class="inline-flex items-center gap-2  border border-gede-200 bg-gede-100 px-3 py-1 text-[10px] font-black uppercase tracking-[0.18em] text-gede-700">
                                <span class="h-2 w-2  bg-gede-500 animate-pulse"></span>
                                Super Admin Center
                            </div>
                            <h1 class="mt-4 text-2xl sm:text-3xl font-black font-outfit leading-tight text-gede-700">
                                Ringkasan marketplace, operasional mitra, dan transaksi.
                            </h1>
                            <p class="mt-3 max-w-xl text-sm leading-relaxed text-gede-600">
                                Kelola approval mitra, konfirmasi pembayaran, pantau laba, dan tindak lanjuti pesanan � semuanya dari satu halaman.
                            </p>
                        </div>

                    </div>

                    {{-- Horizontal Stats inside Banner --}}
                    <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3.5 relative z-10">
                        @foreach([
                            ['label' => 'Mitra Basecamp', 'value' => $totalBasecamps, 'sub' => $activeBasecamps . ' aktif', 'icon' => 'fa-campground', 'color' => 'text-gede-700 bg-gede-100'],
                            ['label' => 'Pending Approval', 'value' => $pendingBasecamps->count(), 'sub' => 'mitra baru', 'icon' => 'fa-user-clock', 'color' => 'text-gede-700 bg-gede-100'],
                            ['label' => 'Pendaki Terdaftar', 'value' => $totalUsers, 'sub' => 'total akun', 'icon' => 'fa-users', 'color' => 'text-sky-700 bg-sky-100'],
                            ['label' => 'Konfirmasi Bayar', 'value' => $pendingConfirmations, 'sub' => 'menunggu verifikasi', 'icon' => 'fa-hourglass-half', 'color' => 'text-purple-700 bg-purple-100'],
                        ] as $item)
                        <div class="rounded-[20px] border border-gede-200 bg-white p-4 hover:bg-gede-50/50 transition-all duration-300">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-[11px] font-bold text-gede-600/80">{{ $item['label'] }}</span>
                                <div class="w-7 h-7  flex items-center justify-center {{ $item['color'] }}">
                                    <i class="fa-solid {{ $item['icon'] }} text-xs"></i>
                                </div>
                            </div>
                            <div class="mt-2 text-2xl font-black font-outfit text-gede-700 tracking-tight">{{ $item['value'] }}</div>
                            <div class="mt-0.5 text-[10px] text-gede-500 font-medium">{{ $item['sub'] }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>

                  {{-- ===================== PROFIT SUMMARY CARDS ===================== --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-[24px] border border-slate-100 p-5 text-center flex flex-col justify-center items-center hover:border-slate-200 transition-all duration-300 group shadow-sm">
                        <div class="w-10 h-10  bg-blue-50 text-blue-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-chart-line text-sm"></i>
                        </div>
                        <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Total Pesanan</span>
                        <strong class="text-xl font-black font-outfit text-slate-800 mt-1.5 block">{{ number_format($totalOrders) }}</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5">confirmed & selesai</span>
                    </div>
                    <div class="bg-white rounded-[24px] border border-slate-100 p-5 text-center flex flex-col justify-center items-center hover:border-slate-200 transition-all duration-300 group shadow-sm">
                        <div class="w-10 h-10  bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-coins text-sm"></i>
                        </div>
                        <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Total Penjualan</span>
                        <strong class="text-base font-black font-outfit text-indigo-600 mt-1.5 block">Rp {{ number_format($totalSales, 0, ',', '.') }}</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5">harga jual ke pendaki</span>
                    </div>
                    <div class="bg-white rounded-[24px] border border-slate-100 p-5 text-center flex flex-col justify-center items-center hover:border-slate-200 transition-all duration-300 group shadow-sm">
                        <div class="w-10 h-10  bg-amber-50 text-gede-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
                        </div>
                        <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Total Modal</span>
                        <strong class="text-base font-black font-outfit text-gede-600 mt-1.5 block">Rp {{ number_format($totalCost, 0, ',', '.') }}</strong>
                        <span class="text-[10px] text-slate-400 mt-0.5">dibayarkan ke basecamp</span>
                    </div>
                    <div class="bg-gede-50/40 rounded-[24px] border border-gede-100 p-5 text-center flex flex-col justify-center items-center hover:border-gede-200 transition-all duration-300 group shadow-sm">
                        <div class="w-10 h-10  bg-gede-100 text-gede-700 flex items-center justify-center mb-2.5 group-hover:scale-110 transition-transform">
                            <i class="fa-solid fa-wallet text-sm"></i>
                        </div>
                        <span class="text-xs text-slate-500 font-bold uppercase tracking-wider block">Laba Bersih</span>
                        <strong class="text-base font-black font-outfit {{ $totalProfit >= 0 ? 'text-gede-700' : 'text-rose-600' }} mt-1 block">Rp {{ number_format($totalProfit, 0, ',', '.') }}</strong>
                        <span class="inline-block mt-1 text-[9px] font-black {{ $marginPercent >= 0 ? 'bg-gede-100 text-gede-700' : 'bg-rose-100 text-rose-700' }} px-2 py-0.5 ">Margin {{ $marginPercent }}%</span>
                    </div>
                </div>

                {{-- ===================== CHART & ACTIONS SECTION ===================== --}}
                <div class="page-detail-grid">
                    {{-- Left 2/3: Monthly Revenue Chart --}}
                    <div class="page-detail-main bg-white  border border-slate-100 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="text-base font-black font-outfit text-slate-800">Grafik Keuangan {{ $currentYear }}</h2>
                                <p class="text-[11px] text-slate-400 mt-0.5">Penjualan, modal, pengeluaran, dan laba bersih per bulan.</p>
                            </div>
                            <div class="flex items-center gap-3 text-[10px] font-bold">
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5  bg-blue-500 inline-block"></span>Penjualan</span>
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5  bg-gede-400 inline-block"></span>Modal</span>
                                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5  bg-gede-500 inline-block"></span>Laba</span>
                            </div>
                        </div>
                        <div class="relative h-56">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>

                    {{-- Right 1/3: Stacked Actions & Donut Chart --}}
                    <div class="space-y-6">
                        {{-- Action Required --}}
                        <div class="bg-white  border border-slate-100 p-6 shadow-sm">
                            <div class="flex items-start justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="text-base font-black font-outfit text-slate-800">Perlu Tindakan</h2>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Item prioritas yang perlu segera ditinjau.</p>
                                </div>
                                <div class="w-9 h-9  bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                                </div>
                            </div>
                            <div class="space-y-2.5">
                                <a href="{{ route('admin.bookings.pending') }}" class="flex items-center justify-between  border border-purple-100 bg-purple-50/50 px-4 py-3 hover:bg-purple-50 hover:border-purple-200 transition-all duration-200 group">
                                    <div>
                                        <div class="text-xs font-bold text-purple-800 group-hover:text-purple-900">Pembayaran Menunggu</div>
                                        <div class="text-[10px] text-purple-500/80 mt-0.5">Verifikasi bukti transfer pendaki.</div>
                                    </div>
                                    <span class="inline-flex min-w-[28px] h-7 items-center justify-center  {{ $pendingConfirmations > 0 ? 'bg-purple-600 text-white' : 'bg-white text-purple-700 border border-purple-100' }} px-2.5 text-xs font-black shadow-sm">{{ $pendingConfirmations }}</span>
                                </a>
                                <a href="{{ route('admin.basecamps') }}" class="flex items-center justify-between  border border-gede-100 bg-amber-50/50 px-4 py-3 hover:bg-gede-50 hover:border-gede-200 transition-all duration-200 group">
                                    <div>
                                        <div class="text-xs font-bold text-gede-800 group-hover:text-gede-900">Approval Mitra Baru</div>
                                        <div class="text-[10px] text-amber-500/80 mt-0.5">Mitra basecamp belum diverifikasi.</div>
                                    </div>
                                    <span class="inline-flex min-w-[28px] h-7 items-center justify-center  {{ $pendingBasecamps->count() > 0 ? 'bg-gede-500 text-white' : 'bg-white text-gede-700 border border-gede-100' }} px-2.5 text-xs font-black shadow-sm">{{ $pendingBasecamps->count() }}</span>
                                </a>
                                <a href="{{ route('admin.booking.reschedule-requests') }}" class="flex items-center justify-between  border border-sky-100 bg-sky-50/50 px-4 py-3 hover:bg-sky-50 hover:border-sky-200 transition-all duration-200 group">
                                    <div>
                                        <div class="text-xs font-bold text-sky-800 group-hover:text-sky-900">Permintaan Reschedule</div>
                                        <div class="text-[10px] text-sky-500/80 mt-0.5">Ubah jadwal pendakian.</div>
                                    </div>
                                    <span class="inline-flex min-w-[28px] h-7 items-center justify-center  {{ $rescheduleCount > 0 ? 'bg-sky-500 text-white' : 'bg-white text-sky-700 border border-sky-100' }} px-2.5 text-xs font-black shadow-sm">{{ $rescheduleCount }}</span>
                                </a>
                                <a href="{{ route('basecamp.refund-requests') }}" class="flex items-center justify-between  border border-emerald-100 bg-emerald-50/50 px-4 py-3 hover:bg-emerald-50 hover:border-emerald-200 transition-all duration-200 group">
                                    <div>
                                        <div class="text-xs font-bold text-emerald-800 group-hover:text-emerald-900">Pengajuan Refund</div>
                                        <div class="text-[10px] text-emerald-500/80 mt-0.5">Ajukan/aktifkan pengembalian dana pendaki.</div>
                                    </div>
                                    <span class="inline-flex min-w-[28px] h-7 items-center justify-center  {{ $refundRequestCount > 0 ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-100' }} px-2.5 text-xs font-black shadow-sm">{{ $refundRequestCount }}</span>
                                </a>
                            </div>
                        </div>

                        {{-- Booking Status Donut --}}
                        <div class="bg-white  border border-slate-100 p-6 shadow-sm">
                            <div class="mb-5">
                                <h2 class="text-base font-black font-outfit text-slate-800">Status Booking {{ $currentYear }}</h2>
                                <p class="text-[11px] text-slate-400 mt-0.5">Distribusi status pemesanan tahun ini.</p>
                            </div>
                            <div class="relative h-40 flex items-center justify-center">
                                <canvas id="statusDonut"></canvas>
                            </div>
                            <div class="mt-4 space-y-1.5">
                                @php
                                    $statusConfig = [
                                        'confirmed'          => ['label' => 'Lunas',              'color' => 'bg-gede-500'],
                                        'completed'          => ['label' => 'Selesai',             'color' => 'bg-blue-500'],
                                        'menunggu_konfirmasi'=> ['label' => 'Menunggu Konfirmasi', 'color' => 'bg-purple-500'],
                                        'pending'            => ['label' => 'Pending',             'color' => 'bg-gede-400'],
                                        'cancelled'          => ['label' => 'Dibatalkan',          'color' => 'bg-rose-400'],
                                        'ditolak'            => ['label' => 'Ditolak',             'color' => 'bg-red-500'],
                                    ];
                                    $totalBookingForChart = $bookingStatusCounts->sum() ?: 1;
                                @endphp
                                @foreach($statusConfig as $key => $cfg)
                                    @if(($bookingStatusCounts[$key] ?? 0) > 0)
                                    <div class="flex items-center justify-between text-[10px]">
                                        <div class="flex items-center gap-1.5">
                                            <span class="w-2 h-2  {{ $cfg['color'] }} inline-block"></span>
                                            <span class="text-slate-600 font-medium">{{ $cfg['label'] }}</span>
                                        </div>
                                        <span class="font-bold text-slate-700">{{ $bookingStatusCounts[$key] ?? 0 }} <span class="text-slate-400">({{ round(($bookingStatusCounts[$key] ?? 0) / $totalBookingForChart * 100) }}%)</span></span>
                                    </div>
                                    @endif
                                @endforeach
                                @if($bookingStatusCounts->isEmpty())
                                    <p class="text-[11px] text-slate-400 text-center py-2">Belum ada data booking tahun ini.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ===================== DATA PENDAKI HARIAN PER BASECAMP ===================== --}}
                <div class="bg-white border border-slate-100 p-6 shadow-sm rounded-2xl mt-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-base font-black font-outfit text-slate-800">Total Pendakian Harian</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Jumlah pendaki yang masuk (check-in) pada tanggal tertentu per basecamp.</p>
                        </div>
                        <form action="{{ route('admin.dashboard') }}" method="GET" class="flex items-center gap-2" onsubmit="event.preventDefault()">
                            <input type="date" name="hikers_date" value="{{ $hikersDate }}" class="text-xs border-slate-200 rounded-lg px-3 py-2 focus:border-gede-500 focus:ring-gede-500 bg-slate-50" onchange="fetchHikers(this.value)">
                        </form>
                    </div>

                    <div id="hikers-container" class="transition-opacity duration-200">
                        @include('dashboard.admin._daily_hikers')
                    </div>
                </div>

                {{-- ===================== DATA KEDATANGAN HARI INI ===================== --}}
                <div class="bg-white border border-slate-100 p-6 shadow-sm rounded-2xl mt-6">
                    <div class="mb-5 border-b border-slate-100 pb-4">
                        <h2 class="text-base font-black font-outfit text-slate-800">Kedatangan Hari Ini</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Daftar rombongan yang dijadwalkan mendaki (check-in) pada hari ini.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="bg-slate-50 text-slate-500 font-bold text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 rounded-l-lg">No. Invoice</th>
                                    <th class="px-4 py-3">Ketua Rombongan</th>
                                    <th class="px-4 py-3">Basecamp</th>
                                    <th class="px-4 py-3 text-center">Jumlah Orang</th>
                                    <th class="px-4 py-3 rounded-r-lg text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($todayArrivals as $booking)
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="px-4 py-3 font-bold text-slate-700">#{{ $booking->invoice_number }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2">
                                                <div class="w-6 h-6 rounded-full bg-gede-100 text-gede-600 flex items-center justify-center text-[10px] font-bold">
                                                    {{ substr($booking->user->name ?? 'A', 0, 1) }}
                                                </div>
                                                <span class="font-medium">{{ $booking->user->name ?? '-' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-600">
                                            <i class="fa-solid fa-map-pin text-gede-500 mr-1"></i> {{ $booking->basecamp->name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="inline-flex items-center justify-center px-2 py-1 text-xs font-bold bg-slate-100 text-slate-700 rounded-lg">
                                                {{ $booking->members_count }} Orang
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($booking->status === 'checked_in')
                                                <span class="inline-flex items-center px-2 py-1 text-[10px] font-bold bg-emerald-100 text-emerald-700 rounded-md">Check-in</span>
                                            @elseif($booking->status === 'completed')
                                                <span class="inline-flex items-center px-2 py-1 text-[10px] font-bold bg-blue-100 text-blue-700 rounded-md">Selesai</span>
                                            @elseif($booking->status === 'lunas' || $booking->status === 'confirmed')
                                                <span class="inline-flex items-center px-2 py-1 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-md">Menunggu</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 text-[10px] font-bold bg-slate-100 text-slate-700 rounded-md">{{ $booking->status }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                            <div class="w-12 h-12 rounded-full bg-slate-50 flex items-center justify-center text-slate-300 mx-auto mb-3">
                                                <i class="fa-solid fa-calendar-times text-xl"></i>
                                            </div>
                                            <span class="text-sm font-medium">Tidak ada jadwal kedatangan hari ini.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ===================== PENGAJUAN REFUND PENDING ===================== --}}
                <div class="bg-white border border-slate-100 p-6 shadow-sm rounded-2xl mt-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="text-base font-black font-outfit text-slate-800">Pengajuan Refund</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Permohonan pengembalian dana dari pendaki yang belum diproses.</p>
                        </div>
                        <a href="{{ route('basecamp.refund-requests') }}" class="text-xs font-bold text-gede-600 hover:text-gede-500 flex items-center gap-1.5 transition-colors">
                            Kelola semua pengajuan <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>

                    @if($refundRequestPending->isEmpty())
                        <div class="border border-dashed border-slate-100 bg-slate-50/50 px-4 py-10 text-center flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-white shadow-sm flex items-center justify-center text-emerald-500 mb-3.5 border border-slate-100">
                                <i class="fa-solid fa-circle-check text-base"></i>
                            </div>
                            <p class="text-xs font-bold text-slate-700">Tidak ada pengajuan refund menunggu</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Pengajuan dari pendaki akan tampil di sini.</p>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            @foreach($refundRequestPending as $refundReq)
                                <div class="border border-slate-100 px-4 py-3.5 hover:border-emerald-200 hover:bg-emerald-50/10 transition-all duration-200 group">
                                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                                        <div class="flex items-start gap-3 min-w-0">
                                            <div class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0 mt-0.5">
                                                <i class="fa-solid fa-money-bill-transfer text-sm"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ route('admin.bookings.show', $refundReq->booking->uuid) }}" class="text-xs font-bold text-gede-700 hover:text-gede-500 transition-colors inline-flex items-center gap-1">
                                                        <i class="fa-solid fa-ticket text-[10px]"></i> {{ $refundReq->booking->booking_code }}
                                                    </a>
                                                    <span class="text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200/50 px-2 py-0.5 rounded-md">
                                                        {{ strtoupper($refundReq->status) }}
                                                    </span>
                                                </div>
                                                <div class="text-[10px] text-slate-400 mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                    <span><i class="fa-solid fa-user mr-1"></i>{{ $refundReq->user->name ?? 'Pendaki' }}</span>
                                                    <span class="text-slate-200">|</span>
                                                    <span><i class="fa-solid fa-map-pin mr-1"></i>{{ $refundReq->booking->basecamp->name ?? '-' }}</span>
                                                    <span class="text-slate-200">|</span>
                                                    <span><i class="fa-regular fa-calendar mr-1"></i>{{ $refundReq->booking->check_in_date?->format('d M Y') ?? '-' }}</span>
                                                </div>
                                                <div class="text-[10px] text-slate-500 italic mt-1.5 truncate">"{{ $refundReq->reason }}"</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 ml-12 lg:ml-0 shrink-0">
                                            <form method="POST" action="{{ route('basecamp.refund-request.approve', $refundReq->id) }}" onsubmit="return confirm('Setujui dan proses refund untuk pemesanan ini?')" class="inline m-0 p-0">
                                                @csrf
                                                <input type="hidden" name="refund_amount" value="{{ (int)($refundReq->booking->total_amount ?? 0) }}" />
                                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-black px-3 py-1.5 rounded-lg transition-all duration-200 flex items-center gap-1 cursor-pointer">
                                                    <i class="fa-solid fa-check"></i> Setujui & Refund
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('basecamp.refund-request.reject', $refundReq->id) }}" onsubmit="return confirm('Tolak pengajuan refund ini?')" class="inline m-0 p-0">
                                                @csrf
                                                <button type="submit" class="border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px] font-bold px-3 py-1.5 rounded-lg transition-all duration-200 flex items-center gap-1 cursor-pointer">
                                                    <i class="fa-solid fa-xmark"></i> Tolak
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Tab 2: Partners & Approval -->
            <div id="tab-content-partners" class="tab-content space-y-6 hidden">

            {{-- ===================== APPROVAL + TOP REVENUE ===================== --}}
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                {{-- Approval Mitra --}}
                <div class="xl:col-span-2 bg-white  border border-slate-100 p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-base font-black font-outfit text-slate-800">Approval Mitra Basecamp</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Basecamp baru yang membutuhkan verifikasi.</p>
                        </div>
                        <a href="{{ route('admin.basecamps') }}" class="text-xs font-bold text-gede-600 hover:text-gede-500 flex items-center gap-1.5 transition-colors">
                            Kelola semua mitra <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>

                    @if($pendingBasecamps->isEmpty())
                        <div class=" border border-dashed border-slate-100 bg-slate-50/50 px-4 py-10 text-center flex flex-col items-center justify-center">
                            <div class="w-12 h-12  bg-white shadow-sm flex items-center justify-center text-gede-600 mb-3.5 border border-slate-100">
                                <i class="fa-solid fa-circle-check text-base"></i>
                            </div>
                            <p class="text-xs font-bold text-slate-700">Tidak ada mitra menunggu approval</p>
                            <p class="text-[10px] text-slate-400 mt-0.5">Semua basecamp pendaftar telah diproses.</p>
                        </div>
                    @else
                        <div class="space-y-2.5">
                            @foreach($pendingBasecamps->take(5) as $basecamp)
                            <div class=" border border-slate-100 px-4 py-3.5 hover:border-gede-200 hover:bg-gede-50/10 transition-all duration-200 group">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9  bg-amber-50 border border-gede-100 flex items-center justify-center text-gede-600 shrink-0 mt-0.5">
                                            <i class="fa-solid fa-campground text-sm"></i>
                                        </div>
                                        <div>
                                            <div class="text-xs font-bold text-slate-800 group-hover:text-gede-800 transition-colors">{{ $basecamp->name }}</div>
                                            <div class="text-[10px] text-slate-400 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                                <span><i class="fa-solid fa-route mr-1"></i>{{ $basecamp->trail?->name ?? 'Jalur belum diset' }}</span>
                                                <span class="text-slate-200">�</span>
                                                <span><i class="fa-regular fa-calendar mr-1"></i>{{ $basecamp->created_at?->format('d M Y') ?? '-' }}</span>
                                                @if($basecamp->owner)
                                                    <span class="text-slate-200">�</span>
                                                    <span><i class="fa-solid fa-user mr-1"></i>{{ $basecamp->owner }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 ml-12 sm:ml-0">
                                        <form action="{{ route('admin.basecamp.approve', $basecamp->id) }}" method="POST" class="inline m-0 p-0">
                                            @csrf
                                            <button type="submit" class=" bg-gede-600 hover:bg-gede-500 text-white text-[10px] font-black px-3 py-1.5 transition-all duration-200 flex items-center gap-1">
                                                <i class="fa-solid fa-check"></i> Setujui
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.basecamps.edit', $basecamp->id) }}" class=" border border-slate-200 hover:border-slate-300 bg-white text-slate-600 text-[10px] font-bold px-3 py-1.5 transition-all duration-200 flex items-center gap-1">
                                            <i class="fa-solid fa-eye"></i> Detail
                                        </a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                            @if($pendingBasecamps->count() > 5)
                            <p class="text-center text-[11px] text-slate-400 pt-1">
                                +{{ $pendingBasecamps->count() - 5 }} basecamp lainnya.
                                <a href="{{ route('admin.basecamps') }}" class="text-gede-600 font-bold hover:underline">Lihat semua</a>
                            </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Top Revenue per Basecamp --}}
                <div class="bg-white  border border-slate-100 p-6">
                    <div class="flex items-center justify-between gap-3 mb-5">
                        <div>
                            <h2 class="text-base font-black font-outfit text-slate-800">Top Revenue</h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Mitra terbaik berdasarkan penjualan {{ $currentYear }}.</p>
                        </div>
                        <div class="w-8 h-8  bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-award text-sm"></i>
                        </div>
                    </div>
                    <div class="space-y-2.5">
                        @forelse($basecampFinance->sortByDesc('markup')->take(5) as $index => $item)
                        @php $laba = $item->markup - $item->modal; @endphp
                        <div class="flex items-center justify-between  border border-slate-100 px-3.5 py-3 hover:border-slate-200 transition-colors">
                            <div class="flex items-center gap-2.5">
                                <div class="w-6 h-6  {{ $index === 0 ? 'bg-gede-100 text-gede-600' : ($index === 1 ? 'bg-slate-100 text-slate-500' : 'bg-slate-50 text-slate-400') }} border border-slate-100 flex items-center justify-center text-[9px] font-black">
                                    @if($index === 0)<i class="fa-solid fa-trophy"></i>@else#{{ $index + 1 }}@endif
                                </div>
                                <div>
                                    <div class="text-[11px] font-bold text-slate-800 leading-tight">{{ $item->basecamp_name }}</div>
                                    <div class="text-[9px] text-slate-400 mt-0.5">Modal: Rp {{ number_format($item->modal, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] font-black text-blue-600">Rp {{ number_format($item->markup, 0, ',', '.') }}</div>
                                <div class="text-[9px] font-bold {{ $laba >= 0 ? 'text-gede-600' : 'text-rose-600' }} mt-0.5">
                                    +Rp {{ number_format($laba, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class=" border border-dashed border-slate-100 bg-slate-50/50 px-4 py-8 text-center text-[10px] text-slate-400 flex flex-col items-center justify-center">
                            <i class="fa-solid fa-circle-info text-base text-gray-300 mb-2"></i>
                            Belum ada data performa basecamp.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
            </div>

            <!-- Tab 3: Financial Reports -->
            <div id="tab-content-finance" class="tab-content space-y-6 hidden">

                {{-- Filter Laporan Keuangan --}}
                <div class="bg-white border border-slate-100 p-5 rounded-2xl shadow-sm">
                    <form id="finance-filter-form" method="GET" action="{{ route('admin.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                        <input type="hidden" name="tab" value="finance">
                        <div>
                            <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Filter Basecamp</label>
                            <select name="basecamp_finance_id" id="finance-basecamp-select" class="w-full text-xs border border-slate-200 px-3 py-2 bg-white focus:outline-none">
                                <option value="">Semua Basecamp</option>
                                @foreach($basecampList as $bc)
                                    <option value="{{ $bc->id }}" {{ request('basecamp_finance_id') == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                            <input type="date" name="finance_date_from" value="{{ request('finance_date_from') }}" class="w-full text-xs border border-slate-200 px-3 py-2 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                            <input type="date" name="finance_date_to" value="{{ request('finance_date_to') }}" class="w-full text-xs border border-slate-200 px-3 py-2 focus:outline-none">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="flex-1 bg-gede-600 hover:bg-gede-500 text-white font-bold py-2 px-4 rounded-xl text-xs transition">
                                <i class="fa-solid fa-filter mr-1"></i> Filter
                            </button>
                            @if(request('basecamp_finance_id') || request('finance_date_from') || request('finance_date_to'))
                                <a href="{{ route('admin.dashboard') }}?tab=finance" class="border border-rose-200 hover:bg-rose-50 text-rose-600 font-bold py-2 px-3 rounded-xl text-xs text-center transition flex items-center justify-center">
                                    <i class="fa-solid fa-xmark"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                {{-- ===================== LAPORAN KEUANGAN BULANAN ===================== --}}
                <div class="bg-white border border-slate-100 p-6 shadow-sm" id="revenue-report">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-base font-black font-outfit text-slate-800">
                                @if(request('finance_date_from') || request('finance_date_to'))
                                    Laporan Keuangan Terfilter
                                @else
                                    Laporan Keuangan per Bulan {{ $currentYear }}
                                @endif
                            </h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Rekap penjualan, modal, biaya operasional, dan laba bersih.</p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.reports.profit') }}?basecamp_id={{ request('basecamp_finance_id') }}&date_from={{ request('finance_date_from') }}&date_to={{ request('finance_date_to') }}" class="inline-flex items-center gap-1.5 border border-slate-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 hover:border-emerald-300 px-3 py-2 text-[11px] font-black transition-all">
                                <i class="fa-solid fa-file-csv"></i> Export Laba per Invoice
                            </a>
                            <a href="{{ route('admin.reports.revenue') }}?year={{ $currentYear }}&basecamp_id={{ request('basecamp_finance_id') }}&date_from={{ request('finance_date_from') }}&date_to={{ request('finance_date_to') }}" class="inline-flex items-center gap-1.5 border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                                <i class="fa-solid fa-file-csv"></i> Export CSV Bulanan
                            </a>
                            <button type="button" onclick="printRevenueReport()" class="inline-flex items-center gap-1.5 border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                                <i class="fa-solid fa-print"></i> Cetak
                            </button>
                        </div>
                    </div>
                @php $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; @endphp
                <div class="overflow-x-auto -mx-2">
                    <table class="w-full text-left border-collapse text-xs min-w-[600px]">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase tracking-wide">
                                <th class="py-2.5 px-3">Bulan</th>
                                <th class="py-2.5 px-3 text-right">Penjualan <span class="text-[9px] font-normal normal-case text-gray-300">(Markup)</span></th>
                                <th class="py-2.5 px-3 text-right">Modal <span class="text-[9px] font-normal normal-case text-gray-300">(Basecamp)</span></th>
                                <th class="py-2.5 px-3 text-right">Laba Kotor</th>
                                <th class="py-2.5 px-3 text-right">Biaya Op.</th>
                                <th class="py-2.5 px-3 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @php $totalMonthMarkup = $totalMonthModal = $totalMonthBiaya = 0; @endphp
                            @foreach(range(1, 12) as $m)
                                @php
                                    $markup     = (float) ($monthlyMarkup[$m] ?? 0);
                                    $modal      = (float) ($monthlyRevenue[$m] ?? 0);
                                    $biaya      = (float) ($monthlyExpenses[$m] ?? 0);
                                    $labaKotor  = $markup - $modal;
                                    $labaBersih = $labaKotor - $biaya;
                                    $totalMonthMarkup += $markup;
                                    $totalMonthModal  += $modal;
                                    $totalMonthBiaya  += $biaya;
                                    $hasData = $markup > 0 || $modal > 0 || $biaya > 0;
                                @endphp
                                <tr class="{{ $hasData ? 'hover:bg-slate-50/70' : 'opacity-40' }} transition-colors">
                                    <td class="py-2.5 px-3 font-bold text-slate-700">{{ $months[$m - 1] }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $markup > 0 ? 'text-blue-600' : 'text-slate-300' }}">Rp {{ number_format($markup, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $modal > 0 ? 'text-gede-600' : 'text-slate-300' }}">Rp {{ number_format($modal, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $labaKotor > 0 ? 'text-gede-600' : ($labaKotor < 0 ? 'text-rose-600' : 'text-slate-300') }}">Rp {{ number_format($labaKotor, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $biaya > 0 ? 'text-rose-500' : 'text-slate-300' }}">Rp {{ number_format($biaya, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $labaBersih > 0 ? 'text-gede-700' : ($labaBersih < 0 ? 'text-rose-700' : 'text-slate-300') }}">
                                        Rp {{ number_format($labaBersih, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @php
                                $totalLabaKotor  = $totalMonthMarkup - $totalMonthModal;
                                $totalLabaBersih = $totalLabaKotor - $totalMonthBiaya;
                            @endphp
                            <tr class="border-t-2 border-slate-200 bg-slate-50 font-black text-slate-800">
                                <td class="py-3 px-3 text-[11px] font-black uppercase tracking-wide">Total</td>
                                <td class="py-3 px-3 text-right text-[11px] text-blue-700">Rp {{ number_format($totalMonthMarkup, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-[11px] text-gede-700">Rp {{ number_format($totalMonthModal, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-[11px] {{ $totalLabaKotor >= 0 ? 'text-gede-700' : 'text-rose-700' }}">Rp {{ number_format($totalLabaKotor, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-[11px] text-rose-600">Rp {{ number_format($totalMonthBiaya, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-right text-[11px] {{ $totalLabaBersih >= 0 ? 'text-gede-700' : 'text-rose-700' }}">Rp {{ number_format($totalLabaBersih, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- ===================== RINCIAN PER BASECAMP ===================== --}}
            <div class="bg-white  border border-slate-100 p-6" id="revenue-basecamp">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-base font-black font-outfit text-slate-800">Rincian per Basecamp {{ $currentYear }}</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Perbandingan penjualan dan modal setiap mitra.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.reports.revenue') }}?year={{ $currentYear }}" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </a>
                        <button type="button" onclick="printRevenueBasecamp()" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-print"></i> Cetak
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto -mx-2">
                    <table class="w-full text-left border-collapse text-xs min-w-[500px]">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase tracking-wide">
                                <th class="py-2.5 px-3">Basecamp</th>
                                <th class="py-2.5 px-3 text-right">Penjualan <span class="text-[9px] font-normal normal-case text-gray-300">(Markup)</span></th>
                                <th class="py-2.5 px-3 text-right">Modal <span class="text-[9px] font-normal normal-case text-gray-300">(Basecamp)</span></th>
                                <th class="py-2.5 px-3 text-right">Laba</th>
                                <th class="py-2.5 px-3 text-right">Margin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @forelse($basecampFinance->sortByDesc('markup') as $item)
                                @php
                                    $labaTotal = $item->markup - $item->modal;
                                    $margin    = $item->markup > 0 ? round(($labaTotal / $item->markup) * 100, 1) : 0;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-2.5 px-3 font-semibold text-slate-700">{{ $item->basecamp_name }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-blue-600">Rp {{ number_format($item->markup, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-gede-600">Rp {{ number_format($item->modal, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $labaTotal >= 0 ? 'text-gede-600' : 'text-rose-600' }}">Rp {{ number_format($labaTotal, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <span class="inline-block  px-2 py-0.5 text-[9px] font-black {{ $margin >= 0 ? 'bg-gede-50 text-gede-700' : 'bg-rose-50 text-rose-700' }}">{{ $margin }}%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-[11px] text-slate-400 italic">Belum ada data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ===================== LAPORAN TAHUNAN ===================== --}}
            <div class="bg-white  border border-slate-100 p-6" id="revenue-yearly">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-base font-black font-outfit text-slate-800">Laporan Keuangan Tahunan</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Rekap keuangan historis per tahun.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.reports.revenue') }}" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </a>
                        <button type="button" onclick="printRevenueYearly()" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-print"></i> Cetak
                        </button>
                    </div>
                </div>
                @php $allYears = $yearlyMarkup->keys()->merge($yearlyRevenue->keys())->merge($yearlyExpenses->keys())->unique()->sort()->reverse(); @endphp
                @if($allYears->isNotEmpty())
                <div class="overflow-x-auto -mx-2">
                    <table class="w-full text-left border-collapse text-xs min-w-[600px]">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase tracking-wide">
                                <th class="py-2.5 px-3">Tahun</th>
                                <th class="py-2.5 px-3 text-right">Penjualan</th>
                                <th class="py-2.5 px-3 text-right">Modal</th>
                                <th class="py-2.5 px-3 text-right">Laba Kotor</th>
                                <th class="py-2.5 px-3 text-right">Biaya Op.</th>
                                <th class="py-2.5 px-3 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($allYears as $year)
                                @php
                                    $mUp  = (float) ($yearlyMarkup[$year] ?? 0);
                                    $mOd  = (float) ($yearlyRevenue[$year] ?? 0);
                                    $bOp  = (float) ($yearlyExpenses[$year] ?? 0);
                                    $lKotor = $mUp - $mOd;
                                    $lBersih = $lKotor - $bOp;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors {{ $year == $currentYear ? 'bg-gede-50/20' : '' }}">
                                    <td class="py-2.5 px-3 font-bold text-slate-700">
                                        {{ $year }}
                                        @if($year == $currentYear)<span class="ml-1.5  bg-gede-100 text-gede-700 text-[10px] font-black px-1.5 py-0.5">TAHUN INI</span>@endif
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-blue-600">Rp {{ number_format($mUp, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-gede-600">Rp {{ number_format($mOd, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $lKotor >= 0 ? 'text-gede-600' : 'text-rose-600' }}">Rp {{ number_format($lKotor, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $bOp > 0 ? 'text-rose-500' : 'text-slate-300' }}">Rp {{ number_format($bOp, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold {{ $lBersih >= 0 ? 'text-gede-700' : 'text-rose-700' }}">Rp {{ number_format($lBersih, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <div class=" border border-dashed border-slate-100 bg-slate-50/50 px-4 py-8 text-center text-[11px] text-slate-400">
                        <i class="fa-solid fa-circle-info text-lg text-gray-300 mb-2 block"></i>
                        Belum ada data tahunan tersedia.
                    </div>
                @endif
            </div>
            </div>

            <!-- Tab 4: Recent Bookings -->
            <div id="tab-content-bookings" class="tab-content space-y-6 hidden">

            {{-- ===================== DAFTAR BOOKING TERBARU ===================== --}}
            <div class="bg-white  border border-slate-100 p-6">
                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-base font-black font-outfit text-slate-800">Pemesanan Tiket Terbaru</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">Pantau 15 pesanan terbaru. Filter per basecamp untuk fokus review.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.bookings.all') }}" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-list"></i> Semua Booking
                        </a>
                        <a href="{{ route('admin.reports.bookings') }}" class="inline-flex items-center gap-1.5  border border-slate-200 bg-white px-3 py-2 text-[11px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all">
                            <i class="fa-solid fa-file-csv"></i> Export CSV
                        </a>
                    </div>
                </div>

                {{-- Filter Form --}}
                <form id="booking-filter-form" method="GET" action="{{ route('admin.dashboard') }}" class="mb-5 flex flex-wrap items-center gap-3">
                    <select name="basecamp_id" id="booking-basecamp-select" class="text-xs border border-slate-200  px-4 py-2.5 focus:ring-2 focus:ring-gede-300 focus:border-gede-400 outline-none bg-white min-w-[200px]">
                        <option value="">Semua Basecamp</option>
                        @foreach($basecampList as $bc)
                            <option value="{{ $bc->id }}" {{ request('basecamp_id') == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    @if(request('basecamp_id'))
                        <a href="{{ route('admin.dashboard') }}" class="text-xs text-rose-500 hover:text-rose-600 font-bold py-2">
                            <i class="fa-solid fa-xmark mr-1"></i> Reset
                        </a>
                    @endif
                    @if(request('basecamp_id'))
                        <div class="inline-flex items-center gap-1.5  bg-gede-50 border border-gede-100 px-3 py-1 text-[10px] font-bold text-gede-700">
                            <i class="fa-solid fa-filter text-[9px]"></i>
                            {{ optional($basecampList->firstWhere('id', (int) request('basecamp_id')))->name ?? 'Basecamp terpilih' }}
                        </div>
                    @endif
                </form>

                <div id="admin-booking-table">
                    @include('dashboard.admin._booking_table')
                </div>
            </div>
            </div>

            <!-- Tab 5: Live Monitoring Peta -->
            <div id="tab-content-tracking" class="tab-content space-y-6 hidden">
                <!-- Header Controls -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg border border-emerald-100">
                            <i class="fa-solid fa-satellite-dish animate-pulse"></i>
                        </div>
                        <div>
                            <h3 class="font-black text-slate-800 text-sm">Live GPS Monitoring Pendaki</h3>
                            <p class="text-slate-400 text-xs font-medium">Pemantauan lokasi real-time pendaki Gunung Gede</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                            <span class="text-slate-500 font-bold">Live Tracking</span>
                            <label class="toggle-switch !mb-0">
                                <input type="checkbox" id="liveTrackingToggle" {{ ($settings['live_tracking_enabled'] ?? '1') === '1' ? 'checked' : '' }} onchange="toggleLiveTracking(this)">
                                <div class="toggle-slider"></div>
                            </label>
                            <span id="liveTrackingStatusText" class="{{ ($settings['live_tracking_enabled'] ?? '1') === '1' ? 'text-emerald-700' : 'text-slate-400' }}">{{ ($settings['live_tracking_enabled'] ?? '1') === '1' ? 'AKTIF' : 'NONAKTIF' }}</span>
                        </div>
                        <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-black border border-emerald-200/60 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                            <span id="activeHikersCount">0</span> Pendaki Terpantau
                        </span>
                        <select id="webTrackingBasecampFilter" onchange="loadWebTrackingData()" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 bg-slate-50 focus:outline-none focus:border-emerald-500">
                            <option value="all">Semua Basecamp / Jalur</option>
                            @foreach($basecampList as $bc)
                                <option value="{{ $bc->id }}">{{ $bc->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="loadWebTrackingData()" class="px-3.5 py-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-rotate"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- Map & Side List Grid -->
                <div class="page-detail-grid">
                    <!-- Leaflet Interactive Map -->
                    <div class="page-detail-main relative">
                        <div id="adminLiveMap" class="w-full h-[580px] rounded-2xl border border-slate-200/90 shadow-sm z-0"></div>
                        <!-- Map Layer Switcher Floating Buttons -->
                        <div class="absolute top-4 right-4 z-[400] flex gap-2">
                            <button type="button" onclick="toggleWebMapLayer('sat')" id="btnLayerSat" class="px-3 py-1.5 bg-slate-900/90 hover:bg-slate-900 text-white text-xs font-black rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5">
                                <i class="fa-solid fa-globe"></i> Satelit
                            </button>
                            <button type="button" onclick="toggleWebMapLayer('vec')" id="btnLayerVec" class="px-3 py-1.5 bg-white/90 hover:bg-white text-slate-800 text-xs font-bold rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5">
                                <i class="fa-solid fa-map"></i> Peta Jalan
                            </button>
                        </div>
                    </div>

                    <!-- Active Hikers Side Panel -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm flex flex-col h-[580px]">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider">Daftar Pendaki Aktif</h4>
                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded">Auto-Refresh 15s</span>
                        </div>
                        <div id="webHikersList" class="flex-1 overflow-y-auto space-y-3 pr-1">
                            <!-- Populated via JS -->
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
function fetchHikers(date) {
    const container = document.getElementById('hikers-container');
    container.style.opacity = '0.5';
    fetch(`{{ route('admin.dashboard') }}?hikers_date=${date}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html'
        }
    })
    .then(res => res.text())
    .then(html => {
        container.innerHTML = html;
        container.style.opacity = '1';
    })
    .catch(err => {
        console.error(err);
        container.style.opacity = '1';
    });
}
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ========== TAB SWITCHING LOGIC ==========
window.switchTab = function(tabName) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    const targetContent = document.getElementById('tab-content-' + tabName);
    if (targetContent) targetContent.classList.remove('hidden');
    
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('border-gede-600', 'text-slate-800', 'font-black');
        btn.classList.add('border-transparent', 'text-slate-400', 'font-bold');
    });
    const activeBtn = document.getElementById('tab-btn-' + tabName);
    if (activeBtn) {
        activeBtn.classList.remove('border-transparent', 'text-slate-400', 'font-bold');
        activeBtn.classList.add('border-gede-600', 'text-slate-800', 'font-black');
    }
    localStorage.setItem('admin_active_tab', tabName);
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const urlTab = urlParams.get('tab');
    const savedTab = urlTab || localStorage.getItem('admin_active_tab') || 'overview';
    window.switchTab(savedTab);
});

// ========== MONTHLY CHART ==========
(function() {
    const ctx = document.getElementById('monthlyChart');
    if (!ctx) return;
    const labels   = {!! $chartLabels !!};
    const markup   = {!! $chartMarkup !!};
    const modal    = {!! $chartModal !!};
    const expenses = {!! $chartExpenses !!};
    const profit   = {!! $chartProfit !!};

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Penjualan',
                    data: markup,
                    backgroundColor: 'rgba(59,130,246,0.7)',
                    borderRadius: 6,
                    borderSkipped: false,
                    order: 2,
                },
                {
                    label: 'Modal',
                    data: modal,
                    backgroundColor: 'rgba(245,158,11,0.65)',
                    borderRadius: 6,
                    borderSkipped: false,
                    order: 3,
                },
                {
                    label: 'Biaya Op.',
                    data: expenses,
                    backgroundColor: 'rgba(244,63,94,0.55)',
                    borderRadius: 6,
                    borderSkipped: false,
                    order: 4,
                },
                {
                    label: 'Laba Bersih',
                    data: profit,
                    type: 'line',
                    borderColor: 'rgba(16,185,129,1)',
                    backgroundColor: 'rgba(16,185,129,0.1)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: '#10b981',
                    fill: true,
                    tension: 0.4,
                    order: 1,
                },
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ' ' + ctx.dataset.label + ': Rp ' + ctx.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                y: {
                    ticks: {
                        font: { size: 10 },
                        callback: v => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'jt' : v.toLocaleString('id-ID'))
                    },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                }
            }
        }
    });
})();

// ========== STATUS DONUT ==========
(function() {
    const ctx = document.getElementById('statusDonut');
    if (!ctx) return;
    @php
        $donutLabels = [];
        $donutData   = [];
        $donutColors = [];
        $colorMap = [
            'confirmed'           => '#10b981',
            'completed'           => '#0D9488',
            'menunggu_konfirmasi' => '#8b5cf6',
            'pending'             => '#f59e0b',
            'cancelled'           => '#fb7185',
            'ditolak'             => '#ef4444',
        ];
        $labelMap = [
            'confirmed'           => 'Lunas',
            'completed'           => 'Selesai',
            'menunggu_konfirmasi' => 'Menunggu',
            'pending'             => 'Pending',
            'cancelled'           => 'Batal',
            'ditolak'             => 'Ditolak',
        ];
        foreach ($bookingStatusCounts as $status => $count) {
            if ($count > 0) {
                $donutLabels[] = $labelMap[$status] ?? $status;
                $donutData[]   = $count;
                $donutColors[] = $colorMap[$status] ?? '#94a3b8';
            }
        }
    @endphp
    const labels = @json($donutLabels);
    const data   = @json($donutData);
    const colors = @json($donutColors);

    if (data.length === 0) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ' ' + ctx.label + ': ' + ctx.parsed + ' booking'
                    }
                }
            }
        }
    });
})();

// ========== AJAX LIVE FILTER BOOKING ==========
(function() {
    const select = document.getElementById('booking-basecamp-select');
    const form   = document.getElementById('booking-filter-form');
    const table  = document.getElementById('admin-booking-table');
    if (!select || !table) return;

    function fetchBookings(basecampId) {
        const url = form.action + (basecampId ? '?basecamp_id=' + basecampId : '');
        table.style.opacity = '0.5';
        table.style.pointerEvents = 'none';
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.text())
        .then(html => {
            table.innerHTML = html;
            table.style.opacity = '1';
            table.style.pointerEvents = '';
        })
        .catch(() => {
            table.style.opacity = '1';
            table.style.pointerEvents = '';
        });
    }

    select.addEventListener('change', function() {
        fetchBookings(this.value);
        // Update URL without reload
        const url = new URL(window.location.href);
        if (this.value) url.searchParams.set('basecamp_id', this.value);
        else url.searchParams.delete('basecamp_id');
        window.history.replaceState({}, '', url);
    });

    // Prevent full page reload on form submit when JS is active
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        fetchBookings(select.value);
        const url = new URL(window.location.href);
        if (select.value) url.searchParams.set('basecamp_id', select.value);
        else url.searchParams.delete('basecamp_id');
        window.history.replaceState({}, '', url);
    });
})();

// ========== PRINT HELPERS ==========
function buildPrintWindow(tableId, titleId) {
    const table = document.querySelector('#' + tableId + ' table');
    const titleEl = document.querySelector('#' + titleId + ' h2');
    if (!table) return;
    const win = window.open('', '', 'width=960,height=720');
    if (!win) return;
    win.document.write('<html><head><title>' + (titleEl ? titleEl.innerText : 'Laporan') + '</title>');
    win.document.write('<style>');
    win.document.write('body{font-family:Arial,sans-serif;padding:32px;color:#1e293b;}');
    win.document.write('h2{font-size:16px;margin-bottom:4px;}');
    win.document.write('.date{color:#94a3b8;font-size:11px;margin-bottom:20px;}');
    win.document.write('table{width:100%;border-collapse:collapse;}');
    win.document.write('th,td{padding:9px 12px;text-align:left;border-bottom:1px solid #e2e8f0;font-size:12px;}');
    win.document.write('th{background:#f8fafc;font-size:10px;text-transform:uppercase;color:#64748b;font-weight:800;}');
    win.document.write('tfoot td{background:#f1f5f9;font-weight:800;}');
    win.document.write('.text-right{text-align:right;}');
    win.document.write('.text-gede-700{color:#012417!important;}');
    win.document.write('.text-gede-600{color:#012417!important;}');
    win.document.write('.text-amber-700{color:#b45309!important;}');
    win.document.write('.text-red-600{color:#dc2626!important;}');
    win.document.write('.text-emerald-600{color:#059669!important;}');
    win.document.write('.text-gray-300{color:#d1d5db!important;}');
    win.document.write('.text-gray-400{color:#9ca3af!important;}');
    win.document.write('.text-slate-400{color:#9ca3af!important;}');
    win.document.write('.text-slate-500{color:#6b7280!important;}');
    win.document.write('.font-bold,.fw-bold{font-weight:700!important;}');
    win.document.write('.font-semibold{font-weight:600!important;}');
    win.document.write('.font-extrabold,.font-black{font-weight:800!important;}');
    win.document.write('.text-xs{font-size:12px!important;}');
    win.document.write('.text-sm{font-size:13px!important;}');
    win.document.write('</style></head><body>');
    win.document.write('<h2>' + (titleEl ? titleEl.innerText : 'Laporan') + '</h2>');
    win.document.write('<div class="date">Dicetak: ' + new Date().toLocaleDateString('id-ID', {year:'numeric',month:'long',day:'numeric'}) + '</div>');
    win.document.write(table.outerHTML);
    win.document.write('</body></html>');
    win.document.close();
    setTimeout(() => win.print(), 400);
}
function printRevenueReport()  { buildPrintWindow('revenue-report',  'revenue-report'); }
function printRevenueBasecamp(){ buildPrintWindow('revenue-basecamp','revenue-basecamp'); }
function printRevenueYearly()  { buildPrintWindow('revenue-yearly',  'revenue-yearly'); }

// ========== WEB LIVE TRACKING MAP ENGINE ==========
(function() {
    let map = null;
    let satLayer = null;
    let vecLayer = null;
    let markersMap = {};

    window.clearMapMarkers = function() {
        Object.keys(markersMap).forEach(id => {
            if (map) map.removeLayer(markersMap[id]);
        });
        markersMap = {};
        const activeCountEl = document.getElementById('activeHikersCount');
        if (activeCountEl) activeCountEl.innerText = '0';
    };
    let pollTimer = null;

    function initWebTrackingMap() {
        if (map) return;
        const container = document.getElementById('adminLiveMap');
        if (!container) return;

        if (typeof L === 'undefined') return;

        vecLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        });

        satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri'
        });

        map = L.map('adminLiveMap', {
            center: [-6.78, 106.98],
            zoom: 13,
            layers: [satLayer]
        });

        loadWebTrackingData();
        pollTimer = setInterval(loadWebTrackingData, 15000);
    }

    window.toggleWebMapLayer = function(type) {
        if (!map) return;
        if (type === 'sat') {
            map.removeLayer(vecLayer);
            map.addLayer(satLayer);
            document.getElementById('btnLayerSat').className = 'px-3 py-1.5 bg-slate-900/90 text-white text-xs font-black rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5';
            document.getElementById('btnLayerVec').className = 'px-3 py-1.5 bg-white/90 text-slate-800 text-xs font-bold rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5';
        } else {
            map.removeLayer(satLayer);
            map.addLayer(vecLayer);
            document.getElementById('btnLayerVec').className = 'px-3 py-1.5 bg-slate-900/90 text-white text-xs font-black rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5';
            document.getElementById('btnLayerSat').className = 'px-3 py-1.5 bg-white/90 text-slate-800 text-xs font-bold rounded-xl shadow-md backdrop-blur transition flex items-center gap-1.5';
        }
    };

    window.loadWebTrackingData = function() {
        const bcSelect = document.getElementById('webTrackingBasecampFilter');
        const bcId = bcSelect ? bcSelect.value : 'all';
        const url = '{{ route("admin.tracking.live") }}?basecamp_id=' + bcId;

        fetch(url)
            .then(res => res.json())
            .then(res => {
                if (!res.success) return;
                const bookings = res.data || [];
                updateMapMarkers(bookings);
                updateHikersList(bookings);
                if (res.disabled) {
                    document.getElementById('webHikersList').innerHTML =
                        '<div class="text-center text-slate-400 text-xs font-bold py-8">Live tracking sedang dinonaktifkan.</div>';
                }
            })
            .catch(err => console.log('Tracking fetch err:', err));
    };

    window.toggleLiveTracking = function(cb) {
        const enabled = cb.checked ? '1' : '0';
        const statusText = document.getElementById('liveTrackingStatusText');

        fetch('{{ route("admin.tracking.toggle") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ enabled: enabled }),
        })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    statusText.textContent = res.enabled ? 'AKTIF' : 'NONAKTIF';
                    statusText.className = res.enabled ? 'text-emerald-700' : 'text-slate-400';
                    if (!res.enabled) {
                        if (window.clearMapMarkers) window.clearMapMarkers();
                        document.getElementById('webHikersList').innerHTML =
                            '<div class="text-center text-slate-400 text-xs font-bold py-8">Live tracking sedang dinonaktifkan.</div>';
                    } else {
                        window.loadWebTrackingData();
                    }
                }
            })
            .catch(() => {
                cb.checked = !cb.checked;
            });
    };

    function updateMapMarkers(bookings) {
        if (!map) return;
        const bounds = [];

        bookings.forEach(b => {
            if (!b.last_location || !b.last_location.lat || !b.last_location.lng) return;
            const lat = b.last_location.lat;
            const lng = b.last_location.lng;
            bounds.push([lat, lng]);

            const popupContent = `
                <div style="font-family: sans-serif; min-width: 190px; padding: 4px;">
                    <div style="font-weight: 900; color: #012d1d; font-size: 13.5px; margin-bottom: 2px;">${b.hiker_name}</div>
                    <div style="font-size: 10px; font-weight: 800; color: #0d9488; margin-bottom: 8px;">${b.booking_code} � ${b.basecamp_name}</div>
                    <div style="font-size: 11px; color: #334155; margin-bottom: 3px;">?? Ketinggian: <b>${b.last_location.alt || 0} mdpl</b></div>
                    <div style="font-size: 11px; color: #334155; margin-bottom: 3px;">? Kecepatan: <b>${(b.last_location.speed || 0).toFixed(1)} m/s</b></div>
                    <div style="font-size: 11px; color: #334155; margin-bottom: 4px;">?? No HP: <b>${b.hiker_phone}</b></div>
                    <div style="font-size: 9.5px; color: #64748b; margin-top: 6px; border-top: 1px solid #e2e8f0; padding-top: 4px;">?? Last Update: ${b.last_location.updated_at}</div>
                </div>
            `;

            if (markersMap[b.booking_id]) {
                markersMap[b.booking_id].setLatLng([lat, lng]);
                markersMap[b.booking_id].getPopup().setContent(popupContent);
            } else {
                const customIcon = L.divIcon({
                    className: 'custom-hiker-marker',
                    html: `
                        <div style="background: #012d1d; border: 2.5px solid #10b981; color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.35);">
                            <i class="fa-solid fa-person-hiking" style="font-size: 17px; color: #ccfbf1;"></i>
                        </div>
                    `,
                    iconSize: [36, 36],
                    iconAnchor: [18, 18]
                });
                const marker = L.marker([lat, lng], { icon: customIcon }).addTo(map).bindPopup(popupContent);
                markersMap[b.booking_id] = marker;
            }
        });

        const activeCountEl = document.getElementById('activeHikersCount');
        if (activeCountEl) activeCountEl.innerText = bounds.length;

        if (bounds.length > 0 && !map._userHasPanned) {
            map.fitBounds(bounds, { padding: [50, 50] });
        }
    }

    function updateHikersList(bookings) {
        const container = document.getElementById('webHikersList');
        if (!container) return;

        if (bookings.length === 0) {
            container.innerHTML = `
                <div class="text-center py-16 text-slate-400 text-xs">
                    <i class="fa-solid fa-map-location-dot text-4xl mb-3 block opacity-30"></i>
                    Belum ada pendaki aktif yang melakukan live tracking.
                </div>
            `;
            return;
        }

        let html = '';
        bookings.forEach(b => {
            const hasLoc = b.last_location && b.last_location.lat;
            html += `
                <div onclick="focusHikerMarker(${b.booking_id}, ${hasLoc ? b.last_location.lat : null}, ${hasLoc ? b.last_location.lng : null})" class="p-3.5 bg-slate-50 hover:bg-emerald-50/70 rounded-xl border border-slate-200/60 transition cursor-pointer group">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-black text-slate-800 text-xs group-hover:text-emerald-900 transition">${b.hiker_name}</span>
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9.5px] font-black">${b.booking_code}</span>
                    </div>
                    <div class="text-[10.5px] font-bold text-slate-500 mb-2">
                        ?? ${b.basecamp_name} (${b.trail_name})
                    </div>
                    ${hasLoc ? `
                        <div class="grid grid-cols-2 gap-1 text-[10px] text-slate-600 bg-white p-2 rounded-lg border border-slate-200/50 shadow-2xs">
                            <div>?? <b>${b.last_location.alt || 0} mdpl</b></div>
                            <div>? <b>${(b.last_location.speed || 0).toFixed(1)} m/s</b></div>
                            <div class="col-span-2 text-[9px] text-slate-400 mt-1 pt-1 border-t border-slate-100">?? ${b.last_location.updated_at}</div>
                        </div>
                    ` : `
                        <div class="text-[10px] text-amber-600 font-medium">?? Sinyal GPS belum diterima</div>
                    `}
                </div>
            `;
        });
        container.innerHTML = html;
    }

    window.focusHikerMarker = function(bookingId, lat, lng) {
        if (!map || !lat || !lng) return;
        map._userHasPanned = true;
        map.setView([lat, lng], 16);
        if (markersMap[bookingId]) {
            markersMap[bookingId].openPopup();
        }
    };

    // Hook into switchTab
    const originalSwitchTab = window.switchTab;
    window.switchTab = function(tabName) {
        originalSwitchTab(tabName);
        if (tabName === 'tracking') {
            setTimeout(() => {
                initWebTrackingMap();
                if (map) map.invalidateSize();
            }, 500);
        }
    };

    // Also try to init immediately if tracking tab is already visible
    document.addEventListener('DOMContentLoaded', function() {
        const activeTab = document.getElementById('tab-content-tracking');
        if (activeTab && !activeTab.classList.contains('hidden')) {
            setTimeout(function() {
                initWebTrackingMap();
                if (map) map.invalidateSize();
            }, 500);
        }
    });
})();
</script>
@endpush
@endsection
