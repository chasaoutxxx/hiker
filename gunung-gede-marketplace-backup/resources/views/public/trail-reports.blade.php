@extends('layouts.app')

@section('title', 'Info Kondisi Jalur - GEDEBOOKING')
@section('meta_description', 'Pantau kondisi terkini jalur pendakian Gunung Gede langsung dari laporan para pendaki. Status aman, waspada, dan bahaya jalur terkini.')

@section('content')
<div class="hidden lg:block">
<x-page-header
    title="Info Kondisi Jalur"
    subtitle="Pantau kondisi terkini jalur pendakian Gunung Gede langsung dari laporan para pendaki."
    :breadcrumbs="[['Beranda', route('home')], ['Info Jalur', null]]"
>
    <x-slot:extra>
        <a href="{{ route('home') }}" class="shrink-0 bg-gede-600 hover:bg-gede-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition inline-flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </x-slot:extra>
</x-page-header>
    </div>
</div>

{{-- Stats Cards --}}
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="gm-card p-4 text-center">
            <div class="text-2xl font-black text-white" style="font-family:'Outfit',sans-serif">{{ $totalReports }}</div>
            <div class="text-[10px] font-bold mt-1 flex items-center justify-center gap-1" style="color:var(--gm-muted)">
                <i class="fa-solid fa-flag text-xs" style="color:#22c55e"></i> Total Laporan
            </div>
        </div>
        <div class="gm-card p-4 text-center" style="border-color:rgba(34,197,94,0.25)">
            <div class="text-2xl font-black" style="color:#4ade80;font-family:'Outfit',sans-serif">{{ $stats['aman'] }}</div>
            <div class="text-[10px] font-bold mt-1 flex items-center justify-center gap-1.5" style="color:#4ade80">
                <span class="w-2 h-2  bg-gede-400 inline-block animate-pulse"></span> Aman
            </div>
        </div>
        <div class="gm-card p-4 text-center" style="border-color:rgba(251,191,36,0.25)">
            <div class="text-2xl font-black" style="color:#fbbf24;font-family:'Outfit',sans-serif">{{ $stats['waspada'] }}</div>
            <div class="text-[10px] font-bold mt-1 flex items-center justify-center gap-1.5" style="color:#fbbf24">
                <span class="w-2 h-2  bg-yellow-400 inline-block"></span> Waspada
            </div>
        </div>
        <div class="gm-card p-4 text-center" style="border-color:rgba(239,68,68,0.25)">
            <div class="text-2xl font-black" style="color:#f87171;font-family:'Outfit',sans-serif">{{ $stats['bahaya'] }}</div>
            <div class="text-[10px] font-bold mt-1 flex items-center justify-center gap-1.5" style="color:#f87171">
                <span class="w-2 h-2  bg-red-400 inline-block"></span> Bahaya
            </div>
        </div>
    </div>

    {{-- Filter Pills --}}
    <div class="flex flex-wrap items-center gap-2 mt-6 mb-6">
        <span class="text-xs font-bold flex items-center gap-1.5" style="color:var(--gm-muted)"><i class="fa-solid fa-filter text-[10px]"></i>Filter:</span>
        @foreach([null=>'Semua','aman'=>'Aman','waspada'=>'Waspada','bahaya'=>'Bahaya'] as $key => $label)
        @php
            $isActive = $selectedStatus == $key;
            $colors = ['aman'=>'rgba(34,197,94','waspada'=>'rgba(251,191,36','bahaya'=>'rgba(239,68,68'];
            $c = $key ? $colors[$key] : null;
        @endphp
        <a href="{{ route('public.trail-reports', $key ? ['status'=>$key] : []) }}"
           class="text-[11px] font-bold px-4 py-1.5  transition"
           style="{{ $isActive ? 'background:'.($c?$c.',0.2)':'rgba(34,197,94,0.15)').';color:'.($key=='aman'?'#4ade80':($key=='waspada'?'#fbbf24':($key=='bahaya'?'#f87171':'#22c55e'))).';border:1px solid '.($c?$c.',0.4)':'rgba(34,197,94,0.3)')
               : 'background:rgba(255,255,255,0.04);color:var(--gm-muted);border:1px solid var(--gm-border)' }}">
            @if($key)<span class="w-1.5 h-1.5  bg-current inline-block mr-1 opacity-80"></span>@endif{{ $label }}
        </a>
        @endforeach
    </div>

    {{-- Reports --}}
    @if($reports->isEmpty())
    <div class="gm-card p-14 text-center max-w-lg mx-auto">
        <i class="fa-regular fa-flag text-3xl mb-4" style="color:var(--gm-border)"></i>
        <h3 class="text-base font-black text-white">Belum Ada Laporan</h3>
        <p class="text-sm mt-1" style="color:var(--gm-muted)">Belum ada laporan kondisi jalur untuk filter ini.</p>
    </div>
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($reports as $report)
        @php
            $stColor = match($report->condition_status) { 'aman'=>'#4ade80','waspada'=>'#fbbf24','bahaya'=>'#f87171',default=>'#94a3b8' };
            $stBg    = match($report->condition_status) { 'aman'=>'rgba(34,197,94,0.12)','waspada'=>'rgba(251,191,36,0.12)','bahaya'=>'rgba(239,68,68,0.12)',default=>'rgba(100,116,139,0.12)' };
            $stLabel = match($report->condition_status) { 'aman'=>'AMAN','waspada'=>'WASPADA','bahaya'=>'BAHAYA',default=>'TIDAK DIKETAHUI' };
        @endphp
        <div class="gm-card overflow-hidden flex flex-col" style="border-left:3px solid {{ $stColor }}">
            <div class="p-4 flex-grow flex flex-col gap-3">
                {{-- Header --}}
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8  flex items-center justify-center text-xs font-black shrink-0" style="background:{{ $stBg }};color:{{ $stColor }};border:1px solid {{ $stColor }}44">
                            {{ $report->user ? strtoupper(substr($report->user->name,0,1)) : '?' }}
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-white truncate block">{{ $report->user?->name ?? 'Pendaki' }}</span>
                            <span class="text-[9px] flex items-center gap-1 mt-0.5" style="color:var(--gm-dim)">
                                <i class="fa-regular fa-clock"></i> {{ $report->created_at->diffForHumans() }}
                            </span>
                        </div>
                    </div>
                    <span class="text-[9px] font-black px-2 py-1 rounded-lg uppercase" style="color:{{ $stColor }};background:{{ $stBg }};border:1px solid {{ $stColor }}44">{{ $stLabel }}</span>
                </div>
                {{-- Description --}}
                <p class="text-xs leading-relaxed whitespace-pre-line flex-grow" style="color:var(--gm-muted)">{{ $report->description }}</p>
                {{-- Trail --}}
                <div class="pt-2.5 flex items-center gap-1.5" style="border-top:1px solid var(--gm-border)">
                    <i class="fa-solid fa-route text-[10px]" style="color:var(--gm-dim)"></i>
                    @if($report->trail)
                    <a href="{{ route('trail.show', $report->trail->slug) }}" class="text-[10px] font-bold text-gede-600 hover:text-gede-500 transition">
                        {{ $report->trail->name }}
                    </a>
                    @else
                    <span class="text-[10px]" style="color:var(--gm-dim)">—</span>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if($reports->hasPages())
    <div class="mt-8 flex justify-center">
        {{ $reports->withQueryString()->links() }}
    </div>
    @endif
    @endif
</div>
</div><!-- end desktop -->

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Pantau Jalur</p>
        <h1 class="text-base font-black font-outfit leading-tight mb-1">Kondisi Jalur Terkini</h1>
        <p class="text-[10px] text-white/80 font-medium">Laporan langsung dari para pendaki di lapangan</p>
    </div>

    <!-- Stats Row Mobile -->
    <div class="px-4 -mt-8">
        <div class="bg-white border border-slate-100 rounded-[8px] p-3 shadow-sm grid grid-cols-4 gap-2 text-center">
            <div class="py-1">
                <span class="text-sm font-black text-slate-800">{{ $totalReports }}</span>
                <p class="text-[9px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">Total</p>
            </div>
            <div class="py-1 bg-emerald-50 rounded-[6px]">
                <span class="text-sm font-black text-emerald-600">{{ $stats['aman'] }}</span>
                <p class="text-[8px] text-emerald-600 font-bold uppercase tracking-wider mt-0.5">Aman</p>
            </div>
            <div class="py-1 bg-amber-50 rounded-[6px]">
                <span class="text-sm font-black text-amber-500">{{ $stats['waspada'] }}</span>
                <p class="text-[8px] text-amber-500 font-bold uppercase tracking-wider mt-0.5">Waspada</p>
            </div>
            <div class="py-1 bg-rose-50 rounded-[6px]">
                <span class="text-sm font-black text-rose-600">{{ $stats['bahaya'] }}</span>
                <p class="text-[8px] text-rose-600 font-bold uppercase tracking-wider mt-0.5">Bahaya</p>
            </div>
        </div>
    </div>

    <!-- Filter Pills Mobile -->
    <div class="px-4 mt-5">
        <div class="flex gap-2 overflow-x-auto scrollbar-none pb-1">
            @foreach([null=>'Semua','aman'=>'Aman','waspada'=>'Waspada','bahaya'=>'Bahaya'] as $key => $label)
            @php
                $mIsActive = $selectedStatus == $key;
                $activeClass = match($key) {
                    'aman' => 'bg-emerald-600 text-white border-emerald-600',
                    'waspada' => 'bg-amber-500 text-white border-amber-500',
                    'bahaya' => 'bg-rose-600 text-white border-rose-600',
                    default => 'bg-gede-600 text-white border-gede-600'
                };
            @endphp
            <a href="{{ route('public.trail-reports', $key ? ['status'=>$key] : []) }}"
               class="shrink-0 text-[9px] font-black px-3.5 py-1.5 rounded-full border transition {{ $mIsActive ? $activeClass : 'bg-white text-slate-600 border-slate-200' }}">
                {{ $label }}
            </a>
            @endforeach
        </div>
    </div>

    <!-- Reports List Mobile -->
    <div class="px-4 mt-4 space-y-3">
        @if($reports->isEmpty())
            <div class="bg-white border border-slate-100 rounded-[8px] p-8 text-center shadow-sm">
                <i class="fa-solid fa-flag-question text-2xl text-slate-500 mb-2"></i>
                <p class="text-xs font-bold text-slate-500">Belum ada laporan kondisi.</p>
            </div>
        @else
            @foreach($reports as $report)
            @php
                $mStColor = match($report->condition_status) { 'aman'=>'border-emerald-500','waspada'=>'border-amber-400','bahaya'=>'border-rose-500',default=>'border-slate-300' };
                $mBadgeColor = match($report->condition_status) {
                    'aman'=>'bg-emerald-50 text-emerald-600 border border-emerald-100',
                    'waspada'=>'bg-amber-50 text-amber-600 border border-amber-100',
                    'bahaya'=>'bg-rose-50 text-rose-600 border border-rose-100',
                    default=>'bg-slate-50 text-slate-600 border border-slate-100'
                };
                $mLabel = match($report->condition_status) { 'aman'=>'AMAN','waspada'=>'WASPADA','bahaya'=>'BAHAYA',default=>'INFO' };
            @endphp
            <div class="bg-white border-l-4 {{ $mStColor }} border-y border-r border-slate-100 rounded-[8px] p-4 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-700 text-[10px] font-black shrink-0">
                            {{ $report->user ? strtoupper(substr($report->user->name,0,1)) : 'P' }}
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-[11px] font-black text-slate-800 truncate leading-tight">{{ $report->user?->name ?? 'Pendaki Gede' }}</h4>
                            <span class="text-[8px] text-slate-500 font-bold block mt-0.5"><i class="fa-regular fa-clock text-[7px] mr-0.5"></i>{{ $report->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                    <span class="text-[8px] font-black px-2 py-0.5 rounded-[4px] shrink-0 {{ $mBadgeColor }}">{{ $mLabel }}</span>
                </div>

                <p class="text-[10px] text-slate-600 leading-relaxed font-medium whitespace-pre-line">{{ $report->description }}</p>

                @if($report->trail)
                <div class="pt-2 border-t border-slate-50 flex items-center gap-1">
                    <i class="fa-solid fa-route text-slate-500 text-[9px]"></i>
                    <a href="{{ route('trail.show', $report->trail->slug) }}" class="text-[9px] font-black text-secondary">
                        Jalur: {{ $report->trail->name }}
                    </a>
                </div>
                @endif
            </div>
            @endforeach

            <!-- Pagination -->
            <div class="pt-4">
                {{ $reports->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection