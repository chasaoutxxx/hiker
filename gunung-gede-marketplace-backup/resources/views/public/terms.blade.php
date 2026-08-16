@extends('layouts.app')

@section('title', 'Syarat & Ketentuan - GEDEBOOKING')
@section('meta_description', 'Syarat dan Ketentuan penggunaan platform Gede Booking. Ketahui tata cara registrasi, pembayaran, kebijakan reschedule, pembatalan, dan tanggung jawab pendaki.')
@section('meta_keywords', 'syarat ketentuan gede booking, aturan pendakian gede pangrango, kebijakan reschedule gede booking')

@section('content')
<div class="hidden lg:block">
<x-page-header thin :breadcrumbs="[['Beranda', route('home')], ['Syarat & Ketentuan', null]]" />

<div class="max-w-3xl mx-auto px-4 pt-[48px] lg:pt-8 pb-16">
    <div class="space-y-4">
        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30" open>
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 text-xs font-black rounded-lg mr-3 shrink-0">1</span>
                    Ketentuan Umum Pendakian
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_umum', 'Seluruh pendaki wajib melakukan pendaftaran secara online melalui platform kami paling lambat H-3 sebelum keberangkatan. Setiap kelompok pendaki dipimpin oleh satu orang ketua kelompok yang bertanggung jawab atas seluruh anggotanya.'))) !!}
            </div>
        </details>

        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30">
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 text-xs font-black rounded-lg mr-3 shrink-0">2</span>
                    Persyaratan Dokumen & Kesehatan
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_dokumen', 'Setiap pendaki wajib menyertakan Surat Keterangan Sehat dari dokter yang diterbitkan maksimal 3 hari sebelum pendakian. Pendaki di bawah usia 15 tahun wajib melampirkan surat izin orang tua/wali bermaterai.'))) !!}
            </div>
        </details>

        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30">
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 text-xs font-black rounded-lg mr-3 shrink-0">3</span>
                    Kebijakan Tiket & Pembayaran
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_pembayaran', 'Pembayaran tiket Basecamp dan layanan tambahan (porter/alat) diselesaikan secara lunas melalui gerbang pembayaran. Tiket yang sudah dibeli tidak dapat dibatalkan (non-refundable), namun proses reschedule diizinkan maksimal H-5 sesuai ketersediaan kuota harian.'))) !!}
            </div>
        </details>

        <details class="group bg-white p-5 border border-slate-100 rounded-2xl shadow-sm transition-all duration-300 [&_summary::-webkit-details-marker]:hidden hover:border-gede-600/30">
            <summary class="flex justify-between items-center cursor-pointer list-none m-0 focus:outline-none">
                <h3 class="text-sm sm:text-base font-black font-outfit text-slate-800 group-open:text-gede-700 transition duration-150 pr-4">
                    <span class="inline-flex items-center justify-center w-7 h-7 bg-gede-50 text-gede-700 text-xs font-black rounded-lg mr-3 shrink-0">4</span>
                    Etika Lingkungan & Keselamatan
                </h3>
                <span class="transition duration-300 group-open:-rotate-180 text-slate-400 group-open:text-gede-600 text-sm flex-shrink-0">
                    <i class="fa-solid fa-chevron-down"></i>
                </span>
            </summary>
            <div class="mt-4 text-slate-600 text-xs sm:text-sm leading-relaxed border-t border-slate-50 pt-4">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_etika', 'Pendaki dilarang keras membawa benda berbahaya, sabun/sampo kimia, membuang sampah sembarangan, serta melakukan vandalisme. Pendaki wajib membawa kembali seluruh sampah logistik mereka turun ke basecamp penyerahan. Pelanggaran terhadap aturan ini akan dikenakan sanksi denda adat dan blacklist dari seluruh jalur pendakian Gunung Gede.'))) !!}
            </div>
        </details>
    </div>
</div>
</div>

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Aturan & Kebijakan</p>
        <h1 class="text-base font-black font-outfit leading-tight">Syarat &amp; Ketentuan</h1>
    </div>

    <!-- Accordion List (matching desktop <details> pattern) -->
    <div class="px-4 -mt-8 space-y-3">
        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-xs font-black font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gede-100 text-gede-700 rounded-full text-[10px] font-black">1</span> Ketentuan Umum
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-600 leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_umum', 'Seluruh pendaki wajib melakukan pendaftaran secara online melalui platform kami paling lambat H-3 sebelum keberangkatan. Setiap kelompok pendaki dipimpin oleh satu orang ketua kelompok yang bertanggung jawab atas seluruh anggotanya.'))) !!}
                </p>
            </div>
        </details>

        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-xs font-black font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gede-100 text-gede-700 rounded-full text-[10px] font-black">2</span> Dokumen & Kesehatan
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-600 leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_dokumen', 'Setiap pendaki wajib menyertakan Surat Keterangan Sehat dari dokter yang diterbitkan maksimal 3 hari sebelum pendakian. Pendaki di bawah usia 15 tahun wajib melampirkan surat izin orang tua/wali bermaterai.'))) !!}
                </p>
            </div>
        </details>

        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-xs font-black font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gede-100 text-gede-700 rounded-full text-[10px] font-black">3</span> Tiket & Pembayaran
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-600 leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_pembayaran', 'Pembayaran tiket Basecamp dan layanan tambahan (porter/alat) diselesaikan secara lunas melalui gerbang pembayaran. Tiket yang sudah dibeli tidak dapat dibatalkan (non-refundable), namun proses reschedule diizinkan maksimal H-5 sesuai ketersediaan kuota harian.'))) !!}
                </p>
            </div>
        </details>

        <details class="group bg-white border border-slate-100 rounded-xl shadow-sm">
            <summary class="p-4 cursor-pointer list-none flex items-center justify-between">
                <h2 class="text-xs font-black font-outfit text-slate-800 flex items-center gap-2 uppercase tracking-wide">
                    <span class="inline-flex items-center justify-center w-5 h-5 bg-gede-100 text-gede-700 rounded-full text-[10px] font-black">4</span> Lingkungan & Keselamatan
                </h2>
                <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform duration-200 group-open:rotate-180"></i>
            </summary>
            <div class="px-4 pb-4 border-t border-slate-50 pt-3">
                <p class="text-xs text-slate-600 leading-relaxed">
                    {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('terms_etika', 'Pendaki dilarang keras membawa benda berbahaya, sabun/sampo kimia, membuang sampah sembarangan, serta melakukan vandalisme. Pendaki wajib membawa kembali seluruh sampah logistik mereka turun ke basecamp penyerahan. Pelanggaran terhadap aturan ini akan dikenakan sanksi denda adat dan blacklist dari seluruh jalur pendakian Gunung Gede.'))) !!}
                </p>
            </div>
        </details>
    </div>
</div>

@endsection
