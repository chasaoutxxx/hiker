@extends('layouts.app')

@section('title', 'Partner Dashboard - ' . $basecamp->name)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Dashboard Content -->
        <div class="admin-main-col space-y-6">

            <!-- Welcome Banner -->
            <div class="rounded-[32px] bg-gradient-to-r from-gede-600 to-gede-500 p-6 sm:p-8 text-white shadow-xl shadow-gede-900/10 relative overflow-hidden">
                <div class="absolute inset-0 pointer-events-none opacity-20">
                    <div class="absolute -top-10 -right-10 w-48 h-48 bg-gede-400 blur-[80px]"></div>
                    <div class="absolute bottom-0 left-0 w-64 h-32 bg-gede-300 blur-[100px]"></div>
                </div>
                <div class="relative z-10 flex flex-col xl:flex-row xl:items-start xl:justify-between gap-6">
                    <div class="max-w-2xl">
                        <div class="inline-flex items-center gap-2  border border-white/20 bg-white/10 px-3 py-1 text-[10px] font-black uppercase tracking-[0.18em] backdrop-blur-sm">
                            <span class="h-2 w-2  bg-gede-400 animate-pulse"></span>
                            {{ $basecamp->name }}
                        </div>
                        <h1 class="mt-4 text-2xl sm:text-3xl font-black font-outfit leading-tight text-white">
                            Selamat datang, {{ Auth::user()->name }}
                        </h1>
                        <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/80">
                            Pantau kedatangan, konfirmasi pembayaran, kelola kuota � semua operasional basecamp dari satu halaman.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 min-w-fit">
                        <a href="{{ route('basecamp.bookings') }}" class=" bg-white px-4 py-3 text-xs font-black text-gede-700 shadow-md hover:bg-gede-50 hover:scale-[1.03] active:scale-[0.97] transition-all duration-200 flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-ticket"></i> Daftar Booking
                        </a>
                        <a href="{{ route('basecamp.quota') }}" class=" border border-white/25 bg-white/10 px-4 py-3 text-xs font-black text-white hover:bg-white/20 hover:scale-[1.03] active:scale-[0.97] transition-all duration-200 flex items-center justify-center gap-1.5 backdrop-blur-sm">
                            <i class="fa-solid fa-calendar-check"></i> Kelola Kuota
                        </a>
                    </div>
                </div>

                <!-- 4 Stat Cards inside Banner -->
                <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3.5 relative z-10">
                    <div class=" border border-white/10 bg-white/5 p-4 backdrop-blur-sm hover:bg-white/10 transition-all duration-300">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] font-bold text-white/70">Kedatangan Hari Ini</span>
                            <div class="w-7 h-7  bg-sky-500/10 flex items-center justify-center">
                                <i class="fa-solid fa-person-walking text-sky-300 text-xs"></i>
                            </div>
                        </div>
                        <div class="mt-2 text-2xl font-black font-outfit text-white tracking-tight">{{ $todayArrivals->count() }}</div>
                        <div class="mt-0.5 text-[10px] text-white/70">{{ $todayCheckIns }} / {{ $totalTodayTickets }} check-in</div>
                    </div>
                    <div class=" border border-white/10 bg-white/5 p-4 backdrop-blur-sm hover:bg-white/10 transition-all duration-300">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] font-bold text-white/70">Menunggu Konfirmasi</span>
                            <div class="w-7 h-7  bg-purple-500/10 flex items-center justify-center">
                                <i class="fa-solid fa-hourglass-half text-purple-300 text-xs"></i>
                            </div>
                        </div>
                        <div class="mt-2 text-2xl font-black font-outfit text-white tracking-tight">{{ $pendingConfirmations }}</div>
                        <div class="mt-0.5 text-[10px] text-white/70">butuh verifikasi</div>
                    </div>
                    <div class=" border border-white/10 bg-white/5 p-4 backdrop-blur-sm hover:bg-white/10 transition-all duration-300">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] font-bold text-white/70">Booking Aktif</span>
                            <div class="w-7 h-7  bg-gede-500/10 flex items-center justify-center">
                                <i class="fa-solid fa-flag-checkered text-gede-300 text-xs"></i>
                            </div>
                        </div>
                        <div class="mt-2 text-2xl font-black font-outfit text-white tracking-tight">{{ $activeBookings }}</div>
                        <div class="mt-0.5 text-[10px] text-white/70">confirmed + selesai</div>
                    </div>
                    <div class=" border border-white/10 bg-white/5 p-4 backdrop-blur-sm hover:bg-white/10 transition-all duration-300">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[11px] font-bold text-white/70">Pendapatan Bulan Ini</span>
                            <div class="w-7 h-7  bg-amber-500/10 flex items-center justify-center">
                                <i class="fa-solid fa-wallet text-amber-300 text-xs"></i>
                            </div>
                        </div>
                        <div class="mt-2 text-lg font-black font-outfit text-white tracking-tight">Rp {{ number_format($monthlyRevenue->sum(), 0, ',', '.') }}</div>
                        <div class="mt-0.5 text-[10px] text-white/70">{{ $activePackages }} paket aktif</div>
                    </div>
                </div>
            </div>

            <!-- Kuota Hari Ini -->
            @php
                $quotaPercent = $quotaLimit > 0 ? min(100, round(($quotaUsed / $quotaLimit) * 100)) : 0;
                $remainingSlots = max(0, $quotaLimit - $quotaUsed);
                $quotaColorClass = $quotaPercent >= 90 ? 'bg-red-600' : ($quotaPercent >= 70 ? 'bg-amber-500' : 'bg-gede-600');
                $textColorClass = $quotaPercent >= 90 ? 'text-red-600' : ($quotaPercent >= 70 ? 'text-amber-600' : 'text-gede-600');
            @endphp
            <div class="bg-white border border-slate-100 p-6 rounded-2xl shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-signal text-gede-600"></i>
                        Status Kuota Hari Ini
                    </h2>
                    <span class="text-xs font-bold {{ $textColorClass }}">
                        {{ $quotaUsed }} / {{ $quotaLimit }} Pendaki
                    </span>
                </div>

                <div class="flex items-center justify-center gap-2 py-3 text-slate-700">
                    <span class="font-bold text-slate-300 select-none text-xl">[</span>
                    
                    <!-- Progress Bar Container -->
                    <div class="w-48 bg-slate-100 h-6 rounded-md overflow-hidden relative border border-slate-200/50 flex-grow max-w-xs">
                        <div class="h-full {{ $quotaColorClass }} transition-all duration-500 flex items-center justify-end pr-2" style="width: {{ $quotaPercent }}%">
                            @if($quotaPercent >= 15)
                                <span class="text-[11px] font-black text-white leading-none font-outfit">{{ $quotaUsed }}</span>
                            @endif
                        </div>
                        @if($quotaPercent < 15)
                            <div class="absolute inset-0 flex items-center pl-2">
                                <span class="text-[11px] font-black text-slate-500 leading-none font-outfit">{{ $quotaUsed }}</span>
                            </div>
                        @endif
                    </div>
                    
                    <!-- Hiker Icon -->
                    <div class="flex items-center shrink-0 ml-1 text-slate-800">
                        <i class="fa-solid fa-person-hiking text-base"></i>
                    </div>
                    
                    <span class="font-bold text-slate-300 select-none text-xl">]</span>
                </div>

                <div class="text-center mt-2">
                    <p class="text-xs font-bold text-slate-700">
                        {{ $remainingSlots }} Slot Tersedia 
                        @if($remainingSlots > 0)
                            <span class="text-gede-600 font-extrabold animate-pulse">(Amankan Segera!)</span>
                        @else
                            <span class="text-red-500 font-extrabold">(Penuh!)</span>
                        @endif
                    </p>
                    <div class="flex justify-between mt-4 pt-3 border-t border-slate-100">
                        <span class="text-[10px] text-slate-400 font-medium">{{ $quotaPercent }}% terisi</span>
                        <a href="{{ route('basecamp.quota') }}" class="text-[10px] text-gede-600 font-bold hover:underline flex items-center gap-1">
                            Atur Kuota <i class="fa-solid fa-arrow-right text-[8px]"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Aksi Cepat -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <a href="{{ route('basecamp.bookings') }}" class="bg-white  border border-slate-100 p-4 hover:border-gede-300 hover:shadow-lg hover:shadow-gede-100/30 transition-all duration-300 group">
                    <div class="w-10 h-10  bg-gede-50 text-gede-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-ticket text-sm"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-800">Daftar Booking</div>
                    <div class="text-[10px] text-slate-400 mt-1">Kelola pesanan masuk</div>
                </a>
                <a href="{{ route('basecamp.booking.reschedule-requests') }}" class="bg-white  border border-slate-100 p-4 hover:border-amber-300 hover:shadow-lg hover:shadow-amber-100/30 transition-all duration-300 group relative">
                    <div class="w-10 h-10  bg-amber-50 text-amber-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-calendar-clock text-sm"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-800">Reschedule</div>
                    <div class="text-[10px] text-slate-400 mt-1">Permintaan jadwal ulang</div>
                    @if($pendingReschedules > 0)
                        <span class="absolute -top-1.5 -right-1.5 bg-red-500 text-white text-[9px] font-black px-1.5 py-0.5  min-w-[18px] text-center">{{ $pendingReschedules }}</span>
                    @endif
                </a>
                <a href="{{ route('basecamp.quota') }}" class="bg-white  border border-slate-100 p-4 hover:border-gede-300 hover:shadow-lg hover:shadow-gede-100/30 transition-all duration-300 group">
                    <div class="w-10 h-10  bg-gede-50 text-gede-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-calendar-check text-sm"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-800">Kelola Kuota</div>
                    <div class="text-[10px] text-slate-400 mt-1">Atur slot pendakian</div>
                </a>
                <a href="{{ route('basecamp.rental-items.index') }}" class="bg-white  border border-slate-100 p-4 hover:border-gede-300 hover:shadow-lg hover:shadow-gede-100/30 transition-all duration-300 group">
                    <div class="w-10 h-10  bg-amber-50 text-amber-600 flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-toolbox text-sm"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-800">Alat Sewa</div>
                    <div class="text-[10px] text-slate-400 mt-1">Kelola perlengkapan sewa</div>
                </a>
            </div>

            @php
                $lowStockItems = $basecamp->rentalItems()->where('is_active', true)->where('stock', '<=', 3)->get();
            @endphp

            @if($lowStockItems->isNotEmpty())
            <div class="bg-amber-50 border border-amber-200 p-4">
                <div class="flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm"></i>
                    <h3 class="text-xs font-bold text-amber-800">Stok Alat Sewa Menipis</h3>
                </div>
                <div class="space-y-1.5">
                    @foreach($lowStockItems as $item)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-amber-700">{{ $item->name }}</span>
                        <span class="font-bold text-amber-800 {{ $item->stock == 0 ? 'text-red-600' : '' }}">Sisa {{ $item->stock }}</span>
                    </div>
                    @endforeach
                </div>
                <a href="{{ route('basecamp.rental-items.index') }}" class="mt-2 inline-block text-[10px] font-bold text-amber-700 hover:text-amber-800 underline">Kelola Stok &rarr;</a>
            </div>
            @endif

            <!-- Kedatangan Hari Ini -->
            <div class="bg-white  border border-slate-100 p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-users-line text-gede-accent"></i>
                        Kedatangan Hari Ini ({{ now()->format('d M Y') }})
                    </h2>
                    <span class="text-[10px] font-bold bg-gede-50 text-gede-700 px-3 py-1 ">{{ $todayArrivals->count() }} rombongan</span>
                </div>

                @if($todayArrivals->isEmpty())
                    <div class="text-center py-8">
                        <i class="fa-solid fa-calendar-day text-3xl text-gray-200 mb-3"></i>
                        <p class="text-sm text-slate-400">Tidak ada kedatangan terjadwal hari ini.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($todayArrivals as $booking)
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4  border border-slate-100 hover:border-gede-200 hover:bg-gede-50/20 transition">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <strong class="text-sm font-bold text-gede-700">{{ $booking->booking_code }}</strong>
                                        @if($booking->source === 'mobile')
                                            <span class="bg-sky-100 text-sky-700 text-[9px] font-black px-1.5 py-0.5 rounded uppercase">APP</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded uppercase">WEB</span>
                                        @endif
                                        <span class="text-xs text-slate-400">|</span>
                                        <span class="text-xs font-semibold text-slate-600">{{ $booking->user->name }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        <span class="text-[10px] bg-slate-100 text-slate-500 font-semibold px-2 py-0.5 ">{{ $booking->package->name }}</span>
                                        <span class="text-[10px] bg-slate-100 text-slate-500 font-semibold px-2 py-0.5 ">{{ $booking->members_count }} pendaki</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('basecamp.booking.show', $booking->id) }}" class="text-[10px] text-gede-600 font-bold hover:underline px-3 py-1.5">
                                        Detail
                                    </a>
                                    @php
                                        $uncheckedTickets = $booking->tickets->where('status', '!=', 'checked_in');
                                    @endphp
                                    @if($uncheckedTickets->isNotEmpty())
                                        @foreach($uncheckedTickets as $ticket)
                                            <form action="{{ route('basecamp.ticket.checkin') }}" method="POST" class="inline m-0 p-0">
                                                @csrf
                                                <input type="hidden" name="ticket_code" value="{{ $ticket->ticket_code }}">
                                                <button type="submit" class="text-[10px] bg-gede-600 hover:bg-gede-500 text-white font-bold px-3 py-1.5  transition flex items-center gap-1">
                                                    <i class="fa-solid fa-person-walking"></i> Check-In
                                                </button>
                                            </form>
                                        @endforeach
                                    @else
                                        <span class="text-[10px] text-gede-600 font-bold bg-gede-50 px-3 py-1.5 ">Sudah Check-In</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Booking Terbaru -->
            @if($recentBookings->isNotEmpty())
            <div class="bg-white  border border-slate-100 p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-gede-accent"></i>
                        Booking Terbaru
                    </h2>
                    <a href="{{ route('basecamp.bookings') }}" class="text-[10px] text-gede-600 font-bold hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="space-y-2">
                    @foreach($recentBookings as $b)
                        @php
                            $statusLabel = match($b->status) {
                                'confirmed' => ['Aktif', 'bg-gede-100 text-gede-700'],
                                'completed' => ['Selesai', 'bg-slate-100 text-slate-600'],
                                'pending' => ['Pending', 'bg-gede-100 text-amber-700'],
                                'menunggu_konfirmasi' => ['Menunggu', 'bg-purple-100 text-purple-700'],
                                'cancelled' => ['Batal', 'bg-rose-100 text-rose-700'],
                                default => [str($b->status)->title(), 'bg-slate-100 text-slate-600'],
                            };
                        @endphp
                        <a href="{{ route('basecamp.booking.show', $b->id) }}" class="flex items-center justify-between p-3  hover:bg-slate-50 transition gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8  bg-gede-50 text-gede-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-receipt text-[10px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-800 truncate">{{ $b->booking_code }}
                                        @if($b->source === 'mobile')
                                            <span class="bg-sky-100 text-sky-700 text-[9px] font-black px-1.5 py-0.5 rounded uppercase">APP</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded uppercase">WEB</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] text-slate-400 truncate">{{ $b->user->name }} &bull; {{ $b->members_count }} org</div>
                                </div>
                            </div>
                            <span class="text-[9px] font-bold px-2 py-1  shrink-0 {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Check-In Form -->
            <div class="bg-white  border border-slate-100 p-6">
                <h2 class="text-base font-black font-outfit text-slate-800 mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-qrcode text-gede-accent"></i>
                    Check-In Pendaki
                </h2>
                <p class="text-xs text-slate-400 mb-4">Scan atau masukkan kode e-tiket untuk verifikasi kedatangan.</p>
                <form action="{{ route('basecamp.ticket.checkin') }}" method="POST" class="flex gap-3 max-w-md">
                    @csrf
                    <input type="text" name="ticket_code" required placeholder="Kode Tiket: TKT-XXXXXXXXXX"
                        class="flex-grow  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm py-2.5 px-4 text-sm text-slate-700 bg-white">
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5  shadow-md transition duration-200 text-sm flex items-center gap-1.5">
                        <i class="fa-solid fa-person-walking"></i> Check-In
                    </button>
                </form>
            </div>

            <!-- Pendapatan Bulanan -->
            @php $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; @endphp

            <!-- Ringkasan Pendapatan: Total + Rincian Paket/Sewa -->
            <div class="bg-white border border-slate-100 p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-wallet text-gede-accent"></i>
                        Ringkasan Pendapatan
                    </h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="border border-slate-100 bg-gradient-to-br from-gede-600 to-gede-700 p-5">
                        <span class="text-[10px] font-black text-white/70 uppercase tracking-wider">Total Pendapatan</span>
                        <div class="mt-2 text-xl font-black font-outfit text-white">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                        <div class="mt-0.5 text-[10px] text-white/70">{{ $totalBookings }} booking</div>
                    </div>
                    <div class="border border-slate-100 p-5">
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Dari Paket Pendakian</span>
                        <div class="mt-2 text-xl font-black font-outfit text-gede-700">Rp {{ number_format($totalPackageRevenue, 0, ',', '.') }}</div>
                        <div class="mt-0.5 text-[10px] text-slate-400">harga paket × pendaki</div>
                    </div>
                    <div class="border border-slate-100 p-5">
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Dari Sewa Alat</span>
                        <div class="mt-2 text-xl font-black font-outfit text-teal-600">Rp {{ number_format($totalRentalRevenue, 0, ',', '.') }}</div>
                        <div class="mt-0.5 text-[10px] text-slate-400">hak penuh basecamp</div>
                    </div>
                </div>
            </div>

            <div id="revenue-monthly" class="bg-white  border border-slate-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-calendar-days text-gede-accent"></i>
                        Pendapatan Bulanan {{ $currentYear }}
                    </h2>
                    <button type="button" onclick="printRevenueMonthly()" class="border border-slate-200 hover:border-gede-400 text-slate-400 hover:text-gede-600 py-1.5 px-3  transition text-[10px] font-bold flex items-center gap-1.5 bg-white shadow-sm">
                        <i class="fa-solid fa-print"></i> Cetak
                    </button>
                </div>
                <div class="home-halves-grid">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase">
                                    <th class="py-2.5 px-3">Bulan</th>
                                    <th class="py-2.5 px-3 text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-slate-500">
                                @foreach(range(1, 6) as $m)
                                    @php $total = $monthlyRevenue[$m] ?? 0; @endphp
                                    <tr class="{{ $total > 0 ? 'hover:bg-slate-50/50' : 'text-gray-300' }}">
                                        <td class="py-2 px-3 text-xs font-semibold">{{ $months[$m - 1] }}</td>
                                        <td class="py-2 px-3 text-right text-xs font-bold {{ $total > 0 ? 'text-gede-700' : '' }}">
                                            Rp {{ number_format($total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase">
                                    <th class="py-2.5 px-3">Bulan</th>
                                    <th class="py-2.5 px-3 text-right">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-slate-500">
                                @foreach(range(7, 12) as $m)
                                    @php $total = $monthlyRevenue[$m] ?? 0; @endphp
                                    <tr class="{{ $total > 0 ? 'hover:bg-slate-50/50' : 'text-gray-300' }}">
                                        <td class="py-2 px-3 text-xs font-semibold">{{ $months[$m - 1] }}</td>
                                        <td class="py-2 px-3 text-right text-xs font-bold {{ $total > 0 ? 'text-gede-700' : '' }}">
                                            Rp {{ number_format($total, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

@push('scripts')
<script>
function printRevenueMonthly() {
    var title = document.querySelector('#revenue-monthly h2').innerText;
    var tables = document.querySelectorAll('#revenue-monthly table');
    if (!tables.length) return;
    if (tables.length === 1) {
        printTable(tables[0], title);
        return;
    }
    var rows = '';
    for (var i = 0; i < tables.length; i++) {
        var tbody = tables[i].querySelector('tbody');
        if (tbody) rows += tbody.innerHTML;
    }
    var table = tables[0].cloneNode(true);
    var targetBody = table.querySelector('tbody');
    if (targetBody) targetBody.innerHTML = rows;
    printTable(table, title);
}
function printTable(table, title) {
    if (!table) return;
    var win = window.open('', '', 'width=900,height=700');
    if (!win) return;
    win.document.write('<html><head><title>' + title + '</title>');
    win.document.write('<style>');
    win.document.write('body{font-family:Arial,sans-serif;padding:40px;color:#333;}');
    win.document.write('h2{margin-bottom:6px;font-size:18px;}');
    win.document.write('.date{color:#888;font-size:12px;margin-bottom:20px;}');
    win.document.write('table{width:100%;border-collapse:collapse;margin-top:10px;}');
    win.document.write('th,td{padding:10px 14px;text-align:left;border-bottom:1px solid #ddd;font-size:13px;}');
    win.document.write('th{background:#f5f5f5;font-size:11px;text-transform:uppercase;color:#666;font-weight:800;}');
    win.document.write('td{color:#333;}.text-right{text-align:right!important;}');
    win.document.write('.font-bold,.fw-bold{font-weight:700!important;}');
    win.document.write('.font-semibold{font-weight:600!important;}');
    win.document.write('.text-xs{font-size:12px!important;}');
    win.document.write('.text-gede-700{color:#012417!important;}');
    win.document.write('.text-amber-700{color:#b45309!important;}');
    win.document.write('.text-red-600{color:#dc2626!important;}');
    win.document.write('.text-gray-300{color:#d1d5db!important;}');
    win.document.write('.text-slate-400{color:#9ca3af!important;}');
    win.document.write('.text-slate-500{color:#6b7280!important;}');
    win.document.write('</style>');
    win.document.write('</head><body>');
    win.document.write('<h2>' + title + '</h2>');
    win.document.write('<div class="date">Dicetak: ' + new Date().toLocaleDateString('id-ID', {year:'numeric',month:'long',day:'numeric'}) + '</div>');
    win.document.write(table.outerHTML);
    win.document.write('</body></html>');
    win.document.close();
    setTimeout(function() { win.print(); }, 500);
}
</script>
@endpush
@endsection