@extends('layouts.app')

@section('title', 'Kebijakan Privasi - GEDEBOOKING')
@section('meta_description', 'Kebijakan Privasi Gede Booking - Pelajari bagaimana kami mengumpulkan, melindungi, dan menggunakan data pribadi serta informasi registrasi Anda.')
@section('meta_keywords', 'kebijakan privasi gede booking, perlindungan data pendaki, keamanan data booking gede')

@section('content')
<div class="hidden lg:block">
<x-page-header thin :breadcrumbs="[['Beranda', route('home')], ['Kebijakan Privasi', null]]" />

<div class="max-w-3xl mx-auto px-4 pt-[48px] lg:pt-8 pb-16">
    <div class="space-y-4">
        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30" open>
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 rounded-lg mr-3 shrink-0"><i class="fa-solid fa-database text-xs"></i></span>
                    Data yang Kami Kumpulkan
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_pengumpulan', 'Kami mengumpulkan informasi identitas diri pendaki seperti nama lengkap, nomor WhatsApp, nomor kartu identitas (NIK KTP/Paspor), alamat rumah, berkas Surat Keterangan Sehat, serta data kontak darurat guna keperluan verifikasi registrasi Basecamp.'))) !!}
            </div>
        </details>

        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30">
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 rounded-lg mr-3 shrink-0"><i class="fa-solid fa-circle-check text-xs"></i></span>
                    Penggunaan Data Pendaki
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_penggunaan', 'Seluruh data yang dikumpulkan hanya digunakan untuk keperluan penerbitan tiket masuk basecamp, kelancaran proses pendakian, serta verifikasi kelayakan di pos pemeriksaan.'))) !!}
            </div>
        </details>

        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30">
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 rounded-lg mr-3 shrink-0"><i class="fa-solid fa-lock text-xs"></i></span>
                    Perlindungan & Penyimpanan Informasi
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_perlindungan', 'Data pribadi Anda disimpan secara aman dalam server terenkripsi. Kami berkomitmen penuh untuk tidak menjual, menyewakan, atau menyebarluaskan informasi pribadi pendaki kepada pihak ketiga di luar kepentingan administrasi pendakian.'))) !!}
            </div>
        </details>
    </div>
</div>
</div>

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Privasi &amp; Data</p>
        <h1 class="text-base font-black font-outfit leading-tight">Kebijakan Privasi</h1>
    </div>

    <!-- Accordion List -->
    <div class="px-4 -mt-8 space-y-3">
        <!-- Section 1 -->
        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm" open>
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-sm font-bold font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <i class="fa-solid fa-database text-gede-700"></i> Data yang Kami Kumpulkan
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-750 font-medium leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_pengumpulan', 'Kami mengumpulkan informasi identitas diri pendaki seperti nama lengkap, nomor WhatsApp, nomor kartu identitas (NIK KTP/Paspor), alamat rumah, berkas Surat Keterangan Sehat, serta data kontak darurat guna keperluan verifikasi registrasi Basecamp.'))) !!}
                </p>
            </div>
        </details>

        <!-- Section 2 -->
        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-sm font-bold font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <i class="fa-solid fa-circle-check text-gede-700"></i> Penggunaan Data
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-750 font-medium leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_penggunaan', 'Seluruh data yang dikumpulkan hanya digunakan untuk keperluan penerbitan tiket masuk basecamp, kelancaran proses pendakian, serta verifikasi kelayakan di pos pemeriksaan.'))) !!}
                </p>
            </div>
        </details>

        <!-- Section 3 -->
        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-sm font-bold font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <i class="fa-solid fa-lock text-gede-700"></i> Perlindungan Data
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-750 font-medium leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('privacy_perlindungan', 'Data pribadi Anda disimpan secara aman dalam server terenkripsi. Kami berkomitmen penuh untuk tidak menjual, menyewakan, atau menyebarluaskan informasi pribadi pendaki kepada pihak ketiga di luar kepentingan administrasi pendakian.'))) !!}
                </p>
            </div>
        </details>
    </div>
</div>

@endsection
