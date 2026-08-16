@extends('layouts.app')

@section('title', 'Pilih Jalur Pendakian Gunung Gede')

@section('meta_description', 'Bandingkan dan pilih jalur pendakian Gunung Gede: Jalur Cibodas, Jalur Gunung Putri, dan Jalur Selabintana. Cek kuota, jarak, rincian elevasi, dan daya tarik.')
@section('meta_keywords', 'booking tiket gede pangrango, jalur pendakian gunung gede, jalur putri, jalur cibodas, jalur selabintana, kuota pendakian gede')

@section('json_ld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "BreadcrumbList",
    "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Beranda", "item": "{{ url('/') }}"},
        {"@type": "ListItem", "position": 2, "name": "Pilih Jalur Booking", "item": "{{ request()->url() }}"}
    ]
}
</script>
@endsection

@section('content')
<!-- ── DESKTOP VIEW (>= 1024px) ── -->
<div class="hidden lg:block bg-slate-50/50 min-h-screen pb-16">
    <!-- Hero Banner Premium -->
    <div style="background:linear-gradient(135deg,#012D1D 0%,#014D33 60%,#0D9488 100%);" class="text-white py-10 px-6 relative overflow-hidden shadow-sm mb-8">
        <div class="absolute -top-10 -right-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="absolute -bottom-10 -left-10 w-60 h-60 bg-teal-500/10 rounded-full blur-2xl"></div>
        
        <div class="max-w-6xl mx-auto flex items-center justify-between relative z-10">
            <div class="max-w-2xl">
                <!-- Breadcrumb -->
                <div class="flex items-center gap-2 text-xs font-bold text-teal-200/90 mb-3">
                    <a href="{{ route('home') }}" class="hover:text-white transition">Beranda</a>
                    <i class="fa-solid fa-chevron-right text-[9px] opacity-60"></i>
                    <span class="text-white">Pilih Jalur Booking</span>
                </div>
                <h1 class="text-3xl font-black font-outfit tracking-tight text-white mb-2 leading-tight">Pilih Jalur Pendakian Gunung Gede</h1>
                <p class="text-sm text-teal-100/90 font-medium leading-relaxed">
                    Bandingkan karakter rute, elevasi, estimasi durasi, dan daya tarik utama dari seluruh jalur resmi Taman Nasional Gunung Gede Pangrango (2.958 MDPL).
                </p>
            </div>

            <!-- Stats Badge Cards -->
            <div class="flex items-center gap-4 shrink-0">
                <div class="bg-white/10 backdrop-blur-md border border-white/20 p-4 rounded-2xl text-center min-w-[130px] shadow-lg">
                    <span class="text-2xl font-black text-white block leading-none mb-1">{{ $trails->count() }}</span>
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-teal-200 block">Jalur Resmi</span>
                </div>
                <div class="bg-white/10 backdrop-blur-md border border-white/20 p-4 rounded-2xl text-center min-w-[130px] shadow-lg">
                    <span class="text-2xl font-black text-white block leading-none mb-1">2.958</span>
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-teal-200 block">MDPL Ketinggian</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content List -->
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($trails->isEmpty())
            <div class="bg-white p-12 text-center max-w-xl mx-auto rounded-3xl shadow-sm border border-slate-200/80 my-8">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 flex items-center justify-center rounded-2xl mx-auto mb-4">
                    <i class="fa-solid fa-route text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Belum Ada Rute Pendakian</h3>
                <p class="text-slate-500 mt-1.5 text-xs">Saat ini data jalur pendakian belum tersedia di sistem.</p>
            </div>
        @else
            <!-- Responsive Grid 2 Columns for Desktop -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach($trails as $trail)
                    @php
                        $imageUrl = $trail->cover_image ? asset('storage/' . $trail->cover_image) : null;
                            
                        $difficultyConfig = match($trail->difficulty) {
                            'easy' => ['label' => 'Mudah', 'bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                            'moderate' => ['label' => 'Sedang', 'bg' => 'bg-teal-50 text-teal-800 border-teal-200'],
                            'hard' => ['label' => 'Menantang', 'bg' => 'bg-sky-50 text-sky-800 border-sky-200'],
                            'expert' => ['label' => 'Ahli / Sulit', 'bg' => 'bg-rose-50 text-rose-800 border-rose-200'],
                            default => ['label' => ucfirst($trail->difficulty), 'bg' => 'bg-slate-100 text-slate-700 border-slate-200']
                        };

                        $landmarks = $trail->highlights ? (is_array($trail->highlights) ? $trail->highlights : explode("\n", $trail->highlights)) : [];
                        $elevation = $trail->elevation_m ? number_format($trail->elevation_m, 0, ',', '.') . ' MDPL' : '2.958 MDPL';
                        $tempRange = ($trail->temperature_min ?? '8') . '° - ' . ($trail->temperature_max ?? '16') . '°C';
                        $basecampCount = $trail->basecamps()->where('status', 'active')->count();
                    @endphp
                    
                    <!-- Card Item Horizontal Desktop -->
                    <a href="{{ route('trail.show', $trail->slug) }}" class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 group flex flex-col no-underline shadow-xs">
                        
                        <!-- Image Hero Top with Banner & Overlay -->
                        <div class="relative w-full h-48 bg-slate-200 overflow-hidden">
                            @if($trail->cover_image)
                                <img src="{{ $imageUrl }}" alt="{{ $trail->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gede-700 to-teal-800 text-white/30">
                                    <i class="fa-solid fa-mountain text-5xl"></i>
                                </div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/20 to-transparent"></div>
                            
                            <!-- Badges -->
                            <div class="absolute top-3.5 left-3.5 flex items-center gap-2">
                                <span class="bg-gede-600/90 backdrop-blur-md text-white text-[10px] font-black tracking-widest px-2.5 py-1 rounded-lg shadow-sm border border-white/20">{{ $trail->code }}</span>
                                <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-lg border backdrop-blur-md shadow-sm {{ $difficultyConfig['bg'] }}">{{ $difficultyConfig['label'] }}</span>
                            </div>

                            <!-- Name Overlay at Bottom Left -->
                            <div class="absolute bottom-3.5 left-4 right-4">
                                <h3 class="text-xl font-black font-outfit text-white group-hover:text-teal-200 transition-colors drop-shadow-md leading-tight">{{ $trail->name }}</h3>
                                <p class="text-[11px] font-semibold text-slate-100 drop-shadow-sm line-clamp-1 mt-0.5"><i class="fa-solid fa-location-dot text-teal-300 mr-1.5"></i>{{ $trail->starting_point }} → {{ $trail->ending_point }}</p>
                            </div>
                        </div>

                        <!-- Card Body Details -->
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <p class="text-xs text-slate-600 leading-relaxed line-clamp-2 mb-4">{{ $trail->description }}</p>

                                <!-- Grid Specs (4 Info Boxes) -->
                                <div class="grid grid-cols-4 gap-2.5 bg-slate-50/80 border border-slate-100 p-3 rounded-xl mb-4">
                                    <div class="text-center">
                                        <span class="block text-[9px] font-bold text-slate-400 uppercase">Jarak</span>
                                        <strong class="text-xs font-black text-slate-800 block mt-0.5">{{ $trail->distance_km }} Km</strong>
                                    </div>
                                    <div class="text-center border-l border-slate-200/60">
                                        <span class="block text-[9px] font-bold text-slate-400 uppercase">Waktu</span>
                                        <strong class="text-xs font-black text-slate-800 block mt-0.5">±{{ $trail->estimated_hours }} Jam</strong>
                                    </div>
                                    <div class="text-center border-l border-slate-200/60">
                                        <span class="block text-[9px] font-bold text-slate-400 uppercase">Elevasi</span>
                                        <strong class="text-xs font-black text-slate-800 block mt-0.5">{{ $elevation }}</strong>
                                    </div>
                                    <div class="text-center border-l border-slate-200/60">
                                        <span class="block text-[9px] font-bold text-slate-400 uppercase">Suhu</span>
                                        <strong class="text-xs font-black text-slate-800 block mt-0.5">{{ $tempRange }}</strong>
                                    </div>
                                </div>

                                <!-- Highlights Landmark Chips -->
                                @if(count($landmarks) > 0)
                                <div>
                                    <span class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Daya Tarik Utama:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach(array_slice($landmarks, 0, 3) as $lm)
                                            <span class="inline-flex items-center gap-1.5 bg-emerald-50/90 text-emerald-800 text-[11px] font-bold px-2.5 py-1 rounded-lg border border-emerald-200/70">
                                                <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                                                <span>{{ trim($lm) }}</span>
                                            </span>
                                        @endforeach
                                        @if(count($landmarks) > 3)
                                            <span class="inline-flex items-center text-[10px] font-bold text-slate-400 px-2 py-1">+{{ count($landmarks) - 3 }} daya tarik</span>
                                        @endif
                                    </div>
                                </div>
                                @endif
                            </div>

                            <!-- Footer Card / CTA Button -->
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                                <div class="text-xs font-bold text-slate-600 flex items-center gap-1.5">
                                    <i class="fa-solid fa-campground text-teal-600 text-sm"></i>
                                    <span>{{ $basecampCount }} Basecamp Mitra</span>
                                </div>

                                <span class="bg-gede-600 hover:bg-gede-500 text-white font-extrabold text-xs px-4 py-2 rounded-xl shadow-sm transition-all flex items-center gap-2 group-hover:bg-gede-500">
                                    Lihat Jalur &amp; Basecamp <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div><!-- end desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-6">

    <!-- Header — Clean Sleek Header Card -->
    <div class="bg-white border-b border-slate-100 pt-7 pb-5 px-5 relative overflow-hidden">
        <div class="max-w-md mx-auto">
            <p class="text-[10px] font-black text-secondary uppercase tracking-widest mb-1">Sistem Booking Tiket</p>
            <h1 class="text-xl font-black font-outfit leading-tight mb-1 text-slate-900">Pilih Jalur Pendakian</h1>
            <p class="text-xs text-slate-500 font-medium">Gunung Gede &amp; Pangrango — 2.958 MDPL</p>
            <!-- Quick stats -->
            <div class="flex gap-3 mt-3.5">
                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-100 py-1.5 px-3 rounded-lg">
                    <i class="fa-solid fa-route text-secondary text-[10px]"></i>
                    <span class="text-[10px] text-slate-700 font-extrabold">{{ $trails->count() }} Pilihan Jalur</span>
                </div>
                <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-100 py-1.5 px-3 rounded-lg">
                    <i class="fa-solid fa-mountain text-secondary text-[10px]"></i>
                    <span class="text-[10px] text-slate-700 font-extrabold">2.958 MDPL</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Cards -->
    <div class="px-4 pt-4 space-y-4">
        @foreach($trails as $trail)
        @php
            $imageUrl = $trail->cover_image ? asset('storage/' . $trail->cover_image) : null;
            $difficultyConfig = match($trail->difficulty) {
                'easy' => ['label' => 'Mudah', 'class' => 'bg-emerald-100 text-emerald-800', 'dot' => 'bg-emerald-400'],
                'moderate' => ['label' => 'Sedang', 'class' => 'bg-teal-100 text-teal-800', 'dot' => 'bg-teal-400'],
                'hard' => ['label' => 'Menantang', 'class' => 'bg-orange-100 text-orange-800', 'dot' => 'bg-orange-400'],
                'expert' => ['label' => 'Ahli', 'class' => 'bg-red-100 text-red-800', 'dot' => 'bg-red-400'],
                default => ['label' => ucfirst($trail->difficulty), 'class' => 'bg-slate-100 text-slate-700', 'dot' => 'bg-slate-400']
            };
            $landmarks = $trail->highlights ? (is_array($trail->highlights) ? $trail->highlights : explode("\n", $trail->highlights)) : [];
            $basecampCount = $trail->basecamps()->where('status', 'active')->count();
        @endphp

        <a href="{{ route('trail.show', $trail->slug) }}" class="block bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-sm active:scale-[0.98] transition-all duration-200 group">
            <!-- Hero Image with 2:1 aspect ratio -->
            <div class="relative w-full overflow-hidden bg-slate-200" style="aspect-ratio: 2/1;">
                @if($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $trail->name }}" class="w-full h-full object-cover group-active:scale-105 transition-transform duration-300">
                @else
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gede-600 to-gede-800">
                        <i class="fa-solid fa-mountain text-4xl text-white/30"></i>
                    </div>
                @endif
                <!-- Gradient overlay -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent"></div>
                <!-- Code badge -->
                <span class="absolute top-2.5 left-2.5 bg-gede-600/90 backdrop-blur-sm text-white text-[10px] font-black px-2 py-0.5 rounded-md tracking-widest shadow">{{ $trail->code }}</span>
                <!-- Difficulty badge -->
                <span class="absolute top-2.5 right-2.5 text-[10px] font-extrabold px-3 py-1 rounded-full shadow-sm {{ $difficultyConfig['class'] }}">
                    <span class="inline-block w-1.5 h-1.5 rounded-full {{ $difficultyConfig['dot'] }} mr-1 align-middle"></span>{{ $difficultyConfig['label'] }}
                </span>
                <!-- Trail name overlaid at bottom -->
                <div class="absolute bottom-0 left-0 right-0 px-3.5 pb-3 pt-6">
                    <h3 class="text-white font-black font-outfit text-lg leading-tight drop-shadow">{{ $trail->name }}</h3>
                    <div class="flex items-center gap-1 mt-0.5">
                        <i class="fa-solid fa-flag text-[9px]" style="color: #fcd34d !important;"></i>
                        <p class="text-[10px] font-semibold line-clamp-1" style="color: rgba(255, 255, 255, 0.9) !important;">{{ $trail->starting_point }} → {{ $trail->ending_point }}</p>
                    </div>
                </div>
            </div>

            <!-- Card Body -->
            <div class="p-4">
                <!-- Stats row with icon bubbles -->
                <div class="grid grid-cols-4 gap-2 mb-3.5 pb-3.5 border-b border-slate-100">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-8 h-8 rounded-xl bg-gede-600/8 flex items-center justify-center mb-1">
                            <i class="fa-solid fa-route text-gede-600 text-[10px]"></i>
                        </div>
                        <span class="text-[10px] text-slate-500 font-extrabold uppercase block mb-0.5">Jarak</span>
                        <span class="text-xs font-black text-slate-900">{{ $trail->distance_km }}<span class="text-[10px] font-semibold text-slate-500"> km</span></span>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-8 h-8 rounded-xl bg-gede-600/8 flex items-center justify-center mb-1">
                            <i class="fa-solid fa-clock text-gede-600 text-[10px]"></i>
                        </div>
                        <span class="text-[10px] text-slate-500 font-extrabold uppercase block mb-0.5">Durasi</span>
                        <span class="text-xs font-black text-slate-900">{{ $trail->estimated_hours }}<span class="text-[10px] font-semibold text-slate-500"> jam</span></span>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-8 h-8 rounded-xl bg-gede-600/8 flex items-center justify-center mb-1">
                            <i class="fa-solid fa-mountain text-gede-600 text-[10px]"></i>
                        </div>
                        <span class="text-[10px] text-slate-500 font-extrabold uppercase block mb-0.5">Elevasi</span>
                        <span class="text-xs font-black text-slate-900 leading-tight">{{ $trail->elevation_m ? number_format($trail->elevation_m, 0, ',', '.') : '2.958' }}<span class="text-[10px] font-semibold text-slate-500"> mdpl</span></span>
                    </div>
                    <div class="flex flex-col items-center text-center">
                        <div class="w-8 h-8 rounded-xl bg-gede-600/8 flex items-center justify-center mb-1">
                            <i class="fa-solid fa-campground text-gede-600 text-[10px]"></i>
                        </div>
                        <span class="text-[10px] text-slate-500 font-extrabold uppercase block mb-0.5">Basecamp</span>
                        <span class="text-xs font-black text-slate-900">{{ $basecampCount }}<span class="text-[10px] font-semibold text-slate-500"> mitra</span></span>
                    </div>
                </div>

                <!-- Landmark horizontal tags -->
                @if(count($landmarks) > 0)
                <div class="flex flex-wrap gap-1.5 mb-3.5">
                    @foreach(array_slice($landmarks, 0, 3) as $lm)
                    <span class="inline-flex items-center gap-1 bg-emerald-50 text-gede-700 text-xs font-semibold px-2.5 py-1 rounded-lg border border-emerald-100/80">
                        <i class="fa-solid fa-circle-check text-secondary text-[9px]"></i>
                        {{ $lm }}
                    </span>
                    @endforeach
                    @if(count($landmarks) > 3)
                    <span class="inline-flex items-center text-[10px] text-slate-400 font-bold px-1 py-1">+{{ count($landmarks) - 3 }}</span>
                    @endif
                </div>
                @endif

                <!-- CTA row -->
                <div class="flex items-center justify-between pt-0.5">
                    <div class="flex items-center gap-1.5">
                        <i class="fa-solid fa-temperature-half text-secondary text-[10px]"></i>
                        <span class="text-xs text-slate-600 font-bold">{{ $trail->temperature_min ?? '8' }}° – {{ $trail->temperature_max ?? '16' }}°C</span>
                    </div>
                    <span class="bg-gede-600 text-white font-bold text-[11px] px-4 py-2 rounded-xl shadow-sm transition-all inline-flex items-center gap-1.5">
                        Pilih Jalur <i class="fa-solid fa-arrow-right text-[8px]"></i>
                    </span>
                </div>
            </div>
        </a>
        @endforeach
    </div>
</div>

@endsection
