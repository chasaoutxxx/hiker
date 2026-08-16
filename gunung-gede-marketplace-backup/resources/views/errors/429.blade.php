@extends('layouts.error')

@section('title', 'Terlalu Banyak Permintaan - 429')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-gauge-high text-4xl sm:text-5xl text-orange-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-orange-500 leading-none mb-2">429</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Terlalu Banyak Permintaan</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Kamu melakukan terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat sebelum mencoba lagi.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <button type="button" onclick="window.location.reload()"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-rotate"></i> Coba Lagi
        </button>
        <a href="{{ route('home') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Kembali
        </a>
    </div>

    <div class="mt-6 pt-6 border-t border-slate-100">
        <p class="text-xs text-gray-400">Biasanya memakan waktu 1-2 menit. Coba refresh halaman setelah beberapa saat.</p>
    </div>
</div>
@endsection
