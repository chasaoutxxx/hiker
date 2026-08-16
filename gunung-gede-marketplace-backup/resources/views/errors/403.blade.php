@extends('layouts.error')

@section('title', 'Akses Ditolak - 403')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-rose-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-lock text-4xl sm:text-5xl text-rose-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-rose-500 leading-none mb-2">403</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Akses Ditolak</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Maaf, kamu tidak memiliki izin untuk mengakses halaman ini. Silakan hubungi admin jika ini seharusnya dapat diakses.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('home') }}"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Kembali ke Beranda
        </a>
        <a href="{{ route('faq') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-headset"></i> Hubungi Bantuan
        </a>
    </div>
</div>
@endsection
