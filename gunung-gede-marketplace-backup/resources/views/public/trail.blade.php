@extends('layouts.app')

@section('title', $trail->name . ' - GEDEBOOKING')
@section('meta_description', 'Jelajahi jalur ' . $trail->name . ' — informasi jalur pendakian, basecamp tersedia, dan booking online tiket pendakian Gunung Gede.')
@section('og_title', $trail->name . ' - GEDEBOOKING')
@section('og_description', 'Informasi lengkap jalur pendakian ' . $trail->name . ' — rute, basecamp, dan paket pendakian Gunung Gede.')
@section('og_image', $trail->cover_image ? \App\Helpers\ImageHelper::getUrl($trail->cover_image) : '')

@section('json_ld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Beranda", "item": "{{ url('/') }}"},
        {"@type": "ListItem", "position": 2, "name": "Jalur Pendakian", "item": "{{ url('/trails') }}"},
        {"@type": "ListItem", "position": 3, "name": "{{ $trail->name }}", "item": "{{ request()->url() }}"}
    ]
}
</script>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/basecamp.css') }}?v={{ time() }}">
<style>
.trail-tab-bar { position: fixed; top: 4rem; left: 0; right: 0; z-index: 91; display: flex; justify-content: center; gap: 2rem; background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(12px); border-bottom: 1px solid #E5E7EB; overflow-x: auto; scrollbar-width: none; border-radius: 0; padding: 0 calc(max(1.25rem, (100% - 64rem) / 2)); }
.trail-tab-bar::-webkit-scrollbar { display: none; }
.trail-tab { background: none; color: #64748B; border: none; padding: 1rem 0.25rem; cursor: pointer; white-space: nowrap; flex-shrink: 0; border-bottom: 3px solid transparent; margin-bottom: -1px; font-size: 0.875rem; font-weight: 700; transition: all 0.2s; display: flex; align-items: center; gap: 0.5rem; border-radius: 0px !important; }
.trail-tab span.num { font-size: 0.7rem; font-weight: 800; color: #475569; background: #F1F5F9; border: 1px solid #E2E8F0; padding: 0.15rem 0.45rem; border-radius: 0px !important; transition: all 0.2s; }
.trail-tab:hover { color: #D97706 !important; border-bottom-color: #F59E0B !important; border-radius: 0px !important; }
.trail-tab:hover span { color: #D97706 !important; }
.trail-tab:hover span.num { color: #D97706 !important; background: #FFFBEB !important; border-color: #FDE68A !important; }
.trail-tab.active { color: #012D1D !important; border-bottom-color: #F59E0B !important; font-weight: 900; border-radius: 0px !important; }
.trail-tab.active span.num { color: #D97706 !important; background: #FEF3C7 !important; border-color: #FDE68A !important; }
.trail-content-grid { display: flex; flex-direction: column; gap: 2.5rem; padding-top: 5.5rem; }
@media (min-width: 1024px) { .trail-content-grid { flex-direction: row; align-items: flex-start; } }
.trail-left-col { display: flex; flex-direction: column; gap: 3rem; flex: 1; min-width: 0; }
.trail-right-col { display: flex; flex-direction: column; gap: 1.5rem; width: 100%; flex-shrink: 0; }
@media (min-width: 1024px) { .trail-right-col { width: 20rem; position: sticky; top: 7rem; } }
.trail-scroll-target { scroll-margin-top: 8.5rem !important; }
.trail-section-heading { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.25rem; }
.trail-section-heading .section-number { font-size: 1rem; font-weight: 800; color: #fff; background: #012D1D; width: 2rem; height: 2rem; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.trail-section-heading h2 { font-size: 1.15rem; font-weight: 800; color: #111827; margin: 0; letter-spacing: -0.01em; }
@media (max-width: 1023px) {
  .trail-tab-bar { display: none !important; }
  .trail-content-grid { padding-top: 0; }
}
</style>
@endpush

@section('content')
@php
    $trailRaw = $trail->cover_image ?: null;
    $imageUrl = $trailRaw ? (Str::startsWith($trailRaw, 'http') ? $trailRaw : asset('storage/' . $trailRaw)) : asset('images/trail-default.svg');
    $galleryImages = $trail->gallery_images ?? [];

    $elevation = $trail->elevation_m ?: 0;
    $tempMin = $trail->temperature_min ?: 5;
    $tempMax = $trail->temperature_max ?: 15;
    $difficultyLabels = [
        'easy' => ['Mudah', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
        'moderate' => ['Sedang', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
        'hard' => ['Sulit', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
        'expert' => ['Expert', 'bg-emerald-50 text-emerald-800 border border-emerald-200'],
    ];
    $diff = $difficultyLabels[$trail->difficulty] ?? ['Tidak Diketahui', 'bg-slate-100 text-slate-800'];
    $basecampCount = $basecamps->count();
    $highlights = $trail->highlights ? (is_array($trail->highlights) ? $trail->highlights : json_decode($trail->highlights, true)) : [];
    $precautions = $trail->precautions ? (is_array($trail->precautions) ? $trail->precautions : json_decode($trail->precautions, true)) : [];
@endphp

<!-- Breadcrumbs -->
<div class="hidden lg:block">
<x-page-header thin class="!pt-4 !pb-3" :breadcrumbs="[['Beranda', route('home')], ['Jalur Pendakian', route('public.trails.index')], [$trail->name, null]]" />

<!-- ========== TRAIL INFO HERO (Desktop Premium Banner) ========== -->
<div style="background:linear-gradient(135deg,#012D1D 0%,#014D33 60%,#0D9488 100%);" class="text-white relative overflow-hidden shadow-sm">
    <div class="absolute -top-12 -right-12 w-80 h-80 bg-white/5 rounded-full blur-2xl"></div>
    <div class="absolute -bottom-12 -left-12 w-64 h-64 bg-teal-400/10 rounded-full blur-2xl"></div>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 relative z-10">
        <!-- Breadcrumb & Badges -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-2 text-xs font-bold text-teal-200/90">
                <a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a>
                <i class="fa-solid fa-chevron-right text-[9px] opacity-60"></i>
                <a href="{{ route('public.trails.index') }}" class="hover:text-white transition">Jalur Pendakian</a>
                <i class="fa-solid fa-chevron-right text-[9px] opacity-60"></i>
                <span class="text-white">{{ $trail->name }}</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="bg-white/20 backdrop-blur-md text-white text-[10px] font-black px-3 py-1 rounded-lg uppercase tracking-wider shadow-sm border border-white/20">
                    KODE: {{ $trail->code }}
                </span>
                <span class="bg-emerald-500/90 text-white text-[10px] font-black px-3 py-1 rounded-lg uppercase tracking-wider shadow-sm">
                    Tingkat: {{ $diff[0] }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
            <div class="lg:col-span-2">
                <h1 class="text-2xl sm:text-4xl font-black font-outfit leading-tight tracking-tight mb-2.5" style="color:#ffffff !important;">{{ $trail->name }}</h1>
                <p class="text-xs sm:text-sm leading-relaxed mb-5 max-w-2xl font-medium" style="color:rgba(255,255,255,0.92) !important;">{{ $trail->description }}</p>
                
                <!-- Quick Specs Chips -->
                <div class="flex flex-wrap gap-2 sm:gap-3 pt-2">
                    <div style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);" class="px-3.5 py-2 rounded-xl flex items-center gap-2.5">
                        <i class="fa-solid fa-route text-amber-300 text-sm"></i>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold block" style="color:rgba(255,255,255,0.75) !important;">Jarak Rute</span>
                            <span class="text-xs font-black" style="color:#ffffff !important;">{{ $trail->distance_km }} Km</span>
                        </div>
                    </div>
                    <div style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);" class="px-3.5 py-2 rounded-xl flex items-center gap-2.5">
                        <i class="fa-solid fa-clock text-amber-300 text-sm"></i>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold block" style="color:rgba(255,255,255,0.75) !important;">Estimasi Waktu</span>
                            <span class="text-xs font-black" style="color:#ffffff !important;">±{{ $trail->estimated_hours }} Jam</span>
                        </div>
                    </div>
                    <div style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);" class="px-3.5 py-2 rounded-xl flex items-center gap-2.5">
                        <i class="fa-solid fa-mountain text-amber-300 text-sm"></i>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold block" style="color:rgba(255,255,255,0.75) !important;">Ketinggian</span>
                            <span class="text-xs font-black" style="color:#ffffff !important;">{{ number_format($elevation, 0, ',', '.') }} MDPL</span>
                        </div>
                    </div>
                    <div style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);" class="px-3.5 py-2 rounded-xl flex items-center gap-2.5">
                        <i class="fa-solid fa-campground text-amber-300 text-sm"></i>
                        <div>
                            <span class="text-[9px] uppercase font-extrabold block" style="color:rgba(255,255,255,0.75) !important;">Basecamp Aktif</span>
                            <span class="text-xs font-black" style="color:#ffffff !important;">{{ $basecampCount }} Mitra</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Header Quick Action Card -->
            <div style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);" class="hidden lg:block p-5 rounded-2xl space-y-3">
                <div class="flex items-center justify-between border-b border-white/20 pb-2.5">
                    <span class="text-xs font-bold" style="color:rgba(255,255,255,0.85) !important;">Rute Awal / Start</span>
                    <span class="text-xs font-black flex items-center gap-1" style="color:#ffffff !important;"><i class="fa-solid fa-location-dot text-amber-300 text-[10px]"></i> {{ $trail->starting_point }}</span>
                </div>
                <div class="flex items-center justify-between border-b border-white/20 pb-2.5">
                    <span class="text-xs font-bold" style="color:rgba(255,255,255,0.85) !important;">Titik Akhir / Muncak</span>
                    <span class="text-xs font-black flex items-center gap-1" style="color:#ffffff !important;"><i class="fa-solid fa-flag-checkered text-amber-300 text-[10px]"></i> {{ $trail->ending_point }}</span>
                </div>
                <div class="pt-1">
                    <a href="#trail-basecamp" style="background:#ffffff;color:#012D1D !important;font-weight:900;" class="w-full text-center hover:bg-slate-100 text-xs py-2.5 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-calendar-check text-emerald-700"></i> Pilih Basecamp &amp; Booking
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========== TAB BAR (Desktop only) ========== -->
<div class="trail-tab-bar hidden lg:flex">
    <button type="button" onclick="scrollToSection('trail-ikhtisar')" class="trail-tab active" data-target="trail-ikhtisar">
        <span class="num">01</span><span>Ikhtisar</span>
    </button>
    <button type="button" onclick="scrollToSection('trail-rute')" class="trail-tab" data-target="trail-rute">
        <span class="num">02</span><span>Rute & Peta</span>
    </button>
    <button type="button" onclick="scrollToSection('trail-basecamp')" class="trail-tab" data-target="trail-basecamp">
        <span class="num">03</span><span>Basecamp & Paket</span>
    </button>
    <button type="button" onclick="scrollToSection('trail-cuaca')" class="trail-tab" data-target="trail-cuaca">
        <span class="num">04</span><span>Prakiraan Cuaca</span>
    </button>
</div>

<!-- ========== MAIN CONTENT WITH TABS ========== -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="trail-content-grid">

        <!-- Left Column -->
        <div class="trail-left-col">

            <!-- SECTION 01: IKHTISAR -->
            <div id="trail-ikhtisar" class="trail-scroll-target">
                <div class="trail-section-heading">
                    <div class="section-number">01</div>
                    <div>
                        <h2>Ikhtisar Jalur {{ $trail->name }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Informasi umum dan persiapan pendakian</p>
                    </div>
                </div>

                <!-- About -->
                <div class="card mb-5">
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3">Tentang {{ $trail->name }}</h3>
                    <p class="text-sm text-slate-700 leading-relaxed font-medium">{{ $trail->description }}</p>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-5">
                    <div class="card text-center py-3 px-2">
                        <span class="w-8 h-8 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center mx-auto mb-1.5"><i class="fa-solid fa-road text-sm"></i></span>
                        <span class="text-xs text-slate-500 block">Jarak</span>
                        <strong class="text-lg font-black text-slate-800 block">{{ $trail->distance_km }}</strong>
                        <span class="text-[9px] text-slate-500">Kilometer</span>
                    </div>
                    <div class="card text-center py-3 px-2">
                        <span class="w-8 h-8 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center mx-auto mb-1.5"><i class="fa-solid fa-clock text-sm"></i></span>
                        <span class="text-xs text-slate-500 block">Durasi</span>
                        <strong class="text-lg font-black text-slate-800 block">{{ $trail->estimated_hours }}</strong>
                        <span class="text-[9px] text-slate-500">Jam</span>
                    </div>
                    <div class="card text-center py-3 px-2">
                        <span class="w-8 h-8 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center mx-auto mb-1.5"><i class="fa-solid fa-mountain text-sm"></i></span>
                        <span class="text-xs text-slate-500 block">Ketinggian</span>
                        <strong class="text-lg font-black text-slate-800 block">{{ number_format($elevation, 0, ',', '.') }}</strong>
                        <span class="text-[9px] text-slate-500">MDPL</span>
                    </div>
                    <div class="card text-center py-3 px-2">
                        <span class="w-8 h-8 bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl flex items-center justify-center mx-auto mb-1.5"><i class="fa-solid fa-temperature-high text-sm"></i></span>
                        <span class="text-xs text-slate-500 block">Suhu</span>
                        <strong class="text-lg font-black text-slate-800 block">{{ $tempMin }}-{{ $tempMax }}</strong>
                        <span class="text-[9px] text-slate-500">Derajat C</span>
                    </div>
                </div>

                <!-- Highlights -->
                @if(!empty($highlights))
                    <div class="card mb-5">
                        <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3 flex items-center gap-2">
                            <span class="w-7 h-7 bg-gede-100 text-gede-600 rounded-xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-star"></i></span>
                            Point of Interest
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($highlights as $item)
                                <div class="flex items-start bg-gede-50/50 border border-gede-100/50 p-2.5 rounded-lg">
                                    <span class="w-6 h-6 bg-gede-100 text-gede-600 rounded-lg flex items-center justify-center text-[10px] shrink-0 mt-0.5 mr-2.5"><i class="fa-solid fa-location-dot"></i></span>
                                    <span class="text-sm text-slate-700 font-medium">{{ $item }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Precautions -->
                @if(!empty($precautions))
                    <div class="card mb-5">
                        <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3 flex items-center gap-2">
                            <span class="w-7 h-7 bg-gede-100 text-gede-600 rounded-xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-shield-halved"></i></span>
                            Hal yang Perlu Diperhatikan
                        </h3>
                        <div class="space-y-2">
                            @foreach($precautions as $item)
                                <div class="flex items-start bg-gede-50/50 border border-gede-100/50 p-2.5 rounded-lg">
                                    <span class="w-5 h-5 bg-gede-100 text-gede-600 rounded-lg flex items-center justify-center text-[9px] shrink-0 mt-0.5 mr-2.5"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                    <span class="text-sm text-slate-700">{{ $item }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- STACKED SECTIONS: Perlengkapan Wajib & Musim Terbaik (Full Width Single Column) -->
                <div class="space-y-5 mb-5">
                    <!-- Perlengkapan Wajib (Grid 4 Kolom Melebar Rapi) -->
                    <div class="card bg-white border border-slate-100 shadow-sm rounded-2xl p-5 sm:p-6">
                        <h3 class="text-sm font-extrabold font-outfit text-slate-800 uppercase tracking-tight mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <span class="w-7 h-7 bg-emerald-50 text-emerald-700 rounded-xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-backpack"></i></span>
                            Perlengkapan Wajib Pendakian
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @php
                            $gearList = [
                                ['Tenda / Shelter', 'Untuk bermalam di jalur'],
                                ['Air Minum 3L+', 'Per orang per hari'],
                                ['Logistik 2 Hari', 'Snack & makanan berat'],
                                ['Pakaian Hangat', 'Jaket & sarung tangan'],
                                ['P3K Lengkap', 'Obat-obatan pribadi'],
                                ['Headlamp', 'Baterai cadangan'],
                                ['Peta & Kompas', 'GPS penunjuk arah'],
                                ['Raincoat', 'Jas hujan & cover bag'],
                            ];
                            @endphp
                            @foreach($gearList as $gear)
                                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-100 hover:border-emerald-200 transition space-y-1">
                                    <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600 text-xs shrink-0"></i> {{ $gear[0] }}</p>
                                    <p class="text-[11px] text-slate-500 font-medium pl-4 leading-tight">{{ $gear[1] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Musim Terbaik Mendaki -->
                    <div class="card bg-white border border-slate-100 shadow-sm rounded-2xl p-5 sm:p-6">
                        <h3 class="text-sm font-extrabold font-outfit text-slate-800 uppercase tracking-tight mb-4 flex items-center gap-2 border-b border-slate-100 pb-3">
                            <span class="w-7 h-7 bg-emerald-50 text-emerald-700 rounded-xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-calendar-days"></i></span>
                            Musim Terbaik Pendakian
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div class="p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-black text-amber-900 uppercase tracking-wider bg-amber-200/80 px-2.5 py-1 rounded-lg inline-block"><i class="fa-solid fa-sun text-[9px] mr-1"></i>Musim Kemarau</span>
                                    <span class="text-xs font-black text-amber-950 bg-amber-200/80 px-2 py-0.5 rounded-md">Rekomendasi</span>
                                </div>
                                <p class="text-sm font-black text-amber-950">April – Oktober</p>
                                <p class="text-xs font-bold leading-relaxed" style="color:#78350f !important;">Cuaca cerah, kondisi jalur cenderung kering, serta pemandangan di Puncak Gunung Gede dan Alun-alun Suryakencana sangat optimal.</p>
                            </div>
                            <div class="p-4 sm:p-5 rounded-2xl bg-blue-50 border border-blue-200 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-black text-blue-900 uppercase tracking-wider bg-blue-200/80 px-2.5 py-1 rounded-lg inline-block"><i class="fa-solid fa-cloud-rain text-[9px] mr-1"></i>Musim Hujan</span>
                                    <span class="text-xs font-black text-blue-950 bg-blue-200/80 px-2 py-0.5 rounded-md">Waspada</span>
                                </div>
                                <p class="text-sm font-black text-blue-950">November – Maret</p>
                                <p class="text-xs font-bold leading-relaxed" style="color:#1e3a8a !important;">Jalur licin dan sering berkabut tebal. Membutuhkan perlengkapan ekstra tahan air dan kehati-hatian ekstra.</p>
                            </div>
                        </div>

                        <div class="bg-emerald-50/60 p-3.5 rounded-xl border border-emerald-100 flex items-center gap-3">
                            <i class="fa-solid fa-lightbulb text-emerald-600 text-lg shrink-0"></i>
                            <p class="text-xs text-emerald-800 font-semibold leading-relaxed">Saran Pendakian: Disarankan booking tiket simaksi dan paket pendakian 2-3 minggu sebelum tanggal keberangkatan agar kuota jalur tetap aman.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 02: RUTE & PETA -->
            <div id="trail-rute" class="trail-scroll-target">
                <div class="trail-section-heading">
                    <div class="section-number">02</div>
                    <div>
                        <h2>Rute & Peta {{ $trail->name }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Peta interaktif dan detail checkpoint pendakian</p>
                    </div>
                </div>

                <!-- Map with Leaflet Interactive Route & Basecamps -->
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

                <div class="card mb-5">
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3 flex items-center gap-2">
                        <span class="w-8 h-8 bg-gede-100 text-gede-600 rounded-xl flex items-center justify-center text-sm shrink-0"><i class="fa-solid fa-map"></i></span>
                        Peta Jalur
                    </h3>
                    <div class="bg-slate-50 rounded-xl overflow-hidden border border-slate-200 relative shadow-inner">
                        <div id="trail-map" class="w-full h-80 sm:h-96 z-10"></div>
                    </div>
                    <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-slate-500 px-1">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-gede-50 text-gede-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-location-dot"></i>
                            </span>
                            <span class="leading-relaxed">
                                Rute: <strong class="text-slate-800 font-bold">{{ $trail->starting_point }}</strong> menuju <strong class="text-slate-800 font-bold">{{ $trail->ending_point }}</strong>
                            </span>
                        </div>
                        @php
                            if ($trail->latitude && $trail->longitude) {
                                $mapUrl = "https://www.google.com/maps/search/?api=1&query={$trail->latitude},{$trail->longitude}";
                            } else {
                                $mapUrl = trim($trail->google_maps_url ?? '');
                            }
                            if (!$mapUrl) {
                                $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($trail->name . ' Gunung Gede');
                            }
                        @endphp
                        <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-1.5 bg-gede-50 hover:bg-gede-100 text-gede-700 hover:text-gede-800 font-bold px-3.5 py-2 rounded-xl transition shrink-0">
                            <span>Buka di Google Maps</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[9.5px]"></i>
                        </a>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const isCibodas = @json(str_contains(strtolower($trail->name), 'cibodas'));
                        
                        let routeCoords = [];
                        let posMarkers = [];
                        let startLat = {{ $trail->latitude ?? -6.793 }};
                        let startLng = {{ $trail->longitude ?? 106.979 }};

                        if (isCibodas) {
                            startLat = -6.7408;
                            startLng = 106.9961;
                            routeCoords = [
                                [-6.7408, 106.9961],
                                [-6.7490, 106.9930],
                                [-6.7570, 106.9890],
                                [-6.7645, 106.9855],
                                [-6.7725, 106.9830],
                                [-6.7770, 106.9810],
                                [-6.7820, 106.9815],
                                [-6.7897, 106.9792]
                            ];
                            posMarkers = [
                                { name: "Gerbang Cibodas (Titik Awal)", coords: [-6.7408, 106.9961], isStart: true },
                                { name: "Pos Telaga Biru", coords: [-6.7570, 106.9890] },
                                { name: "Pos Rawa Panyangcangan", coords: [-6.7645, 106.9855] },
                                { name: "Pos Air Panas", coords: [-6.7725, 106.9830] },
                                { name: "Pos Kandang Batu", coords: [-6.7770, 106.9810] },
                                { name: "Pos Kandang Badak", coords: [-6.7820, 106.9815] },
                                { name: "Puncak Gunung Gede", coords: [-6.7897, 106.9792], isEnd: true }
                            ];
                        } else {
                            startLat = -6.7724;
                            startLng = 107.0035;
                            routeCoords = [
                                [-6.7724, 107.0035],
                                [-6.7760, 107.0005],
                                [-6.7800, 106.9980],
                                [-6.7835, 106.9940],
                                [-6.7850, 106.9920],
                                [-6.7860, 106.9900],
                                [-6.7885, 106.9840],
                                [-6.7897, 106.9792]
                            ];
                            posMarkers = [
                                { name: "Gerbang Gunung Putri (Titik Awal)", coords: [-6.7724, 107.0035], isStart: true },
                                { name: "Pos 1 (Tanah Merah)", coords: [-6.7760, 107.0005] },
                                { name: "Pos 2 (Legok Leunca)", coords: [-6.7800, 106.9980] },
                                { name: "Pos 3 (Buntut Lutung)", coords: [-6.7835, 106.9940] },
                                { name: "Pos 4 (Lawang Saketeng)", coords: [-6.7850, 106.9920] },
                                { name: "Pos 5 (Simpang Maleber)", coords: [-6.7860, 106.9900] },
                                { name: "Alun-alun Suryakencana", coords: [-6.7885, 106.9840] },
                                { name: "Puncak Gunung Gede", coords: [-6.7897, 106.9792], isEnd: true }
                            ];
                        }

                        function createTrailMap(containerId) {
                            const mapEl = document.getElementById(containerId);
                            if (!mapEl) return null;
                            
                            const map = L.map(containerId).setView([startLat, startLng], 13);

                            const googleTerrain = L.tileLayer('https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                                maxZoom: 20, subdomains: ['mt0','mt1','mt2','mt3'], attribution: '&copy; Google Maps'
                            });
                            const googleHybrid = L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                                maxZoom: 20, subdomains: ['mt0','mt1','mt2','mt3'], attribution: '&copy; Google Maps'
                            });
                            const googleRoadmap = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                                maxZoom: 20, subdomains: ['mt0','mt1','mt2','mt3'], attribution: '&copy; Google Maps'
                            });

                            googleTerrain.addTo(map);

                            L.control.layers({
                                "Google Terrain": googleTerrain,
                                "Google Satellite": googleHybrid,
                                "Google Roadmap": googleRoadmap
                            }).addTo(map);

                            L.polyline(routeCoords, {
                                color: '#14532d', weight: 5, opacity: 0.85, dashArray: '4, 8'
                            }).addTo(map);

                            const startIcon = L.icon({
                                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
                                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
                                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
                            });
                            const summitIcon = L.icon({
                                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
                                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
                            });
                            const posDotIcon = L.divIcon({
                                className: 'custom-pos-dot',
                                html: '<div style="background-color:#16a34a;width:10px;height:10px;border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,0.35);"></div>',
                                iconSize: [10, 10], iconAnchor: [5, 5]
                            });
                            const basecampIcon = L.icon({
                                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-orange.png',
                                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png',
                                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
                            });

                            const markers = [];

                            posMarkers.forEach(pos => {
                                let marker;
                                if (pos.isStart) {
                                    marker = L.marker(pos.coords, { icon: startIcon }).addTo(map).bindPopup('<strong>'+pos.name+'</strong>');
                                } else if (pos.isEnd) {
                                    marker = L.marker(pos.coords, { icon: summitIcon }).addTo(map).bindPopup('<strong>'+pos.name+'</strong><br>Ketinggian: 2.958 MDPL').openPopup();
                                } else {
                                    marker = L.marker(pos.coords, { icon: posDotIcon }).addTo(map).bindPopup('<strong>'+pos.name+'</strong>');
                                }
                                markers.push(pos.coords);
                            });

                            @foreach($basecamps as $bc)
                                @if($bc->latitude && $bc->longitude)
                                    L.marker([{{ $bc->latitude }}, {{ $bc->longitude }}], { icon: basecampIcon })
                                        .addTo(map)
                                        .bindPopup('<strong>Basecamp: {{ $bc->name }}</strong><br><span class="text-[10px] text-slate-500 block mb-1">Via {{ $trail->name }}</span><a href="{{ route("public.basecamp.show", $bc->slug) }}" class="text-gede-600 font-bold hover:underline inline-flex items-center gap-1">Lihat Detail Basecamp <i class="fa-solid fa-circle-arrow-right"></i></a>');
                                    markers.push([{{ $bc->latitude }}, {{ $bc->longitude }}]);
                                @endif
                            @endforeach

                            if (markers.length > 1) {
                                map.routeBounds = L.latLngBounds(markers);
                                // Only fitBounds immediately if the container is visible (has offsetWidth)
                                if (mapEl.offsetWidth > 0) {
                                    map.fitBounds(map.routeBounds, { padding: [60, 60] });
                                }
                            }
                            
                            return map;
                        }

                        window.desktopTrailMap = createTrailMap('trail-map');
                        window.mobileTrailMap = createTrailMap('m-trail-map');
                    });
                </script>

                <!-- ELEVATION PROFILE -->
                @php
                // Checkpoint data is defined below; reuse for elevation
                $isCibodas = str_contains(strtolower($trail->name), 'cibodas');
                $isGuPutri = str_contains(strtolower($trail->name), 'putri');
                $isSbt = str_contains(strtolower($trail->code ?? ''), 'sbt') || str_contains(strtolower($trail->name), 'selabintana');

                if ($isCibodas) {
                    $checkpoints = [
                        ['name' => 'Gerbang Cibodas', 'elev' => 1450, 'time' => '0 jam (Start)', 'icon' => 'fa-flag', 'color' => 'green', 'type' => 'start', 'desc' => 'Titik awal pendakian. Registrasi SIMAKSI dan cek ulang semua perlengkapan di sini. Tersedia warung makan, toilet umum, dan area parkir luas.', 'tips' => 'Mulai pendakian pagi hari (05.00-07.00) untuk menghindari cuaca buruk di sore hari.'],
                        ['name' => 'Telaga Biru', 'elev' => 1575, 'time' => '±45 menit', 'icon' => 'fa-water', 'color' => 'blue', 'type' => 'pos', 'desc' => 'Danau cantik berwarna biru kehijauan akibat ganggang hijau. Jalur relatif landai dan nyaman dilalui.', 'tips' => 'Jangan bermain air di tepi danau. Tetap di jalur yang sudah ditandai.'],
                        ['name' => 'Rawa Panyangcangan', 'elev' => 1720, 'time' => '±1.5 jam', 'icon' => 'fa-seedling', 'color' => 'teal', 'type' => 'pos', 'desc' => 'Kawasan rawa bervegetasi khas hutan pegunungan. Jalur mulai sedikit menanjak.', 'tips' => 'Gunakan gaiter atau penutup sepatu saat musim hujan.'],
                        ['name' => 'Air Panas', 'elev' => 1950, 'time' => '±3 jam', 'icon' => 'fa-fire', 'color' => 'orange', 'type' => 'pos', 'desc' => 'Pos strategis dengan sumber air panas alami vulkanik. Tempat istirahat populer.', 'tips' => 'Isikan kembali persediaan air di sini.'],
                        ['name' => 'Kandang Batu', 'elev' => 2220, 'time' => '±4 jam', 'icon' => 'fa-cube', 'color' => 'slate', 'type' => 'pos', 'desc' => 'Pos peristirahatan di ketinggian dengan shelter dan area camp.', 'tips' => 'Jangan memaksakan diri. Jika cuaca buruk, pertimbangkan untuk camp di sini.'],
                        ['name' => 'Kandang Badak', 'elev' => 2393, 'time' => '±5 jam', 'icon' => 'fa-tent', 'color' => 'green', 'type' => 'pos', 'desc' => 'Persimpangan jalur antara Puncak Gede dan Puncak Pangrango. Area camp terpopuler.', 'tips' => 'Simpan makanan rapat-rapat karena ada monyet dan babi hutan.'],
                        ['name' => 'Puncak Gunung Gede', 'elev' => 2958, 'time' => '±7 jam', 'icon' => 'fa-mountain', 'color' => 'red', 'type' => 'summit', 'desc' => 'Puncak tertinggi Gunung Gede di ketinggian 2.958 MDPL. Pemandangan kawah aktif yang menakjubkan.', 'tips' => 'Dekati kawah dengan hati-hati. Jangan berlama-lama di area kawah jika tercium bau belerang kuat.']
                    ];
                } elseif ($isGuPutri) {
                    $checkpoints = [
                        ['name' => 'Gerbang Gunung Putri', 'elev' => 1450, 'time' => '0 jam (Start)', 'icon' => 'fa-flag', 'color' => 'green', 'type' => 'start', 'desc' => 'Titik awal pendakian dari sisi Cipanas/Cianjur. Registrasi SIMAKSI tersedia.', 'tips' => 'Siapkan logistik 2 hari jika berencana camp di Suryakencana.'],
                        ['name' => 'Pos 1 - Tanah Merah', 'elev' => 1580, 'time' => '±45 menit', 'icon' => 'fa-1', 'color' => 'blue', 'type' => 'pos', 'desc' => 'Pos pertama dengan jalur tanah merah khas. Mulai memasuki hutan lebat.', 'tips' => 'Jaga tempo berjalan. Jangan langsung ngebut di awal pendakian.'],
                        ['name' => 'Pos 2 - Legok Leunca', 'elev' => 1720, 'time' => '±1.5 jam', 'icon' => 'fa-2', 'color' => 'teal', 'type' => 'pos', 'desc' => 'Pos kedua di lokasi yang lebih terbuka. Terdapat sumber air di dekat pos ini.', 'tips' => 'Manfaatkan untuk mengisi air dan istirahat sejenak.'],
                        ['name' => 'Pos 3 - Buntut Lutung', 'elev' => 1900, 'time' => '±2.5 jam', 'icon' => 'fa-3', 'color' => 'amber', 'type' => 'pos', 'desc' => 'Pos tiga dinamai dari seringnya monyet ekor panjang terlihat di sekitar area ini.', 'tips' => 'Waspada terhadap monyet yang bisa mengambil makanan.'],
                        ['name' => 'Pos 4 - Lawang Saketeng', 'elev' => 2100, 'time' => '±3.5 jam', 'icon' => 'fa-4', 'color' => 'slate', 'type' => 'pos', 'desc' => 'Pos empat dengan pemandangan mulai terbuka. Jalur berbatu dan cukup menantang.', 'tips' => 'Pakai jaket di sini karena suhu sudah mulai dingin.'],
                        ['name' => 'Pos 5 - Simpang Maleber', 'elev' => 2250, 'time' => '±4.5 jam', 'icon' => 'fa-5', 'color' => 'purple', 'type' => 'pos', 'desc' => 'Persimpangan jalur. Ke kiri menuju Puncak Pangrango, ke kanan menuju Alun-alun Suryakencana.', 'tips' => 'Dilarang keras memetik edelweiss.'],
                        ['name' => 'Alun-Alun Suryakencana', 'elev' => 2750, 'time' => '±6 jam', 'icon' => 'fa-sun', 'color' => 'yellow', 'type' => 'pos', 'desc' => 'Sabana luas berselimut bunga edelweiss yang ikonik! Surga tersembunyi di ketinggian 2.750 MDPL.', 'tips' => 'Area camp sudah ditentukan. Jangan mendirikan tenda di tengah hamparan edelweiss.'],
                        ['name' => 'Puncak Gunung Gede', 'elev' => 2958, 'time' => '±7.5 jam', 'icon' => 'fa-mountain', 'color' => 'red', 'type' => 'summit', 'desc' => 'Puncak tertinggi Gunung Gede 2.958 MDPL dengan panorama kawah aktif yang menakjubkan.', 'tips' => 'Jaga keselamatan di tepi kawah. Angin kencang — pegang topi dan ransel dengan kuat.']
                    ];
                } else {
                    $checkpoints = [
                        ['name' => 'Gerbang Selabintana', 'elev' => 1200, 'time' => '0 jam (Start)', 'icon' => 'fa-flag', 'color' => 'green', 'type' => 'start', 'desc' => 'Titik awal pendakian dari Selabintana, Sukabumi. Jalur ini terkenal sepi dan masih alami.', 'tips' => 'Jalur ini jarang dilalui pendaki. Pastikan membawa peta dan kompas/GPS.'],
                        ['name' => 'Pos Jembatan Besi', 'elev' => 1400, 'time' => '±1 jam', 'icon' => 'fa-road', 'color' => 'blue', 'type' => 'pos', 'desc' => 'Melewati jembatan besi ikonik di atas aliran sungai jernih.', 'tips' => 'Hati-hati saat melintasi jembatan terutama kondisi basah/hujan.'],
                        ['name' => 'Sumber Air Panas', 'elev' => 1750, 'time' => '±2.5 jam', 'icon' => 'fa-fire', 'color' => 'orange', 'type' => 'pos', 'desc' => 'Terdapat sumber air panas alami yang bisa digunakan untuk berendam kaki.', 'tips' => 'Isikan air bersih sebelum melanjutkan perjalanan.'],
                        ['name' => 'Pos Rimba', 'elev' => 2100, 'time' => '±4 jam', 'icon' => 'fa-tree', 'color' => 'teal', 'type' => 'pos', 'desc' => 'Pos tengah perjalanan di dalam hutan rimba lebat. Hutan primer yang masih sangat terjaga.', 'tips' => 'Tetap di jalur dan jangan berisik.'],
                        ['name' => 'Puncak Gunung Gede', 'elev' => 2958, 'time' => '±8 jam', 'icon' => 'fa-mountain', 'color' => 'red', 'type' => 'summit', 'desc' => 'Puncak Gunung Gede 2.958 MDPL yang dicapai melalui jalur selabintana yang eksotis.', 'tips' => 'Jalur Selabintana lebih panjang dan sepi — hanya untuk pendaki berpengalaman.']
                    ];
                }

                $colorMap = [
                    'green' => ['bg' => 'bg-gede-600', 'text' => 'text-white', 'border' => 'border-gede-700', 'dot' => 'bg-gede-400', 'line' => 'border-gede-600'],
                    'blue' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'border' => 'border-blue-200', 'dot' => 'bg-blue-500', 'line' => 'border-blue-200'],
                    'teal' => ['bg' => 'bg-gede-accent', 'text' => 'text-white', 'border' => 'border-gede-600', 'dot' => 'bg-gede-accent', 'line' => 'border-gede-accent'],
                    'orange' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-700', 'border' => 'border-orange-200', 'dot' => 'bg-orange-400', 'line' => 'border-orange-200'],
                    'amber' => ['bg' => 'bg-gede-100', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'dot' => 'bg-gede-400', 'line' => 'border-amber-200'],
                    'slate' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200', 'dot' => 'bg-slate-500', 'line' => 'border-slate-200'],
                    'purple' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700', 'border' => 'border-purple-200', 'dot' => 'bg-purple-500', 'line' => 'border-purple-200'],
                    'yellow' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'border' => 'border-yellow-200', 'dot' => 'bg-yellow-400', 'line' => 'border-yellow-200'],
                    'red' => ['bg' => 'bg-red-100', 'text' => 'text-red-700', 'border' => 'border-red-200', 'dot' => 'bg-red-500', 'line' => 'border-red-200'],
                ];
                @endphp

                <div class="card mb-5">
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3">Profil Elevasi</h3>
                    @php
                    $elevations = array_column($checkpoints, 'elev');
                    $minElev = min($elevations);
                    $maxElev = max($elevations);
                    $totalPoints = count($checkpoints);
                    $svgW = 800; $svgH = 180;
                    $padL = 55; $padR = 20; $padT = 20; $padB = 40;
                    $chartW = $svgW - $padL - $padR;
                    $chartH = $svgH - $padT - $padB;
                    $xStep = $totalPoints > 1 ? $chartW / ($totalPoints - 1) : $chartW;
                    @endphp
                    <div class="w-full overflow-x-auto rounded-xl bg-gradient-to-b from-sky-50 to-white border border-slate-100">
                        <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="w-full" style="min-width:340px;min-height:120px;" preserveAspectRatio="xMidYMid meet">
                            @for($g = 0; $g <= 4; $g++)
                                @php $yg = $padT + ($chartH / 4) * $g; $elevG = $maxElev - (($maxElev - $minElev) / 4) * $g; @endphp
                                <line x1="{{ $padL }}" y1="{{ $yg }}" x2="{{ $svgW - $padR }}" y2="{{ $yg }}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="4,4"/>
                                <text x="{{ $padL - 6 }}" y="{{ $yg + 4 }}" font-size="9" fill="#94a3b8" text-anchor="end" font-family="sans-serif">{{ number_format($elevG, 0, ',', '.') }}</text>
                            @endfor
                            @php
                            $polyPts = "";
                            foreach($checkpoints as $i => $cp) {
                                $x = $padL + $xStep * $i;
                                $y = $padT + $chartH - (($cp['elev'] - $minElev) / max(1, $maxElev - $minElev)) * $chartH;
                                $polyPts .= "$x,$y ";
                            }
                            $lastX = $padL + $xStep * ($totalPoints - 1);
                            $baseY = $padT + $chartH;
                            $areaPath = "M {$padL},{$baseY} " . implode(' L ', array_map(fn($i, $cp) => ($padL + $xStep * $i) . ',' . ($padT + $chartH - (($cp['elev'] - $minElev) / max(1, $maxElev - $minElev)) * $chartH), array_keys($checkpoints), $checkpoints)) . " L {$lastX},{$baseY} Z";
                            @endphp
                            <defs>
                                <linearGradient id="elevGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#14532d" stop-opacity="0.55"/>
                                    <stop offset="100%" stop-color="#14532d" stop-opacity="0.03"/>
                                </linearGradient>
                            </defs>
                            <path d="{{ $areaPath }}" fill="url(#elevGrad)"/>
                            <polyline points="{{ $polyPts }}" fill="none" stroke="#14532d" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
                            @foreach($checkpoints as $i => $cp)
                                @php
                                $cx = $padL + $xStep * $i;
                                $cy = $padT + $chartH - (($cp['elev'] - $minElev) / max(1, $maxElev - $minElev)) * $chartH;
                                $dotColor = $cp['type'] === 'summit' ? '#ef4444' : ($cp['type'] === 'start' ? '#14532d' : '#012D1D');
                                $labelY = $baseY + 24;
                                $elevLabelY = max($cy - 8, $padT + 14);
                                @endphp
                                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="4.5" fill="{{ $dotColor }}" stroke="white" stroke-width="2"/>
                                <text x="{{ $cx }}" y="{{ $labelY }}" font-size="7.5" fill="#64748b" text-anchor="middle" font-family="sans-serif">{{ Str::limit($cp['name'], 12) }}</text>
                                <text x="{{ $cx }}" y="{{ $elevLabelY }}" font-size="8" fill="{{ $dotColor }}" text-anchor="middle" font-family="sans-serif" font-weight="bold">{{ number_format($cp['elev'], 0, ',', '.') }}m</text>
                            @endforeach
                        </svg>
                    </div>
                    <div class="flex flex-wrap gap-4 mt-4 text-xs text-slate-500">
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3  bg-gede-500"></span> Titik Start</span>
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3  bg-gede-500"></span> Pos Checkpoint</span>
                        <span class="flex items-center gap-1.5"><span class="w-3 h-3  bg-red-500"></span> Puncak</span>
                    </div>
                </div>

                <!-- CHECKPOINT / POS DETAIL -->
                <div>
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 bg-gede-100 text-gede-600 rounded-xl flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-map-pin"></i>
                        </span>
                        Checkpoint & Pos Pendakian
                    </h3>

                    <div class="relative">
                        <div class="absolute left-5 sm:left-6 top-0 bottom-0 w-0.5 bg-gradient-to-b from-gede-400 via-gede-300 to-gede-400 opacity-30" style="margin-left:2px"></div>
                        <div class="space-y-5">
                            @foreach($checkpoints as $idx => $cp)
                                @php $c = $colorMap[$cp['color']] ?? $colorMap['green']; @endphp
                                <div class="relative flex gap-3 sm:gap-5">
                                    <div class="relative z-10 shrink-0">
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl {{ $c['bg'] }} border {{ $c['border'] }} flex items-center justify-center shadow-sm">
                                            <i class="fa-solid {{ $cp['icon'] }} {{ $c['text'] }} text-sm"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1 bg-white rounded-2xl border border-slate-150 shadow-sm overflow-hidden mb-1">
                                        @if($cp['type'] === 'summit')
                                            <div class="relative bg-gede-700 p-4 sm:p-5 text-white">
                                                <div class="absolute right-4 top-1/2 -translate-y-1/2 opacity-10 text-6xl sm:text-7xl pointer-events-none select-none">
                                                    <i class="fa-solid fa-mountain"></i>
                                                </div>
                                                <div class="relative z-10">
                                                    <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                                        <span class="text-white text-[10px] font-black px-2.5 py-0.5  uppercase tracking-wider" style="background-color:#ef4444">PUNCAK UTAMA</span>
                                                        <span class="bg-white/15 backdrop-blur-sm text-white text-[9px] font-bold px-2.5 py-0.5  flex items-center">
                                                            <i class="fa-solid fa-mountain mr-1.5 text-[10px]"></i>{{ number_format($cp['elev'], 0, ',', '.') }} MDPL
                                                        </span>
                                                        <span class="bg-white/15 backdrop-blur-sm text-white text-[9px] font-bold px-2.5 py-0.5  flex items-center">
                                                            <i class="fa-solid fa-clock mr-1.5 text-[10px]"></i>{{ $cp['time'] }}
                                                        </span>
                                                    </div>
                                                    <h4 class="text-base sm:text-lg font-black font-outfit text-white mb-2 leading-tight">{{ $cp['name'] }}</h4>
                                                    <p class="text-xs text-red-100/90 leading-relaxed text-justify">{{ $cp['desc'] }}</p>
                                                </div>
                                            </div>
                                        @else
                                            <div class="p-4 sm:p-5 bg-gradient-to-b from-gray-50/50 to-white">
                                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 mb-3 border-b border-slate-100">
                                                    <div class="flex items-center gap-2.5">
                                                        @if($cp['type'] === 'start')
                                                            <span class="bg-gede-600 text-white text-[8.5px] font-black px-2.5 py-0.5  uppercase tracking-wider shadow-xs">START</span>
                                                        @else
                                                            <span class="{{ $c['bg'] }} {{ $c['text'] }} text-[8.5px] font-black px-2.5 py-0.5  uppercase tracking-wider shadow-xs">POS {{ $idx }}</span>
                                                        @endif
                                                        <h4 class="text-sm sm:text-base font-black text-slate-800 font-outfit leading-none">{{ $cp['name'] }}</h4>
                                                    </div>
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="bg-slate-100 text-slate-600 text-[9px] font-bold px-2.5 py-1 rounded-xl flex items-center">
                                                            <i class="fa-solid fa-mountain mr-1.5 text-[10px] text-slate-500"></i>{{ number_format($cp['elev'], 0, ',', '.') }} MDPL
                                                        </span>
                                                        <span class="bg-slate-100 text-slate-600 text-[9px] font-bold px-2.5 py-1 rounded-xl flex items-center">
                                                            <i class="fa-solid fa-clock mr-1.5 text-[10px] text-slate-500"></i>{{ $cp['time'] }}
                                                        </span>
                                                    </div>
                                                </div>
                                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed text-justify">{{ $cp['desc'] }}</p>
                                            </div>
                                        @endif
                                        <div class="px-4 py-3 bg-gede-600/5 border-t border-gede-600/10 flex items-start gap-2.5">
                                            <span class="w-5 h-5 rounded-lg bg-gede-600 text-gede-200 flex items-center justify-center shrink-0 text-[10px] mt-0.5 shadow-sm">
                                                <i class="fa-solid fa-lightbulb"></i>
                                            </span>
                                            <p class="text-[10px] sm:text-xs text-slate-800 font-semibold leading-normal">{{ $cp['tips'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 03: BASECAMP & PAKET -->
            <div id="trail-basecamp" class="trail-scroll-target">
                <div class="trail-section-heading">
                    <div class="section-number">03</div>
                    <div>
                        <h2>Basecamp & Paket Pendakian</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih basecamp mitra dan paket pendakian terbaik</p>
                    </div>
                </div>

                <!-- Basecamp List (Desktop Only) -->
                <div class="hidden lg:block space-y-3 mb-5">
                    @foreach($basecamps as $bc)
                    @php $bcMinPrice = $bc->packages->min('price'); @endphp
                    <a href="{{ route('public.basecamp.show', $bc->slug) }}" class="flex bg-white border border-slate-200 rounded-xl p-3 overflow-hidden shadow-sm hover:shadow-md transition items-center gap-3">
                        <div class="w-16 h-16 bg-slate-50 rounded-lg overflow-hidden shrink-0 border border-slate-100">
                            @if($bc->cover_image)
                            <img src="{{ \App\Helpers\ImageHelper::getUrl($bc->cover_image) }}" alt="{{ $bc->name }}" class="w-full h-full object-cover">
                            @else
                            <div class="w-full h-full flex items-center justify-center text-slate-500"><i class="fa-solid fa-mountain"></i></div>
                            @endif
                        </div>
                        <div class="flex-grow min-w-0">
                            <h4 class="text-sm font-black text-slate-800 line-clamp-2 leading-tight" title="{{ $bc->name }}">{{ $bc->name }}</h4>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="text-[10px] font-black text-amber-500 flex items-center gap-0.5"><i class="fa-solid fa-star text-[8px]"></i> {{ $bc->rating_average > 0 ? number_format($bc->rating_average, 1) : 'Baru' }}</span>
                                <span class="text-[9px] font-bold text-slate-500">•</span>
                                <span class="text-[9px] font-bold text-slate-500">{{ $bc->packages->count() }} paket</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between">
                                <span class="text-[11px] font-black text-gede-600">Rp{{ number_format($bcMinPrice ?: 35000, 0, ',', '.') }}<span class="text-[8px] text-slate-500 font-medium">/org</span></span>
                                <span class="text-[9px] font-black text-secondary">Lihat Detail <i class="fa-solid fa-arrow-right text-[8px]"></i></span>
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>

                <!-- Paket Pendakian (Grid 2 Kolom Luas & Rapi) -->
                @php
                $trailPackages = $basecamps->flatMap->packages->where('is_active', true)->unique('type')->values();
                @endphp

                <div class="card bg-white border border-slate-100 shadow-sm rounded-2xl p-5 sm:p-6 mb-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-black px-2.5 py-0.5 rounded-lg uppercase tracking-wider">Pilihan Paket Resmi</span>
                            </div>
                            <h3 class="text-base font-extrabold font-outfit text-slate-900">Paket Pendakian {{ $trail->name }}</h3>
                            <p class="text-xs text-slate-500 mt-1">Pilih paket sesuai kebutuhan tim Anda. Booking online langsung konfirmasi cepat.</p>
                        </div>
                    </div>

                    <!-- Package Filter Tabs -->
                    @if($trailPackages->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5 mb-6 border-b border-slate-100 pb-4">
                        <button type="button" class="trail-filter-btn active bg-gede-600 text-white font-bold py-1.5 px-3.5 rounded-lg text-[10px] transition" data-filter="all">
                            Semua Paket
                        </button>
                        @php
                            $uniqueTypes = $trailPackages->pluck('type')->unique();
                        @endphp
                        @foreach($uniqueTypes as $type)
                            @php
                            $filterLabel = match(strtolower($type ?? 'reguler')) {
                                'reguler' => 'Reguler',
                                'hemat' => 'Hemat',
                                'lengkap' => 'Lengkap',
                                'vip' => 'VIP',
                                'open_trip' => 'Open Trip',
                                'private_trip' => 'Private Trip',
                                default => ucfirst($type ?? 'Lainnya'),
                            };
                            @endphp
                            <button type="button" class="trail-filter-btn border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-1.5 px-3.5 rounded-lg text-[10px] transition" data-filter="{{ strtolower($type ?? 'reguler') }}">
                                {{ $filterLabel }}
                            </button>
                        @endforeach
                    </div>
                    @endif

                    @if($trailPackages->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            @foreach($trailPackages as $pkg)
                                @php
                                $typeLabel = match(strtolower($pkg->type ?? 'reguler')) {
                                    'reguler' => 'Paket Reguler',
                                    'hemat' => 'Paket Hemat (+ Porter)',
                                    'lengkap' => 'Paket Lengkap (+ Alat Camp)',
                                    'vip' => 'Paket VIP All-Inclusive',
                                    default => ucfirst($pkg->type ?? 'Paket Pendakian'),
                                };
                                @endphp
                                <div class="trail-pkg-card border border-slate-200/80 rounded-2xl p-5 hover:border-emerald-500 hover:shadow-md transition-all duration-200 flex flex-col justify-between bg-white relative" data-type="{{ strtolower($pkg->type ?? 'reguler') }}">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-3">
                                            <span class="text-[10px] font-black text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg uppercase tracking-wider">
                                                {{ strtoupper($pkg->type ?? 'Reguler') }}
                                            </span>
                                            @if($pkg->is_featured)
                                                <span class="bg-amber-400 text-slate-900 text-[10px] font-black uppercase px-2.5 py-1 rounded-lg shadow-2xs flex items-center gap-1">
                                                    <i class="fa-solid fa-star text-[9px]"></i> FAVORIT
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Basecamp name hidden on trail-level package view --}}

                                        <h4 class="text-base font-extrabold text-slate-900 leading-snug mb-3">{{ $typeLabel }}</h4>

                                        <div class="mb-4 pb-3 border-b border-slate-100">
                                            <div class="flex items-baseline gap-1">
                                                <span class="text-2xl font-black text-emerald-700">Rp{{ number_format($pkg->discount_price > 0 ? $pkg->discount_price : $pkg->price, 0, ',', '.') }}</span>
                                                <span class="text-xs text-slate-500 font-bold">/ orang</span>
                                            </div>
                                            @if($pkg->original_price > 0 && $pkg->original_price > $pkg->price)
                                                <div class="text-[11px] text-slate-400 line-through mt-0.5 font-semibold">Rp{{ number_format($pkg->original_price, 0, ',', '.') }}</div>
                                            @endif
                                        </div>

                                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-4 font-medium">{{ $pkg->description }}</p>

                                        @if(!empty($pkg->includes))
                                            <div class="space-y-2 mb-5">
                                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider block">Fasilitas Termasuk:</span>
                                                @foreach(array_slice((array)$pkg->includes, 0, 4) as $inc)
                                                    <div class="flex items-center gap-2 text-xs text-slate-700 font-semibold">
                                                        <div class="w-4 h-4 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
                                                            <i class="fa-solid fa-check text-emerald-700 text-[9px]"></i>
                                                        </div>
                                                        <span class="truncate">{{ $inc }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <a href="{{ route('booking.checkout', $pkg->slug) }}"
                                       class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2 mt-2">
                                        <span>Booking Paket Ini</span>
                                        <i class="fa-solid fa-arrow-right text-xs"></i>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8 bg-slate-50 rounded-xl">
                            <p class="text-xs text-slate-500 font-medium">Belum ada paket aktif khusus untuk jalur ini.</p>
                        </div>
                    @endif
                </div>

                <!-- CTA Booking -->
                <div class="rounded-2xl overflow-hidden bg-gede-600 p-6 sm:p-8 flex flex-col sm:flex-row items-center gap-5">
                    <div class="flex-1 text-white">
                        <h3 class="text-lg sm:text-xl font-black font-outfit mb-1">Siap Mendaki {{ $trail->name }}?</h3>
                        <p class="text-gede-200 text-xs sm:text-sm">Pilih basecamp dan paket pendakian terbaik sesuai kebutuhan tim kamu.</p>
                    </div>
                    <a href="{{ route('public.trails.index') }}"
                       class="bg-white text-gede-600 hover:bg-gede-50 font-bold shrink-0 flex items-center gap-2 text-sm px-6 py-3 rounded-xl transition-all duration-200 shadow-sm hover:shadow-md">
                        <i class="fa-solid fa-calendar-check"></i>
                        Lihat Semua Jalur
                    </a>
                </div>
            </div>

            <!-- SECTION 04: PRAKIRAAN CUACA -->
            <div id="trail-cuaca" class="trail-scroll-target">
                <div class="trail-section-heading">
                    <div class="section-number">04</div>
                    <div>
                        <h2>Prakiraan Cuaca</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Data cuaca real-time untuk persiapan perlengkapan fisik Anda</p>
                    </div>
                </div>

                <!-- Cuaca Terkini -->
                <div class="card mb-5">
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-4 flex items-center gap-2">
                        <span class="w-7 h-7 bg-sky-100 text-sky-600 rounded-xl flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-cloud-sun"></i></span>
                        Kondisi Cuaca Saat Ini
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3">
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 text-center">
                            <i class="fa-solid {{ $weatherIcon }} {{ $weatherColor }} text-xl mb-1"></i>
                            <div class="text-lg font-black text-slate-800">{{ $weatherTemperature }}°</div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Suhu</div>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 text-center">
                            <i class="fa-solid {{ $weatherIcon }} {{ $weatherColor }} text-xl mb-1"></i>
                            <div class="text-xs font-bold text-slate-700 leading-tight">{{ $weatherCondition }}</div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-wider mt-1">Kondisi</div>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 text-center">
                            <i class="fa-solid fa-droplet text-sky-500 text-xl mb-1"></i>
                            <div class="text-lg font-black text-slate-800">{{ $weatherHumidity }}%</div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Kelembaban</div>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3 text-center">
                            <i class="fa-solid fa-wind text-sky-500 text-xl mb-1"></i>
                            <div class="text-lg font-black text-slate-800">{{ $weatherWind }}<span class="text-sm">km/h</span></div>
                            <div class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Angin</div>
                        </div>
                    </div>
                    @if(!empty($weeklyForecast))
                    <div class="border-t border-slate-100 pt-3">
                        <h4 class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2.5">Prakiraan 7 Hari</h4>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach($weeklyForecast as $day)
                            <div class="text-center {{ $loop->first ? 'bg-sky-50 rounded-lg p-1.5' : 'p-1.5' }}">
                                <div class="text-[10px] font-bold text-slate-500 uppercase">{{ \Carbon\Carbon::parse($day['date'])->isoFormat('dd') }}</div>
                                <i class="fa-solid {{ $day['icon'] }} {{ $day['color'] }} text-xs my-1"></i>
                                <div class="text-[9px] font-bold text-slate-700">{{ $day['temp_max'] }}°</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Gallery -->
                @if(!empty($galleryImages))
                <div>
                    <h3 class="text-sm font-black font-outfit text-gede-700 uppercase tracking-tight mb-3 flex items-center gap-2">
                        <span class="w-8 h-8 bg-gede-100 text-gede-600 rounded-xl flex items-center justify-center text-sm shrink-0"><i class="fa-solid fa-images"></i></span>
                        Galeri Foto
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($galleryImages as $idx => $img)
                            <div class="-xl overflow-hidden border border-slate-100 shadow-sm hover:shadow-md transition group">
                                @php $src = \Illuminate\Support\Str::startsWith($img, 'trails/gallery/') ? asset('storage/' . $img) : $img;
                                 $galleryRaw = \Illuminate\Support\Str::startsWith($img, 'trails/gallery/') ? $img : null; @endphp
                                <img src="{{ $src }}" alt="{{ $trail->name }} - Foto {{ $idx + 1 }}"
                                     @if($galleryRaw)
                                     srcset="{{ route('image.thumbnail', ['w' => 200, 'h' => 150, 'path' => $galleryRaw]) }} 200w,
                                             {{ route('image.thumbnail', ['w' => 400, 'h' => 300, 'path' => $galleryRaw]) }} 400w"
                                     sizes="(max-width: 640px) 50vw, 25vw"
                                     @endif
                                     class="w-full h-32 sm:h-40 object-cover group-hover:scale-105 transition duration-300" loading="lazy">
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

        </div>

        <!-- Right Column (Sidebar) -->
        <div class="trail-right-col">
            <div class="card space-y-5 lg:sticky lg:top-20">
                <h3 class="text-sm font-black font-outfit text-gede-600 flex items-center border-b border-slate-100 pb-3">
                    <i class="fa-solid fa-circle-info mr-2 text-gede-accent"></i> Informasi Jalur
                </h3>
                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Kode</span>
                        <strong class="text-slate-700">{{ $trail->code }}</strong>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Kesulitan</span>
                        <span class="{{ $diff[1] }} text-[9px] font-black px-2 py-0.5 ">{{ $diff[0] }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Jarak</span>
                        <strong class="text-slate-700">{{ $trail->distance_km }} Km</strong>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-slate-500 font-medium">Estimasi</span>
                        <strong class="text-slate-700">{{ $trail->estimated_hours }} Jam</strong>
                    </div>
                    <div class="flex justify-between items-start">
                        <span class="text-slate-500 font-medium">Start</span>
                        <strong class="text-slate-700 text-right max-w-[140px]">{{ $trail->starting_point }}</strong>
                    </div>
                    <div class="flex justify-between items-start">
                        <span class="text-slate-500 font-medium">Akhir</span>
                        <strong class="text-slate-700 text-right max-w-[140px]">{{ $trail->ending_point }}</strong>
                    </div>
                    <div class="flex justify-between items-center py-2 border-y border-slate-100">
                        <span class="text-slate-500 font-bold text-xs">Basecamp Aktif</span>
                        <strong class="text-gede-600 font-black text-base">{{ $basecampCount }}</strong>
                    </div>
                </div>
                @if($trail->route_description)
                    <div class="border-t border-slate-100 pt-4">
                        <h4 class="text-[11px] font-black uppercase tracking-wider text-gede-700 mb-3 flex items-center">
                            <i class="fa-solid fa-route mr-1.5 text-xs"></i> Detail Rute
                        </h4>
                        @php
                            $routeSteps = str_contains($trail->route_description, '->')
                                ? array_map('trim', explode('->', $trail->route_description))
                                : (str_contains($trail->route_description, ' - ')
                                    ? array_map('trim', explode(' - ', $trail->route_description))
                                    : [$trail->route_description]);
                        @endphp
                        @if(count($routeSteps) > 1)
                            <div style="position: relative; padding-left: 28px; border-left: 2px solid #86efac; margin-left: 10px; margin-top: 12px; display: flex; flex-direction: column; gap: 14px;">
                                @foreach($routeSteps as $index => $step)
                                    <div style="position: relative; min-height: 24px; display: flex; flex-direction: column; justify-content: center;">
                                        <div style="position: absolute; left: -38px; top: 2px; width: 18px; height: 18px;  background-color: #ffffff; border: 2px solid #16a34a; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,0.05); z-index: 10;">
                                            @if($index === 0)
                                                <span style="font-family: 'Font Awesome 6 Free', sans-serif; font-weight: 900; font-size: 7.5px; color: #15803d; line-height: 1;">&#xf6ab;</span>
                                            @elseif($index === count($routeSteps) - 1)
                                                <span style="font-family: 'Font Awesome 6 Free', sans-serif; font-weight: 900; font-size: 7.5px; color: #15803d; line-height: 1;">&#xf024;</span>
                                            @else
                                                <span style="font-family: 'Font Awesome 6 Free', sans-serif; font-weight: 900; font-size: 7.5px; color: #16a34a; line-height: 1;">&#xf3c5;</span>
                                            @endif
                                        </div>
                                        <div style="padding-left: 4px;">
                                            <span class="block uppercase tracking-wider" style="display: block; font-size: 8px !important; font-weight: 800; color: #94a3b8; line-height: 1; margin-bottom: 3px;">
                                                @if($index === 0)
                                                    Titik Awal (Start)
                                                @elseif($index === count($routeSteps) - 1)
                                                    Titik Akhir (Muncak)
                                                @else
                                                    Pos {{ $index }}
                                                @endif
                                            </span>
                                            <span class="block text-slate-700" style="display: block; font-size: 11px !important; font-weight: 700; line-height: 1.35; color: #334155;">{{ $step }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-[10px] text-slate-600 leading-relaxed font-medium">{{ $trail->route_description }}</p>
                        @endif
                    </div>
                @endif
                <div class="flex gap-2 mt-2">
                    <a href="#trail-basecamp" class="flex-1 text-center bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-calendar-check mr-1.5"></i> Booking Sekarang
                    </a>
                </div>

                <!-- Peraturan Taman Nasional (TNGP) Card di Sidebar Kanan -->
                <div class="border-t border-slate-100 pt-4 mt-3">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 mb-2.5 flex items-center gap-1.5">
                        <i class="fa-solid fa-scale-balanced text-emerald-600"></i> Ketentuan &amp; Regulasi Jalur
                    </h4>
                    <div class="space-y-1.5">
                        @php
                        $rules = [
                            'Dilarang membuang sampah di jalur',
                            'Dilarang merusak flora & fauna',
                            'Wajib booking tiket pendakian',
                            'Pendakian mandiri min 2 orang',
                        ];
                        @endphp
                        @foreach($rules as $rule)
                            <div class="flex items-center gap-2 text-xs text-slate-700 font-medium py-1 px-2.5 rounded-lg bg-slate-50 border border-slate-100/80">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                <span class="leading-tight">{{ $rule }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
</div><!-- end hidden lg:block desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-20">
    <!-- Hero Image -->
    <div class="relative w-full h-[200px] bg-slate-200 overflow-hidden">
        <img src="{{ $imageUrl }}" alt="{{ $trail->name }}" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
        <a href="{{ route('public.trails.index') }}" class="absolute top-3 left-3 w-9 h-9 bg-slate-950/80 backdrop-blur-md border border-white/15 rounded-full flex items-center justify-center text-white shadow-md transition active:scale-95 hover:bg-slate-900/80 z-10">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        @php
            $diffColor = match(strtolower($trail->difficulty ?? 'easy')) {
                'easy' => 'bg-emerald-600 text-white border border-emerald-500/20',
                'moderate' => 'bg-amber-500 text-white border border-amber-400/20',
                'hard' => 'bg-rose-600 text-white border border-rose-500/20',
                'expert' => 'bg-purple-600 text-white border border-purple-500/20',
                default => 'bg-slate-950/80 text-white border border-white/15'
            };
        @endphp
        <div class="absolute bottom-3 left-3 flex items-center gap-1.5">
            <span class="{{ $diffColor }} backdrop-blur-md text-[10px] font-bold px-2.5 py-0.5 rounded-[4px] uppercase shadow-sm">{{ $diff[0] }}</span>
            <span class="bg-slate-950/80 backdrop-blur-md border border-white/15 text-[10px] font-bold text-white px-2.5 py-0.5 rounded-[4px] flex items-center gap-1 shadow-sm"><i class="fa-solid fa-route text-[9px] text-emerald-400"></i> {{ $trail->distance_km }}Km</span>
            <span class="bg-slate-950/80 backdrop-blur-md border border-white/15 text-[10px] font-bold text-white px-2.5 py-0.5 rounded-[4px] flex items-center gap-1 shadow-sm"><i class="fa-solid fa-mountain text-[9px] text-emerald-400"></i> {{ number_format($elevation, 0, ',', '.') }}m</span>
        </div>
    </div>

    <!-- Sticky Mobile Tab Bar -->
    <div class="sticky top-16 z-30 bg-white/95 backdrop-blur-md flex gap-5 overflow-x-auto scrollbar-none px-4 border-b border-slate-100 shadow-[0_4px_12px_rgba(0,0,0,0.06)] mb-3">
        <button onclick="switchMobileTab('m-about-section', this)" class="mobile-tab-btn shrink-0 text-xs font-extrabold py-3.5 border-b-[2.5px] border-amber-500 text-gede-600 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Tentang
        </button>
        <button onclick="switchMobileTab('m-basecamps-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Basecamp
        </button>
        <button onclick="switchMobileTab('m-packages-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Paket
        </button>
        <button onclick="switchMobileTab('m-route-info-section', this)" class="mobile-tab-btn shrink-0 text-xs font-bold py-3.5 border-b-[2.5px] border-transparent text-slate-500 transition whitespace-nowrap" style="border-radius: 0px !important;">
            Peta & Cuaca
        </button>
    </div>

    <!-- ── TAB CONTENT: TENTANG ── -->
    <div id="m-about-section" class="space-y-3">
        <!-- Title -->
        <div class="px-4 pt-2">
            <h1 class="text-xl font-black font-outfit text-slate-850 leading-tight">{{ $trail->name }}</h1>
            <p class="text-xs text-slate-700 mt-1 leading-relaxed line-clamp-3 font-semibold">{{ $trail->description }}</p>
        </div>

        <!-- Quick Stats -->
        <div class="px-4">
            <div class="bg-white border border-slate-100 rounded-2xl p-4 shadow-sm grid grid-cols-4 gap-2 text-center">
                <!-- Jarak -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-teal-50 text-teal-600 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-route text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-slate-800 leading-tight block">{{ $trail->distance_km }} Km</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Jarak</span>
                    </div>
                </div>
                <!-- Waktu -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-clock text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-slate-800 leading-tight block">{{ $trail->estimated_hours }} Jam</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Waktu</span>
                    </div>
                </div>
                <!-- Suhu -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-650 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-temperature-half text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-blue-650 leading-tight block">{{ $tempMin }}–{{ $tempMax }}°C</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Suhu</span>
                    </div>
                </div>
                <!-- Basecamp -->
                <div class="flex flex-col items-center justify-between">
                    <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-650 flex items-center justify-center shadow-xs">
                        <i class="fa-solid fa-campground text-xs"></i>
                    </div>
                    <div class="mt-2 min-h-[36px] flex flex-col justify-center">
                        <span class="text-xs font-black text-indigo-700 leading-tight block">{{ $basecampCount }} Mitra</span>
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-wider block mt-0.5">Basecamp</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Route Info -->
        <div class="px-4">
            <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-6 h-6 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center shrink-0"><i class="fa-solid fa-flag text-[9px]"></i></div>
                    <span class="text-xs font-bold text-slate-700 truncate">{{ $trail->starting_point }}</span>
                </div>
                <i class="fa-solid fa-arrow-right text-[10px] text-slate-300 mx-2 shrink-0"></i>
                <div class="flex items-center gap-2 min-w-0">
                    <span class="text-xs font-bold text-slate-700 truncate text-right">{{ $trail->ending_point }}</span>
                    <div class="w-6 h-6 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center shrink-0"><i class="fa-solid fa-flag-checkered text-[9px]"></i></div>
                </div>
            </div>
        </div>

        <!-- Highlights -->
        @if(!empty($highlights))
        <div class="px-4">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-fire text-secondary text-[11px]"></i> Highlight Jalur
            </h2>
            <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm space-y-2">
                @foreach($highlights as $hl)
                <div class="flex items-start gap-2 text-xs text-slate-700 font-medium">
                    <i class="fa-solid fa-check-circle text-secondary text-[10px] shrink-0 mt-0.5"></i>
                    <span class="leading-relaxed">{{ is_array($hl) ? ($hl['text'] ?? $hl['title'] ?? '') : $hl }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Precautions -->
        @if(!empty($precautions))
        <div class="px-4 pb-2">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-shield-halved text-secondary text-[11px]"></i> Hal yang Perlu Diperhatikan
            </h2>
            <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm space-y-2">
                @foreach($precautions as $pr)
                <div class="flex items-start gap-2 text-xs text-slate-700 font-medium">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500 text-[10px] shrink-0 mt-0.5"></i>
                    <span class="leading-relaxed">{{ is_array($pr) ? ($pr['text'] ?? $pr['title'] ?? '') : $pr }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Galeri Jalur -->
        @if(!empty($galleryImages))
        <div class="px-4 pb-2">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-images text-secondary text-[11px]"></i> Galeri Jalur
            </h2>
            <div class="flex gap-2 overflow-x-auto scrollbar-none pb-1">
                @foreach($galleryImages as $gImg)
                <div class="w-[120px] h-[80px] rounded-[8px] overflow-hidden bg-slate-100 shrink-0 border border-slate-100">
                    <img src="{{ Str::startsWith($gImg, 'http') ? $gImg : asset('storage/' . $gImg) }}" alt="Galeri" class="w-full h-full object-cover">
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <!-- ── TAB CONTENT: PETA & CUACA ── -->
    <div id="m-route-info-section" class="space-y-3 mb-3 hidden">
        <!-- Prakiraan Cuaca -->
        <div class="px-4 pt-2">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-cloud-sun text-secondary text-[11px]"></i> Prakiraan Cuaca
            </h2>
            <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm space-y-4">
                <!-- Cuaca Terkini -->
                <div class="grid grid-cols-4 gap-2 text-center">
                    <div class="py-1">
                        <i class="fa-solid {{ $weatherIcon }} {{ $weatherColor }} text-base mb-1 block"></i>
                        <span class="text-xs font-black text-slate-800">{{ $weatherTemperature }}°</span>
                        <p class="text-[10px] text-slate-500 font-extrabold uppercase mt-0.5">Suhu</p>
                    </div>
                    <div class="py-1">
                        <i class="fa-solid {{ $weatherIcon }} {{ $weatherColor }} text-base mb-1 block"></i>
                        <span class="text-[10px] font-black text-slate-850 leading-tight block">{{ Str::limit($weatherCondition, 12) }}</span>
                        <p class="text-[10px] text-slate-500 font-extrabold uppercase mt-0.5">Langit</p>
                    </div>
                    <div class="py-1">
                        <i class="fa-solid fa-droplet text-sky-500 text-base mb-1 block"></i>
                        <span class="text-xs font-black text-slate-800">{{ $weatherHumidity }}%</span>
                        <p class="text-[10px] text-slate-500 font-extrabold uppercase mt-0.5">Lembab</p>
                    </div>
                    <div class="py-1">
                        <i class="fa-solid fa-wind text-sky-500 text-base mb-1 block"></i>
                        <span class="text-xs font-black text-slate-800">{{ $weatherWind }}<span class="text-[9px]">km/h</span></span>
                        <p class="text-[10px] text-slate-500 font-extrabold uppercase mt-0.5">Angin</p>
                    </div>
                </div>

                <!-- Prakiraan Mingguan -->
                @if(!empty($weeklyForecast))
                <div class="border-t border-slate-100 pt-3">
                    <h4 class="text-[9.5px] font-black text-slate-500 uppercase tracking-widest mb-2.5">Prakiraan 7 Hari</h4>
                    <div class="grid grid-cols-7 gap-1">
                        @foreach($weeklyForecast as $day)
                        <div class="text-center {{ $loop->first ? 'bg-sky-50 rounded-lg p-1.5' : 'p-1.5' }}">
                            <div class="text-[9px] font-bold text-slate-500 uppercase">{{ \Carbon\Carbon::parse($day['date'])->isoFormat('dd') }}</div>
                            <i class="fa-solid {{ $day['icon'] }} {{ $day['color'] }} text-xs my-1"></i>
                            <div class="text-[9px] font-bold text-slate-700">{{ $day['temp_max'] }}°</div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Peta Rute Jalur -->
        <div class="px-4">
            <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
                <i class="fa-solid fa-map-location-dot text-secondary text-[11px]"></i> Peta Rute Jalur
            </h2>
            <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm space-y-2.5">
                <div class="rounded-[6px] overflow-hidden" style="height: 180px; position: relative;">
                    @if($trail->latitude && $trail->longitude)
                    <div id="m-trail-map" class="w-full h-full border-0 absolute inset-0 z-10"></div>
                    @else
                    <div class="w-full h-full bg-slate-50 flex flex-col items-center justify-center text-slate-500 text-[10px] gap-1.5 py-12">
                        <i class="fa-solid fa-map text-xl text-gray-300"></i>
                        <span>Koordinat rute belum diatur</span>
                    </div>
                    @endif
                </div>
                @if(isset($mapUrl))
                <a href="{{ $mapUrl }}" target="_blank" class="w-full bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-[10.5px] py-2 px-3 border border-slate-200 rounded-lg flex items-center justify-center gap-1.5 transition">
                    <i class="fa-solid fa-map-location-dot"></i> Buka di Google Maps
                </a>
                @endif
            </div>
        </div>
    </div>

    <!-- ── TAB CONTENT: BASECAMPS ── -->
    <div class="px-4 mb-3 hidden" id="m-basecamps-section">
        <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-campground text-secondary text-[11px]"></i> Basecamp Tersedia
        </h2>
        <div class="space-y-2.5">
            @foreach($basecamps as $bc)
            @php $bcMinPrice = $bc->packages->min('price'); @endphp
            <a href="{{ route('public.basecamp.show', $bc->slug) }}" class="flex bg-white border border-slate-100 rounded-[8px] p-2.5 overflow-hidden shadow-sm items-center gap-3 active:scale-[0.99] transition">
                <div class="w-16 h-16 bg-slate-50 rounded-[6px] overflow-hidden shrink-0 border border-slate-100">
                    @if($bc->cover_image)
                    <img src="{{ \App\Helpers\ImageHelper::getUrl($bc->cover_image) }}" alt="{{ $bc->name }}" class="w-full h-full object-cover">
                    @else
                    <div class="w-full h-full flex items-center justify-center text-slate-500"><i class="fa-solid fa-mountain"></i></div>
                    @endif
                </div>
                <div class="flex-grow min-w-0">
                    <h4 class="text-xs font-black text-slate-850 truncate">{{ $bc->name }}</h4>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="text-[10.5px] font-extrabold text-amber-500 flex items-center gap-0.5"><i class="fa-solid fa-star text-[9px]"></i> {{ $bc->rating_average > 0 ? number_format($bc->rating_average, 1) : 'Baru' }}</span>
                        <span class="text-[10.5px] font-bold text-slate-500">•</span>
                        <span class="text-[10.5px] font-extrabold text-slate-600">{{ $bc->packages->count() }} paket</span>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between">
                        <span class="text-xs font-extrabold text-gede-700">Rp{{ number_format($bcMinPrice ?: 35000, 0, ',', '.') }}<span class="text-[9.5px] text-slate-600 font-medium">/org</span></span>
                        <span class="text-[10px] font-extrabold text-secondary">Lihat <i class="fa-solid fa-arrow-right text-[8px]"></i></span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </div>

    <!-- ── TAB CONTENT: PAKET ── -->
    <div class="px-4 mb-3 hidden" id="m-packages-section">
        <h2 class="text-sm font-bold font-outfit text-slate-800 uppercase tracking-wide flex items-center gap-1.5 mb-2">
            <i class="fa-solid fa-box-open text-secondary text-[11px]"></i> Paket Pendakian
        </h2>
        
        <!-- Filter Tabs for mobile packages -->
        @if($trailPackages->isNotEmpty())
        <div class="flex flex-wrap gap-1 mb-3 border-b border-slate-100 pb-2">
            <button type="button" class="mobile-filter-btn active bg-gede-600 text-white font-bold py-1 px-2.5 rounded-lg text-[9px] transition" data-filter="all">
                Semua
            </button>
            @php
                $uniqueTypesMobile = $trailPackages->pluck('type')->unique();
            @endphp
            @foreach($uniqueTypesMobile as $type)
                @php
                $filterLabel = match(strtolower($type ?? 'reguler')) {
                    'reguler' => 'Reguler',
                    'hemat' => 'Hemat',
                    'lengkap' => 'Lengkap',
                    'vip' => 'VIP',
                    'open_trip' => 'Open Trip',
                    'private_trip' => 'Private Trip',
                    default => ucfirst($type ?? 'Lainnya'),
                };
                @endphp
                <button type="button" class="mobile-filter-btn border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-1 px-2.5 rounded-lg text-[9px] transition" data-filter="{{ strtolower($type ?? 'reguler') }}">
                    {{ $filterLabel }}
                </button>
            @endforeach
        </div>

        <div class="space-y-2.5">
            @foreach($trailPackages as $pkg)
            @php
            $typeLabel = match(strtolower($pkg->type ?? 'reguler')) {
                'reguler' => 'Paket Reguler',
                'hemat' => 'Paket Hemat (+ Porter)',
                'lengkap' => 'Paket Lengkap (+ Alat Camp)',
                'vip' => 'Paket VIP All-Inclusive',
                default => ucfirst($pkg->type ?? 'Paket Pendakian'),
            };
            @endphp
            <div class="mobile-pkg-card bg-white border border-slate-100 rounded-[8px] p-3.5 shadow-sm" data-type="{{ strtolower($pkg->type ?? 'reguler') }}">
                <div class="flex items-center gap-1.5 mb-1.5">
                    <span class="text-[10px] font-black text-secondary bg-teal-50 px-1.5 py-0.5 rounded-[4px] border border-teal-100 uppercase">{{ strtoupper($pkg->type ?? 'Reguler') }}</span>
                </div>
                <h4 class="text-[13px] font-extrabold text-slate-855 mb-1">{{ $typeLabel }}</h4>
                <p class="text-xs text-slate-600 font-medium line-clamp-2 mb-2.5">{{ $pkg->description }}</p>
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-base font-extrabold text-gede-700">Rp {{ number_format($pkg->discount_price > 0 ? $pkg->discount_price : $pkg->price, 0, ',', '.') }}</span>
                        <span class="text-[10px] text-slate-600 font-semibold">/orang</span>
                    </div>
                    <a href="{{ route('booking.checkout', $pkg->slug) }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[11px] px-4 py-2 rounded-xl transition flex items-center gap-1 shadow-sm">
                        <i class="fa-solid fa-cart-shopping text-[9px]"></i> Booking
                    </a>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="bg-white border border-slate-100 rounded-[8px] p-6 shadow-sm text-center">
            <i class="fa-solid fa-box-open text-xl text-slate-300 mb-1"></i>
            <p class="text-xs text-slate-600 font-semibold">Belum ada paket pendakian.</p>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function scrollToSection(sectionId) {
    const el = document.getElementById(sectionId);
    if (el) {
        const offset = 130;
        const top = el.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top, behavior: 'smooth' });
        document.querySelectorAll('.trail-tab').forEach(btn => {
            const isMatch = btn.dataset.target === sectionId;
            btn.classList.toggle('active', isMatch);
        });
    }
}

// Mobile tab switcher for content grouping
window.switchMobileTab = function(sectionId, btn) {
    const mobileSections = ['m-about-section', 'm-basecamps-section', 'm-packages-section', 'm-route-info-section'];
    mobileSections.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });

    const activeEl = document.getElementById(sectionId);
    if (activeEl) activeEl.classList.remove('hidden');

    if (sectionId === 'm-route-info-section' && window.mobileTrailMap) {
        setTimeout(() => {
            window.mobileTrailMap.invalidateSize();
            if (window.mobileTrailMap.routeBounds) {
                window.mobileTrailMap.fitBounds(window.mobileTrailMap.routeBounds, { padding: [60, 60] });
            }
        }, 100);
    }

    document.querySelectorAll('.mobile-tab-btn').forEach(b => {
        b.classList.remove('border-amber-500', 'text-gede-600', 'font-extrabold');
        b.classList.add('border-transparent', 'text-slate-500', 'font-bold');
    });
    btn.classList.remove('border-transparent', 'text-slate-500', 'font-bold');
    btn.classList.add('border-amber-500', 'text-gede-600', 'font-extrabold');

    // Scroll container into view if needed
    btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
};

document.addEventListener('DOMContentLoaded', () => {
    const sections = ['trail-ikhtisar', 'trail-rute', 'trail-basecamp', 'trail-cuaca'];
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const id = entry.target.id;
                document.querySelectorAll('.trail-tab').forEach(btn => {
                    btn.classList.toggle('active', btn.dataset.target === id);
                });
            }
        });
    }, { rootMargin: '-130px 0px -60% 0px', threshold: 0 });
    sections.forEach(id => {
        const el = document.getElementById(id);
        if (el) observer.observe(el);
    });

    // Desktop Package Filter Tabs JS
    const trailFilterBtns = document.querySelectorAll('.trail-filter-btn');
    if (trailFilterBtns.length > 0) {
        trailFilterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-filter');

                // Update active tab styles
                trailFilterBtns.forEach(b => {
                    b.classList.remove('bg-gede-600', 'text-white', 'active');
                    b.classList.add('border', 'border-slate-200', 'hover:border-gede-500', 'hover:bg-gede-50', 'text-slate-600', 'hover:text-gede-700');
                });
                btn.classList.add('bg-gede-600', 'text-white', 'active');
                btn.classList.remove('border', 'border-slate-200', 'hover:border-gede-500', 'hover:bg-gede-50', 'text-slate-600', 'hover:text-gede-700');

                // Filter cards
                document.querySelectorAll('.trail-pkg-card').forEach(card => {
                    if (filter === 'all' || card.getAttribute('data-type') === filter) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        });
    }

    // Mobile Package Filter Tabs JS
    const mobileFilterBtns = document.querySelectorAll('.mobile-filter-btn');
    if (mobileFilterBtns.length > 0) {
        mobileFilterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const filter = btn.getAttribute('data-filter');

                // Update active tab styles
                mobileFilterBtns.forEach(b => {
                    b.classList.remove('bg-gede-600', 'text-white', 'active');
                    b.classList.add('border', 'border-slate-200', 'hover:border-gede-500', 'hover:bg-gede-50', 'text-slate-600', 'hover:text-gede-700');
                });
                btn.classList.add('bg-gede-600', 'text-white', 'active');
                btn.classList.remove('border', 'border-slate-200', 'hover:border-gede-500', 'hover:bg-gede-50', 'text-slate-600', 'hover:text-gede-700');

                // Filter cards
                document.querySelectorAll('.mobile-pkg-card').forEach(card => {
                    if (filter === 'all' || card.getAttribute('data-type') === filter) {
                        card.classList.remove('hidden');
                    } else {
                        card.classList.add('hidden');
                    }
                });
            });
        });
    }
});
</script>
@endpush

@endsection
