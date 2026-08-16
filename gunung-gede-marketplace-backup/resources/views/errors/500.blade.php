@extends('layouts.error')

@section('title', 'Terjadi Kesalahan - 500')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-server text-4xl sm:text-5xl text-red-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-red-500 leading-none mb-2">500</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Terjadi Kesalahan Sistem</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Maaf, terjadi kesalahan pada sistem kami. Tim kami telah mendapat notifikasi dan sedang menangani masalah ini. Silakan coba beberapa saat lagi.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <button type="button" onclick="window.location.reload()"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2 cursor-pointer">
            <i class="fa-solid fa-rotate"></i> Coba Lagi
        </button>
        <a href="{{ route('home') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Kembali ke Beranda
        </a>
    </div>

    <div class="mt-6 pt-6 border-t border-slate-100 space-y-2">
        <p class="text-xs text-gray-400">Butuh bantuan? <a href="{{ route('faq') }}" class="text-gede-600 font-bold hover:underline">Hubungi tim support kami</a></p>
    </div>
</div>
@endsection
