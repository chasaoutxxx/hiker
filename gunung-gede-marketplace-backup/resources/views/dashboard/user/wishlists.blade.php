@extends('layouts.app')

@section('title', 'Wishlist Saya')
@section('header', 'Wishlist Saya')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="dash-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.user.sidebar" col-class="dash-sidebar-col" />
        <div class="dash-main-col space-y-4">
            @if(session('success'))
                <div class="bg-gede-50 border border-gede-200 text-gede-700 text-sm px-4 py-3 ">{{ session('success') }}</div>
            @endif
            <div class="card">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-heart text-rose-500"></i> Wishlist
                        <span class="bg-slate-100 text-slate-500 text-[10px] px-2 py-0.5 ">{{ $wishlists->count() }}</span>
                    </h3>
                </div>
                @if($wishlists->isEmpty())
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-regular fa-heart text-5xl mb-4"></i>
                        <p class="text-sm">Belum ada basecamp di wishlist.</p>
                        <a href="{{ route('public.basecamps.index') }}" class="text-gede-600 font-bold text-sm mt-2 inline-block hover:underline">Jelajahi Basecamp</a>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($wishlists as $wishlist)
                        <div class="flex items-center gap-4 p-3 bg-slate-50 ">
                            <div class="w-16 h-16  overflow-hidden shrink-0 bg-slate-200">
                                @if($wishlist->basecamp->cover_image)
                                    <img src="{{ asset('storage/' . $wishlist->basecamp->cover_image) }}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400"><i class="fa-solid fa-campground"></i></div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('public.basecamp.show', $wishlist->basecamp->slug) }}" class="font-bold text-sm text-slate-700 hover:text-gede-600 truncate block">
                                    {{ $wishlist->basecamp->name }}
                                </a>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    <i class="fa-solid fa-location-dot mr-1"></i>
                                    Via {{ $wishlist->basecamp->trail?->name ?? '-' }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('wishlist.toggle', $wishlist->basecamp_id) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-rose-400 hover:text-rose-600 transition p-2">
                                    <i class="fa-solid fa-trash-can text-sm"></i>
                                </button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
