@extends('layouts.error')

@section('title', 'Sesi Berakhir - 419')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-amber-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-clock text-4xl sm:text-5xl text-amber-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-amber-500 leading-none mb-2">419</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Sesi Berakhir</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Sesi login kamu telah berakhir. Silakan masuk kembali untuk melanjutkan aktivitas.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('login') }}"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-right-to-bracket"></i> Masuk Lagi
        </a>
        <a href="{{ route('home') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Ke Beranda
        </a>
    </div>

    <div class="mt-6 pt-6 border-t border-slate-100">
        <p class="text-xs text-gray-400">Halaman akan otomatis memuat ulang dalam <span id="countdown">5</span> detik</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function() {
        var seconds = 5;
        var el = document.getElementById('countdown');
        if (!el) return;
        var interval = setInterval(function() {
            seconds--;
            if (el) el.textContent = seconds;
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = '{{ route('login') }}';
            }
        }, 1000);
    })();
</script>
@endpush
