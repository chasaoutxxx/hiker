@extends('layouts.app')

@section('title', 'Dashboard Pendaki - Gede Booking')

@section('content')
<div class="min-h-screen bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8">
        <div class="dash-layout-grid">

            <x-dashboard-sidebar sidebar="dashboard.user.sidebar" col-class="dash-sidebar-col" />

            <!-- Main Content -->
            <div class="dash-main-col space-y-5">
            <!-- Stats Cards -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 lg:gap-4">
                <div class="stat-card flex items-center gap-3">
                    <div class="w-10 h-10 bg-gede-50 flex items-center justify-center shrink-0" style="border-radius: 8px;">
                        <i class="fa-solid fa-ticket text-gede-700" style="font-size: 1rem; color: #012417;"></i>
                    </div>
                    <div>
                        <span class="stat-card-value text-xl">{{ $totalBookings }}</span>
                        <p class="stat-card-label">Total</p>
                    </div>
                </div>
                <div class="stat-card flex items-center gap-3">
                    <div class="w-10 h-10 bg-amber-50 flex items-center justify-center shrink-0" style="border-radius: 8px;">
                        <i class="fa-solid fa-hourglass-half text-amber-600" style="font-size: 1rem; color: #14532d;"></i>
                    </div>
                    <div>
                        <span class="stat-card-value text-xl">{{ $pendingBookings }}</span>
                        <p class="stat-card-label">Pending</p>
                    </div>
                </div>
                <div class="stat-card flex items-center gap-3">
                    <div class="w-10 h-10 bg-purple-50 flex items-center justify-center shrink-0" style="border-radius: 8px;">
                        <i class="fa-solid fa-spinner text-purple-600" style="font-size: 1rem; color: #14532d;"></i>
                    </div>
                    <div>
                        <span class="stat-card-value text-xl">{{ $menungguKonfirmasi }}</span>
                        <p class="stat-card-label">Menunggu</p>
                    </div>
                </div>
                <div class="stat-card flex items-center gap-3">
                    <div class="w-10 h-10 bg-emerald-50 flex items-center justify-center shrink-0" style="border-radius: 8px;">
                        <i class="fa-solid fa-circle-check text-emerald-600" style="font-size: 1rem; color: #14532d;"></i>
                    </div>
                    <div>
                        <span class="stat-card-value text-xl">{{ $confirmedBookings }}</span>
                        <p class="stat-card-label">Lunas</p>
                    </div>
                </div>
                <div class="stat-card flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-50 flex items-center justify-center shrink-0" style="border-radius: 8px;">
                        <i class="fa-solid fa-flag-checkered text-blue-600" style="font-size: 1rem; color: #14532d;"></i>
                    </div>
                    <div>
                        <span class="stat-card-value text-xl">{{ $completedBookings }}</span>
                        <p class="stat-card-label">Selesai</p>
                    </div>
                </div>
            </div>

            @if($cashbackActive ?? false)
            <div class="relative overflow-hidden bg-gradient-to-br from-gede-600 via-[#064e3b] to-secondary rounded-2xl p-5 shadow-lg text-white mb-6 border border-teal-500/20">
                <!-- Background decorative elements -->
                <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-teal-400/10 rounded-full blur-2xl pointer-events-none"></div>
                <div class="absolute right-12 top-0 w-24 h-24 bg-amber-400/10 rounded-full blur-xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center shrink-0 shadow-inner">
                            <i class="fa-solid fa-coins text-2xl text-amber-300 drop-shadow-md"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="text-[10px] font-black uppercase tracking-widest text-amber-300">SALDO CASHBACK PENDAKI</span>
                                <span class="bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-extrabold px-2 py-0.5 rounded-full">
                                    {{ $cashbackPercent ?? 2 }}% Active
                                </span>
                            </div>
                            <span class="text-2xl font-black tracking-tight text-white block">
                                Rp {{ number_format($cashbackBalance ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-start md:self-center flex-wrap">
                        @if($cashbackBalance >= $minWithdrawal)
                            <button type="button" onclick="openCashbackWithdrawModal()" class="bg-amber-400 hover:bg-amber-300 text-white rounded-xl px-3.5 py-2 text-xs font-black transition-all flex items-center gap-1.5 shadow-md border border-amber-300 cursor-pointer shrink-0">
                                <i class="fa-solid fa-hand-holding-dollar text-white"></i>
                                <span class="font-extrabold text-white">Cairkan Saldo</span>
                            </button>
                        @else
                            <button type="button" onclick="alert('Batas minimum pencairan saldo cashback adalah Rp {{ number_format($minWithdrawal, 0, ',', '.') }}. Saldo Anda saat ini: Rp {{ number_format($cashbackBalance, 0, ',', '.') }}')" class="bg-white/10 text-amber-200/70 border border-white/15 rounded-xl px-3 py-2 text-xs font-bold flex items-center gap-1.5 cursor-pointer shrink-0">
                                <i class="fa-solid fa-lock text-amber-300/60 text-[10px]"></i>
                                <span>Cairkan (Min. Rp {{ number_format($minWithdrawal/1000, 0) }}rb)</span>
                            </button>
                        @endif
                        <button type="button" onclick="document.getElementById('cashbackHistoryDrawer').classList.toggle('hidden')" class="bg-white/15 hover:bg-white/25 text-white border border-white/20 rounded-xl px-3.5 py-2 text-xs font-extrabold transition-all backdrop-blur-sm flex items-center gap-1.5 shadow-sm shrink-0">
                            <i class="fa-solid fa-receipt text-amber-300"></i>
                            <span>Riwayat</span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-75"></i>
                        </button>
                    </div>
                </div>

                <!-- History Mutasi Drawer (Collapsible) -->
                <div id="cashbackHistoryDrawer" class="hidden mt-4 pt-4 border-t border-white/20">
                    <h5 class="text-xs font-black uppercase tracking-wider text-amber-300 mb-3 flex items-center gap-1.5" style="color: #fde047 !important; font-weight: 900;">
                        <i class="fa-solid fa-clock-rotate-left text-amber-300" style="color: #fde047 !important;"></i> 10 Transaksi Cashback Terakhir
                    </h5>
                    @if(isset($cashbackHistory) && $cashbackHistory->count() > 0)
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1 custom-scrollbar">
                            @foreach($cashbackHistory as $ch)
                                <div class="bg-white/95 backdrop-blur-md rounded-xl p-3 flex items-center justify-between border border-emerald-100 shadow-sm text-xs">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $ch->type === 'earn' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-600' }}">
                                            <i class="fa-solid {{ $ch->type === 'earn' ? 'fa-arrow-down-left' : 'fa-arrow-up-right' }} text-sm"></i>
                                        </div>
                                        <div>
                                            <p class="font-black text-slate-900 leading-tight mb-0.5">{{ $ch->description }}</p>
                                            <span class="text-[10px] text-slate-500 font-semibold">{{ $ch->created_at->format('d M Y, H:i') }}</span>
                                        </div>
                                    </div>
                                    <span class="font-black text-sm {{ $ch->type === 'earn' ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $ch->type === 'earn' ? '+' : '-' }}Rp {{ number_format(abs($ch->amount), 0, ',', '.') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-amber-200 italic py-2">Belum ada riwayat mutasi cashback.</p>
                    @endif
                </div>
            </div>
            @endif

            <!-- Filter / Search -->
            <div class="card p-5">
                <form method="GET" action="{{ route('user.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="page-detail-main">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Cari Kode Booking</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode booking..." class="w-full text-xs border border-slate-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent transition">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Status</label>
                        <select name="status" class="w-full text-xs border border-slate-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-gede-500 transition">
                            <option value="">Semua</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="menunggu_konfirmasi" {{ request('status') == 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                            <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Lunas</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Batal</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Basecamp</label>
                        <select name="basecamp" class="w-full text-xs border border-slate-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-gede-500 transition">
                            <option value="">Semua</option>
                            @foreach($basecamps as $bc)
                                <option value="{{ $bc->id }}" {{ request('basecamp') == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Dari</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full text-xs border border-slate-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-gede-500 transition">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Sampai</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full text-xs border border-slate-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-gede-500 transition">
                    </div>
                    <div class="flex gap-2 md:col-span-2 lg:col-span-6">
                        <button type="submit" class="btn-primary btn-sm flex items-center gap-1.5 px-4">
                            <i class="fa-solid fa-search"></i> Cari
                        </button>
                        @if(request()->anyFilled(['search', 'status', 'basecamp', 'date_from', 'date_to']))
                            <a href="{{ route('user.index') }}" class="btn-ghost btn-sm">
                                <i class="fa-solid fa-rotate-left"></i> Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Booking List -->
            <div class="card p-5">
                <h2 class="text-lg font-black font-outfit text-gede-700 mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-route text-gede-500"></i> Riwayat Pemesanan
                </h2>

                @if($bookings->isEmpty())
                    <div class="text-center py-12">
                        <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-slate-100 flex items-center justify-center">
                            <i class="fa-solid fa-receipt text-4xl text-slate-300"></i>
                        </div>
                        <p class="text-slate-500 text-sm mb-4">Belum ada riwayat booking.</p>
                        <a href="{{ route('home') }}" class="btn-primary btn-sm inline-flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i>
                            Booking Sekarang
                        </a>
                    </div>
                @else
                    <!-- Desktop Table View -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b-2 border-slate-200 text-[10px] text-slate-600 font-extrabold uppercase tracking-wider">
                                    <th class="py-3 px-4">Booking</th>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Total</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                                @foreach($bookings as $booking)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="py-4 px-4">
                                            <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="font-bold text-gede-700 hover:text-gede-600 hover:underline block leading-tight mb-0.5">{{ $booking->booking_code }}</a>
                                            <span class="text-[11px] text-slate-500">{{ $booking->basecamp->name ?? 'Belum dipilih' }}</span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="font-semibold text-slate-700">{{ $booking->check_in_date->format('d M Y') }}</div>
                                            <span class="text-[10px] text-slate-400">Dibuat: {{ $booking->created_at->format('d/m/y H:i') }}</span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="font-bold text-gede-700">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                                        </td>
                                        <td class="py-4 px-4">
                                            @if($booking->status === 'confirmed' || $booking->status === 'lunas')
                                                <span class="status-badge status-confirmed">Lunas</span>
                                            @elseif($booking->status === 'pending')
                                                <span class="status-badge status-pending">Pending</span>
                                            @elseif($booking->status === 'menunggu_konfirmasi')
                                                <span class="status-badge status-waiting">Menunggu</span>
                                            @elseif($booking->status === 'completed')
                                                <span class="status-badge status-completed">Selesai</span>
                                            @elseif($booking->status === 'ditolak')
                                                <span class="status-badge status-cancelled">Ditolak</span>
                                            @else
                                                <span class="status-badge" style="background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0">Batal</span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="table-action-btn table-action-view" title="Detail">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <a href="{{ route('user.invoice', $booking->uuid) }}" class="table-action-btn table-action-edit" title="Invoice">
                                                    <i class="fa-solid fa-file-invoice"></i>
                                                </a>
                                                @if($booking->status === 'confirmed' || $booking->status === 'lunas' || $booking->status === 'completed')
                                                    <a href="{{ route('user.ticket', $booking->uuid) }}" class="table-action-btn table-action-approve" title="E-Tiket">
                                                        <i class="fa-solid fa-ticket"></i>
                                                    </a>
                                                @elseif($booking->status === 'pending')
                                                    <a href="{{ route('payment.show', $booking->uuid) }}" class="btn-warning btn-sm px-3 py-1.5" title="Bayar">
                                                        <i class="fa-solid fa-credit-card"></i> Bayar
                                                    </a>
                                                @elseif($booking->status === 'menunggu_konfirmasi')
                                                    <a href="{{ route('payment.show', $booking->uuid) }}" class="btn-ghost btn-sm px-3 py-1.5" title="Lihat Status">
                                                        <i class="fa-solid fa-hourglass-half"></i>
                                                    </a>
                                                @endif
                                                @if($booking->status === 'completed' && !$booking->review)
                                                    <button type="button" onclick="openReviewModal(@js($booking->uuid), @js($booking->basecamp->name ?? ''))" class="table-action-btn" style="background:#fefce8;color:#854d0e;border:1px solid #fef08a" title="Beri Ulasan">
                                                        <i class="fa-solid fa-star"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile & Tablet Card List View -->
                    <div class="lg:hidden space-y-3">
                        @foreach($bookings as $booking)
                            <div class="p-4 bg-white border border-slate-200 rounded-xl shadow-sm space-y-3 hover:shadow-md transition">
                                <div class="flex justify-between items-start gap-3">
                                    <div class="flex-1">
                                        <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="font-bold text-gede-700 text-sm block leading-tight hover:underline mb-1">{{ $booking->booking_code }}</a>
                                        <span class="text-[11px] text-slate-500 font-medium">{{ $booking->basecamp->name ?? 'Belum dipilih' }}</span>
                                    </div>
                                    <div>
                                        @if($booking->status === 'confirmed' || $booking->status === 'lunas')
                                            <span class="status-badge status-confirmed">Lunas</span>
                                        @elseif($booking->status === 'pending')
                                            <span class="status-badge status-pending">Pending</span>
                                        @elseif($booking->status === 'menunggu_konfirmasi')
                                            <span class="status-badge status-waiting">Menunggu</span>
                                        @elseif($booking->status === 'completed')
                                            <span class="status-badge status-completed">Selesai</span>
                                        @elseif($booking->status === 'ditolak')
                                            <span class="status-badge status-cancelled">Ditolak</span>
                                        @else
                                            <span class="status-badge" style="background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0">Batal</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex justify-between items-center text-xs pt-2 border-t border-slate-100">
                                    <div>
                                        <span class="text-[9px] text-slate-400 block uppercase font-bold mb-0.5">Tanggal Pendakian</span>
                                        <span class="font-semibold text-slate-700">{{ $booking->check_in_date->format('d M Y') }}</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-[9px] text-slate-400 block uppercase font-bold mb-0.5">Total Biaya</span>
                                        <strong class="text-gede-700 font-bold">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                                    </div>
                                </div>
                                <div class="flex gap-2 pt-2">
                                    <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="btn-ghost btn-sm flex-1 text-center py-2.5 text-xs rounded-lg">
                                        <i class="fa-solid fa-eye text-[10px]"></i> Detail
                                    </a>
                                    <a href="{{ route('user.invoice', $booking->uuid) }}" class="btn-ghost btn-sm flex-1 text-center py-2.5 text-xs rounded-lg">
                                        <i class="fa-solid fa-file-invoice text-[10px]"></i> Invoice
                                    </a>
                                    @if($booking->status === 'confirmed' || $booking->status === 'lunas' || $booking->status === 'completed')
                                        <a href="{{ route('user.ticket', $booking->uuid) }}" class="btn-primary btn-sm flex-1 text-center py-2.5 text-xs rounded-lg">
                                            <i class="fa-solid fa-ticket text-[10px]"></i> Tiket
                                        </a>
                                    @elseif($booking->status === 'pending')
                                        <a href="{{ route('payment.show', $booking->uuid) }}" class="btn-warning btn-sm flex-1 text-center py-2.5 text-xs rounded-lg">
                                            <i class="fa-solid fa-credit-card text-[10px]"></i> Bayar
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    @if($bookings->hasPages())
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            {{ $bookings->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

@include('dashboard.user.review-modal')

<!-- Modal Pencairan Cashback -->
<div id="cashbackWithdrawModal" class="fixed inset-0 z-[80] overflow-y-auto hidden">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 transition-opacity bg-slate-900/50 backdrop-blur-sm z-[79]" onclick="closeCashbackWithdrawModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-100 relative z-[80]">
            <!-- Header -->
            <div class="bg-gede-900 px-6 py-4 flex items-center justify-between text-white">
                <h3 class="text-sm font-black uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-hand-holding-dollar text-amber-300"></i> Pencairan Saldo Cashback
                </h3>
                <button type="button" onclick="closeCashbackWithdrawModal()" class="text-white/80 hover:text-white bg-transparent border-0 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Content -->
            <div class="p-6">
                <!-- Step 1: Input Nominal -->
                <div id="withdrawStep1">
                    <p class="text-xs text-slate-500 mb-4 leading-relaxed">
                        Masukkan nominal saldo yang ingin Anda cairkan. Minimal pencairan adalah 
                        <strong class="text-slate-800">Rp {{ number_format($minWithdrawal, 0, ',', '.') }}</strong>.
                    </p>
                    
                    <div class="mb-4">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nominal Pencairan (Rp)</label>
                        <input type="number" id="withdrawAmount" min="{{ $minWithdrawal }}" max="{{ $cashbackBalance }}" value="{{ max($minWithdrawal, $cashbackBalance) }}" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Saldo Tersedia: Rp {{ number_format($cashbackBalance, 0, ',', '.') }}</span>
                    </div>

                    <div id="step1Error" class="hidden mb-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold"></div>

                    <button type="button" onclick="submitWithdrawStep1()" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                        <span style="color: #ffffff !important;">Kirim Kode OTP</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                <!-- Step 2: Details & OTP -->
                <div id="withdrawStep2" class="hidden">
                    <p class="text-xs text-slate-500 mb-4 leading-relaxed" id="otpSentMessage">
                        Kode OTP telah dikirim. Masukkan data rekening bank tujuan pencairan Anda di bawah ini.
                    </p>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Bank</label>
                            <input type="text" id="withdrawBankName" placeholder="Contoh: BCA / MANDIRI" value="{{ auth()->user()->bank_name ?? '' }}" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor Rekening</label>
                            <input type="text" id="withdrawBankAccount" placeholder="Nomor rekening bank Anda" value="{{ auth()->user()->bank_account ?? '' }}" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Pemilik Rekening</label>
                            <input type="text" id="withdrawBankHolder" placeholder="Nama atas nama rekening" value="{{ auth()->user()->bank_holder ?? '' }}" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kode OTP (6-Digit)</label>
                            <input type="text" id="withdrawOtp" maxLength="6" placeholder="Masukkan 6-digit kode OTP" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-mono tracking-widest text-center focus:outline-none focus:ring-2 focus:ring-gede-500">
                        </div>
                    </div>

                    <div id="step2Error" class="hidden my-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold"></div>

                    <div class="flex gap-3 mt-5">
                        <button type="button" onclick="backToStep1()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl py-3 text-xs font-bold border-0 cursor-pointer transition">
                            Kembali
                        </button>
                        <button type="button" onclick="submitWithdrawStep2()" class="w-2/3 bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-check"></i>
                            <span style="color: #ffffff !important;">Cairkan Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    function openReviewModal(bookingUuid, basecampName) {
        const form = document.getElementById('reviewForm');
        form.action = `/dashboard/booking/${bookingUuid}/review`;
        document.getElementById('modalBasecampName').textContent = basecampName;
        document.getElementById('reviewRatingInput').value = 5;
        setRating(5);
        document.getElementById('comment').value = '';
        document.getElementById('reviewModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function closeReviewModal() {
        document.getElementById('reviewModal').classList.add('hidden');
        document.body.style.overflow = '';
    }
    function setRating(ratingValue) {
        document.getElementById('reviewRatingInput').value = ratingValue;
        for (let i = 1; i <= 5; i++) {
            const star = document.getElementById('star-' + i).querySelector('i');
            star.className = i <= ratingValue ? 'fa-solid fa-star text-amber-500' : 'fa-regular fa-star text-slate-500';
        }
    }

    const minWithdrawal = {{ $minWithdrawal }};
    const userBalance = {{ $cashbackBalance }};
    
    function openCashbackWithdrawModal() {
        if (userBalance < minWithdrawal) {
            alert(`Saldo Anda (Rp ${userBalance.toLocaleString('id-ID')}) belum mencapai batas minimal pencairan Rp ${minWithdrawal.toLocaleString('id-ID')}`);
            return;
        }
        document.getElementById('step1Error').classList.add('hidden');
        document.getElementById('step2Error').classList.add('hidden');
        document.getElementById('withdrawStep1').classList.remove('hidden');
        document.getElementById('withdrawStep2').classList.add('hidden');
        document.getElementById('cashbackWithdrawModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    
    function closeCashbackWithdrawModal() {
        document.getElementById('cashbackWithdrawModal').classList.add('hidden');
        document.body.style.overflow = '';
    }
    
    function backToStep1() {
        document.getElementById('withdrawStep1').classList.remove('hidden');
        document.getElementById('withdrawStep2').classList.add('hidden');
    }
    
    function submitWithdrawStep1() {
        const amount = document.getElementById('withdrawAmount').value;
        const errDiv = document.getElementById('step1Error');
        errDiv.classList.add('hidden');
        
        if (!amount || parseInt(amount) < minWithdrawal) {
            errDiv.textContent = `Nominal pencairan minimal adalah Rp ${minWithdrawal.toLocaleString('id-ID')}`;
            errDiv.classList.remove('hidden');
            return;
        }
        if (parseInt(amount) > userBalance) {
            errDiv.textContent = `Saldo tidak mencukupi. Saldo Anda: Rp ${userBalance.toLocaleString('id-ID')}`;
            errDiv.classList.remove('hidden');
            return;
        }
        
        // Show loading state
        errDiv.textContent = "Mengirim kode OTP...";
        errDiv.className = "mb-4 p-3 bg-blue-50 text-blue-600 rounded-xl text-xs font-bold";
        errDiv.classList.remove('hidden');
        
        fetch("{{ route('user.cashback.request-otp') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ amount: amount })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('otpSentMessage').innerHTML = `Kode OTP telah dikirim ke <strong class="text-slate-800">${data.via.toUpperCase()}</strong> Anda. Masukkan kode tersebut beserta informasi rekening bank tujuan Anda.`;
                document.getElementById('withdrawStep1').classList.add('hidden');
                document.getElementById('withdrawStep2').classList.remove('hidden');
            } else {
                errDiv.textContent = data.message || 'Gagal mengirim OTP.';
                errDiv.className = "mb-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold";
            }
        })
        .catch(error => {
            errDiv.textContent = 'Terjadi kesalahan sistem.';
            errDiv.className = "mb-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold";
        });
    }
    
    function submitWithdrawStep2() {
        const amount = document.getElementById('withdrawAmount').value;
        const bankName = document.getElementById('withdrawBankName').value;
        const accountNo = document.getElementById('withdrawBankAccount').value;
        const accountHolder = document.getElementById('withdrawBankHolder').value;
        const otp = document.getElementById('withdrawOtp').value;
        const errDiv = document.getElementById('step2Error');
        errDiv.classList.add('hidden');
        
        if (!bankName || !accountNo || !accountHolder || !otp) {
            errDiv.textContent = 'Harap isi semua bidang termasuk Kode OTP.';
            errDiv.classList.remove('hidden');
            return;
        }
        
        errDiv.textContent = "Memproses pengajuan...";
        errDiv.className = "my-4 p-3 bg-blue-50 text-blue-600 rounded-xl text-xs font-bold";
        errDiv.classList.remove('hidden');
        
        fetch("{{ route('user.cashback.withdraw') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                amount: amount,
                bank_name: bankName,
                account_number: accountNo,
                account_name: accountHolder,
                otp: otp
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Pencairan berhasil diajukan!');
                location.reload();
            } else {
                errDiv.textContent = data.message || 'Gagal memproses pencairan.';
                errDiv.className = "my-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold";
            }
        })
        .catch(error => {
            errDiv.textContent = 'Terjadi kesalahan sistem.';
            errDiv.className = "my-4 p-3 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold";
        });
    }
</script>
@endsection
