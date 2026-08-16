@extends('layouts.app')

@section('title', 'Booking Tiket Basecamp Gunung Gede')

@section('og_title', 'Booking Tiket Basecamp Gunung Gede - Gede Booking')
@section('og_description', 'Platform booking pendakian Gunung Gede. Cek sisa kuota, pilih paket basecamp, logistik, porter, dan tiket pendakian secara online.')
@section('meta_description', 'Platform booking pendakian Gunung Gede. Cek sisa kuota, pilih paket basecamp, logistik, porter, dan tiket pendakian secara online.')
@section('meta_keywords', 'booking tiket gunung gede, kuota gunung gede, sewa alat camping cibodas, porter gunung gede pangrango, booking tiket gunung gede online')

@section('preload')
@endsection

@section('content')
@php
    $mountainStatus = \App\Domain\Settings\Models\Setting::getValue('mountain_status', 'open');
@endphp

<div class="hidden lg:block">

@if($mountainStatus === 'closed')
    <!-- Mountain Closure Banner -->
    <div class="bg-gradient-to-r from-red-950 via-slate-900 to-red-950 text-white border-b border-red-500/20 pt-6 pb-3.5 px-4 shadow-lg relative z-40">
        <div class="max-w-5xl mx-auto flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center flex-grow min-w-[280px]">
                <span class="p-2 bg-red-500/10 border border-red-500/20 mr-3 flex items-center justify-center relative shrink-0 rounded-lg">
                    <span class="absolute inset-0 bg-red-600/10 animate-ping rounded-lg"></span>
                    <i class="fa-solid fa-triangle-exclamation text-red-400 text-sm"></i>
                </span>
                <div class="text-xs sm:text-sm">
                    <strong class="font-black uppercase tracking-wider block sm:inline mr-2 text-red-400">[ PENGUMUMAN PENTING ]</strong>
                    <span class="font-medium text-white/90">Pendakian Gunung Gede DITUTUP SEMENTARA.</span>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <button id="trigger-closure-modal" 
                        class="bg-red-600 hover:bg-red-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                    Lihat Pengumuman
                </button>
                <a href="{{ route('faq') }}" class="border border-white/20 text-white/70 hover:text-white font-bold py-2.5 px-5 rounded-xl text-xs transition">
                    Halaman FAQ
                </a>
            </div>
        </div>
    </div>
@endif

@if($showSectionHero)
<!-- Hero Section -->
<div class="relative bg-gradient-to-b from-gede-600 to-gede-700 text-white overflow-hidden pb-8 sm:pb-12">
    <!-- Subtle mountain & grid background shapes -->
    <div class="absolute inset-0 opacity-[0.06] pointer-events-none z-0">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" class="absolute bottom-0 w-full h-auto min-h-[160px]" preserveAspectRatio="none">
            <path fill="#ffffff" fill-opacity="1" d="M0,224L120,202.7C240,181,480,139,720,138.7C960,139,1200,181,1320,202.7L1440,224L1440,320L1320,320C1200,320,960,320,720,320C480,320,240,320,120,320L0,320Z"></path>
        </svg>
        <svg class="absolute inset-0 w-full h-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
                    <path d="M 40 0 L 0 0 0 40" fill="none" stroke="#ffffff" stroke-width="1" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)" />
        </svg>
    </div>

    <div class="relative max-w-5xl mx-auto px-4 py-8 sm:py-12 z-10">
        <!-- Text -->
        <div class="text-center">
            <h1 class="text-2xl sm:text-3xl lg:text-4.5xl font-black font-outfit leading-tight tracking-tight">
                Daki Gunung Gede, <span class="text-secondary">Booking Online</span>
            </h1>
            <p class="mt-2 text-xs sm:text-sm text-white/80 max-w-xl mx-auto font-medium">
                Platform independen layanan booking basecamp pendakian. Cek kuota &amp; daftar online.
            </p>
            @if($mountainStatus === 'closed')
                <div class="mt-4 inline-flex items-center gap-2 bg-red-950/60 border border-red-500/25 px-3.5 py-1.5 text-[11px] font-bold text-red-300 rounded-full backdrop-blur-sm">
                    <i class="fa-solid fa-triangle-exclamation"></i> Pendakian ditutup sementara
                </div>
            @else
                <div class="mt-4 inline-flex items-center gap-2 bg-emerald-950/60 border border-emerald-500/25 px-3.5 py-1.5 text-[11px] font-bold text-white rounded-full backdrop-blur-sm">
                    <i class="fa-solid fa-circle-check"></i> Kuota tersedia — daftar sekarang
                </div>
            @endif
        </div>

        <!-- Search Widget -->
        <div class="mt-8 max-w-4xl mx-auto relative z-20">
            <form id="hero-booking-form" onsubmit="event.preventDefault(); handleHeroBookingSubmit();">
                <div class="bg-white border border-slate-100 p-2 rounded-2xl shadow-[0_8px_30px_rgba(0,0,0,0.15)] flex flex-col md:flex-row items-stretch gap-2.5">
                    
                    <!-- Col 1: Jalur -->
                    <div class="relative flex-1">
                        <i class="fa-solid fa-route absolute left-3.5 top-1/2 -translate-y-1/2 text-gede-600 text-xs pointer-events-none z-10"></i>
                        <select id="hero-trail-select" required class="w-full bg-slate-50/60 border border-slate-200/80 text-slate-800 pl-10 pr-8 py-3.5 text-xs focus:outline-none cursor-pointer appearance-none font-bold rounded-xl hover:bg-slate-100/50 hover:border-slate-300 transition-all duration-200" style="padding-left: 2.5rem !important;">
                            <option value="">-- Pilih Jalur --</option>
                            @foreach($trails as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px] pointer-events-none z-10"></i>
                    </div>
                    
                    <!-- Col 2: Tanggal -->
                    <div class="relative flex-1">
                        <i class="fa-solid fa-calendar absolute left-3.5 top-1/2 -translate-y-1/2 text-gede-600 text-xs pointer-events-none z-10"></i>
                        <input type="date" required id="hero-date-select" min="{{ now()->toDateString() }}" class="w-full bg-slate-50/60 border border-slate-200/80 text-slate-800 pl-10 pr-4 py-3.5 text-xs focus:outline-none cursor-pointer font-bold rounded-xl hover:bg-slate-100/50 hover:border-slate-300 transition-all duration-200" style="padding-left: 2.5rem !important;">
                    </div>
                    
                    <!-- Col 3: Jumlah Pendaki -->
                    <div class="relative flex-1">
                        <i class="fa-solid fa-users absolute left-3.5 top-1/2 -translate-y-1/2 text-gede-600 text-xs pointer-events-none z-10"></i>
                        <select id="hero-qty-select" class="w-full bg-slate-50/60 border border-slate-200/80 text-slate-800 pl-10 pr-8 py-3.5 text-xs focus:outline-none cursor-pointer appearance-none font-bold rounded-xl hover:bg-slate-100/50 hover:border-slate-300 transition-all duration-200" style="padding-left: 2.5rem !important;">
                            @for($j=1; $j<=15; $j++)
                                <option value="{{ $j }}">{{ $j }} Orang</option>
                            @endfor
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px] pointer-events-none z-10"></i>
                    </div>
                    
                    <!-- Col 4: Action Button -->
                    <div class="shrink-0">
                        @if($mountainStatus === 'closed')
                            <button type="button" disabled class="w-full bg-slate-250 text-slate-450 cursor-not-allowed rounded-xl font-bold py-3.5 px-6 text-xs flex items-center justify-center gap-2">
                                <i class="fa-solid fa-ban"></i> Tutup
                            </button>
                        @else
                            <button type="submit" class="w-full h-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6 rounded-xl shadow-sm hover:shadow transition-all duration-200 flex items-center justify-center gap-2 whitespace-nowrap text-xs">
                                <i class="fa-solid fa-magnifying-glass"></i> Cek Kuota
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
    function handleHeroBookingSubmit() {
        const trailId = document.getElementById('hero-trail-select').value;
        const date = document.getElementById('hero-date-select').value;
        const qty = document.getElementById('hero-qty-select').value;
        const params = new URLSearchParams();
        if (trailId) params.set('trail', trailId);
        if (date) params.set('date', date);
        if (qty) params.set('quantity', qty);
        window.location.href = `/basecamps?${params.toString()}`;
    }
</script>

<!-- Social Proof: Live Activity Ticker -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-2">
    <div class="bg-gradient-to-r from-gede-50 via-white to-gede-50 border border-gede-100  px-4 py-2.5 flex items-center gap-3 overflow-hidden">
        <span class="shrink-0 flex items-center gap-1.5 text-[10px] font-black uppercase tracking-wider" style="color: #dc2626 !important;">
            <span class="w-2 h-2 rounded-full animate-pulse" style="background-color: #ef4444 !important;"></span> Live
        </span>
        <div class="overflow-hidden flex-1 relative h-5">
            <div class="marquee-track flex whitespace-nowrap text-xs text-slate-600 font-medium leading-5">
                @php
                    $notifications = [];
                    $recentConfirmed = \App\Domain\Booking\Models\Booking::whereIn('status', ['confirmed', 'completed'])
                        ->with('basecamp:id,name')
                        ->latest()
                        ->take(5)
                        ->get();
                    foreach ($recentConfirmed as $b) {
                        $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1"></i> ' . e($b->basecamp->name ?? 'Basecamp') . ' — ' . $b->total_participants . ' pendaki, ' . $b->check_in_date->format('d M');
                    }
                    if (count($notifications) < 3) {
                        $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1"></i> ' . number_format($totalBookings, 0, ',', '.') . '+ booking sukses terverifikasi';
                        $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1"></i> Bergabung dengan ' . number_format($totalPendaki, 0, ',', '.') . '+ pendaki terdaftar';
                    }
                @endphp
                @foreach($notifications as $n)
                    <span class="flex items-center gap-1 mx-6">{!! $n !!}<span class="text-gede-300 ml-4">•</span></span>
                @endforeach
                @foreach($notifications as $n)
                    <span class="flex items-center gap-1 mx-6">{!! $n !!}<span class="text-gede-300 ml-4">•</span></span>
                @endforeach
            </div>
        </div>
    </div>
</div>
@if($showSectionBasecamps)
<div id="basecamps" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Section Header: Mitra Basecamp Resmi -->
    <div class="text-center mb-6">
        <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 uppercase tracking-wider">Mitra Basecamp Pendakian</h2>
        <div class="w-10 h-0.5 bg-gede-700 mx-auto mt-1.5"></div>
    </div>

    <!-- Grid/Carousel Container -->
    <div class="flex overflow-x-auto sm:grid sm:grid-cols-2 lg:grid-cols-3 gap-4 pb-4 snap-x snap-mandatory" style="scrollbar-width: none; -ms-overflow-style: none;">
        <style>
            #basecamps .flex::-webkit-scrollbar { display: none; }
        </style>
        @foreach($featuredBasecamps as $basecamp)
            @php
                $pkgCount = $basecamp->packages->count();
                $bcAccent = 'bg-gede-500';
                $defaultImage = match($basecamp->code) {
                    'BC-CBD-01' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?q=80&w=600',
                    'BC-GPR-01' => 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?q=80&w=600',
                    'BC-EXT-01' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?q=80&w=600',
                    default => 'https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=600',
                };
                $coverPhoto = $basecamp->photos->where('is_cover', true)->first() ?? $basecamp->photos->first();
                $coverPath = $coverPhoto ? $coverPhoto->path : null;
                $imageUrl = $coverPath ? route('image.thumbnail', ['w' => 640, 'h' => 480, 'path' => $coverPath]) : $defaultImage;

                $todayQuota = $basecamp->quotas->first(function($q) {
                    return $q->date->format('Y-m-d') === now()->format('Y-m-d');
                });
                $limitQuota = $todayQuota?->quota_limit ?? (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
                $availableQuota = $todayQuota ? $limitQuota - $todayQuota->quota_used : $limitQuota;
            @endphp
            <div class="shrink-0 w-[85%] sm:w-auto snap-center bg-white border border-slate-100 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition duration-300 flex flex-col group h-full">
                <!-- Clean Cover Image -->
                <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="relative h-48 block overflow-hidden">
                    <img src="{{ $imageUrl }}" alt="{{ $basecamp->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/20 via-transparent to-transparent"></div>
                </a>
                
                <!-- Body details -->
                <div class="p-5 flex-grow flex flex-col justify-between">
                    <div>
                        <!-- Small upper tag & rating -->
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[9px] font-black uppercase tracking-wider text-gede-700 block">
                                Via {{ $basecamp->trail->name }}
                            </span>
                            <span class="text-[10px] font-bold text-slate-700 flex items-center gap-1">
                                <i class="fa-solid fa-star text-amber-500 text-[9px]"></i> {{ number_format($basecamp->rating_average, 1) }}
                            </span>
                        </div>
                        
                        <!-- Basecamp Name -->
                        <h3 class="text-base font-black font-outfit text-slate-800 leading-tight mb-2 truncate" title="{{ $basecamp->name }}">
                            <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="hover:text-gede-700 transition">
                                {{ $basecamp->name }}
                            </a>
                        </h3>
                        
                        <p class="text-xs text-slate-500 font-medium leading-relaxed line-clamp-2 mb-3.5">{{ $basecamp->description }}</p>

                        <!-- Facility chips -->
                        <div class="flex flex-wrap gap-1.5 mb-4">
                            @foreach($basecamp->facilities->take(3) as $facility)
                                <span class="flex items-center text-[9px] font-bold text-slate-500 bg-slate-50 border border-slate-100 px-2.5 py-1 ">
                                    <i class="{{ $facility->icon }} text-gede-600 mr-1.5 text-[10px]"></i> {{ $facility->name }}
                                </span>
                            @endforeach
                            @if($basecamp->facilities->count() > 3)
                                <span class="text-[9px] text-slate-500 font-bold self-center ml-1">+{{ $basecamp->facilities->count() - 3 }}</span>
                            @endif
                        </div>
                    </div>

                    <!-- Booking CTA -->
                    <div class="pt-3 border-t border-slate-100 mt-auto flex justify-end">
                        <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-xs px-4 py-2 rounded-lg transition inline-flex items-center justify-center w-full">
                            Lihat Detail & Booking
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

@if($showSectionTrails || $showSectionMap || $showSectionWeather)
<!-- Trails / Weather and Status Map Section -->
<div id="trails" class="bg-slate-50/50 border-t border-slate-100 py-5">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        

        <!-- Section Header: Pilih Jalur Pendakian -->
        <div class="text-center mb-5">
            <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 uppercase tracking-wider">Pilih Jalur Pendakian</h2>
            <div class="w-10 h-0.5 bg-gede-700 mx-auto mt-1.5"></div>
        </div>

        <div class="home-features-grid items-start">
            <!-- Left List: Trails Details -->
            <div class="{{ $showSectionWeather ? 'home-features-main' : '' }} space-y-4">
                @if($showSectionTrails)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($trails as $trail)
                        @php
                            $trailRaw = $trail->cover_image ?: null;
                            $imageUrl = $trailRaw
                                ? (Str::startsWith($trailRaw, 'http')
                                    ? $trailRaw
                                    : asset('storage/' . $trailRaw))
                                : match($trail->code) {
                                    'TR-CBD' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?q=80&w=800',
                                    'TR-GPR' => 'https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=800',
                                    'TR-SBT' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?q=80&w=800',
                                    default => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=800',
                                };
                            $difficultyColors = [
                                'easy' => ['bg-gede-600 text-white border-gede-700 shadow-sm', 'Mudah'],
                                'moderate' => ['bg-gede-600 text-white border-gede-700 shadow-sm', 'Moderate'],
                                'hard' => ['bg-rose-50 text-rose-700 border-rose-100', 'Hard'],
                                'expert' => ['bg-red-50 text-red-700 border-red-100', 'Expert'],
                            ];
                            $diff = $difficultyColors[$trail->difficulty] ?? ['bg-slate-50 text-slate-600 border-slate-100', ucfirst($trail->difficulty)];
                            
                            $badges = [
                                'TR-CBD' => ['label' => 'Terpopuler', 'color' => 'bg-gede-600 text-white border-gede-700 shadow-sm'],
                                'TR-GPR' => ['label' => 'Tantangan', 'color' => 'bg-amber-50 text-amber-700 border-amber-100'],
                                'TR-SBT' => ['label' => 'Sunyi & Asri', 'color' => 'bg-blue-50 text-blue-700 border-blue-100'],
                            ];
                            $badge = $badges[$trail->code] ?? ['label' => 'Jalur Utama', 'color' => 'bg-slate-50 text-slate-600 border-slate-100'];
                        @endphp
                        <a href="{{ route('trail.show', $trail->slug) }}" class="card card-nopadding overflow-hidden flex flex-col h-full group card-hoverable">
                            <div class="relative aspect-[16/9] bg-slate-50 overflow-hidden">
                                <img src="{{ $imageUrl }}" alt="{{ $trail->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
                            </div>
                            <div class="p-4 flex-grow flex flex-col">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[9px] text-slate-500 font-black uppercase tracking-wider">{{ $trail->code }}</span>
                                    <span class="{{ $diff[0] }} border text-[9px] font-black px-2 py-0.5 uppercase tracking-wider">{{ $diff[1] }}</span>
                                </div>
                                <h3 class="text-base font-black font-outfit text-slate-800 mb-1 group-hover:text-gede-700 transition leading-snug">{{ $trail->name }}</h3>
                                <p class="text-xs text-slate-600 leading-relaxed line-clamp-2 mb-3">{{ $trail->description }}</p>
                                <div class="flex flex-wrap gap-1.5 mb-3">
                                    <span class="text-[9px] font-semibold text-slate-500 bg-slate-50 border border-slate-100 px-2 py-1 flex items-center">{{ $trail->estimated_hours }} Jam</span>
                                    <span class="text-[9px] font-semibold text-slate-500 bg-slate-50 border border-slate-100 px-2 py-1 flex items-center">{{ $trail->starting_point }}</span>
                                    <span class="text-[9px] font-semibold text-slate-500 bg-slate-50 border border-slate-100 px-2 py-1 flex items-center">{{ $trail->distance_km }} Km</span>
                                </div>
                                <div class="mt-auto pt-2.5 border-t border-slate-100 flex items-center justify-between">
                                    <span class="text-[10px] text-slate-500 font-medium">{{ $trail->estimated_hours }} jam perjalanan</span>
                                    <span class="text-xs font-bold text-gede-600 group-hover:mr-0.5 transition-all flex items-center">
                                        Detail Jalur <i class="fa-solid fa-arrow-right ml-1 text-[10px]"></i>
                                    </span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
                @endif

            </div>

            @if($showSectionWeather)
            <!-- Right Column: Weather & Status Widget -->
            <div class="home-features-aside space-y-4">
                <!-- Weather Card (Mockup Style) -->
                <div class="bg-gede-600 text-white p-4 shadow-sm relative overflow-hidden flex flex-col justify-between min-h-[160px]">
                    <div class="relative z-10 flex flex-col justify-between h-full grow">
                        <div>
                            <div class="flex items-center justify-between text-[9px] font-black uppercase tracking-wider text-white/80 mb-3">
                                <span>Cuaca Hari Ini</span>
                                <i class="fa-solid {{ $weatherIcon }} text-sm"></i>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-xl sm:text-2xl font-bold font-outfit leading-none drop-shadow-lg">{{ $weatherTemperature }}°C</div>
                                    <span class="text-[11px] font-bold block mt-1 drop-shadow-sm">{{ $weatherCondition }}</span>
                                </div>
                                <div class="text-2xl drop-shadow-xl">
                                    <i class="fa-solid {{ $weatherIcon }} text-white/90"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-3 gap-2 border-t border-white/20 mt-4 pt-3 text-[9px] text-white/90 font-bold">
                            <div class="flex items-center gap-1">
                                <i class="fa-solid fa-droplet text-sky-200"></i>
                                <span>{{ $weatherHumidity }}%</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <i class="fa-solid fa-wind text-white/70"></i>
                                <span>{{ $weatherWind }} km/j</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <i class="fa-solid fa-clock text-white/70"></i>
                                <span>Pagi - Siang</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status Card (Mockup Style) -->
                <div class="bg-white border border-slate-100 p-4 shadow-sm  flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-150 pb-3 mb-3">
                            <span class="text-[10px] font-black text-slate-800 uppercase tracking-wider">Status Jalur</span>
                            @if($mountainStatus === 'open')
                                <span class="bg-gede-600 text-white border border-gede-700 text-[9px] font-black px-2.5 py-0.5 uppercase tracking-wider shadow-sm">OPEN</span>
                            @else
                                <span class="bg-red-100 text-red-800 border border-red-250 text-[9px] font-black px-2.5 py-0.5  uppercase tracking-wider">CLOSED</span>
                            @endif
                        </div>
                        
                        @if($mountainStatus === 'open')
                            <p class="text-xs text-slate-500 font-bold mb-4">{{ \App\Domain\Settings\Models\Setting::getValue('trail_status_text_open', 'Seluruh jalur pendakian Gunung Gede dibuka') }}</p>
                        @else
                            <p class="text-xs text-slate-500 font-bold mb-4">{{ \App\Domain\Settings\Models\Setting::getValue('trail_status_text_closed', 'Seluruh jalur pendakian ditutup sementara') }}</p>
                        @endif
                        
                        <!-- Checklist -->
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                <i class="fa-solid fa-circle-check text-gede-700 text-sm"></i>
                                <span>{{ \App\Domain\Settings\Models\Setting::getValue('trail_status_checklist_1', 'Jalur Cibodas') }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                <i class="fa-solid fa-circle-check text-gede-700 text-sm"></i>
                                <span>{{ \App\Domain\Settings\Models\Setting::getValue('trail_status_checklist_2', 'Cuaca Bersahabat') }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold text-slate-700">
                                <i class="fa-solid fa-circle-check text-gede-700 text-sm"></i>
                                <span>{{ \App\Domain\Settings\Models\Setting::getValue('trail_status_checklist_3', 'Pos Lengkap') }}</span>
                            </div>
                        </div>
                        
                        <a href="{{ route('regulasi') }}" class="w-full border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition text-center flex items-center justify-center">
                            Lihat Detail
                        </a>
                    </div>
                </div>

            </div>
            @endif
        </div>
    </div>
</div>
@endif

@if($showSectionTestimonials)
<!-- Why Us Section (Mockup Style: 6 columns) -->
<div id="why-us" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 border-t border-slate-100">
    <div class="text-center mb-5">
        <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 uppercase tracking-wider">Mengapa Booking Disini?</h2>
        <div class="w-10 h-0.5 bg-gede-700 mx-auto mt-1.5"></div>
    </div>

    <!-- Centered Flex Container -->
    <div class="flex flex-wrap justify-center gap-4">
        @if($whyUs && $whyUs->isNotEmpty())
            @foreach($whyUs->take(6) as $item)
                <div class="bg-white border border-slate-100 p-3 shadow-sm text-center flex flex-col items-center w-full sm:w-[170px] lg:w-[140px] flex-1 min-w-[120px] max-w-[200px]">
                    <div class="w-8 h-8 bg-gede-50 text-gede-700 flex items-center justify-center text-xs mb-2">
                        <i class="fa-solid {{ $item->icon ?: 'fa-check' }}"></i>
                    </div>
                    <strong class="text-[11px] font-black text-slate-800 leading-tight block mb-0.5">{{ $item->title }}</strong>
                    <p class="text-[8px] text-slate-500 font-medium leading-relaxed">{{ strip_tags($item->description ?? '') }}</p>
                </div>
            @endforeach
        @else
            @foreach([
                ['icon' => 'fa-calendar-check', 'title' => 'Booking Mudah', 'desc' => 'Reservasi cepat kapan saja di mana saja'],
                ['icon' => 'fa-ticket', 'title' => 'E-Tiket', 'desc' => 'Tiket digital tanpa antre langsung di basecamp'],
                ['icon' => 'fa-shield-halved', 'title' => 'Pembayaran Aman', 'desc' => 'Transaksi aman dengan payment gateway terpercaya'],
                ['icon' => 'fa-user-shield', 'title' => 'Guide Terverifikasi', 'desc' => 'Guide berpengalaman dan bersertifikat resmi'],
                ['icon' => 'fa-phone-volume', 'title' => 'Layanan 24/7', 'desc' => 'Tim support ramah siap membantu kelancaran Anda'],
                ['icon' => 'fa-rotate-left', 'title' => 'Refund Mudah', 'desc' => 'Kebijakan pembatalan yang fleksibel dan transparan'],
            ] as $item)
            <div class="bg-white border border-slate-100 p-4 shadow-sm text-center flex flex-col items-center w-full sm:w-[180px] lg:w-[150px] flex-1 min-w-[140px] max-w-[220px]">
                <div class="w-10 h-10 bg-gede-50 text-gede-700 flex items-center justify-center text-sm mb-3">
                    <i class="fa-solid {{ $item['icon'] }}"></i>
                </div>
                <strong class="text-xs font-black text-slate-800 leading-tight block mb-1">{{ $item['title'] }}</strong>
                <p class="text-[9px] text-slate-500 font-medium leading-relaxed">{{ $item['desc'] }}</p>
            </div>
            @endforeach
        @endif
    </div>
</div>

<!-- Testimoni Pendaki -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-5 border-t border-slate-100">
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <div>
                <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 uppercase tracking-wider">Testimoni Pendaki</h2>
                <p class="text-xs text-slate-500 font-semibold mt-0.5">Pendapat mereka yang telah menggunakan platform kami</p>
            </div>
        </div>
        @if($testimonials->isNotEmpty())
            <div class="space-y-3">
                @foreach($testimonials->take(3) as $testimonial)
                    @php
                        $initials = strtoupper(substr($testimonial->user->name, 0, 1) . (str_contains($testimonial->user->name, ' ') ? substr($testimonial->user->name, strpos($testimonial->user->name, ' ') + 1, 1) : ''));
                        $basecampName = $testimonial->basecamp->name ?? '';
                    @endphp
                    <div class="bg-white border border-slate-100 p-4 shadow-sm  hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center space-x-3">
                                <div class="w-9 h-9 bg-gede-50 flex items-center justify-center text-gede-700 text-xs font-black shrink-0">{{ $initials }}</div>
                                <div>
                                    <h3 class="text-xs font-black text-slate-800 leading-tight block">{{ $testimonial->user->name }}</h3>
                                    <span class="text-[9px] text-slate-500 font-bold block uppercase tracking-wider mt-0.5">{{ $basecampName ?: 'Jalur Pendakian' }}</span>
                                </div>
                            </div>
                            <div class="flex text-amber-400 text-[9px] gap-0.5">
                                @for($s = 1; $s <= 5; $s++)
                                    <i class="fa{{ $s <= $testimonial->rating ? '-solid' : '-regular' }} fa-star text-amber-400"></i>
                                @endfor
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-600 italic leading-relaxed">"{{ $testimonial->comment }}"</p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white border border-slate-100 p-8 text-center text-slate-500 text-xs font-bold">
                <i class="fa-solid fa-comment-slash text-2xl block mb-2"></i>
                Belum ada ulasan testimoni.
            </div>
        @endif
        <div class="text-center pt-2">
            <a href="{{ route('public.testimonials') }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition inline-flex items-center justify-center">
                Lihat Semua Ulasan
            </a>
        </div>
    </div>
</div>

@endif



@if($showSectionCta)
<!-- CTA Banner -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pb-4">
    <div class="relative overflow-hidden p-8 sm:p-12 text-white shadow-xl flex flex-col md:flex-row justify-between items-center gap-6" style="background-image: url('{{ asset('images/hiker_cta_bg_dark.png') }}'); background-size: cover; background-position: center 30%;">
        <!-- Dark Green-to-Teal Overlay for premium tone & high readability -->
        <div class="absolute inset-0 bg-gradient-to-r from-gede-600/95 via-gede-700/85 to-secondary/70 z-0 pointer-events-none"></div>
        
        <div class="relative z-10 max-w-xl text-center md:text-left space-y-2">
            <h3 class="text-xl font-bold font-outfit">Siap Untuk Petualangan Baru?</h3>
            <p class="text-sm text-white/80 font-medium">Dapatkan tiket masuk Gunung Gede hari ini sebelum kehabisan slot kuota pendakian harian!</p>
        </div>
        <a href="{{ route('public.basecamps.index') }}" class="relative z-10 bg-white hover:bg-slate-50 active:scale-[0.98] text-gede-600 font-bold text-xs py-3 px-6 shadow-lg transition shrink-0 inline-flex items-center gap-2">
            <i class="fa-solid fa-arrow-right"></i> Mulai Booking Sekarang
        </a>
    </div>
</div>
@endif
</div>

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    @php
        $featuredBasecamps = $featuredBasecamps->shuffle();
    @endphp
    <!-- Header Banner & Status -->
    <div class="relative bg-gradient-to-b from-gede-600 to-gede-700 text-white pt-6 pb-20 px-4 overflow-hidden">
        <div class="absolute right-4 bottom-4 opacity-10 pointer-events-none">
            <i class="fa-solid fa-mountain text-[150px]"></i>
        </div>
        <div class="max-w-md mx-auto flex items-center justify-between mb-4">
            <span class="text-xl font-black font-outfit uppercase tracking-tight">Gede<span class="text-yellow-300">Booking</span></span>
            @if($mountainStatus === 'open')
                <span class="bg-emerald-500 text-white text-[10px] font-black px-3 py-1 rounded-full shadow-sm tracking-wider uppercase">Status: Buka</span>
            @else
                <span class="bg-red-500 text-white text-[10px] font-black px-3 py-1 rounded-full shadow-sm tracking-wider uppercase">Status: Tutup</span>
            @endif
        </div>
        <div class="max-w-md mx-auto text-center mt-3">
            <h1 class="text-2xl font-extrabold font-outfit text-amber-300 tracking-tight leading-tight">Booking Pendakian Online</h1>
            <p class="text-xs text-white/90 font-medium mt-1 text-balance">Platform resmi &amp; terpercaya basecamp mitra <span class="whitespace-nowrap">Gunung Gede</span></p>
        </div>
    </div>

    <!-- Booking Search Card -->
    <div class="w-full max-w-md mx-auto px-4 -mt-16 relative z-30">
        <div class="bg-white border border-slate-100 p-5 rounded-lg shadow-lg text-slate-800">
            <h2 class="text-sm font-bold font-outfit text-slate-800 mb-4 flex items-center gap-2 uppercase tracking-wide">
                <i class="fa-solid fa-calendar-check text-secondary"></i> Cari Kuota &amp; Booking
            </h2>
            <form id="mobile-booking-form" onsubmit="event.preventDefault(); handleMobileBookingSubmit();" class="space-y-4">
                <!-- Trail Select -->
                <div>
                    <label for="mobile-trail-select" class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wide mb-1.5">Jalur Pendakian</label>
                    <div class="relative">
                        <i class="fa-solid fa-route absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm pointer-events-none"></i>
                        <select id="mobile-trail-select" required class="w-full bg-white border border-slate-200 rounded-lg pl-10 pr-4 py-2.5 text-base text-slate-800 font-medium focus:outline-none focus:border-[#0d9488] focus:ring-0 cursor-pointer appearance-none" style="padding-left: 2.5rem !important;">
                            <option value="" class="text-slate-800">-- Pilih Jalur --</option>
                            @foreach($trails as $t)
                                <option value="{{ $t->slug }}" class="text-slate-800 font-semibold">{{ $t->name }}</option>
                            @endforeach
                        </select>
                        <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-[11px] pointer-events-none"></i>
                    </div>
                </div>

                <!-- Date & Quantity -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="mobile-date-select" class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wide mb-1.5">Tanggal Naik</label>
                        <div class="relative">
                            <i class="fa-solid fa-calendar absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm pointer-events-none"></i>
                            <input type="date" required id="mobile-date-select" min="{{ now()->toDateString() }}" class="w-full bg-white border border-slate-200 rounded-lg pl-10 pr-2 py-2 text-base text-slate-800 font-medium focus:outline-none focus:border-[#0d9488] focus:ring-0 cursor-pointer [color-scheme:light]" style="padding-left: 2.5rem !important;">
                        </div>
                    </div>
                    <div>
                        <label for="mobile-qty-select" class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wide mb-1.5">Jumlah Orang</label>
                        <div class="relative">
                            <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-sm pointer-events-none"></i>
                            <select id="mobile-qty-select" class="w-full bg-white border border-slate-200 rounded-lg pl-10 pr-4 py-2 text-base text-slate-800 font-medium focus:outline-none focus:border-[#0d9488] focus:ring-0 cursor-pointer appearance-none" style="padding-left: 2.5rem !important;">
                                @for($j=1; $j<=15; $j++)
                                    <option value="{{ $j }}" class="text-slate-800 font-semibold">{{ $j }} Orang</option>
                                @endfor
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-[11px] pointer-events-none"></i>
                        </div>
                    </div>
                </div>

                <!-- Submit CTA -->
                @if($mountainStatus === 'closed')
                    <button type="button" disabled class="w-full bg-slate-300 text-slate-500 cursor-not-allowed rounded-xl font-bold py-2.5 px-5 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-ban"></i> Pendakian Ditutup Sementara
                    </button>
                @else
                    <button type="submit" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-magnifying-glass"></i> Cek Kuota &amp; Booking
                    </button>
                @endif
            </form>
        </div>
    </div>

    <!-- Quick Actions Menu -->
    <div class="w-full max-w-md mx-auto px-4 mt-5">
        <div class="grid grid-cols-4 gap-2 bg-white border border-slate-100/80 px-4 py-2.5 rounded-2xl shadow-xs text-center">
            <!-- Regulasi -->
            <a href="{{ route('regulasi') }}" class="flex flex-col items-center justify-between group py-1">
                <img src="{{ asset('assets/images/icons/regulasi.webp') }}" alt="Regulasi" class="w-11 h-11 object-contain transition duration-300 group-hover:scale-105">
                <span class="text-[9px] font-black text-slate-500 uppercase mt-2 tracking-tight block">Regulasi</span>
            </a>
            <!-- Tiket Saya -->
            <a href="{{ route('user.index') }}" class="flex flex-col items-center justify-between group py-1">
                <img src="{{ asset('assets/images/icons/tiket.webp') }}" alt="Tiket Saya" class="w-11 h-11 object-contain transition duration-300 group-hover:scale-105">
                <span class="text-[9px] font-black text-slate-500 uppercase mt-2 tracking-tight block">Tiket Saya</span>
            </a>
            <!-- FAQ -->
            <a href="{{ route('faq') }}" class="flex flex-col items-center justify-between group py-1">
                <img src="{{ asset('assets/images/icons/faq.webp') }}" alt="FAQ" class="w-11 h-11 object-contain transition duration-300 group-hover:scale-105">
                <span class="text-[9px] font-black text-slate-500 uppercase mt-2 tracking-tight block">FAQ</span>
            </a>
            <!-- Testimoni -->
            <a href="{{ route('public.testimonials') }}" class="flex flex-col items-center justify-between group py-1">
                <img src="{{ asset('assets/images/icons/testimoni.webp') }}" alt="Testimoni" class="w-11 h-11 object-contain transition duration-300 group-hover:scale-105">
                <span class="text-[9px] font-black text-slate-500 uppercase mt-2 tracking-tight block">Testimoni</span>
            </a>
        </div>
    </div>

    @php
        $cashbackPercent = \App\Domain\Settings\Models\Setting::getValue('cashback_percent', '2');
        $referralReward = \App\Domain\Settings\Models\Setting::getValue('referral_reward_amount', '25000');
    @endphp

    <!-- Promo Banner (Referral & Cashback) -->
    <div class="w-full max-w-md mx-auto px-4 mt-4">
        <button type="button" onclick="document.getElementById('promoModal').classList.remove('hidden')" class="block w-full overflow-hidden transition-transform active:scale-[0.98] border-0 bg-transparent p-0 cursor-pointer shadow-sm rounded-2xl">
            <img src="{{ asset('images/promo_referral_new.webp') }}" alt="Promo Referral & Cashback" class="w-full h-auto object-cover block">
        </button>
    </div>

    <!-- Promo Modal -->
    <div id="promoModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden p-4 sm:p-0">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" onclick="document.getElementById('promoModal').classList.add('hidden')"></div>
        
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm relative z-10 overflow-hidden flex flex-col max-h-[90vh]">
            <!-- Header -->
            <div class="p-5 flex justify-center items-center relative border-b border-slate-100">
                <h3 class="text-slate-800 text-base font-black font-outfit uppercase tracking-wider">Cashback & Bonus Referral</h3>
                <button type="button" onclick="document.getElementById('promoModal').classList.add('hidden')" class="absolute right-4 top-4 w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 transition border-0 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            
            <!-- Body -->
            <div class="p-6 overflow-y-auto">
                <!-- Cashback Info -->
                <div class="flex gap-5 items-center border-b border-slate-100 pb-5 mb-5">
                    <div class="flex items-center justify-center shrink-0 w-16">
                        <i class="fa-solid fa-wallet text-emerald-500 text-5xl"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-base mb-1.5">Cashback {{ $cashbackPercent }}%</h4>
                        <p class="text-[13px] text-slate-600 leading-relaxed">
                            Setiap transaksi booking tiket, Anda otomatis mendapat saldo cashback sebesar <strong>{{ $cashbackPercent }}%</strong> yang bisa ditarik ke rekening.
                        </p>
                    </div>
                </div>
                
                <!-- Referral Info -->
                <div class="flex gap-5 items-center">
                    <div class="flex items-center justify-center shrink-0 w-16">
                        <i class="fa-solid fa-user-group text-amber-500 text-5xl"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-base mb-1.5">Bonus Referral Rp {{ number_format((int)$referralReward, 0, ',', '.') }}</h4>
                        <p class="text-[13px] text-slate-600 leading-relaxed">
                            Ajak teman mendaftar pakai kode referral Anda. Saat mereka melakukan booking pertama, Anda mendapat bonus uang tunai <strong>Rp {{ number_format((int)$referralReward, 0, ',', '.') }}</strong>!
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end">
                <a href="{{ route('login') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 text-xs rounded-xl shadow-sm transition flex items-center justify-center w-full">
                    Daftar & Nikmati Promo
                </a>
            </div>
        </div>
    </div>



    <!-- Mitra Basecamp Carousel -->
    @php
        // Randomize basecamp display order on every page load
        $featuredBasecamps = $featuredBasecamps->shuffle();
    @endphp
    <div class="w-full max-w-md mx-auto px-4 mt-5">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-black font-outfit text-slate-900 flex items-center gap-2">
                    <span class="flex items-center justify-center w-8 h-8 bg-gradient-to-br from-gede-500 to-gede-700 rounded-lg shadow-sm">
                        <i class="fa-solid fa-certificate text-white text-sm"></i>
                    </span>
                    Mitra Basecamp Pendakian
                </h3>
                <p class="text-[10.5px] text-slate-600 font-semibold mt-1 ml-10">Berizin &amp; terverifikasi</p>
            </div>
            <a href="{{ route('public.basecamps.index') }}" 
               class="text-[11px] font-extrabold text-gede-600 hover:text-gede-500 uppercase tracking-wider flex items-center gap-1 transition">
                Semua <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
        <div class="flex gap-4 overflow-x-auto pb-3 -mx-4 px-4 snap-x snap-mandatory scrollbar-none scroll-smooth">
            @foreach($featuredBasecamps as $basecamp)
                @php
                    $pkgCount = $basecamp->packages->count();
                    $defaultImage = match($basecamp->code) {
                        'BC-CBD-01' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?q=80&w=600',
                        'BC-GPR-01' => 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?q=80&w=600',
                        'BC-EXT-01' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?q=80&w=600',
                        default => 'https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=600',
                    };
                    $coverPhoto = $basecamp->photos->where('is_cover', true)->first() ?? $basecamp->photos->first();
                    $coverPath = $coverPhoto ? $coverPhoto->path : null;
                    $imageUrl = $coverPath ? route('image.thumbnail', ['w' => 480, 'h' => 320, 'path' => $coverPath]) : $defaultImage;

                    $todayQuota = $basecamp->quotas->first(function($q) {
                        return $q->date->format('Y-m-d') === now()->format('Y-m-d');
                    });
                    $limitQuota = $todayQuota?->quota_limit ?? (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
                    $availableQuota = $todayQuota ? $limitQuota - $todayQuota->quota_used : $limitQuota;
                @endphp
                <div class="snap-center shrink-0 w-[58vw] max-w-[200px] bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-300 flex flex-col justify-between animate-fadeIn">
                    <!-- Image Header with Gradient Overlay -->
                    <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="relative h-24 block overflow-hidden group">
                        <img src="{{ $imageUrl }}" alt="{{ $basecamp->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent"></div>
                        
                        <!-- Verified Badge (Top Right) -->
                        <span class="absolute top-1 right-1 flex items-center justify-center bg-blue-500/85 backdrop-blur-[2px] text-white rounded-full border border-white/10" style="width: 11px; height: 11px;" title="Verified">
                            <i class="fa-solid fa-circle-check text-[6px]"></i>
                        </span>
                        
                        <!-- Trail Badge (Bottom Left) -->
                        <span class="absolute bottom-1 left-1 text-[6px] font-black text-white bg-black/45 backdrop-blur-[3px] border border-white/10 rounded-[3px] flex items-center gap-[1.5px] leading-none" style="padding: 1.5px 3.5px;">
                            <i class="fa-solid fa-route text-amber-400 text-[5px]"></i>
                            {{ str_replace('Jalur ', '', $basecamp->trail->name) }}
                        </span>
                        
                        <!-- Rating Badge (Bottom Right) -->
                        <span class="absolute bottom-1 right-1 text-[6px] font-black text-white bg-amber-500/80 backdrop-blur-[3px] border border-white/10 rounded-[3px] flex items-center gap-[1.5px] leading-none" style="padding: 1.5px 3.5px;">
                            <i class="fa-solid fa-star text-white text-[5px]"></i>
                            {{ number_format($basecamp->rating_average, 1) }}
                        </span>
                    </a>
                    
                    <!-- Content -->
                    <div class="p-2.5 flex-grow flex flex-col justify-between">
                       <div>
                            <!-- Title -->
                            <h4 class="text-xs font-black font-outfit text-slate-900 mb-1 line-clamp-1" title="{{ $basecamp->name }}">
                                {{ $basecamp->name }}
                            </h4>
                            
                            <!-- Description -->
                            <p class="text-[10px] text-slate-600 line-clamp-2 leading-relaxed mb-2 font-semibold">
                                {{ $basecamp->description }}
                            </p>
                       </div>
                       
                        <!-- Footer Actions -->
                        <div class="pt-2 border-t border-slate-100 flex flex-col gap-1.5 mt-auto">
                            <div class="flex items-center justify-between">
                                <!-- Quota Info Progress Bar -->
                                <div class="flex items-center gap-1 font-mono text-[8px] text-slate-700">
                                    <span class="font-bold text-slate-300 select-none">[</span>
                                    @php
                                        $quotaPercent = $limitQuota > 0 ? min(100, round((($limitQuota - $availableQuota) / $limitQuota) * 100)) : 0;
                                        $barColorClass = $quotaPercent >= 90 ? 'bg-rose-500' : ($quotaPercent >= 70 ? 'bg-amber-500' : 'bg-gede-600');
                                    @endphp
                                    <div class="w-10 bg-slate-100 h-2 rounded overflow-hidden relative border border-slate-200/40">
                                        <div class="h-full {{ $barColorClass }} transition-all" style="width: {{ $quotaPercent }}%"></div>
                                    </div>
                                    <span class="text-slate-600"><i class="fa-solid fa-person-hiking text-[7px] ml-0.5"></i></span>
                                    <span class="font-bold text-slate-300 select-none">]</span>
                                </div>
                                
                                <!-- Booking Button -->
                                <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[8.5px] px-2 py-1 rounded transition inline-flex items-center justify-center">
                                    Booking
                                </a>
                            </div>
                            
                            <div class="text-[9px] font-bold text-slate-700 flex justify-between items-center flex-wrap gap-1">
                                <span>{{ $availableQuota }} Sisa <span class="text-slate-400 font-medium font-sans">({{ $todayQuota?->quota_used ?? 0 }} Terisi)</span></span>
                                @if($availableQuota > 0 && $availableQuota <= 10)
                                    <span class="text-rose-600 text-[8px] font-extrabold animate-pulse">Amankan!</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Featured Packages Carousel with Trail Tabs -->
    @php
        $groupedPackages = [];
        foreach($packages as $pkg) {
            $trailId = $pkg->basecamp->trail_id ?? null;
            if ($trailId) {
                $groupedPackages[$trailId][] = $pkg;
            }
        }
        $trailsWithPackages = $trails->filter(function($trail) use ($groupedPackages) {
            return isset($groupedPackages[$trail->id]) && count($groupedPackages[$trail->id]) > 0;
        });
    @endphp

    @if($trailsWithPackages->isNotEmpty())
    <div class="w-full max-w-md mx-auto px-4 mt-7">
        <div class="mb-4">
            <h3 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide">Paket Layanan Unggulan</h3>
            <p class="text-[10.5px] text-slate-600 font-semibold">Tingkatkan kenyamanan pendakian Anda</p>
        </div>
        
        <!-- Tabs Bar -->
        <div class="flex gap-2 overflow-x-auto pb-2 mb-4 scrollbar-none border-b border-slate-100">
            @foreach($trailsWithPackages as $index => $trail)
                <button type="button" 
                    onclick="switchPackageTab({{ $trail->id }})" 
                    id="pkg-tab-btn-{{ $trail->id }}"
                    class="pkg-tab-button shrink-0 px-3.5 py-1.5 text-[11px] font-black tracking-wide uppercase transition duration-200 {{ $index === 0 ? 'bg-gede-600 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100' }} rounded-lg">
                    Via {{ str_replace('Jalur ', '', $trail->name) }}
                </button>
            @endforeach
        </div>

        <!-- Tab Contents -->
        @foreach($trailsWithPackages as $index => $trail)
            <div id="pkg-tab-content-{{ $trail->id }}" class="pkg-tab-content {{ $index === 0 ? '' : 'hidden' }}">
                <div class="flex gap-4 overflow-x-auto pb-3 -mx-4 px-4 snap-x snap-mandatory scrollbar-none scroll-smooth">
                    @foreach($groupedPackages[$trail->id] as $pkg)
                        @php
                            $pkgDesc = $pkg->description ?? 'Nikmati pendakian praktis dan menyenangkan dengan paket khusus.';
                            $priceStr = number_format($pkg->price, 0, ',', '.');
                            $categoryLabel = match($pkg->type) {
                                'reguler' => 'Paket Reguler',
                                'hemat' => 'Paket Hemat (+ Porter)',
                                'lengkap' => 'Paket Lengkap (+ Alat Camp)',
                                'open_trip' => 'Open Trip',
                                'private_trip' => 'Private Trip',
                                default => ucfirst(str_replace('_', ' ', $pkg->type)),
                            };
                        @endphp
                        <div class="snap-center shrink-0 w-[78vw] max-w-[280px] bg-white border border-slate-150 rounded-xl p-4 overflow-hidden shadow-sm flex flex-col justify-between hover:border-gede-500 transition duration-300">
                            <div>
                                <h4 class="text-sm font-black font-outfit text-slate-800 leading-tight mb-2 truncate">{{ $categoryLabel }}</h4>
                                <p class="text-xs text-slate-500 line-clamp-3 leading-relaxed mb-4 font-medium">{{ strip_tags($pkgDesc) }}</p>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[9px] text-slate-500 block font-bold uppercase tracking-wider">Mulai Dari</span>
                                    <span class="text-xs font-black text-slate-800">Rp {{ $priceStr }}<span class="text-[9px] font-semibold text-slate-400">/org</span></span>
                                </div>
                                <a href="{{ route('booking.checkout', $pkg->slug ?? '#') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3.5 py-2 rounded-lg shadow-xs transition">
                                    Pilih Paket
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <!-- Switch Tab Javascript -->
    <script>
        function switchPackageTab(trailId) {
            // Hide all tab content
            document.querySelectorAll('.pkg-tab-content').forEach(el => el.classList.add('hidden'));
            // Remove active classes from all tab buttons
            document.querySelectorAll('.pkg-tab-button').forEach(btn => {
                btn.classList.remove('bg-gede-600', 'text-white', 'shadow-xs');
                btn.classList.add('bg-slate-50', 'text-slate-600');
            });

            // Show target tab content
            const activeContent = document.getElementById('pkg-tab-content-' + trailId);
            if (activeContent) activeContent.classList.remove('hidden');

            // Apply active class to selected button
            const activeBtn = document.getElementById('pkg-tab-btn-' + trailId);
            if (activeBtn) {
                activeBtn.classList.remove('bg-slate-50', 'text-slate-600');
                activeBtn.classList.add('bg-gede-600', 'text-white', 'shadow-xs');
            }
        }
    </script>
    @endif

    <!-- Weather & Status Card -->
    <div class="w-full max-w-md mx-auto px-4 mt-7">
        <div class="grid grid-cols-2 gap-3">
            <div class="relative bg-gradient-to-br from-gede-600 to-secondary text-white p-4 rounded-lg shadow-sm overflow-hidden flex flex-col justify-between min-h-[120px]">
                <div class="relative z-10 flex flex-col justify-between h-full grow">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-white/90 block mb-1">Cuaca Gede</span>
                        <div class="flex items-center justify-between">
                            <span class="text-xl font-bold font-outfit leading-none">{{ $weatherTemperature }}°C</span>
                            <i class="fa-solid {{ $weatherIcon }} text-white text-base"></i>
                        </div>
                        <span class="text-[10px] font-bold block mt-1 leading-tight text-white/90">{{ $weatherCondition }}</span>
                    </div>
                    <div class="flex items-center gap-2 border-t border-white/20 mt-3 pt-2 text-[10px] font-bold text-white/90">
                        <span><i class="fa-solid fa-droplet text-sky-200"></i> {{ $weatherHumidity }}%</span>
                        <span><i class="fa-solid fa-wind text-white/70"></i> {{ $weatherWind }} km/j</span>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-slate-100 p-4 rounded-lg shadow-sm flex flex-col justify-between min-h-[120px]">
                <div class="flex flex-col justify-between h-full grow">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[10px] font-black text-slate-800 uppercase tracking-wider">Status Jalur</span>
                            @if($mountainStatus === 'open')
                                <span class="bg-emerald-500 text-white text-[9px] font-black px-2 py-0.5 rounded shadow-sm">OPEN</span>
                            @else
                                <span class="bg-red-500 text-white text-[9px] font-black px-2 py-0.5 rounded shadow-sm">CLOSED</span>
                            @endif
                        </div>
                        @if($mountainStatus === 'open')
                            <p class="text-[10.5px] text-slate-600 font-bold leading-relaxed line-clamp-2">Jalur pendakian dibuka resmi. Kuota tersedia.</p>
                        @else
                            <p class="text-[10.5px] text-slate-600 font-bold leading-relaxed line-clamp-2">Pendakian ditutup sementara oleh Balai Besar.</p>
                        @endif
                    </div>
                    <div class="border-t border-slate-50 mt-3 pt-2">
                        <a href="{{ route('regulasi') }}" class="w-full border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition text-center flex items-center justify-center">
                            Regulasi Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Mobile Specific Navigation Javascripts -->
<script>
    function handleMobileBookingSubmit() {
        const trailSlug = document.getElementById('mobile-trail-select').value;
        const date = document.getElementById('mobile-date-select').value;
        const qty = document.getElementById('mobile-qty-select').value;
        
        if (trailSlug) {
            window.location.href = `/trail/${trailSlug}?date=${date}&quantity=${qty}`;
        }
    }
</script>



@if($mountainStatus === 'closed')
    <!-- Mountain Closure Popup Modal -->
    <div id="closure-modal" class="fixed inset-0 z-[80] flex items-center justify-center hidden">
        <div class="absolute inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity duration-300"></div>
        
        <div class="relative bg-slate-900 border border-red-500/20 text-white max-w-lg w-full mx-4 shadow-2xl transition-all duration-300 transform scale-95 opacity-0 flex flex-col rounded-3xl" id="closure-modal-card">
            <div class="h-2 bg-gradient-to-r from-red-650 via-orange-550 to-red-650 rounded-t-3xl"></div>
            
            <div class="p-6 sm:p-8 flex-grow">
                <button id="close-closure-modal" class="absolute top-4 right-4 text-slate-500 hover:text-white transition duration-150">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
                
                <div class="flex flex-col items-center text-center mb-4">
                    <i class="fa-solid fa-triangle-exclamation text-6xl text-orange-500 mb-4 drop-shadow-lg animate-pulse"></i>
                    <span class="text-[10px] font-black uppercase tracking-widest text-orange-500 mb-1">Pengumuman Penutupan Pendakian</span>
                    <h3 class="text-lg sm:text-xl font-bold font-outfit uppercase tracking-tight text-white leading-tight">Pendakian Ditutup Sementara</h3>
                </div>
                
                <div class="space-y-3 text-xs sm:text-sm text-slate-300 leading-relaxed border-t border-b border-slate-800 py-5 my-5">
                    <div class="bg-white p-4 border-l-4 border-orange-500 space-y-2 rounded-r-2xl shadow-sm">
                        <strong class="text-[11px] font-bold text-slate-800 flex items-center uppercase tracking-wider">
                            <i class="fa-solid fa-circle-info text-orange-500 mr-2 text-sm"></i> Informasi Penting Bagi Calon Pendaki:
                        </strong>
                        <ul class="list-disc pl-4 space-y-1 text-xs text-slate-700 font-medium">
                            <li>Proses registrasi/booking tiket baru ditangguhkan.</li>
                            <li>Bagi pendaki dengan tiket aktif, tersedia opsi <span class="text-orange-600 font-bold">Reschedule / Penjadwalan Ulang</span>.</li>
                            <li>Untuk konsultasi reschedule/refund silakan koordinasi langsung melalui CS kami.</li>
                        </ul>
                    </div>
                </div>
                
                @php
                    $modalCs = \App\Domain\Settings\Models\AdminContact::where('is_cs_online', true)->where('is_active', true)->first();
                @endphp
                <div class="flex flex-col sm:flex-row gap-3">
                    @if($modalCs)
                        @php
                            $cleanCs = preg_replace('/[^0-9]/', '', $modalCs->value);
                            if (str_starts_with($cleanCs, '0')) {
                                $cleanCs = '62' . substr($cleanCs, 1);
                            }
                        @endphp
                        <a href="https://wa.me/{{ $cleanCs }}?text=Halo%20Admin%20GedeMarket,%20saya%20ingin%20bertanya%20mengenai%20reschedule%20tiket%20karena%20penutupan%20pendakian." target="_blank" 
                           class="flex-grow bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                            <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi CS Online
                        </a>
                    @endif
                    <button id="dismiss-closure-modal" 
                            class="flex-grow bg-white/10 hover:bg-white/20 text-white font-bold py-2.5 px-5 rounded-xl transition text-xs">
                        Lanjutkan ke Beranda
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('closure-modal');
            const card = document.getElementById('closure-modal-card');
            const closeBtn = document.getElementById('close-closure-modal');
            const dismissBtn = document.getElementById('dismiss-closure-modal');
            const triggerBtn = document.getElementById('trigger-closure-modal');

            function openModal() {
                modal.classList.remove('hidden');
                setTimeout(() => {
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                }, 50);
            }

            function closeModal() {
                card.classList.remove('scale-100', 'opacity-100');
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }

            if (!sessionStorage.getItem('mountain_closure_notified')) {
                openModal();
                sessionStorage.setItem('mountain_closure_notified', 'true');
            }

            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (dismissBtn) dismissBtn.addEventListener('click', closeModal);
            if (triggerBtn) triggerBtn.addEventListener('click', openModal);
        });
    </script>
@endif

@php
    $popupActive = \App\Domain\Settings\Models\Setting::getValue('popup_active', '0') === '1';
    $popupImage = \App\Domain\Settings\Models\Setting::getValue('popup_image');
@endphp
@if($popupActive && $popupImage)
    <!-- Image Announcement Popup Modal -->
    <div id="announcement-modal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/60 backdrop-blur-md transition-opacity opacity-0" id="announcement-backdrop"></div>
        
        <!-- Modal Content -->
        <div id="announcement-card" class="relative z-10 w-full max-w-md sm:max-w-xl md:max-w-2xl transform scale-95 opacity-0 transition-all duration-300 ease-out">
            <button id="close-announcement-modal" class="absolute -top-3 -right-3 sm:-top-5 sm:-right-5 bg-white text-slate-800 hover:text-red-500 hover:bg-slate-50 transition duration-200 w-10 h-10 rounded-full shadow-2xl flex items-center justify-center z-20 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <div class="bg-transparent rounded-2xl overflow-hidden shadow-2xl drop-shadow-2xl flex justify-center">
                <img src="{{ Storage::url($popupImage) }}" alt="Pengumuman" class="w-auto h-auto max-w-full max-h-[85vh] object-contain drop-shadow-2xl">
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('announcement-modal');
            const backdrop = document.getElementById('announcement-backdrop');
            const card = document.getElementById('announcement-card');
            const closeBtn = document.getElementById('close-announcement-modal');

            function openModal() {
                modal.classList.remove('hidden');
                setTimeout(() => {
                    backdrop.classList.remove('opacity-0');
                    backdrop.classList.add('opacity-100');
                    card.classList.remove('scale-95', 'opacity-0');
                    card.classList.add('scale-100', 'opacity-100');
                }, 50);
            }

            function closeModal() {
                backdrop.classList.remove('opacity-100');
                backdrop.classList.add('opacity-0');
                card.classList.remove('scale-100', 'opacity-100');
                card.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }

            // Show once per session
            if (!sessionStorage.getItem('announcement_popup_seen')) {
                // Give it a tiny delay so it feels natural
                setTimeout(openModal, 600);
                sessionStorage.setItem('announcement_popup_seen', 'true');
            }

            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (backdrop) backdrop.addEventListener('click', closeModal);
        });
    </script>
@endif

@push('styles')
<style>
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    @keyframes glossShine {
        0% { left: -100%; }
        100% { left: 200%; }
    }

    @keyframes pulseGlow {
        0% {
            box-shadow: 0 0 0 0 rgba(13, 148, 136, 0.6), 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        50% {
            box-shadow: 0 0 14px 4px rgba(16, 185, 129, 0.8), 0 0 6px 2px rgba(14, 165, 233, 0.5);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(13, 148, 136, 0.6), 0 2px 4px rgba(0, 0, 0, 0.1);
        }
    }

    @keyframes arrowNudge {
        0%, 100% { transform: translateX(0); }
        50% { transform: translateX(4px); }
    }

    .animated-gradient-btn {
        background: linear-gradient(270deg, #0d9488, #115e59, #0d9488) !important;
        background-size: 200% 200% !important;
        animation: gradientShift 3s ease infinite, pulseGlow 2s infinite !important;
        position: relative !important;
        overflow: hidden !important;
        transition: all 0.3s ease !important;
    }

    .animated-gradient-btn::after {
        content: '' !important;
        position: absolute !important;
        top: 0 !important;
        left: -100% !important;
        width: 50% !important;
        height: 100% !important;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.45), transparent) !important;
        transform: skewX(-25deg) !important;
        animation: glossShine 2.5s infinite ease-in-out !important;
    }

    .animated-arrow {
        display: inline-block;
        animation: arrowNudge 1.5s infinite ease-in-out;
    }
</style>
@endpush

@endsection
