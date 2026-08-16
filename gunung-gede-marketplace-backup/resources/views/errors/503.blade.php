@extends('layouts.error')

@section('title', 'Pemeliharaan - 503')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-purple-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-wrench text-4xl sm:text-5xl text-purple-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-purple-500 leading-none mb-2">503</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Sedang Pemeliharaan</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-4">Saat ini kami sedang melakukan pemeliharaan sistem untuk memberikan pelayanan yang lebih baik.</p>

    @if($retryAfter ?? false)
    <div class="bg-amber-50 border border-amber-100 rounded-xl p-4 mb-8 inline-block">
        <p class="text-sm font-bold text-amber-700">
            <i class="fa-solid fa-clock mr-1.5"></i> Estimasi selesai: {{ date('d M Y H:i', strtotime('+' . $retryAfter . ' seconds')) }} WIB
        </p>
    </div>
    @else
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Silakan kembali lagi nanti. Terima kasih atas kesabaran kamu.</p>
    @endif

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <button type="button" onclick="window.location.reload()"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-rotate"></i> Coba Lagi
        </button>
        <a href="{{ route('home') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Kembali Nanti
        </a>
    </div>
</div>
@endsection
