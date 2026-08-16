@extends('layouts.app')

@section('title', 'Semua Pemesanan Tiket - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">

            <!-- Header Card -->
            <div class="card p-6 flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-black font-outfit text-gede-600 mb-1">Semua Pemesanan Tiket</h2>
                    <p class="text-xs text-slate-500 font-semibold">Kelola dan pantau seluruh pemesanan tiket dari semua basecamp terdaftar.</p>
                </div>
                <a href="{{ route('admin.reports.bookings') }}?{{ http_build_query(request()->only(['status', 'basecamp_id', 'date_from', 'date_to', 'source'])) }}" class="border border-gray-300 hover:border-gede-400 text-slate-500 hover:text-gede-600 py-2 px-4  transition text-xs font-bold flex items-center gap-1.5 bg-white shadow-sm">
                    <i class="fa-solid fa-file-csv"></i> Export CSV
                </a>
            </div>

            <!-- Filter Card -->
            <div class="card p-6">
                <form method="GET" action="{{ route('admin.bookings.all') }}" data-live-filter="#booking-table" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-end">
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Basecamp</label>
                        <select name="basecamp_id" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500 bg-white">
                            <option value="">Semua Basecamp</option>
                            @foreach($basecampList as $bc)
                                <option value="{{ $bc->id }}" {{ request('basecamp_id') == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                        <select name="status" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500 bg-white">
                            <option value="">Semua Status</option>
                            <option value="menunggu_konfirmasi" {{ request('status') == 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                            <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Lunas</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Selesai</option>
                            <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal</label>
                        <input type="date" name="date" value="{{ request('date') }}" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sumber</label>
                        <select name="source" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500 bg-white">
                            <option value="">Semua Sumber</option>
                            <option value="web" {{ request('source') == 'web' ? 'selected' : '' }}>Web</option>
                            <option value="mobile" {{ request('source') == 'mobile' ? 'selected' : '' }}>App</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        @if(request('basecamp_id') || request('status') || request('date') || request('source'))
                            <a href="{{ route('admin.bookings.all') }}" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-500 font-bold text-xs py-3 px-4  transition flex items-center">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Table Card -->
            <div class="card">
                <div id="booking-table">
                    @include('dashboard.admin.bookings._table')
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
