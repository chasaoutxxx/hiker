@extends('layouts.app')

@section('title', 'Daftar Basecamp - GEDEBOOKING')

@section('meta_description', 'Pilih Mitra Basecamp Gunung Gede. Temukan basecamp terbaik untuk pendakian Anda dengan fasilitas lengkap, jasa porter, dan sewa perlengkapan.')
@section('meta_keywords', 'basecamp gunung gede, basecamp putri, basecamp cibodas, basecamp gunung putri, fasilitas basecamp gede')

@section('json_ld')
<script type="application/ld+json">
{
 "@@context": "https://schema.org",
 "@type": "BreadcrumbList",
 "itemListElement": [
 {"@type": "ListItem", "position": 1, "name": "Beranda", "item": "{{ url('/') }}"},
 {"@type": "ListItem", "position": 2, "name": "Daftar Basecamp", "item": "{{ request()->url() }}"}
 ]
}
</script>
@endsection

@section('content')
<div class="hidden lg:block">
<x-page-header
    title="Daftar Basecamp Mitra"
    subtitle="Temukan basecamp terbaik untuk kebutuhan pendakianmu di Gunung Gede."
    :breadcrumbs="[['Beranda', route('home')], ['Basecamp', null]]"
>
    <x-slot:stats>
        <span class="flex items-center text-slate-600"><i class="fa-solid fa-campground mr-2 text-gede-600"></i> <strong class="text-slate-800 mr-1">{{ $basecamps->count() }}</strong> Basecamp Terdaftar</span>
        <span class="flex items-center text-slate-600"><i class="fa-solid fa-route mr-2 text-gede-600"></i> <strong class="text-slate-800 mr-1">{{ $trails->count() }}</strong> Jalur</span>
    </x-slot:stats>
</x-page-header>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
 <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

 <!-- Filter Toggle (mobile) -->
 <button type="button" id="filterToggle" class="lg:hidden w-full flex items-center justify-between bg-white border border-slate-200 px-4 py-3 shadow-sm text-sm font-bold text-slate-700 transition " onclick="toggleFilter()">
 <span class="flex items-center"><i class="fa-solid fa-sliders text-gede-600 mr-2"></i> Filter Pencarian</span>
 <i class="fa-solid fa-chevron-down text-slate-500 transition" id="filterChevron"></i>
 </button>

 <!-- Filter Sidebar -->
 <div id="filterPanel" class="lg:col-span-1">
 <div class="bg-white border border-slate-100 p-5 shadow-sm sticky top-24 space-y-5">
 <!-- Header -->
 <div class="flex justify-between items-center pb-3 border-b border-slate-100">
 <h3 class="text-xs font-black text-slate-800 flex items-center uppercase tracking-wider" >
  Filter
 </h3>
 <button type="button" onclick="resetFilters()" class="text-xs text-gede-600 hover:text-gede-700 font-bold transition" >Reset</button>
 </div>

 <!-- Search -->
 <div class="space-y-1.5">
 <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest flex items-center gap-1.5" >
  Cari Basecamp
 </label>
 <input type="text" id="searchBasecamp" placeholder="Masukkan nama..." oninput="applyFilters()" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-gede-600 focus:bg-white transition">
 </div>

 <!-- Trail Filter -->
 <div class="space-y-2">
 <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest flex items-center gap-1.5" >
  Jalur
 </label>
 <div class="space-y-2 max-h-36 overflow-y-auto pr-1 scrollbar-thin">
 @foreach($trails as $t)
 <label class="flex items-center text-xs text-slate-600 cursor-pointer hover:text-gede-700 transition group py-0.5">
 <input type="checkbox" name="filter_trails" value="{{ $t->id }}" onchange="applyFilters()" class="h-4 w-4 text-gede-700 focus:ring-gede-500 border-slate-300 mr-2 transition">
 <span class="font-semibold">{{ $t->name }}</span>
 </label>
 @endforeach
 </div>
 </div>

 <!-- Facility Filter -->
 <div class="space-y-2">
 <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest flex items-center gap-1.5" >
 <i class="fa-solid fa-campground text-slate-500"></i> Fasilitas
 </label>
 <div class="space-y-2 max-h-36 overflow-y-auto pr-1 scrollbar-thin">
 @foreach($facilities as $fac)
 <label class="flex items-center text-xs text-slate-600 cursor-pointer hover:text-gede-700 transition group py-0.5">
 <input type="checkbox" name="filter_facilities" value="{{ $fac->id }}" onchange="applyFilters()" class="h-4 w-4 text-gede-700 focus:ring-gede-500 border-slate-300 mr-2 transition">
 <span class="font-semibold">{{ $fac->name }}</span>
 </label>
 @endforeach
 </div>
 </div>

 <!-- Package Type Filter -->
 <div class="space-y-2">
 <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest flex items-center gap-1.5" >
 <i class="fa-solid fa-box-open text-slate-500"></i> Tipe Paket
 </label>
 <div class="space-y-2">
 @foreach(['reguler', 'hemat', 'lengkap', 'open_trip', 'private_trip'] as $type)
 <label class="flex items-center text-xs text-slate-600 cursor-pointer hover:text-gede-700 transition group py-0.5">
 <input type="checkbox" name="filter_packages" value="{{ $type }}" onchange="applyFilters()" class="h-4 w-4 text-gede-700 focus:ring-gede-500 border-slate-300 mr-2 transition">
 <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $type)) }}</span>
 </label>
 @endforeach
 </div>
 </div>

 </div>
 </div>

 <!-- Basecamp Cards -->
 <div class="lg:col-span-3" id="basecampsList">
 @if($basecamps->isEmpty())
 <div class="bg-white border border-slate-100 p-12 text-center max-w-xl mx-auto shadow-sm">
 <i class="fa-solid fa-campground text-3xl text-slate-600 mb-3"></i>
 <h3 class="text-base font-bold text-slate-700">Belum Ada Basecamp</h3>
 <p class="text-slate-600 mt-1 text-sm">Saat ini belum ada basecamp aktif.</p>
 </div>
 @else
 <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-5">
 @foreach($basecamps as $basecamp)
 @php
 $facIds = $basecamp->facilities->pluck('id')->toJson();
 $pkgTypes = $basecamp->packages->pluck('type')->toJson();
 $bcAccent = 'bg-gede-600';
 $bcAccentText = 'text-gede-600';
 $pkgCount = $basecamp->packages->count();

 $todayQuota = $basecamp->quotas->first(function($q) {
      return $q->date->format('Y-m-d') === now()->format('Y-m-d');
  });
 $limitQuota = $todayQuota?->quota_limit ?? (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
 $availQuota = $todayQuota ? $limitQuota - $todayQuota->quota_used : $limitQuota;
 $isRecommended = $availQuota > ($limitQuota / 2);

 $defaultImage = match($basecamp->code) {
 'BC-CBD-01' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?q=80&w=600',
 'BC-GPR-01' => 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?q=80&w=600',
 'BC-EXT-01' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?q=80&w=600',
 default => 'https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=600',
 };
 $basecampRaw = $basecamp->cover_image ?: null;
 $imageUrl = \App\Helpers\ImageHelper::getUrl($basecampRaw, $defaultImage);
 @endphp
  {{-- TAMPILAN MOBILE (HP) - Kartu Pipih Horizontal Sesuai Mockup --}}
  <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="basecamp-card sm:hidden group bg-white border border-slate-200/80 hover:border-gede-600 rounded-2xl p-3 shadow-sm hover:shadow-md transition-all duration-300 flex items-center gap-3 relative overflow-hidden mb-3"
    data-rating="{{ $basecamp->rating_average }}"
    data-trail="{{ $basecamp->trail_id }}"
    data-trail-name="{{ $basecamp->trail->name ?? '' }}"
    data-facilities="{{ $facIds }}"
    data-packages="{{ $pkgTypes }}"
    data-name="{{ $basecamp->name }}"
    data-desc="{{ $basecamp->description }}">
    
    <!-- Thumbnail Gambar Bulat/Square -->
    <div class="relative w-20 h-20 shrink-0 rounded-xl overflow-hidden bg-slate-100 border border-slate-100">
        <img src="{{ $imageUrl }}" alt="{{ $basecamp->name }}"
        @if($basecampRaw)
        srcset="{{ route('image.thumbnail', ['w' => 320, 'h' => 240, 'path' => $basecampRaw]) }} 320w"
        sizes="80px"
        @endif
        class="w-full h-full object-cover group-hover:scale-110 transition duration-500" loading="lazy">
    </div>

    <!-- Info Content -->
    <div class="flex-1 min-w-0 pr-6">
        <!-- Judul & Tombol Panah Hijau -->
        <div class="flex items-start justify-between gap-1.5">
            <h3 class="text-sm font-black font-outfit text-slate-900 leading-snug line-clamp-2 group-hover:text-gede-800 transition" title="{{ $basecamp->name }}">
                {{ $basecamp->name }}
            </h3>
            <div class="w-7 h-7 rounded-full bg-gede-900 text-white flex items-center justify-center shrink-0 shadow-xs group-hover:bg-gede-600 transition">
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </div>
        </div>

        <!-- Alamat & Pin Lokasi Hijau -->
        <p class="text-[11px] text-slate-500 font-semibold flex items-center gap-1 mt-0.5 mb-2 truncate">
            <i class="fa-solid fa-location-dot text-emerald-800 text-xs shrink-0"></i>
            <span class="truncate">{{ $basecamp->location ?? ('Jalur ' . ($basecamp->trail->name ?? 'Gunung Gede')) }}</span>
        </p>

        <!-- Badges: Rating -->
        <div class="flex items-center gap-1.5" style="display: flex !important; flex-direction: row !important; align-items: center !important; flex-wrap: nowrap !important;">
            <!-- Rating Badge -->
            <div class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200/80 px-2 py-0.5 rounded-full text-[10px] font-extrabold text-amber-900 shrink-0">
                <i class="fa-solid fa-star text-amber-500 text-[10px]"></i>
                <span>{{ number_format($basecamp->rating_average ?: 4.5, 1) }}</span>
            </div>
        </div>
    </div>
  </a>

  {{-- TAMPILAN DESKTOP - Kartu Grid Vertikal Asli --}}
  <a href="{{ route('public.basecamp.show', $basecamp->slug) }}" class="basecamp-card hidden sm:flex card card-nopadding overflow-hidden flex-col h-full group hover:shadow-xl hover:-translate-y-1 transition duration-300 border border-slate-100 bg-white"
    data-rating="{{ $basecamp->rating_average }}"
    data-trail="{{ $basecamp->trail_id }}"
    data-trail-name="{{ $basecamp->trail->name ?? '' }}"
    data-facilities="{{ $facIds }}"
    data-packages="{{ $pkgTypes }}"
    data-name="{{ $basecamp->name }}"
    data-desc="{{ $basecamp->description }}">
    <!-- Image -->
    <div class="relative aspect-[16/10] bg-slate-50 overflow-hidden">
      <img src="{{ $imageUrl }}" alt="{{ $basecamp->name }}"
      @if($basecampRaw)
      srcset="{{ route('image.thumbnail', ['w' => 320, 'h' => 240, 'path' => $basecampRaw]) }} 320w,
      {{ route('image.thumbnail', ['w' => 640, 'h' => 480, 'path' => $basecampRaw]) }} 640w"
      sizes="33vw"
      @endif
      class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
    </div>

    <!-- Body -->
    <div class="p-4 flex-grow flex flex-col justify-between">
      <div>
        <span class="text-[9px] font-black uppercase tracking-wider text-gede-700 block mb-1">
          Via {{ $basecamp->trail->name }}
        </span>
        <h3 class="text-base font-black font-outfit text-slate-800 leading-tight mb-1.5 line-clamp-2" title="{{ $basecamp->name }}">
          {{ $basecamp->name }}
        </h3>
        <p class="text-[10px] text-slate-500 font-semibold line-clamp-2 leading-relaxed mb-3">{{ $basecamp->description }}</p>
        
        <div class="flex flex-wrap gap-1.5 mb-4">
          @foreach($basecamp->facilities->take(6) as $fac)
            <span class="bg-slate-50 border border-slate-200/80 text-slate-600 text-[9px] font-bold px-2 py-0.5 rounded flex items-center">
              <i class="{{ $fac->icon ?: 'fa-solid fa-check' }} mr-1 text-gede-600"></i> {{ $fac->name }}
            </span>
          @endforeach
          @if($basecamp->facilities->count() > 6)
            <span class="text-[9px] text-slate-500 font-bold self-center ml-1">+{{ $basecamp->facilities->count() - 6 }} lainnya</span>
          @endif
        </div>
      </div>
      
       <div class="pt-3 border-t border-slate-100 flex items-center justify-end mt-auto pointer-events-none">
            <span class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition inline-flex items-center justify-center w-full">
              Lihat Detail & Booking
            </span>
       </div>
      </div>
  </a>
 @endforeach
 </div>
 @endif
 </div>
 </div>

</div>

<script>
 function toggleFilter() {
 const panel = document.getElementById('filterPanel');
 const chevron = document.getElementById('filterChevron');
 panel.classList.toggle('max-lg:hidden');
 chevron.classList.toggle('rotate-180');
 }

 document.addEventListener('DOMContentLoaded', function() {
 const urlParams = new URLSearchParams(window.location.search);
 const trailId = urlParams.get('trail');
 if (trailId) {
 const cb = document.querySelector('input[name="filter_trails"][value="' + trailId + '"]');
 if (cb) cb.checked = true;
 }
 applyFilters();
 });

 function applyFilters() {
 const searchVal = (document.getElementById('searchBasecamp')?.value || '').toLowerCase();
 const selectedRating = document.querySelector('input[name="filter_rating"]:checked');
 const minRating = selectedRating ? parseFloat(selectedRating.value) : 0;
 const activeFacilities = Array.from(document.querySelectorAll('input[name="filter_facilities"]:checked')).map(el => parseInt(el.value));
 const activePackages = Array.from(document.querySelectorAll('input[name="filter_packages"]:checked')).map(el => el.value);
 const activeTrails = Array.from(document.querySelectorAll('input[name="filter_trails"]:checked')).map(el => parseInt(el.value));

 let visibleCount = 0;
 document.querySelectorAll('.basecamp-card').forEach(card => {
 const rating = parseFloat(card.dataset.rating);
 const cardFacs = JSON.parse(card.dataset.facilities);
 const cardPkgs = JSON.parse(card.dataset.packages);
 const trailId = parseInt(card.dataset.trail);
 const name = card.dataset.name?.toLowerCase() || '';
 const desc = card.dataset.desc?.toLowerCase() || '';
 const trailName = card.dataset.trailName?.toLowerCase() || '';

 let show = true;
 if (rating < minRating) show = false;
 if (activeFacilities.length > 0 && !activeFacilities.every(fId => cardFacs.includes(fId))) show = false;
 if (activePackages.length > 0 && !activePackages.some(pkg => cardPkgs.includes(pkg))) show = false;
 if (activeTrails.length > 0 && !activeTrails.includes(trailId)) show = false;
 if (searchVal && !name.includes(searchVal) && !desc.includes(searchVal) && !trailName.includes(searchVal)) show = false;

  card.style.display = show ? '' : 'none';
  if (show) visibleCount++;
 });

 const emptyMsg = document.getElementById('noResults');
 if (visibleCount === 0) {
 if (!emptyMsg) {
 const msg = document.createElement('div');
 msg.id = 'noResults';
 msg.className = 'card p-12 text-center max-w-xl mx-auto';
 msg.innerHTML = '<i class="fa-solid fa-search text-3xl text-slate-500 mb-3"></i><h3 class="text-base font-bold text-slate-700">Tidak Ditemukan</h3><p class="text-slate-500 mt-1 text-sm">Tidak ada basecamp yang sesuai filter.</p>';
 document.getElementById('basecampsList').appendChild(msg);
 }
 } else {
 const msg = document.getElementById('noResults');
 if (msg) msg.remove();
 }
 }

 function resetFilters() {
 const checkedRating = document.querySelector('input[name="filter_rating"]:checked');
 if (checkedRating) checkedRating.checked = false;
 document.querySelectorAll('input[name="filter_facilities"]').forEach(cb => cb.checked = false);
 document.querySelectorAll('input[name="filter_packages"]').forEach(cb => cb.checked = false);
 document.querySelectorAll('input[name="filter_trails"]').forEach(cb => cb.checked = false);
 const search = document.getElementById('searchBasecamp');
 if (search) search.value = '';
 applyFilters();
 }

 function sortBasecamps(criteria) {
 const grid = document.querySelector('#basecampsList > .grid');
 if (!grid) return;
 const cards = Array.from(grid.getElementsByClassName('basecamp-card'));
 cards.sort((a, b) => {
 if (criteria === 'rating') return parseFloat(b.dataset.rating) - parseFloat(a.dataset.rating);
 return 0;
 });
 grid.innerHTML = '';
 cards.forEach(card => grid.appendChild(card));
 }
</script>
</div><!-- end desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-6">

    <!-- Header — Clean Sleek Header Card -->
    <div class="bg-white border-b border-slate-100 pt-7 pb-5 px-5 relative overflow-hidden">
        <div class="max-w-md mx-auto">
            <p class="text-[10px] font-black text-secondary uppercase tracking-widest mb-1">Direktori Mitra</p>
            <h1 class="text-xl font-black font-outfit leading-tight mb-1 text-slate-900">Daftar Basecamp Mitra</h1>
            <p class="text-xs text-slate-500 font-medium">Temukan titik awal pendakian favoritmu</p>
            <!-- Quick stats row -->
            <div class="flex gap-3 mt-3.5">
                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-100 py-1.5 px-3 rounded-lg">
                    <i class="fa-solid fa-campground text-secondary text-[10px]"></i>
                    <span class="text-[10px] text-slate-700 font-extrabold">{{ $basecamps->count() }} Basecamp</span>
                </div>
                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-100 py-1.5 px-3 rounded-lg">
                    <i class="fa-solid fa-route text-secondary text-[10px]"></i>
                    <span class="text-[10px] text-slate-700 font-extrabold">{{ $trails->count() }} Jalur</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Sticky Search + Filter Chips -->
    <div class="sticky top-16 z-30 px-4 pb-3 bg-slate-50/90 backdrop-blur-md border-b border-slate-100 shadow-sm pt-3">
        <!-- Search bar rounded-2xl -->
        <div class="relative mb-2.5">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg bg-gede-600/10 flex items-center justify-center pointer-events-none z-10">
                <i class="fa-solid fa-magnifying-glass text-gede-600 text-xs"></i>
            </span>
            <input type="text" id="mobileSearchBasecamp" placeholder="Cari nama basecamp..." oninput="applyMobileFilters()"
                class="w-full bg-white border border-slate-200 rounded-2xl pr-4 py-2.5 text-xs text-slate-800 font-semibold focus:outline-none focus:border-gede-600 focus:ring-2 focus:ring-gede-600/10 shadow-sm transition" style="padding-left: 46px !important;">
        </div>

        <!-- Live Ticker (Social Proof) -->
        <div class="mb-2.5 bg-gradient-to-r from-gede-50/80 via-white to-gede-50/80 border border-gede-100/50 rounded-xl px-3 py-2 flex items-center gap-2 overflow-hidden">
            <span class="shrink-0 flex items-center gap-1 text-[8.5px] font-black uppercase tracking-wider" style="color: #dc2626 !important;">
                <span class="w-1.5 h-1.5 rounded-full animate-pulse" style="background-color: #ef4444 !important;"></span> Live
            </span>
            <div class="overflow-hidden flex-1 relative h-6">
                <div class="marquee-track flex whitespace-nowrap text-[10px] text-slate-500 font-semibold leading-6" style="animation-play-state: running !important; -webkit-animation-play-state: running !important;">
                    @php
                        $notifications = [];
                        $recentConfirmed = \App\Domain\Booking\Models\Booking::whereIn('status', ['confirmed', 'completed'])
                            ->with('basecamp:id,name')
                            ->latest()
                            ->take(5)
                            ->get();
                        foreach ($recentConfirmed as $b) {
                            $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1 text-[9px]"></i> ' . e($b->basecamp->name ?? 'Basecamp') . ' — ' . $b->total_participants . ' pendaki, ' . $b->check_in_date->format('d M');
                        }
                        if (count($notifications) < 3) {
                            $tBookings = \App\Domain\Booking\Models\Booking::whereIn('status', ['confirmed', 'completed'])->count();
                            $tMembers = \App\Domain\Booking\Models\BookingMember::count();
                            $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1 text-[9px]"></i> ' . number_format($tBookings ?: 120, 0, ',', '.') . '+ booking sukses terverifikasi';
                            $notifications[] = '<i class="fa-solid fa-circle-check text-gede-500 mr-1 text-[9px]"></i> Bergabung dengan ' . number_format($tMembers ?: 450, 0, ',', '.') . '+ pendaki terdaftar';
                        }
                    @endphp
                    @foreach($notifications as $n)
                        <span class="flex items-center gap-1 mx-3">{!! $n !!}<span class="text-gede-300 ml-2.5">•</span></span>
                    @endforeach
                    @foreach($notifications as $n)
                        <span class="flex items-center gap-1 mx-3">{!! $n !!}<span class="text-gede-300 ml-2.5">•</span></span>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Trail filter chips — pill rounded-full -->
        <div class="flex gap-2 overflow-x-auto scrollbar-none pb-0.5">
            <button onclick="setMobileTrail(null)" id="mob-trail-all"
                class="shrink-0 text-[10.5px] font-extrabold px-4 py-2 rounded-full border border-gede-600 bg-gede-600 text-white transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-border-all text-[9px] mr-1"></i>Semua
            </button>
            @foreach($trails as $t)
            <button onclick="setMobileTrail({{ $t->id }})" id="mob-trail-{{ $t->id }}"
                class="shrink-0 text-[10.5px] font-extrabold px-4 py-2 rounded-full border border-slate-200 bg-white text-slate-600 transition whitespace-nowrap">
                {{ $t->name }}
            </button>
            @endforeach
        </div>
    </div>

    <!-- Basecamp Cards -->
    <div class="px-4 pt-4 pb-4 space-y-4" id="mobileBasecampsList">
        @foreach($basecamps as $basecamp)
        @php
            $facIds = $basecamp->facilities->pluck('id')->toJson();
            $pkgTypes = $basecamp->packages->pluck('type')->toJson();
            $todayQuota = $basecamp->quotas->first(function($q) {
                return $q->date->format('Y-m-d') === now()->format('Y-m-d');
            });
            $limitQuota = $todayQuota?->quota_limit ?? (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
            $availQuota = $todayQuota ? $limitQuota - $todayQuota->quota_used : $limitQuota;
            $defaultImage = match($basecamp->code) {
                'BC-CBD-01' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?q=80&w=600',
                'BC-GPR-01' => 'https://images.unsplash.com/photo-1501555088652-021faa106b9b?q=80&w=600',
                'BC-EXT-01' => 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?q=80&w=600',
                default => 'https://images.unsplash.com/photo-1551632811-561732d1e306?q=80&w=600',
            };
            $basecampRaw = $basecamp->cover_image ?: null;
            $imageUrl = \App\Helpers\ImageHelper::getUrl($basecampRaw, $defaultImage);
        @endphp

        <a href="{{ route('public.basecamp.show', $basecamp->slug) }}"
           class="mobile-bc-card group bg-white border border-slate-200/80 hover:border-gede-600 rounded-xl p-2.5 shadow-xs hover:shadow-md transition-all duration-300 flex items-center gap-3 relative overflow-hidden"
           data-trail="{{ $basecamp->trail_id }}"
           data-name="{{ strtolower($basecamp->name) }}">

            <!-- Thumbnail Gambar Persegi Panjang Landscape (96px x 70px) -->
            <div class="relative shrink-0 rounded-lg overflow-hidden bg-slate-100 border border-slate-100" style="width: 96px; height: 70px;">
                <img src="{{ $imageUrl }}" alt="{{ $basecamp->name }}" class="w-full h-full object-cover group-active:scale-110 transition-transform duration-300" loading="lazy">
            </div>

            <!-- Info Content -->
            <div class="flex-1 min-w-0 pr-1 flex flex-col justify-center">
                <!-- Judul & Tombol Panah Hijau -->
                <div class="flex items-center justify-between gap-1 leading-tight mb-0.5">
                    <h3 class="text-xs sm:text-sm font-black font-outfit text-slate-900 leading-tight truncate group-hover:text-gede-800 transition" title="{{ $basecamp->name }}">
                        {{ $basecamp->name }}
                    </h3>
                    <div class="w-5.5 h-5.5 rounded-full bg-gede-900 text-white flex items-center justify-center shrink-0 shadow-2xs group-hover:bg-gede-600 transition" style="width: 20px; height: 20px;">
                        <i class="fa-solid fa-arrow-right text-[8px]"></i>
                    </div>
                </div>

                <!-- Pin Lokasi Hijau & Alamat Singkat -->
                @php
                    $locText = $basecamp->location ?: ($basecamp->address ?: ('Jalur ' . ($basecamp->trail->name ?? 'Gunung Gede')));
                    $locText = preg_replace('/^Jalur\s+Jalur\s+/i', 'Jalur ', $locText);
                @endphp
                <p class="text-[10px] text-slate-500 font-semibold flex items-center gap-1 my-0.5 truncate leading-none">
                    <i class="fa-solid fa-location-dot text-emerald-800 text-[9.5px] shrink-0"></i>
                    <span class="truncate">{{ $locText }}</span>
                </p>

                <!-- Badges: Rating -->
                <div class="flex items-center gap-1.5" style="display: flex !important; flex-direction: row !important; align-items: center !important; flex-wrap: nowrap !important;">
                    <!-- Rating Badge -->
                    <div class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200/80 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold text-amber-900 shrink-0">
                        <i class="fa-solid fa-star text-amber-500 text-[9px]"></i>
                        <span>{{ number_format($basecamp->rating_average ?: 4.5, 1) }}</span>
                    </div>
                </div>
            </div>
        </a>
        @endforeach

        <!-- Empty state -->
        <div id="mobileNoResults" class="hidden text-center py-16">
            <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-magnifying-glass text-2xl text-slate-300"></i>
            </div>
            <p class="text-sm font-bold text-slate-500 mb-1">Tidak ditemukan</p>
            <p class="text-[11px] text-slate-400">Coba ubah kata kunci atau filter jalur</p>
        </div>
    </div>
</div>

<script>
    let mobileActiveTrail = null;

    function setMobileTrail(trailId) {
        mobileActiveTrail = trailId;
        // Update chip active state
        document.querySelectorAll('[id^="mob-trail-"]').forEach(btn => {
            btn.classList.remove('bg-gede-600', 'text-white', 'border-gede-600');
            btn.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
        });
        const activeBtn = trailId ? document.getElementById('mob-trail-' + trailId) : document.getElementById('mob-trail-all');
        if (activeBtn) {
            activeBtn.classList.add('bg-gede-600', 'text-white', 'border-gede-600');
            activeBtn.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
        }
        applyMobileFilters();
    }

    function applyMobileFilters() {
        const search = (document.getElementById('mobileSearchBasecamp')?.value || '').toLowerCase();
        let visible = 0;
        document.querySelectorAll('.mobile-bc-card').forEach(card => {
            const trail = parseInt(card.dataset.trail);
            const name = card.dataset.name || '';
            let show = true;
            if (mobileActiveTrail && trail !== mobileActiveTrail) show = false;
            if (search && !name.includes(search)) show = false;
            card.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        document.getElementById('mobileNoResults').classList.toggle('hidden', visible > 0);
    }
</script>
@endsection