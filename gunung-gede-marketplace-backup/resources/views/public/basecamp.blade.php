@extends('layouts.app')

@section('title', $basecamp->name . ' - Gede Booking')
@section('meta_description', $basecamp->short_description ?? 'Basecamp ' . $basecamp->name . ' - booking tiket pendakian Gunung Gede via ' . ($basecamp->trail->name ?? 'jalur resmi') . '.')
@section('og_title', $basecamp->name . ' - Gede Booking')
@section('og_description', Str::limit(strip_tags($basecamp->short_description ?? 'Basecamp ' . $basecamp->name . ' di jalur ' . ($basecamp->trail->name ?? '') . ' - fasilitas, paket, dan booking online.'), 160))
@section('og_image', $basecamp->cover_image ? \App\Helpers\ImageHelper::getUrl($basecamp->cover_image) : ($basecamp->photos->first() ? \App\Helpers\ImageHelper::getUrl($basecamp->photos->first()->path) : asset('storage/' . (\App\Domain\Settings\Models\Setting::getValue('web_logo', '')))))

@section('json_ld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Beranda", "item": "{{ url('/') }}"},
        {"@type": "ListItem", "position": 2, "name": "{{ $basecamp->trail->name ?? 'Basecamp' }}", "item": "{{ $basecamp->trail ? url('/trail/'.$basecamp->trail->slug) : '' }}"},
        {"@type": "ListItem", "position": 3, "name": "{{ $basecamp->name }}", "item": "{{ request()->url() }}"}
    ]
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "{{ $basecamp->name }}",
    "description": {{ json_encode(strip_tags($basecamp->short_description ?? $basecamp->description ?? '')) }},
    "image": "{{ $basecamp->cover_image ? (Str::startsWith($basecamp->cover_image, 'http') ? $basecamp->cover_image : asset('storage/'.$basecamp->cover_image)) : '' }}",
    "@id": "{{ request()->url() }}",
    "url": "{{ request()->url() }}",
    "telephone": "{{ $basecamp->phone }}",
    "address": {
        "@type": "PostalAddress",
        "addressLocality": "{{ $basecamp->address ?? 'Kawasan Gunung Gede' }}",
        "addressCountry": "ID"
    },
    "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "{{ $basecamp->rating_average ?? 0 }}",
        "ratingCount": "{{ $basecamp->rating_count ?? 0 }}",
        "bestRating": "5"
    },
    "priceRange": "Rp"
}
</script>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/basecamp.css') }}?v={{ time() }}">
<style>
</style>
@endpush

@section('content')
@php
    $mountainStatus = \App\Domain\Settings\Models\Setting::getValue('mountain_status', 'open');
    $minPrice = $basecamp->packages->min('price');
@endphp
<div class="hidden lg:block">
<div class="bc-page-wrapper">

    <!-- Breadcrumbs -->
    <x-page-header thin class="!hidden sm:!block" :breadcrumbs="[['Beranda', route('home')], ['Via ' . $basecamp->trail->name, route('trail.show', $basecamp->trail->slug)], [$basecamp->name, null]]" />

    <div class="bc-container bc-main-content">
        @if($mountainStatus === 'closed')
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-[16px] mb-6 flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-xl text-red-600"></i>
            <div>
                <strong class="block text-sm font-bold">PENDAKIAN DITUTUP SEMENTARA</strong>
                <span class="text-xs">Seluruh jalur pendakian ditutup untuk pemeliharaan ekosistem atau kondisi cuaca ekstrem. Pemesanan tiket baru ditangguhkan.</span>
            </div>
        </div>
        @endif

        <!-- 1. Basecamp Top Header Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap mb-2">
                    <span class="text-[10px] font-black uppercase tracking-widest text-secondary bg-container px-2.5 py-0.5 rounded border border-secondary/20">
                        <i class="fa-solid fa-route mr-1"></i> Via Jalur {{ $basecamp->trail->name }}
                    </span>
                    <span class="text-[10px] font-black uppercase text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded border border-emerald-200">
                        <i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i> Mitra Resmi TNGGP
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black font-outfit text-slate-800 tracking-tight">{{ $basecamp->name }}</h1>
                <div class="flex items-center gap-3 mt-2 text-xs text-slate-500 font-semibold">
                    <span class="flex items-center gap-1 text-amber-500">
                        <i class="fa-solid fa-star text-sm"></i>
                        <strong>{{ number_format($basecamp->rating_average ?? 5.0, 1) }}</strong>
                        <span class="text-slate-500 font-normal">({{ $basecamp->rating_count ?? $reviewsCount }} Ulasan)</span>
                    </span>
                    <span class="text-slate-300">|</span>
                    <span class="flex items-center gap-1">
                        <i class="fa-solid fa-location-dot text-slate-500"></i>
                        {{ $basecamp->address ?? 'Kawasan Taman Nasional Gunung Gede' }}
                    </span>
                </div>
            </div>
            
            <div class="flex items-center gap-2 self-start md:self-center">
                <button type="button" onclick="shareBasecamp()" class="w-10 h-10 border border-slate-200 hover:border-gede-500 hover:bg-gede-50 rounded-xl flex items-center justify-center transition" title="Bagikan Basecamp">
                    <i class="fa-solid fa-share-nodes text-slate-700 text-base"></i>
                </button>
                <button type="button" onclick="toggleWishlist('{{ $basecamp->id }}', this)" class="w-10 h-10 border border-slate-200 hover:border-rose-500 hover:bg-rose-50 rounded-xl flex items-center justify-center transition" title="Simpan ke Wishlist">
                    <i class="fa-regular fa-heart text-slate-700 text-base"></i>
                </button>
            </div>
        </div>

        <!-- 2. Hero Section (Gallery & Overview) -->
        <div class="bc-hero-grid mb-6">
            <!-- Left: Gallery & Photos -->
            <div class="bc-gallery-col">
                <div class="bc-gallery-main">
                    @php
                        $coverImage = $basecamp->cover_image ?: ($basecamp->photos->first()?->path ?? null);
                        $allPhotos = [];
                        if ($basecamp->cover_image) {
                            $allPhotos[] = $basecamp->cover_image;
                        }
                        if ($basecamp->photos) {
                            foreach($basecamp->photos as $photo) {
                                if ($photo->path && $photo->path !== $basecamp->cover_image) {
                                    $allPhotos[] = $photo->path;
                                }
                            }
                        }
                    @endphp
                    
                    <!-- Unified Swipe/Scroll Carousel for Both Desktop and Mobile -->
                    @if(!empty($allPhotos))
                        <div class="bc-carousel-container" id="galleryCarousel">
                            @foreach($allPhotos as $index => $photoPath)
                                <div class="bc-carousel-slide">
                                    <img src="{{ \App\Helpers\ImageHelper::getUrl($photoPath) }}" alt="{{ $basecamp->name }} - Foto {{ $index + 1 }}" class="bc-gallery-img">
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="bc-gallery-placeholder">
                            <div class="text-center">
                                <i class="fa-solid fa-mountain-sun text-4xl mb-2 text-gray-300"></i>
                                <p>Foto Basecamp belum tersedia</p>
                            </div>
                        </div>
                    @endif

                    <!-- Carousel Navigation Arrows (Desktop Only) -->
                    @if(!empty($allPhotos))
                        <button type="button" class="bc-carousel-btn prev" onclick="scrollCarousel(-1)" aria-label="Foto sebelumnya">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" class="bc-carousel-btn next" onclick="scrollCarousel(1)" aria-label="Foto berikutnya">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    @endif

                </div>

                <!-- Bottom Controls Overlay Bar (Below Image Container) -->
                @if(!empty($allPhotos) && isset($liveViewers) && $liveViewers > 0)
                <div class="bc-gallery-bottom-bar flex justify-end">
                    <!-- Live FOMO Badge -->
                    <div class="bc-live-badge">
                        <span class="pulse-dot"></span>
                        <span>{{ $liveViewers }} orang <span class="bc-live-extra">sedang melihat basecamp ini</span></span>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right: Basecamp Overview Card -->
            <div class="bc-widget-col">
                <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-col justify-between h-full w-full">
                    <div class="space-y-4">
                        <h3 class="text-sm font-black text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2.5 uppercase tracking-wide">
                            <i class="fa-solid fa-campground text-secondary"></i>
                            <span>Sekilas Basecamp</span>
                        </h3>
                        <p class="text-xs text-slate-600 leading-relaxed font-medium">
                            {{ $basecamp->short_description ?? 'Basecamp resmi mitra Gede Booking di jalur pendakian Gunung Gede. Menyediakan layanan registrasi pendakian terverifikasi dan fasilitas pendukung keamanan.' }}
                        </p>
                        
                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl text-center">
                                <span class="text-[9px] font-bold text-slate-500 uppercase block mb-0.5">Jalur Ascent</span>
                                <strong class="text-xs font-black text-slate-800">Via {{ $basecamp->trail->name }}</strong>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl text-center">
                                <span class="text-[9px] font-bold text-slate-500 uppercase block mb-0.5">Mulai Tarif</span>
                                <strong class="text-xs font-black text-emerald-700">Rp {{ number_format($minPrice ?: 35000, 0, ',', '.') }}</strong>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl text-center">
                                <span class="text-[9px] font-bold text-slate-500 uppercase block mb-0.5">Jam Buka</span>
                                <strong class="text-xs font-black text-slate-800">05:00 - 22:00</strong>
                            </div>
                            <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl text-center">
                                <span class="text-[9px] font-bold text-slate-500 uppercase block mb-0.5">Status Registrasi</span>
                                <strong class="text-xs font-black text-emerald-600">Terbuka Online</strong>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-3 mt-4">
                        <button type="button" onclick="scrollToSection('booking-sidebar-card')" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-calendar-days"></i>
                            <span>Pilih Tanggal & Booking Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sticky Tab Navigation Bar -->
        <div class="bc-tab-bar">
            <button type="button" onclick="scrollToSection('packages-section')" class="bc-tab active" data-target="packages-section">
                <span class="num">01</span><span>Paket Layanan</span>
            </button>
            <button type="button" onclick="scrollToSection('rentals-section')" class="bc-tab" data-target="rentals-section">
                <span class="num">02</span><span>Sewa Alat</span>
            </button>
            <button type="button" onclick="scrollToSection('location-section')" class="bc-tab" data-target="location-section">
                <span class="num">03</span><span>Lokasi & Peta</span>
            </button>
            <button type="button" onclick="scrollToSection('weather-section')" class="bc-tab" data-target="weather-section">
                <span class="num">04</span><span>Prakiraan Cuaca</span>
            </button>
            <button type="button" onclick="scrollToSection('reviews-section')" class="bc-tab" data-target="reviews-section">
                <span class="num">05</span><span>Ulasan Pendaki</span>
            </button>
        </div>

        <!-- Main Content Grid -->
        <div class="bc-content-grid">
            <!-- Left Column: Details -->
            <div class="bc-left-col">
                <!-- Ringkasan Deskripsi -->
                <div class="bg-white border border-slate-100 rounded-2xl p-6 shadow-sm">
                    <h3 class="text-sm font-extrabold text-slate-800 mb-3 flex items-center gap-2 uppercase tracking-wider">
                        <i class="fa-solid fa-align-left text-secondary"></i> Tentang {{ $basecamp->name }}
                    </h3>
                    <div class="text-slate-600 text-sm leading-relaxed space-y-3">
                        {!! nl2br(e($basecamp->description)) !!}
                    </div>
                </div>

                <!-- Info Strip: Jalur & CTA -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 p-4 bg-gede-600 rounded-2xl mb-8 mt-4">
                    <div class="flex-1">
                        <span class="text-[10px] font-black uppercase tracking-widest text-yellow-300 block mb-0.5">
                            Akses Via {{ $basecamp->trail->name ?? 'Gunung Gede' }}
                        </span>
                        <p class="text-xs text-white/80 leading-relaxed">
                            Booking tiket di basecamp ini langsung via jalur <strong class="text-white">{{ $basecamp->trail->name ?? 'pendakian' }}</strong>. Pilih paket, tanggal, dan jumlah pendaki di form sebelah kanan.
                        </p>
                    </div>
                    <a href="{{ route('trail.show', $basecamp->trail->slug) }}" 
                       class="shrink-0 bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold text-xs py-2 px-4 rounded-lg transition flex items-center gap-1.5">
                        <i class="fa-solid fa-route text-yellow-300"></i>
                        Lihat Jalur
                    </a>
                </div>

                <!-- Paket Pendakian Resmi di Basecamp Ini -->
                <div id="packages-section" class="mb-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-widest text-emerald-800 bg-emerald-100 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                Paket Khusus {{ $basecamp->name }}
                            </span>
                            <h3 class="text-xl font-black font-outfit text-slate-800 mt-1">Paket Pendakian Basecamp {{ $basecamp->name }}</h3>
                            <p class="text-xs text-slate-500">Pilihan paket pendakian resmi yang dikelola langsung oleh {{ $basecamp->name }}</p>
                        </div>
                    </div>

                    @if($basecamp->packages->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($basecamp->packages as $pkg)
                                @php
                                    $iconConfig = match(strtolower($pkg->type ?? 'reguler')) {
                                        'reguler', 'simaksi' => [
                                            'icon' => 'fa-ticket',
                                            'bg' => 'bg-emerald-50',
                                            'border' => 'border-emerald-200/50',
                                            'text' => 'text-emerald-700',
                                            'gradient' => 'from-[#012D1D] to-[#059669]'
                                        ],
                                        'hemat' => [
                                            'icon' => 'fa-backpack',
                                            'bg' => 'bg-emerald-50',
                                            'border' => 'border-emerald-200/50',
                                            'text' => 'text-emerald-700',
                                            'gradient' => 'from-[#013b28] to-[#0D9488]'
                                        ],
                                        'lengkap' => [
                                            'icon' => 'fa-campground',
                                            'bg' => 'bg-emerald-50',
                                            'border' => 'border-emerald-200/50',
                                            'text' => 'text-emerald-700',
                                            'gradient' => 'from-[#014D33] to-[#10B981]'
                                        ],
                                        'vip', 'premium' => [
                                            'icon' => 'fa-crown',
                                            'bg' => 'bg-emerald-50',
                                            'border' => 'border-emerald-200/50',
                                            'text' => 'text-emerald-700',
                                            'gradient' => 'from-[#012D1D] to-[#0D9488]'
                                        ],
                                        default => [
                                            'icon' => 'fa-mountain',
                                            'bg' => 'bg-emerald-50',
                                            'border' => 'border-emerald-200/50',
                                            'text' => 'text-emerald-700',
                                            'gradient' => 'from-[#012D1D] to-[#014D33]'
                                        ]
                                    };
                                @endphp
                                <div class="bg-white border border-slate-200 rounded-2xl p-5 hover:border-emerald-500 hover:shadow-xl transition-all duration-300 group flex flex-col justify-between" style="min-height: 280px;">
                                    <div>
                                        <!-- Package Type Badge -->
                                        <div class="mb-3">
                                            <span class="text-[10px] font-black text-emerald-800 bg-emerald-50 border border-emerald-250 px-2.5 py-1 rounded-lg uppercase tracking-wider inline-block">
                                                {{ strtoupper($pkg->type ?? 'Reguler') }}
                                            </span>
                                        </div>

                                        <h4 class="text-base font-black text-slate-900 mb-2 leading-tight">{{ $pkg->name }}</h4>
                                        <p class="text-xs text-slate-600 line-clamp-3 mb-4 leading-relaxed font-medium">{{ $pkg->description }}</p>
                                    </div>

                                    <div>
                                        <!-- Price Tag -->
                                        <div class="inline-flex items-baseline gap-1 mb-4 bg-emerald-50 border border-emerald-200 px-3 py-2 rounded-xl">
                                            <span class="text-[10px] font-bold text-emerald-800 uppercase">Mulai Dari</span>
                                            <span class="text-xl font-black text-emerald-700">Rp {{ number_format($pkg->final_price, 0, ',', '.') }}</span>
                                            <span class="text-[10px] text-emerald-600 font-medium">/org</span>
                                        </div>

                                        <!-- CTA Button -->
                                        <a href="{{ route('booking.checkout', $pkg->slug) }}?from_basecamp=1" 
                                           class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold text-sm py-3 px-5 rounded-xl shadow-sm transition-all flex items-center justify-center gap-2 group-hover:shadow-md">
                                            <i class="fa-solid fa-calendar-check"></i> 
                                            <span>Pilih Paket</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-6 bg-slate-50 border border-slate-200 rounded-2xl text-center">
                            <i class="fa-solid fa-box-open text-3xl text-slate-300 mb-2"></i>
                            <p class="text-xs text-slate-500">Belum ada paket khusus di basecamp ini.</p>
                        </div>
                    @endif
                </div>

                <!-- 02. Sewa Alat -->
                <div id="rentals-section" class="bc-scroll-target">
                    <div class="bc-section-heading">
                        <div class="section-number">02</div>
                        <div>
                            <h2>Sewa Alat Basecamp</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Lengkapi perlengkapan pendakian Anda dengan menyewa alat di basecamp ini</p>
                        </div>
                    </div>

                    @if($basecamp->rentalItems->where('is_active', true)->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($basecamp->rentalItems->where('is_active', true) as $rental)
                                <div class="bg-white border border-slate-200 rounded-2xl p-5 hover:border-emerald-600 hover:shadow-lg transition-all flex gap-4">
                                    @if($rental->cover_image)
                                        <div class="w-20 h-20 shrink-0 rounded-xl overflow-hidden border border-slate-100">
                                            <img src="{{ asset('storage/' . $rental->cover_image) }}" alt="{{ $rental->name }}" class="w-full h-full object-cover">
                                        </div>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-1">
                                            <h4 class="text-sm font-black text-slate-900 truncate">{{ $rental->name }}</h4>
                                            <span class="text-[10px] font-bold {{ $rental->stock > 0 ? 'text-emerald-600' : 'text-red-500' }} shrink-0">
                                                <i class="fa-solid fa-box"></i> {{ $rental->stock }}
                                            </span>
                                        </div>
                                        @if($rental->description)
                                            <p class="text-xs text-slate-500 line-clamp-2 mb-2">{{ $rental->description }}</p>
                                        @endif
                                        <div class="flex items-center justify-between">
                                            <span class="text-base font-black text-gede-600">Rp {{ number_format($rental->price_per_day, 0, ',', '.') }}<span class="text-xs text-slate-500 font-medium">/hari</span></span>
                                            <span class="text-[10px] font-bold {{ $rental->stock > 0 ? 'text-emerald-600 bg-emerald-50' : 'text-red-500 bg-red-50' }} px-2 py-0.5 rounded-full border {{ $rental->stock > 0 ? 'border-emerald-200' : 'border-red-200' }}">
                                                {{ $rental->stock > 0 ? 'Tersedia' : 'Habis' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-6 bg-slate-50 border border-slate-200 rounded-2xl text-center">
                            <i class="fa-solid fa-toolbox text-3xl text-slate-300 mb-2"></i>
                            <p class="text-xs text-slate-500">Belum ada alat sewa yang tersedia di basecamp ini.</p>
                            <p class="text-[10px] text-slate-500 mt-1">Hubungi admin basecamp untuk informasi ketersediaan alat sewa.</p>
                        </div>
                    @endif
                </div>

                <!-- 03. Lokasi & Peta -->
                <div id="location-section" class="bc-scroll-target">
                    <div class="bc-section-heading">
                        <div class="section-number">03</div>
                        <div>
                            <h2>Lokasi & Akses Peta</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Titik koordinat resmi basecamp untuk panduan navigasi Anda</p>
                        </div>
                    </div>

                    <div class="bc-location-box">
                        <div class="bc-address-bar">
                            <div class="bc-address-text">
                                <i class="fa-solid fa-location-dot text-lg"></i>
                                <span>{{ $basecamp->address ?? 'Kawasan Taman Nasional Gunung Gede, Jawa Barat, Indonesia' }}</span>
                            </div>
                            @php
                                $mapUrl = trim($basecamp->google_maps_url ?? '');
                                if (!$mapUrl && $basecamp->latitude && $basecamp->longitude) {
                                    $mapUrl = "https://www.google.com/maps/search/?api=1&query={$basecamp->latitude},{$basecamp->longitude}";
                                }
                                $mapEmbedUrl = null;
                                if ($basecamp->latitude && $basecamp->longitude) {
                                    $mapEmbedUrl = 'https://www.google.com/maps?q='
                                        . rawurlencode((string) $basecamp->latitude) . ','
                                        . rawurlencode((string) $basecamp->longitude)
                                        . '&hl=id&z=15&output=embed';
                                }
                            @endphp
                            @if($mapUrl)
                            <a href="{{ $mapUrl }}" target="_blank" class="bc-btn-outline !py-2 !px-3.5 !text-xs !bg-gede-50 !border-gede-200 !text-gede-800">
                                <i class="fa-solid fa-map-location-dot"></i>
                                <span>Buka di Google Maps</span>
                            </a>
                            @endif
                        </div>

                        <div class="bc-map-container">
                            @if($mapEmbedUrl)
                            <iframe class="bc-map-iframe" src="{{ $mapEmbedUrl }}" allowfullscreen="" loading="lazy"></iframe>
                            @else
                            <div class="h-full bg-slate-100 flex flex-col items-center justify-center text-slate-500 text-sm gap-2">
                                <i class="fa-solid fa-map text-3xl text-gray-300"></i>
                                <span>Koordinat peta belum diatur oleh admin basecamp</span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 04. Prakiraan Cuaca -->
                <div id="weather-section" class="bc-scroll-target">
                    <div class="bc-section-heading">
                        <div class="section-number">04</div>
                        <div>
                            <h2>Prakiraan Cuaca Kawasan</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Data cuaca real-time untuk persiapan perlengkapan fisik Anda</p>
                        </div>
                    </div>

                    <div class="bc-weather-grid">
                        <div class="bc-weather-card" style="min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem 0.75rem;">
                            <div class="w-10 h-10 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-1 shrink-0">
                                <i class="fa-solid fa-temperature-half text-blue-600 text-sm"></i>
                            </div>
                            <div class="bc-weather-val font-black text-slate-800 text-lg my-auto">{{ $weatherTemperature }}°C</div>
                            <div class="bc-weather-lbl mt-1 shrink-0">Suhu Udara</div>
                        </div>
                        <div class="bc-weather-card" style="min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem 0.75rem;">
                            <div class="w-10 h-10 bg-amber-50 rounded-full flex items-center justify-center mx-auto mb-1 shrink-0">
                                <i class="fa-solid fa-cloud-sun text-amber-600 text-sm"></i>
                            </div>
                            <div class="bc-weather-val font-extrabold text-slate-800 text-xs sm:text-[13px] leading-snug my-auto px-1" style="word-break: keep-all;">{{ $weatherCondition }}</div>
                            <div class="bc-weather-lbl mt-1 shrink-0">Kondisi Langit</div>
                        </div>
                        <div class="bc-weather-card" style="min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem 0.75rem;">
                            <div class="w-10 h-10 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-1 shrink-0">
                                <i class="fa-solid fa-droplet text-emerald-600 text-sm"></i>
                            </div>
                            <div class="bc-weather-val font-black text-slate-800 text-lg my-auto">{{ $weatherHumidity }}%</div>
                            <div class="bc-weather-lbl mt-1 shrink-0">Kelembaban</div>
                        </div>
                        <div class="bc-weather-card" style="min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; padding: 1.25rem 0.75rem;">
                            <div class="w-10 h-10 bg-purple-50 rounded-full flex items-center justify-center mx-auto mb-1 shrink-0">
                                <i class="fa-solid fa-wind text-purple-600 text-sm"></i>
                            </div>
                            <div class="bc-weather-val font-black text-slate-800 text-lg my-auto">{{ $weatherWind }} <span class="text-xs font-normal text-slate-500">km/h</span></div>
                            <div class="bc-weather-lbl mt-1 shrink-0">Kecepatan Angin</div>
                        </div>
                    </div>

                    @if(!empty($weeklyForecast))
                    <div class="bc-forecast-box">
                        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center justify-between">
                            <span><i class="fa-solid fa-calendar-week mr-1.5 text-gede-500"></i>Prakiraan 7 Hari Kedepan</span>
                            <span class="text-[11px] text-slate-500 font-normal">Suhu Maksimal</span>
                        </div>
                        <div class="bc-forecast-grid">
                            @foreach($weeklyForecast as $day)
                            <div class="bc-forecast-day">
                                <div class="day-name">{{ \Carbon\Carbon::parse($day['date'])->isoFormat('dd') }}</div>
                                <div class="my-1.5 text-base text-slate-600">
                                    <i class="fa-solid {{ $day['icon'] ?? 'fa-cloud-sun' }}"></i>
                                </div>
                                <div class="day-temp">{{ $day['temp_max'] }}Â°</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                <!-- 05. Ulasan Pendaki -->
                <div id="reviews-section" class="bc-scroll-target">
                    <div class="bc-section-heading">
                        <div class="section-number">05</div>
                        <div>
                            <h2>Ulasan & Pengalaman Pendaki</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Ulasan transparan dari para pendaki terverifikasi yang pernah check-in di sini</p>
                        </div>
                    </div>

                    @if($recentReviews->isEmpty())
                    <div class="bg-white border border-slate-200 rounded-[16px] p-8 text-center text-slate-500 shadow-sm">
                        <i class="fa-solid fa-comments text-3xl text-gray-300 mb-2"></i>
                        <p class="font-medium">Belum ada ulasan untuk basecamp ini.</p>
                        <p class="text-xs mt-1 text-slate-500">Jadilah pendaki pertama yang membagikan ulasan setelah menyelesaikan pendakian!</p>
                    </div>
                    @else
                    <div class="space-y-4" id="review-list">
                        @foreach($recentReviews as $i => $review)
                        <div class="bc-review-card {{ $i >= 4 ? 'review-hidden hidden' : '' }}">
                            <div class="bc-review-header">
                                <div class="bc-review-user">
                                    <div class="bc-review-avatar">
                                        {{ strtoupper(substr($review->user->name ?? 'P', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="bc-review-name flex items-center gap-1.5">
                                            <span>{{ $review->user->name ?? 'Pendaki Gede' }}</span>
                                            <span class="text-[10px] bg-gede-600 text-white px-1.5 py-0.5 rounded font-bold">
                                                <i class="fa-solid fa-check text-[9px] text-gede-300"></i> Terverifikasi
                                            </span>
                                        </div>
                                        <div class="bc-review-date">{{ $review->created_at->translatedFormat('d F Y') }}</div>
                                    </div>
                                </div>
                                <div class="bc-review-stars text-amber-500 flex gap-0.5">
                                    @for($s = 1; $s <= 5; $s++)
                                        <i class="fa-{{ $s <= $review->rating ? 'solid' : 'regular' }} fa-star text-[10px]"></i>
                                    @endfor
                                </div>
                            </div>

                            <p class="bc-review-text">"{{ $review->comment }}"</p>

                            @if($review->reply)
                            <div class="bc-review-reply">
                                <div class="reply-title">
                                    <i class="fa-solid fa-reply mr-1"></i> Balasan {{ $basecamp->name }}
                                </div>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $review->reply }}</p>
                            </div>
                            @endif
                        </div>
                        @endforeach
                    </div>

                    @if($reviewsCount > 4)
                    <div class="text-center mt-4">
                        <button type="button" onclick="toggleReviews()" id="toggle-review-btn" class="bc-btn-outline !mx-auto !px-6">
                            <i class="fa-solid fa-chevron-down"></i>
                            <span>Lihat Semua Ulasan ({{ $reviewsCount }})</span>
                        </button>
                    </div>
                    @endif
                    @endif
                </div>

            </div>

            <!-- Right Column: Sidebar Quota & Contact -->
            <div class="bc-right-col">
                <!-- Quick Booking Card (Sticky Sidebar) -->
                <div class="bc-sidebar-card !p-5" id="booking-sidebar-card">
                    <div class="bc-sidebar-heading !mb-4 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-ticket text-gede-500 text-lg"></i>
                        <h3>Pemesanan Tiket</h3>
                    </div>

                    @if($basecamp->packages->isNotEmpty())
                        <!-- Form Pemesanan Instan -->
                        <div class="space-y-3.5">
                            <!-- Dropdown Paket -->
                            <div class="space-y-1">
                                <label for="widget_package_slug" class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Pilih Paket Layanan</label>
                                <select id="widget_package_slug" onchange="updateWidgetPricing()" class="w-full text-xs border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white rounded-lg">
                                    @foreach($basecamp->packages as $pkg)
                                        <option value="{{ $pkg->slug }}" data-price="{{ $pkg->final_price }}" data-min="{{ $pkg->min_participants }}" data-max="{{ $pkg->max_participants ?? 15 }}">
                                            {{ $pkg->name }} (Rp {{ number_format($pkg->final_price, 0, ',', '.') }}/org)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Tanggal Pendakian -->
                            <div class="space-y-1">
                                <label for="widget_check_in_date" class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Tanggal Pendakian</label>
                                <input type="date" id="widget_check_in_date" min="{{ now()->toDateString() }}" onchange="checkWidgetQuota()" class="w-full text-xs border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white rounded-lg">
                                <div id="widget_quota_badge" class="hidden text-[10px] font-bold mt-1"></div>
                            </div>

                            <!-- Jumlah Anggota -->
                            <div class="space-y-1">
                                <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Jumlah Pendaki</label>
                                <div class="flex items-center space-x-2 bg-slate-50 p-1 border border-slate-200 rounded-lg">
                                    <button type="button" onclick="decrementWidgetQty()" class="w-8 h-8 bg-white hover:bg-slate-100 flex items-center justify-center font-bold text-slate-700 select-none border border-slate-200 rounded-md shadow-sm">-</button>
                                    <input type="number" id="widget_group_size" value="1" min="1" max="15" readonly class="w-10 text-center font-bold text-sm bg-transparent border-0 focus:ring-0 p-0 text-slate-800">
                                    <button type="button" onclick="incrementWidgetQty()" class="w-8 h-8 bg-white hover:bg-slate-100 flex items-center justify-center font-bold text-slate-700 select-none border border-slate-200 rounded-md shadow-sm">+</button>
                                </div>
                            </div>

                            <!-- Pricing summary & CTA -->
                            <div class="border-t border-slate-100 pt-3.5 space-y-2.5">
                                <div class="flex justify-between items-center text-slate-600 text-xs">
                                    <span>Subtotal Paket (<span id="widget_qty_lbl">1</span> orang)</span>
                                    <strong class="text-slate-800 font-extrabold" id="widget_subtotal">Rp 0</strong>
                                </div>
                                <div class="flex justify-between items-center text-slate-500 text-[10px]">
                                    <span>Biaya Layanan Admin ({{ \App\Domain\Settings\Models\Setting::getValue('tax_percent', 1) }}%)</span>
                                    <strong class="text-slate-600" id="widget_tax">Rp 0</strong>
                                </div>
                                <div class="bg-gede-600 p-3 text-white flex justify-between items-center shadow-sm rounded-xl">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-white/80">Estimasi Total</span>
                                    <strong class="text-sm font-black text-white" id="widget_total" style="color: #ffffff !important;">Rp 0</strong>
                                </div>

                                <div class="flex flex-col gap-2">
                                    @if($mountainStatus === 'closed')
                                        <button disabled class="w-full bg-slate-300 text-slate-500 cursor-not-allowed rounded-xl font-bold py-2.5 px-5 flex items-center justify-center gap-2">
                                            <i class="fa-solid fa-lock"></i> Pendakian Ditutup
                                        </button>
                                    @else
                                        <button type="button" onclick="submitQuickBooking()" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                            <span>Pesan Tiket Sekarang</span>
                                            <i class="fa-solid fa-arrow-right text-sm"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- Fallback jika paket kosong -->
                        <div class="p-4 bg-slate-50 border border-slate-200 text-center rounded-xl">
                            <p class="text-xs text-slate-500">Pemesanan basecamp ini hanya dapat dilakukan melalui rute/paket resmi jalur.</p>
                            <a href="{{ route('trail.show', $basecamp->trail->slug) }}" class="mt-2 block w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition text-center">Lihat Detail Jalur</a>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                            <i class="fa-brands fa-whatsapp text-emerald-600 text-sm"></i>
                            <span>Tanya WA</span>
                        </a>
                        <button type="button" onclick="shareBasecamp()" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center justify-center gap-1.5" id="shareBtn">
                            <i class="fa-solid fa-share-nodes text-slate-500 text-sm"></i>
                            <span>Bagikan</span>
                        </button>
                    </div>
                </div>

                <!-- Quota Harian Card -->
                <div class="bc-sidebar-card">
                    <div class="bc-sidebar-heading">
                        <i class="fa-solid fa-calendar-check text-gede-500 text-lg"></i>
                        <h3>Sisa Kuota Harian</h3>
                    </div>
                    <p class="bc-sidebar-sub">Ketersediaan sisa kuota untuk 14 hari ke depan di basecamp ini.</p>

                    <div class="bc-quota-list">
                        @forelse($quotas as $quota)
                        @php
                            $remaining = max(0, $quota->quota_limit - $quota->quota_used);
                            $quotaPercent = $quota->quota_limit > 0 ? min(100, round(($quota->quota_used / $quota->quota_limit) * 100)) : 0;
                            $barColorClass = $quotaPercent >= 90 ? 'bg-rose-500' : ($quotaPercent >= 70 ? 'bg-amber-500' : 'bg-gede-600');
                            $textClass = $remaining > 50 ? 'text-gede-600' : ($remaining > 20 ? 'text-amber-600' : 'text-rose-600');
                        @endphp
                        <div class="bc-quota-row" style="flex-direction:column; align-items:stretch; gap:8px;">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <div class="bc-quota-date font-bold text-slate-800 text-xs">{{ $quota->date->translatedFormat('d M Y') }}</div>
                                    </div>
                                    <div class="bc-quota-day text-[10px] text-slate-400 font-semibold">{{ $quota->date->translatedFormat('l') }}</div>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-black {{ $textClass }}">{{ $remaining }} Sisa</span>
                                </div>
                            </div>
                            <!-- Custom Progress Bar Row -->
                            <div class="flex items-center gap-1.5 font-mono text-xs justify-center py-1 text-slate-700">
                                <span class="font-extrabold text-slate-300 select-none">[</span>
                                <div class="w-full bg-slate-100 h-5 rounded overflow-hidden relative border border-slate-200/40">
                                    <div class="h-full {{ $barColorClass }} transition-all" style="width: {{ $quotaPercent }}%"></div>
                                    <div class="absolute inset-0 flex items-center justify-center text-[9px] font-black text-slate-700">
                                        {{ $quota->quota_used }} / {{ $quota->quota_limit }}
                                    </div>
                                </div>
                                <span class="text-slate-600 ml-0.5"><i class="fa-solid fa-person-hiking text-xs"></i></span>
                                <span class="font-extrabold text-slate-300 select-none">]</span>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-6 text-slate-500 text-xs">
                            <i class="fa-solid fa-calendar-xmark text-2xl mb-1 block"></i>
                            Jadwal kuota belum dipublish oleh admin.
                        </div>
                        @endforelse
                    </div>
                </div>

                <!-- Info Kontak Basecamp -->
                <div class="bc-sidebar-card">
                    <div class="bc-sidebar-heading">
                        <i class="fa-solid fa-circle-info text-gede-500 text-lg"></i>
                        <h3>Info & Kontak Resmi</h3>
                    </div>
                    <p class="bc-sidebar-sub">Hubungi admin basecamp untuk konfirmasi regrup atau pertanyaan logistik.</p>

                    <div class="space-y-1 mt-3">
                        <div class="bc-contact-row">
                            <span><i class="fa-solid fa-clock"></i> Jam Operasional</span>
                            <strong>05.00 â€“ 22.00 WIB</strong>
                        </div>
                        <div class="bc-contact-row">
                            <span><i class="fa-brands fa-whatsapp text-emerald-600"></i> WhatsApp</span>
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="font-bold text-emerald-700 hover:underline">+{{ $cleanWa }}</a>
                        </div>
                        @if($basecamp->phone && $basecamp->phone !== $basecamp->whatsapp)
                        <div class="bc-contact-row">
                            <span><i class="fa-solid fa-phone"></i> Telepon</span>
                            <a href="tel:{{ $basecamp->phone }}">{{ $basecamp->phone }}</a>
                        </div>
                        @endif
                        @if($basecamp->email && $basecamp->is_email_active)
                        <div class="bc-contact-row">
                            <span><i class="fa-solid fa-envelope"></i> Email</span>
                            <a href="mailto:{{ $basecamp->email }}">{{ $basecamp->email }}</a>
                        </div>
                        @endif
                        @if($basecamp->website && $basecamp->is_website_active)
                        <div class="bc-contact-row">
                            <span><i class="fa-solid fa-globe"></i> Website</span>
                            <a href="{{ Str::startsWith($basecamp->website, 'http') ? $basecamp->website : 'https://' . $basecamp->website }}" target="_blank" class="truncate max-w-[150px] inline-block">{{ preg_replace('#^https?://#', '', $basecamp->website) }}</a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Basecamps Section -->
        @if(isset($relatedBasecamps) && $relatedBasecamps->isNotEmpty())
        <div class="bc-related-section">
            <div class="flex items-center justify-between mb-2">
                <div>
                    <h2 class="text-xl font-black font-outfit text-slate-900">Basecamp Mitra Lain di Jalur {{ $basecamp->trail->name }}</h2>
                    <p class="text-sm text-slate-500">Pilihan basecamp alternatif dengan standar keamanan dan verifikasi resmi</p>
                </div>
                <a href="{{ route('public.basecamps.index', ['trail' => $basecamp->trail_id]) }}" class="text-sm font-bold text-gede-600 hover:text-gede-700 hidden sm:inline-flex items-center gap-1">
                    <span>Lihat Semua</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="bc-related-grid">
                @foreach($relatedBasecamps as $related)
                @php $relMinPrice = $related->packages->min('price'); @endphp
                <a href="{{ route('public.basecamp.show', $related->slug) }}" class="bc-related-card">
                    @if($related->cover_image)
                    <img src="{{ \App\Helpers\ImageHelper::getUrl($related->cover_image) }}" alt="{{ $related->name }}" class="bc-related-img">
                    @else
                    <div class="bc-related-img bg-slate-100 flex items-center justify-center text-slate-500 text-xs">
                        <i class="fa-solid fa-mountain mr-1"></i> Tanpa Foto
                    </div>
                    @endif
                    <div class="bc-related-body">
                        <h3 class="bc-related-title">{{ $related->name }}</h3>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-100">
                            <span class="text-xs text-amber-500 font-bold flex items-center gap-1">
                                <i class="fa-solid fa-star"></i>
                                {{ $related->rating_average > 0 ? number_format($related->rating_average, 1) : 'Baru' }}
                            </span>
                            <span class="text-xs font-bold text-slate-900">
                                Rp{{ number_format($relMinPrice ?: 35000, 0, ',', '.') }}<span class="font-normal text-slate-500">/org</span>
                            </span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif

    </div>

    <!-- Share Modal -->
    <div id="shareModal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm share-backdrop"></div>
        
        <!-- Modal Content -->
        <div class="relative w-full max-w-sm bg-white rounded-none shadow-xl overflow-hidden animate-fade-in-up">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-800">Bagikan Basecamp</h3>
                <button onclick="toggleShareModal()" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 grid grid-cols-4 gap-4 text-center">
                <!-- WhatsApp -->
                <a href="https://api.whatsapp.com/send?text={{ urlencode('Lihat Basecamp ' . $basecamp->name . ' di Gede Booking: ' . url()->current()) }}" target="_blank" class="flex flex-col items-center gap-2 group">
                    <div class="w-12 h-12 mx-auto rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl group-hover:bg-green-500 group-hover:text-white transition-colors">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-600 group-hover:text-slate-800">WhatsApp</span>
                </a>
                <!-- Facebook -->
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" class="flex flex-col items-center gap-2 group">
                    <div class="w-12 h-12 mx-auto rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xl group-hover:bg-blue-600 group-hover:text-white transition-colors">
                        <i class="fa-brands fa-facebook-f"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-600 group-hover:text-slate-800">Facebook</span>
                </a>
                <!-- Instagram -->
                <a href="https://www.instagram.com/" target="_blank" class="flex flex-col items-center gap-2 group">
                    <div class="w-12 h-12 mx-auto rounded-full bg-pink-100 text-pink-600 flex items-center justify-center text-xl group-hover:bg-pink-600 group-hover:text-white transition-colors">
                        <i class="fa-brands fa-instagram"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-600 group-hover:text-slate-800">Instagram</span>
                </a>
                <!-- Copy Link -->
                <button type="button" onclick="copyBasecampLink()" class="flex flex-col items-center gap-2 group cursor-pointer border-0 bg-transparent p-0">
                    <div class="w-12 h-12 mx-auto rounded-full bg-gede-100 text-gede-600 flex items-center justify-center text-lg group-hover:bg-gede-600 group-hover:text-white transition-colors" id="copyLinkIconBox">
                        <i class="fa-regular fa-copy" id="copyLinkIcon"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-600 group-hover:text-slate-800" id="copyLinkText">Salin Tautan</span>
                </button>
            </div>
        </div>
    </div>

<script>
    function changeGalleryImage(src, thumbnailEl) {
        const img = document.getElementById('mainGalleryImage');
        if (img) {
            img.src = src;
            img.removeAttribute('srcset');
        }
        thumbnailEl.parentElement.querySelectorAll('.bc-thumb').forEach(el => {
            el.classList.remove('active');
        });
        thumbnailEl.classList.add('active');
    }

    function scrollToSection(sectionId) {
        const el = document.getElementById(sectionId);
        if (el) {
            const offset = window.innerWidth < 1024 ? 150 : 130;
            const top = el.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
            document.querySelectorAll('[data-target]').forEach(btn => {
                const isMatch = btn.dataset.target === sectionId;
                btn.classList.toggle('active', isMatch);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const sections = ['packages-section', 'rentals-section', 'location-section', 'weather-section', 'reviews-section'];
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const id = entry.target.id;
                    document.querySelectorAll('[data-target]').forEach(btn => {
                        const isMatch = btn.dataset.target === id;
                        btn.classList.toggle('active', isMatch);
                    });
                }
            });
        }, { rootMargin: '-130px 0px -60% 0px', threshold: 0 });
        sections.forEach(id => { const el = document.getElementById(id); if (el) observer.observe(el); });
    });

    function toggleReviews() {
        const hidden = document.querySelectorAll('.review-hidden');
        const btn = document.getElementById('toggle-review-btn');
        if (!btn || hidden.length === 0) return;
        const allHidden = hidden[0].classList.contains('hidden');
        hidden.forEach(el => el.classList.toggle('hidden'));
        if (allHidden) {
            btn.innerHTML = '<i class="fa-solid fa-chevron-up"></i><span>Tutup Ulasan</span>';
        } else {
            btn.innerHTML = '<i class="fa-solid fa-chevron-down"></i><span>Lihat Semua Ulasan ({{ $reviewsCount }})</span>';
        }
    }

    // Modal Bagikan (Share)
    document.addEventListener('click', function(e) {
        var modal = document.getElementById('shareModal');
        // Jika klik di luar konten modal (di area backdrop)
        if (e.target && e.target.classList.contains('share-backdrop')) {
            toggleShareModal();
        }
    });

    function toggleWishlist(basecampId, btn) {
        fetch('/wishlist/toggle/' + basecampId, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            const icon = btn.querySelector('i');
            if (data.status === 'added') {
                icon.className = 'fa-solid fa-heart text-red-500 text-lg';
            } else {
                icon.className = 'fa-regular fa-heart text-slate-700 text-lg';
            }
        })
        .catch(() => {
            // Fallback UI toggle when offline/unauthenticated
            const icon = btn.querySelector('i');
            if (icon.classList.contains('fa-regular')) {
                icon.className = 'fa-solid fa-heart text-red-500 text-lg';
            } else {
                icon.className = 'fa-regular fa-heart text-slate-700 text-lg';
            }
        });
    }

    function shareBasecamp() {
        const title = "{{ $basecamp->name }} - Gede Booking";
        const text = "Booking tiket basecamp resmi {{ $basecamp->name }} Gunung Gede Pangrango via Gede Booking.";
        const url = window.location.href;

        if (navigator.share) {
            navigator.share({
                title: title,
                text: text,
                url: url
            })
            .then(() => console.log('Shared successfully'))
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    console.log('Error sharing:', error);
                    toggleShareModal();
                }
            });
        } else {
            toggleShareModal();
        }
    }

    function toggleShareModal() {
        const modal = document.getElementById('shareModal');
        if (modal) {
            modal.classList.toggle('hidden');
        }
    }

    function copyBasecampLink() {
        const url = window.location.href;
        const iconBox = document.getElementById('copyLinkIconBox');
        const icon = document.getElementById('copyLinkIcon');
        const text = document.getElementById('copyLinkText');
        
        function showCopied() {
            if (icon) icon.className = 'fa-solid fa-check';
            if (text) text.innerText = 'Tersalin!';
            if (iconBox) {
                iconBox.classList.remove('bg-gede-100', 'text-gede-600');
                iconBox.classList.add('bg-gede-600', 'text-white');
            }
            setTimeout(() => {
                if (icon) icon.className = 'fa-solid fa-link';
                if (text) text.innerText = 'Salin Tautan';
                if (iconBox) {
                    iconBox.classList.add('bg-gede-100', 'text-gede-600');
                    iconBox.classList.remove('bg-gede-600', 'text-white');
                }
                toggleShareModal();
            }, 1200);
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(showCopied);
        } else {
            var textArea = document.createElement("textarea");
            textArea.value = url;
            textArea.style.position = "fixed";
            textArea.style.left = "-9999px";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                showCopied();
            } catch (err) {
                alert("Tautan: " + url);
            }
            document.body.removeChild(textArea);
        }
    }

    // Mobile/Desktop Swipe Carousel Listener
    document.addEventListener('DOMContentLoaded', function() {
        var carousel = document.getElementById('galleryCarousel');
        var indexEl = document.getElementById('carouselIndex');
        if (carousel && indexEl) {
            carousel.addEventListener('scroll', function() {
                var width = carousel.clientWidth;
                if (width > 0) {
                    var index = Math.round(carousel.scrollLeft / width) + 1;
                    indexEl.textContent = index;
                }
            });
        }
    });

    function scrollCarousel(direction) {
        var carousel = document.getElementById('galleryCarousel');
        if (carousel) {
            var width = carousel.clientWidth;
            carousel.scrollBy({
                left: direction * width,
                behavior: 'smooth'
            });
        }
    }

    // ===================================================
    // QUICK BOOKING WIDGET LOGIC
    // ===================================================
    @php
        $mappedQuotas = $quotas->mapWithKeys(function($q) {
            return [$q->date->format('Y-m-d') => [
                'limit' => $q->quota_limit,
                'used' => $q->quota_used,
                'available' => max(0, $q->quota_limit - $q->quota_used)
            ]];
        });
    @endphp
    const basecampQuotas = @json($mappedQuotas);
    const taxPercent = {{ \App\Domain\Settings\Models\Setting::getValue('tax_percent', 1) }};
    const packageSelect = document.getElementById('widget_package_slug');
    const groupSizeInput = document.getElementById('widget_group_size');
    const dateInput = document.getElementById('widget_check_in_date');
    const quotaBadge = document.getElementById('widget_quota_badge');

    function updateWidgetPricing() {
        if (!packageSelect) return;
        const selectedOpt = packageSelect.options[packageSelect.selectedIndex];
        if (!selectedOpt) return;

        const price = parseFloat(selectedOpt.dataset.price || 0);
        const minQty = parseInt(selectedOpt.dataset.min || 1);
        const maxQty = parseInt(selectedOpt.dataset.max || 15);

        // Adjust qty limits
        groupSizeInput.min = minQty;
        groupSizeInput.max = maxQty;
        
        let currentQty = parseInt(groupSizeInput.value) || minQty;
        if (currentQty < minQty) currentQty = minQty;
        if (currentQty > maxQty) currentQty = maxQty;
        groupSizeInput.value = currentQty;

        const subtotal = price * currentQty;
        const tax = Math.round(subtotal * (taxPercent / 100));
        const total = subtotal + tax;

        document.getElementById('widget_qty_lbl').innerText = currentQty;
        document.getElementById('widget_subtotal').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('widget_tax').innerText = 'Rp ' + tax.toLocaleString('id-ID');
        document.getElementById('widget_total').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    function incrementWidgetQty() {
        const max = parseInt(groupSizeInput.max) || 15;
        let val = parseInt(groupSizeInput.value) || 1;
        if (val < max) {
            groupSizeInput.value = val + 1;
            updateWidgetPricing();
        }
    }

    function decrementWidgetQty() {
        const min = parseInt(groupSizeInput.min) || 1;
        let val = parseInt(groupSizeInput.value) || 1;
        if (val > min) {
            groupSizeInput.value = val - 1;
            updateWidgetPricing();
        }
    }

    function checkWidgetQuota() {
        if (!dateInput || !quotaBadge) return;
        const dateVal = dateInput.value;
        if (!dateVal) {
            quotaBadge.classList.add('hidden');
            return;
        }

        const qInfo = basecampQuotas[dateVal];
        quotaBadge.classList.remove('hidden');
        if (qInfo !== undefined) {
            const availQuota = qInfo.available;
            const usedQuota = qInfo.used;
            const limitQuota = qInfo.limit;

            if (availQuota <= 0) {
                quotaBadge.className = 'text-[10px] text-rose-600 font-extrabold mt-1 block';
                quotaBadge.innerText = '⚠️ Kuota Habis (Penuh - ' + usedQuota + '/' + limitQuota + ')';
            } else if (availQuota < 10) {
                quotaBadge.className = 'text-[10px] text-amber-600 font-extrabold mt-1 block';
                quotaBadge.innerText = '⚠️ Sisa Kuota Menipis: ' + availQuota + ' (Terisi: ' + usedQuota + '/' + limitQuota + ')';
            } else {
                quotaBadge.className = 'text-[10px] text-emerald-600 font-extrabold mt-1 block';
                quotaBadge.innerText = '✓ Sisa Kuota: ' + availQuota + ' (Terisi: ' + usedQuota + '/' + limitQuota + ')';
            }
        } else {
            const defLimit = {{ \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15) }};
            quotaBadge.className = 'text-[10px] text-emerald-600 font-extrabold mt-1 block';
            quotaBadge.innerText = '✓ Sisa Kuota: ' + defLimit + ' (Terisi: 0/' + defLimit + ')';
        }
    }

    // Pre-select dates if they trigger redirect
    function submitQuickBooking() {
        if (!packageSelect) return;
        const slug = packageSelect.value;
        const date = dateInput.value;
        const qty = groupSizeInput.value;

        if (!date) {
            alert('Silakan pilih tanggal pendakian terlebih dahulu.');
            dateInput.focus();
            return;
        }

        const availQuota = basecampQuotas[date];
        if (availQuota !== undefined && availQuota <= 0) {
            alert('Mohon maaf, kuota pendakian untuk tanggal terpilih sudah habis.');
            return;
        }

        const url = `/booking/checkout/${slug}?from_basecamp=1&check_in_date=${date}&group_size=${qty}`;
        window.location.href = url;
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateWidgetPricing();
    });
</script>
</div><!-- end bc-page-wrapper -->
</div><!-- end hidden lg:block desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-20">

    @php
        $coverImage = $basecamp->cover_image ?: ($basecamp->photos->first()?->path ?? null);
        $allPhotos = [];
        if ($basecamp->cover_image) $allPhotos[] = $basecamp->cover_image;
        if ($basecamp->photos) {
            foreach($basecamp->photos as $photo) {
                if ($photo->path && $photo->path !== $basecamp->cover_image) $allPhotos[] = $photo->path;
            }
        }
    @endphp

    <!-- Hero Image -->
    <div class="relative w-full h-[220px] bg-slate-200 overflow-hidden">
        @if(!empty($allPhotos))
            <div class="flex w-full h-full overflow-x-auto snap-x snap-mandatory scrollbar-none" id="mobileGalleryCarousel">
                @foreach($allPhotos as $idx => $photoPath)
                <div class="w-full h-full shrink-0 snap-center">
                    <img src="{{ \App\Helpers\ImageHelper::getUrl($photoPath) }}" alt="{{ $basecamp->name }} - {{ $idx+1 }}" class="w-full h-full object-cover">
                </div>
                @endforeach
            </div>
            <!-- Photo Counter -->
            <div class="absolute bottom-3 right-3 bg-slate-950/80 backdrop-blur-md border border-white/15 text-[9.5px] font-extrabold text-white px-2.5 py-1 rounded-lg shadow-md flex items-center gap-1">
                <i class="fa-regular fa-image text-[10px] text-white/90"></i>
                <span id="mobileCarouselIndex">1</span>/{{ count($allPhotos) }}
            </div>
        @else
            <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-500">
                <i class="fa-solid fa-mountain-sun text-4xl"></i>
            </div>
        @endif
        <!-- Back Button -->
        <a href="{{ url()->previous() }}" class="absolute top-3 left-3 w-9 h-9 bg-slate-950/80 backdrop-blur-md border border-white/15 rounded-full flex items-center justify-center text-white shadow-md transition active:scale-95 hover:bg-slate-900/80 z-10">
            <i class="fa-solid fa-arrow-left text-sm drop-shadow-xs"></i>
        </a>
        <!-- Share -->
        <button type="button" onclick="shareBasecamp()" class="absolute top-3 right-14 w-9 h-9 bg-slate-950/80 backdrop-blur-md border border-white/15 rounded-full flex items-center justify-center text-white shadow-md transition active:scale-95 hover:bg-slate-900/80 z-10">
            <i class="fa-solid fa-share-nodes text-sm drop-shadow-xs"></i>
        </button>
        <!-- Wishlist -->
        <button type="button" onclick="toggleWishlist('{{ $basecamp->id }}', this)" class="absolute top-3 right-3 w-9 h-9 bg-slate-950/80 backdrop-blur-md border border-white/15 rounded-full flex items-center justify-center text-white shadow-md transition active:scale-95 hover:bg-slate-900/80 z-10">
            <i class="fa-regular fa-heart text-sm drop-shadow-xs"></i>
        </button>
        <!-- Rating Badge Bottom Left -->
        <div class="absolute bottom-3 left-3 bg-slate-950/80 backdrop-blur-md border border-white/15 text-[11px] font-black text-white px-3 py-1.5 rounded-xl shadow-md flex items-center gap-1">
            <i class="fa-solid fa-star text-amber-400 text-[10.5px] drop-shadow-sm"></i>
            {{ number_format($basecamp->rating_average ?? 5.0, 1) }}
            <span class="text-white/80 font-semibold text-[9.5px]">({{ $basecamp->rating_count ?? $reviewsCount }})</span>
        </div>
    </div>

    <!-- Title & Quick Info -->
    <div class="px-4 pt-4 pb-3">
        <div class="flex items-center gap-1.5 mb-1.5">
            <span class="text-[10px] font-extrabold text-secondary bg-teal-50 px-2 py-1 rounded-[4px] border border-teal-100 uppercase">
                <i class="fa-solid fa-route text-[9px]"></i> Via {{ $basecamp->trail->name }}
            </span>
            <span class="text-[10px] font-extrabold text-emerald-800 bg-emerald-50 px-2 py-1 rounded-[4px] border border-emerald-100 uppercase">
                <i class="fa-solid fa-circle-check text-[9px]"></i> Terverifikasi
            </span>
        </div>
        <h1 class="text-xl font-black font-outfit text-slate-900 leading-tight">{{ $basecamp->name }}</h1>
        <p class="text-xs text-slate-600 font-bold mt-1.5"><i class="fa-solid fa-location-dot text-[10px] mr-0.5"></i> {{ $basecamp->address ?? 'Taman Nasional Gunung Gede' }}</p>
    </div>

    <!-- Facilities Chips -->
    @if($basecamp->facilities->isNotEmpty())
    <div class="px-4 pb-3">
        <div class="flex gap-1.5 flex-wrap">
            @foreach($basecamp->facilities->take(6) as $fac)
            <span class="text-[10px] font-extrabold text-slate-700 bg-white border border-slate-100 px-2 py-1 rounded-[6px] flex items-center gap-1 shadow-sm">
                <i class="{{ $fac->icon ?? 'fa-solid fa-check' }} text-secondary text-[10px]"></i> {{ $fac->name }}
            </span>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Mountain Closed Alert -->
    @if($mountainStatus === 'closed')
    <div class="mx-4 mb-3 bg-red-50 border border-red-200 rounded-[8px] p-3 flex items-start gap-2">
        <i class="fa-solid fa-triangle-exclamation text-red-500 text-sm shrink-0 mt-0.5"></i>
        <div>
            <p class="text-xs font-black text-red-800">PENDAKIAN DITUTUP SEMENTARA</p>
            <p class="text-[10.5px] text-red-700 mt-0.5">Seluruh jalur pendakian ditutup untuk pemeliharaan ekosistem.</p>
        </div>
    </div>
    @endif

    <!-- Sticky Mobile Tab Bar -->
    <div class="sticky top-16 z-30 bg-white/95 backdrop-blur-md flex gap-5 overflow-x-auto scrollbar-none px-4 border-b border-slate-100 shadow-[0_4px_12px_rgba(0,0,0,0.06)] mb-3">
        <button onclick="switchMobileTab('m-about-section', this)" class="mobile-tab-btn shrink-0 text-xs font-extrabold py-3.5 border-b-[2.5px] border-amber-500 text-gede-600 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Tentang
        </button>
        <button onclick="switchMobileTab('m-packages-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Paket
        </button>
        @if($basecamp->rentalItems->where('is_active', true)->isNotEmpty())
        <button onclick="switchMobileTab('m-rentals-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Sewa Alat
        </button>
        @endif
        <button onclick="switchMobileTab('m-weather-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Cuaca & Ulasan
        </button>
    </div>

    <!-- ── TAB CONTENT: TENTANG ── -->
    <div id="m-about-section" class="space-y-3">
        <!-- Deskripsi -->
        <div class="px-4">
            <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm">
                <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                    <i class="fa-solid fa-align-left text-secondary text-[11px]"></i> Tentang Basecamp
                </h2>
                <p class="text-xs text-slate-700 leading-relaxed font-medium">
                    {!! nl2br(e(Str::limit($basecamp->description, 400))) !!}
                </p>
            </div>
        </div>

        <!-- Kontak Basecamp -->
        <div class="px-4">
            <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm">
                <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2.5">
                    <i class="fa-solid fa-circle-info text-secondary text-[11px]"></i> Info & Kontak
                </h2>
                <div class="space-y-2 text-xs text-slate-750 font-medium">
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500 font-bold"><i class="fa-solid fa-clock text-[10.5px] mr-1"></i> Jam Operasional</span>
                        <span class="font-black text-slate-700">05:00 – 22:00</span>
                    </div>
                    @if(isset($waUrl))
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500 font-bold"><i class="fa-brands fa-whatsapp text-emerald-600 text-[10.5px] mr-1"></i> WhatsApp</span>
                        <a href="{{ $waUrl }}" target="_blank" class="font-black text-emerald-700">+{{ $cleanWa ?? '' }}</a>
                    </div>
                    @endif
                    @if($basecamp->phone && $basecamp->phone !== ($basecamp->whatsapp ?? ''))
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-50">
                        <span class="text-slate-500 font-bold"><i class="fa-solid fa-phone text-[10.5px] mr-1"></i> Telepon</span>
                        <a href="tel:{{ $basecamp->phone }}" class="font-black text-slate-700">{{ $basecamp->phone }}</a>
                    </div>
                    @endif
                    @if($basecamp->address)
                    <div class="flex items-start gap-2 py-1.5">
                        <i class="fa-solid fa-location-dot text-[10.5px] text-slate-500 shrink-0 mt-0.5"></i>
                        <span class="text-xs text-slate-750 leading-relaxed">{{ $basecamp->address }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ── LOKASI & PETA (INTEGRATED) ── -->
        <div class="mt-4">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-map-location-dot text-secondary text-[11px]"></i> Lokasi & Peta
            </h2>
            <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm space-y-2.5">
                <div class="rounded-[6px] overflow-hidden" style="height: 180px; position: relative;">
                    @if($mapEmbedUrl)
                    <iframe class="w-full h-full border-0 absolute inset-0" src="{{ $mapEmbedUrl }}" allowfullscreen="" loading="lazy"></iframe>
                    @else
                    <div class="w-full h-full bg-slate-50 flex flex-col items-center justify-center text-slate-500 text-[10px] gap-1.5 py-12">
                        <i class="fa-solid fa-map text-xl text-gray-300"></i>
                        <span>Koordinat peta belum diatur</span>
                    </div>
                    @endif
                </div>
                @if($mapUrl)
                <a href="{{ $mapUrl }}" target="_blank" class="w-full bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-[10.5px] py-2 px-3 border border-slate-200 rounded-lg flex items-center justify-center gap-1.5 transition">
                    <i class="fa-solid fa-map-location-dot"></i> Buka di Google Maps
                </a>
                @endif
            </div>
        </div>
    </div>

    <!-- ── TAB CONTENT: PAKET ── -->
    <div class="px-4 mb-3 hidden" id="m-packages-section">
        <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-box-open text-secondary text-[11px]"></i> Paket Pendakian
        </h2>
        @if($basecamp->packages->isNotEmpty())
            <div class="space-y-2.5">
                @foreach($basecamp->packages as $pkg)
                <div class="bg-white border border-slate-100 rounded-[8px] p-3.5 shadow-sm">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] font-black text-secondary bg-teal-50 px-2.5 py-0.5 rounded-[4px] border border-teal-100 uppercase">{{ strtoupper($pkg->type ?? 'Reguler') }}</span>
                    </div>
                    <h4 class="text-[13px] font-extrabold text-slate-900 mb-1">{{ $pkg->name }}</h4>
                    <p class="text-xs text-slate-600 font-semibold line-clamp-2 mb-2.5">{{ $pkg->description }}</p>
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-base font-extrabold text-gede-700">Rp {{ number_format($pkg->final_price, 0, ',', '.') }}</span>
                            <span class="text-[10px] text-slate-600 font-semibold">/orang</span>
                        </div>
                        @if($mountainStatus !== 'closed')
                        <a href="{{ route('booking.checkout', $pkg->slug) }}?from_basecamp=1" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[11px] px-4 py-2 rounded-xl transition flex items-center gap-1">
                            <i class="fa-solid fa-cart-shopping text-[9px]"></i> Booking
                        </a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="bg-white border border-slate-100 rounded-[8px] p-6 shadow-sm text-center">
                <i class="fa-solid fa-box-open text-xl text-slate-300 mb-1"></i>
                <p class="text-[10px] text-slate-500 font-bold">Belum ada paket di basecamp ini.</p>
            </div>
        @endif

        <!-- Sisa Kuota Harian (Mobile) -->
        <div class="mt-5">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-calendar-days text-secondary text-[11px]"></i> Kuota Harian 14 Hari Kedepan
            </h2>
            <div class="bg-white border border-slate-100 rounded-xl overflow-hidden shadow-sm">
                @forelse($quotas as $quota)
                @php
                    $remaining = max(0, $quota->quota_limit - $quota->quota_used);
                    $quotaPercent = $quota->quota_limit > 0 ? min(100, round(($quota->quota_used / $quota->quota_limit) * 100)) : 0;
                    $barColorClass = $quotaPercent >= 90 ? 'bg-rose-500' : ($quotaPercent >= 70 ? 'bg-amber-500' : 'bg-gede-600');
                    $badgeColorClass = $quotaPercent >= 90 ? 'text-rose-600 bg-rose-50 border-rose-100' : ($quotaPercent >= 70 ? 'text-amber-600 bg-amber-50 border-amber-100' : 'text-emerald-600 bg-emerald-50 border-emerald-100');
                @endphp
                <div class="px-3.5 py-3 border-b border-slate-50 last:border-b-0 flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[11.5px] font-extrabold text-slate-855">{{ $quota->date->translatedFormat('d M Y') }}</span>
                            <span class="text-[10px] text-slate-400 font-semibold ml-1.5">({{ $quota->date->translatedFormat('l') }})</span>
                        </div>
                        <span class="text-[9.5px] font-black px-2 py-0.5 rounded-full border {{ $badgeColorClass }}">
                            {{ $remaining }} Slot Tersisa
                        </span>
                    </div>
                    
                    <!-- Progress Bar (Bar Jalan) -->
                    <div class="relative w-full h-2 bg-slate-100 rounded-full overflow-hidden border border-slate-200/40">
                        <div class="h-full {{ $barColorClass }} rounded-full transition-all duration-350" style="width: {{ $quotaPercent }}%"></div>
                    </div>
                    <div class="flex justify-between items-center text-[9px] text-slate-400 font-semibold leading-none">
                        <span>Terpakai: {{ $quota->quota_used }} Slot</span>
                        <span>Kapasitas: {{ $quota->quota_limit }}</span>
                    </div>
                </div>
                @empty
                <div class="p-6 text-center text-xs text-slate-500 font-bold">
                    <i class="fa-solid fa-calendar-xmark text-lg mb-1 block text-slate-350"></i> Jadwal kuota belum dipublish oleh admin.
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ── TAB CONTENT: SEWA ALAT ── -->
    <div class="px-4 mb-3 hidden" id="m-rentals-section">
        <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-toolbox text-secondary text-[11px]"></i> Sewa Alat
        </h2>
        @if($basecamp->rentalItems->where('is_active', true)->isNotEmpty())
            <div class="space-y-2.5">
                @foreach($basecamp->rentalItems->where('is_active', true) as $rental)
                <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm flex gap-3">
                    @if($rental->cover_image)
                        <div class="w-14 h-14 shrink-0 rounded-[6px] overflow-hidden border border-slate-100">
                            <img src="{{ asset('storage/' . $rental->cover_image) }}" alt="{{ $rental->name }}" class="w-full h-full object-cover">
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-1">
                            <h4 class="text-[13px] font-extrabold text-slate-900 truncate">{{ $rental->name }}</h4>
                            <span class="text-[10px] font-extrabold {{ $rental->stock > 0 ? 'text-emerald-600' : 'text-red-500' }} shrink-0">{{ $rental->stock > 0 ? $rental->stock . ' pcs' : 'Habis' }}</span>
                        </div>
                        @if($rental->description)
                            <p class="text-[11px] text-slate-600 font-medium line-clamp-1 mt-0.5">{{ $rental->description }}</p>
                        @endif
                        <div class="flex items-center justify-between mt-1.5">
                            <span class="text-sm font-extrabold text-gede-700">Rp {{ number_format($rental->price_per_day, 0, ',', '.') }}<span class="text-[10px] text-slate-600 font-semibold">/hari</span></span>
                            <span class="text-[10px] font-extrabold {{ $rental->stock > 0 ? 'text-emerald-600 bg-emerald-50' : 'text-red-500 bg-red-50' }} px-1.5 py-0.5 rounded-[4px] border {{ $rental->stock > 0 ? 'border-emerald-100' : 'border-red-100' }}">
                                {{ $rental->stock > 0 ? 'Tersedia' : 'Habis' }}
                            </span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @else
            <div class="bg-white border border-slate-100 rounded-[8px] p-5 shadow-sm text-center">
                <i class="fa-solid fa-toolbox text-lg text-slate-300 mb-1 block"></i>
                <p class="text-[10px] text-slate-500 font-bold">Belum ada alat sewa tersedia.</p>
            </div>
        @endif
    </div>

    <!-- ── TAB CONTENT: CUACA & KUOTA ── -->
    <div id="m-weather-section" class="space-y-3 hidden">
        <!-- Prakiraan Cuaca -->
        <div class="px-4">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-cloud-sun text-secondary text-[11px]"></i> Cuaca Saat Ini
            </h2>
            <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm grid grid-cols-4 gap-2 text-center">
                <!-- Suhu -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-temperature-half text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-slate-800 leading-tight block">{{ $weatherTemperature }}°C</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Suhu</span>
                    </div>
                </div>
                <!-- Langit -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-cloud-sun text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-[9.5px] font-black text-slate-800 leading-tight block truncate max-w-[70px]" title="{{ $weatherCondition }}">{{ Str::limit($weatherCondition, 10) }}</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Langit</span>
                    </div>
                </div>
                <!-- Lembab -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-650 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-droplet text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-blue-650 leading-tight block">{{ $weatherHumidity }}%</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Lembab</span>
                    </div>
                </div>
                <!-- Angin -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-teal-50 text-teal-650 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-wind text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-teal-700 leading-tight block">{{ $weatherWind }} <span class="text-[7.5px] font-bold">km/j</span></span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Angin</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── ULASAN (INTEGRATED) ── -->
        <div class="mt-4">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-star text-secondary text-[11px]"></i> Ulasan ({{ $reviewsCount }})
            </h2>
            @if(isset($recentReviews) && $recentReviews->isNotEmpty())
            <div class="space-y-2.5">
                @foreach($recentReviews->take(5) as $rev)
                @php
                    $rWords = explode(' ', $rev->user->name);
                    $rInit = strtoupper(substr($rWords[0], 0, 1) . (isset($rWords[1]) ? substr($rWords[1], 0, 1) : ''));
                @endphp
                <div class="bg-white border border-slate-105 rounded-[8px] p-3 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-full bg-gradient-to-br from-gede-600 to-secondary flex items-center justify-center text-white text-[10px] font-black shrink-0">{{ $rInit }}</div>
                        <div class="min-w-0 flex-grow">
                            <h4 class="text-xs font-extrabold text-slate-800 truncate">{{ $rev->user->name }}</h4>
                            <div class="flex items-center gap-1">
                                <div class="flex text-amber-400 text-[9px] gap-px">
                                    @for($si = 1; $si <= 5; $si++)
                                    <i class="fa{{ $si <= $rev->rating ? '-solid' : '-regular' }} fa-star"></i>
                                    @endfor
                                </div>
                                <span class="text-[9px] text-slate-500 font-bold">{{ $rev->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-750 leading-relaxed font-medium italic">"{{ Str::limit($rev->comment, 120) }}"</p>
                </div>
                @endforeach
            </div>
            @else
            <div class="bg-white border border-slate-100 rounded-[8px] p-5 shadow-sm text-center">
                <p class="text-xs text-slate-600 font-bold">Belum ada ulasan.</p>
            </div>
            @endif
        </div>
    </div>

<script>
    // Mobile gallery scroll index
    document.addEventListener('DOMContentLoaded', function() {
        var mCarousel = document.getElementById('mobileGalleryCarousel');
        var mIndexEl = document.getElementById('mobileCarouselIndex');
        if (mCarousel && mIndexEl) {
            mCarousel.addEventListener('scroll', function() {
                var width = mCarousel.clientWidth;
                if (width > 0) {
                    var index = Math.round(mCarousel.scrollLeft / width) + 1;
                    mIndexEl.textContent = index;
                }
            });
        }

        // Mobile tab switcher for content grouping
        window.switchMobileTab = function(sectionId, btn) {
            const mobileSections = ['m-about-section', 'm-packages-section', 'm-rentals-section', 'm-weather-section'];
            mobileSections.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.classList.add('hidden');
            });

            const activeEl = document.getElementById(sectionId);
            if (activeEl) activeEl.classList.remove('hidden');

            document.querySelectorAll('.mobile-tab-btn').forEach(b => {
                b.classList.remove('border-amber-500', 'text-gede-600', 'font-extrabold');
                b.classList.add('border-transparent', 'text-slate-500', 'font-bold');
            });
            btn.classList.remove('border-transparent', 'text-slate-500', 'font-bold');
            btn.classList.add('border-amber-500', 'text-gede-600', 'font-extrabold');

            // Scroll container into view if needed
            btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
        };
    });
</script>
</div><!-- end mobile view -->
@endsection
