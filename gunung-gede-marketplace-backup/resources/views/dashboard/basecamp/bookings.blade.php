@extends('layouts.app')

@section('title', 'Daftar Pesanan - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Bookings Content -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-xl font-black font-outfit text-gede-600">Daftar Semua Pemesanan Tiket</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Pantau status booking, buka detail pesanan, dan lanjutkan proses operasional basecamp.</p>
                    </div>
                    <a href="{{ route('basecamp.booking.reschedule-requests') }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-calendar-clock"></i>
                        Permintaan Reschedule
                    </a>
                </div>

                <!-- Filter Bar -->
                <form method="GET" action="{{ route('basecamp.bookings') }}" data-live-filter="#basecamp-booking-table" class="flex flex-wrap items-end gap-3 mb-6 p-4 bg-gede-50/60  border border-gede-100">
                    <div class="min-w-[130px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                        <select name="status" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                            <option value="">Semua Status</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="menunggu_konfirmasi" {{ request('status') == 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                            <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Lunas</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>
                    <div class="min-w-[130px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari Kode</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Kode booking..." class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div class="min-w-[120px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div class="min-w-[120px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-1.5">
                        <i class="fa-solid fa-search"></i> Filter
                    </button>
                    @if(request()->anyFilled(['status', 'search', 'date_from', 'date_to']))
                        <a href="{{ route('basecamp.bookings') }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition text-rose-500">Reset</a>
                    @endif
                </form>

                <div id="basecamp-booking-table">
                    @include('dashboard.basecamp._bookings_table')
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
