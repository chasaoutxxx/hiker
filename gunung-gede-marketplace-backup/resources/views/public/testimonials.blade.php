@extends('layouts.app')

@section('title', 'Testimoni Pendaki - GEDEBOOKING')
@section('meta_description', 'Baca testimoni dan ulasan dari pendaki Gunung Gede yang telah menggunakan layanan booking tiket basecamp Gede Booking.')
@section('meta_keywords', 'testimoni pendaki gunung gede, ulasan basecamp cibodas, review pendakian gede pangrango')
@section('og_title', 'Testimoni Pendaki - Gede Booking')
@section('og_description', 'Ulasan asli dari pendaki Gunung Gede tentang pengalaman booking dan pendakian mereka.')

@section('content')
<div class="hidden lg:block">
<x-page-header
    title="Testimoni Pendaki"
    subtitle="Pengalaman dan cerita seru dari para pendaki yang telah menjelajahi Gunung Gede bersama kami."
    :breadcrumbs="[['Beranda', route('home')], ['Testimoni', null]]"
>
    <x-slot:extra>
        <a href="{{ route('public.basecamps.index') }}" class="shrink-0 bg-gede-600 hover:bg-gede-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition inline-flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-campground"></i> Mulai Petualangan
        </a>
    </x-slot:extra>
</x-page-header>

<!-- Stats Banner -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-10">
    <div class="bg-white rounded-xl shadow-[0_8px_30px_rgba(0,0,0,0.08)] border border-slate-100 p-5 sm:p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
        <div class="text-center">
            <div class="text-xl sm:text-2xl font-bold font-outfit text-gede-700">{{ $totalReviews }}</div>
            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mt-1 uppercase tracking-wider">Total Testimoni</p>
        </div>
        <div class="text-center">
            <div class="text-xl sm:text-2xl font-bold font-outfit text-amber-500">{{ number_format($avgRating, 1) }}</div>
            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mt-1 uppercase tracking-wider">Rata-rata Rating</p>
        </div>
        <div class="text-center">
            <div class="text-xl sm:text-2xl font-bold font-outfit text-gede-700">{{ $basecamps->count() }}</div>
            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mt-1 uppercase tracking-wider">Basecamp Diulas</p>
        </div>
        <div class="text-center">
            <div class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 truncate" title="{{ $topBasecamp?->name ?? '-' }}">{{ $topBasecamp?->name ? substr($topBasecamp->name, 0, 10) . (strlen($topBasecamp->name) > 10 ? '...' : '') : '-' }}</div>
            <p class="text-[10px] sm:text-xs text-slate-500 font-bold mt-1 uppercase tracking-wider">Terpopuler</p>
        </div>
    </div>
</div>

<!-- Filter + Content -->
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
    <!-- Filter by Basecamp -->
    <div class="flex flex-wrap items-center gap-2 mb-6">
        <span class="text-xs font-bold text-slate-500 mr-1"><i class="fa-solid fa-filter mr-1"></i> Filter:</span>
        <a href="{{ route('public.testimonials') }}"
           class="text-[11px] font-bold px-3.5 py-1.5 rounded-xl transition {{ !$selectedBasecamp ? 'bg-gede-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
            Semua
        </a>
        @foreach($basecamps as $bc)
            <a href="{{ route('public.testimonials', ['basecamp' => $bc->id]) }}"
               class="text-[11px] font-bold px-3.5 py-1.5 rounded-xl transition {{ $selectedBasecamp == $bc->id ? 'bg-gede-600 text-white shadow-sm' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                {{ $bc->name }}
            </a>
        @endforeach
    </div>

    <!-- Reviews Grid -->
    @if($reviews->isEmpty())
        <div class="card p-14 text-center max-w-lg mx-auto">
            <i class="fa-solid fa-comment-slash text-3xl text-slate-600 mb-4"></i>
            <h3 class="text-lg font-bold text-slate-700">Belum Ada Testimoni</h3>
            <p class="text-slate-600 mt-1 text-sm">Belum ada testimoni yang tersedia untuk ditampilkan.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-3.5">
            @foreach($reviews as $review)
                @php
                    $words = explode(' ', $review->user->name);
                    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : substr($words[0], 1, 1)));
                    $avg = $review->basecamp->rating_average ?? 0;
                    $bcRatingColor = $avg >= 4.7 ? 'text-gede-600' : ($avg >= 4.5 ? 'text-amber-500' : 'text-slate-500');
                    $bcRatingLabel = $avg >= 4.7 ? 'Sangat Baik' : ($avg >= 4.5 ? 'Baik' : 'Standar');
                @endphp
                <div class="card hover:shadow-lg transition-all duration-300 flex flex-col group relative overflow-hidden !p-4">
                    <!-- Top gradient accent -->
                    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-gede-500 via-gede-400 to-gede-500"></div>

                    <!-- Header -->
                    <div class="flex items-start gap-2.5 mb-2">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-gede-500 to-gede-600 flex items-center justify-center text-white text-xs font-black shrink-0 shadow-sm">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="text-sm font-bold text-slate-800 leading-tight truncate">{{ $review->user->name }}</h4>
                            <span class="text-[10px] text-slate-500 block">{{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        <!-- Basecamp badge -->
                        @if($review->basecamp)
                            <a href="{{ route('public.basecamp.show', $review->basecamp->slug) }}"
                               class="shrink-0 bg-gede-50 border border-gede-100 text-gede-700 text-[10px] font-black px-2 py-1 rounded-lg hover:bg-gede-100 transition inline-flex items-center gap-1 max-w-[120px] truncate"
                               title="{{ $review->basecamp->name }}">
                                <i class="fa-solid fa-campground text-[9px]"></i>
                                <span class="truncate">{{ $review->basecamp->name }}</span>
                            </a>
                        @endif
                    </div>

                    <!-- Rating -->
                    <div class="flex items-center gap-1.5 mb-2">
                        <div class="flex text-amber-400 text-[11px] gap-0.5">
                            @for($s = 1; $s <= 5; $s++)
                                <i class="fa{{ $s <= $review->rating ? '-solid' : '-regular' }} fa-star" style="color: #fbbf24 !important;"></i>
                            @endfor
                        </div>
                        <span class="text-[10px] font-bold text-slate-500">({{ $review->rating }}/5)</span>
                    </div>

                    <!-- Comment -->
                    <div class="flex-grow">
                        <p class="text-xs text-slate-600 leading-relaxed italic relative pl-3 border-l-2 border-gede-200">
                            "{{ $review->comment }}"
                        </p>
                    </div>

                    <!-- Reply -->
                    @if($review->reply)
                        <div class="mt-3 pt-3 border-t border-slate-100 bg-slate-50/50 -mx-4 -mb-4 px-4 pb-4 rounded-b-xl">
                            <div class="flex items-start gap-2">
                                <div class="w-6 h-6 rounded-lg bg-gede-100 text-gede-600 flex items-center justify-center text-[10px] font-black shrink-0 mt-0.5">
                                    <i class="fa-solid fa-reply"></i>
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold text-gede-700 block leading-tight">Balasan Basecamp</span>
                                    <span class="text-[10px] text-slate-600">{{ $review->reply }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
</div><!-- end desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Ulasan Pendaki</p>
        <h1 class="text-base font-black font-outfit leading-tight mb-1">Testimoni Pendaki</h1>
        <p class="text-[10px] text-white/80 font-medium">Pengalaman dan rating pelayanan dari para pendaki Gunung Gede</p>
    </div>

    <!-- Rating Summary Box -->
    <div class="px-4 -mt-8">
        <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-black text-slate-800 font-outfit uppercase tracking-wide">Rating GedeBooking</span>
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="text-lg font-black text-amber-500">{{ number_format($avgRating, 1) }}</span>
                    <div class="flex text-amber-400 text-[10px] gap-0.5">
                        @for($r = 1; $r <= 5; $r++)
                        <i class="fa-solid fa-star" style="color: #fbbf24 !important;"></i>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="text-right">
                <span class="text-base font-black text-secondary">{{ $totalReviews }}</span>
                <p class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Total Ulasan</p>
            </div>
        </div>
    </div>

    <!-- Mobile Filter Chips -->
    <div class="px-4 mt-5">
        <span class="text-[9px] font-black text-slate-500 uppercase tracking-wider block mb-2"><i class="fa-solid fa-filter mr-1"></i> Filter Basecamp</span>
        <div class="flex gap-2 overflow-x-auto scrollbar-none pb-1">
            <a href="{{ route('public.testimonials') }}"
               class="shrink-0 text-[9px] font-black px-3.5 py-1.5 rounded-full border transition {{ !$selectedBasecamp ? 'bg-gede-600 text-white border-gede-600' : 'bg-white text-slate-600 border-slate-200' }}">
                Semua
            </a>
            @foreach($basecamps as $bc)
                <a href="{{ route('public.testimonials', ['basecamp' => $bc->id]) }}"
                   class="shrink-0 text-[9px] font-black px-3.5 py-1.5 rounded-full border transition {{ $selectedBasecamp == $bc->id ? 'bg-gede-600 text-white border-gede-600' : 'bg-white text-slate-600 border-slate-200' }}">
                    {{ $bc->name }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Review Cards -->
    <div class="px-4 mt-4 space-y-3">
        @if($reviews->isEmpty())
            <div class="bg-white border border-slate-100 rounded-[8px] p-8 text-center shadow-sm">
                <i class="fa-solid fa-comment-slash text-2xl text-slate-500 mb-2"></i>
                <p class="text-xs font-bold text-slate-500">Belum ada testimoni.</p>
            </div>
        @else
            @foreach($reviews as $review)
                @php
                    $mWords = explode(' ', $review->user->name);
                    $mInitials = strtoupper(substr($mWords[0], 0, 1) . (isset($mWords[1]) ? substr($mWords[1], 0, 1) : substr($mWords[0], 1, 1)));
                @endphp
                <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm space-y-2.5">
                    <!-- User Row -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-gede-600 to-secondary flex items-center justify-center text-white text-[10px] font-black shrink-0 shadow-sm">
                                {{ $mInitials }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-[11px] font-black text-slate-800 truncate leading-tight">{{ $review->user->name }}</h4>
                                <span class="text-[9px] text-slate-500 font-bold block mt-0.5">{{ $review->created_at->format('d M Y') }}</span>
                            </div>
                        </div>
                        @if($review->basecamp)
                        <span class="text-[8px] font-black text-secondary bg-teal-50 px-2 py-0.5 rounded-[4px] shrink-0 border border-teal-100 max-w-[100px] truncate">
                            <i class="fa-solid fa-campground text-[7px] mr-0.5"></i>{{ $review->basecamp->name }}
                        </span>
                        @endif
                    </div>

                    <!-- Stars -->
                    <div class="flex items-center gap-1.5">
                        <div class="flex text-amber-400 text-[9px] gap-0.5">
                            @for($si = 1; $si <= 5; $si++)
                                <i class="fa{{ $si <= $review->rating ? '-solid' : '-regular' }} fa-star" style="color: #fbbf24 !important;"></i>
                            @endfor
                        </div>
                        <span class="text-[9px] font-bold text-slate-500">({{ $review->rating }}/5)</span>
                    </div>

                    <!-- Comment -->
                    <p class="text-[10px] text-slate-600 leading-relaxed italic pl-2.5 border-l-2 border-teal-150 font-medium">
                        "{{ $review->comment }}"
                    </p>

                    <!-- Reply -->
                    @if($review->reply)
                        <div class="bg-slate-50 p-2.5 rounded-[6px] border border-slate-100 flex items-start gap-2 mt-2">
                            <i class="fa-solid fa-reply text-slate-500 text-[10px] shrink-0 mt-0.5 rotate-180"></i>
                            <div>
                                <span class="text-[8px] font-black text-gede-600 block">Balasan Basecamp:</span>
                                <p class="text-[9px] text-slate-600 font-semibold mt-0.5">{{ $review->reply }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach

            <!-- Pagination -->
            <div class="pt-4">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</div>
@endsection