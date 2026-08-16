@extends('layouts.error')

@section('title', 'Halaman Tidak Ditemukan - 404')

@section('content')
<div class="bg-white rounded-3xl shadow-xl shadow-gede-500/5 p-8 sm:p-10 text-center">
    <div class="w-20 h-20 sm:w-24 sm:h-24 bg-sky-50 rounded-full flex items-center justify-center mx-auto mb-6">
        <i class="fa-solid fa-compass text-4xl sm:text-5xl text-sky-500"></i>
    </div>

    <div class="text-7xl sm:text-8xl font-black font-outfit text-sky-500 leading-none mb-2">404</div>
    <h1 class="text-xl sm:text-2xl font-bold font-outfit text-gede-700 mt-3 mb-3">Halaman Tidak Ditemukan</h1>
    <p class="text-sm sm:text-base text-slate-500 leading-relaxed mb-8">Halaman yang kamu cari mungkin telah dipindahkan, dihapus, atau URL yang dimasukkan tidak tepat.</p>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('home') }}"
           class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-house"></i> Kembali ke Beranda
        </a>
        <a href="{{ route('public.basecamps.index') }}"
           class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex-1 inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-mountain"></i> Cari Basecamp
        </a>
    </div>

    <div class="mt-6 pt-6 border-t border-slate-100">
        <p class="text-xs text-gray-400">Atau coba periksa kembali URL yang dimasukkan</p>
    </div>
</div>
@endsection
