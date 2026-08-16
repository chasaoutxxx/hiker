@extends('layouts.app')

@section('title', 'Moderasi Ulasan - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Bookings Content -->
        <div class="admin-main-col space-y-6">
            
            <!-- Header Card -->
            <div class="card p-6">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-1">Moderasi Ulasan Pendaki</h2>
                <p class="text-xs text-slate-500 font-semibold">Tinjau, publikasikan, atau hapus ulasan dari pendaki di seluruh basecamp terdaftar.</p>
            </div>

            <!-- Filter Card -->
            <div class="card p-6">
                <form action="{{ route('admin.reviews') }}" method="GET" data-live-filter="#reviews-table" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="basecamp_id" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Filter Basecamp</label>
                        <select name="basecamp_id" id="basecamp_id" class="w-full text-xs font-semibold text-slate-500 bg-white border border-slate-200  py-3 px-4 focus:ring-gede-500 focus:border-gede-500 cursor-pointer">
                            <option value="">Semua Basecamp</option>
                            @foreach($basecamps as $bc)
                                <option value="{{ $bc->id }}" {{ request('basecamp_id') == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rating" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Filter Rating</label>
                        <select name="rating" id="rating" class="w-full text-xs font-semibold text-slate-500 bg-white border border-slate-200  py-3 px-4 focus:ring-gede-500 focus:border-gede-500 cursor-pointer">
                            <option value="">Semua Bintang</option>
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} Bintang</option>
                            @endfor
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="flex-grow bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition text-center">
                            Filter
                        </button>
                        @if(request()->filled('basecamp_id') || request()->filled('rating'))
                            <a href="{{ route('admin.reviews') }}" class="bg-white border border-gray-250 hover:bg-slate-50 text-slate-500 font-bold text-xs py-3.5 px-4  transition text-center flex items-center justify-center">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Reviews Table Card -->
            <div class="card">
                <div id="reviews-table">
                    @include('dashboard.admin.reviews._table')
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
