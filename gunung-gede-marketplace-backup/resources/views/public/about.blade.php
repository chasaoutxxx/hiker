@extends('layouts.app')

@section('title', 'Tentang Kami - GEDEBOOKING')

@section('meta_description', 'Profil GEDEBOOKING - Media penghubung pendaki dengan pengelola basecamp fisik, porter lokal, dan logistik demi mewujudkan petualangan yang tertib.')
@section('meta_keywords', 'tentang GEDEBOOKING, profil booking gede pangrango, visi misi booking gede')

@section('content')
<div class="hidden lg:block">
<x-page-header
    title="Tentang Kami"
    subtitle="{{ \App\Domain\Settings\Models\Setting::getValue('about_hero_desc', 'Platform booking terintegrasi untuk layanan Basecamp, paket pendakian, dan pemesanan logistik pendakian Gunung Gede.') }}"
    :breadcrumbs="[['Beranda', route('home')], ['Tentang Kami', null]]"
/>

<div class="max-w-4xl mx-auto px-4 pb-16">
    <div class="card p-8 sm:p-12 space-y-8 leading-relaxed text-slate-500 text-sm">
        <!-- Visi & Misi -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-black font-outfit text-gede-600 flex items-center">
                <i class="fa-solid fa-mountain text-gede-500 mr-3 text-2xl"></i>
                Visi & Misi
            </h2>
            <p>
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('about_visi_misi', 'Menjadi platform marketplace pendakian Gunung Gede nomor satu yang mengintegrasikan registrasi tiket basecamp, penyewaan alat outdoor, serta pemesanan jasa guide dan porter lokal secara aman, praktis, dan transparan.'))) !!}
            </p>
         </section>

        <!-- Nilai Utama -->
        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-black font-outfit text-gede-600 flex items-center">
                <i class="fa-solid fa-shield-halved text-gede-500 mr-3 text-2xl"></i>
                Nilai-Nilai Utama
            </h2>
            <p>
                {!! nl2br(strip_tags(\App\Domain\Settings\Models\Setting::getValue('about_nilai_utama', 'Kami berkomitmen menjaga <strong>keamanan pendaki</strong> melalui integrasi asuransi, melakukan <strong>pemberdayaan ekonomi lokal</strong> bagi porter dan pemandu setempat, serta mengedukasi pendaki untuk aktif menjaga <strong>kelestarian alam</strong> dengan prinsip tanpa sampah plastik.'), '<strong><em><u><b><i><br><a>')) !!}
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-xl sm:text-2xl font-black font-outfit text-gede-600 flex items-center">
                <i class="fa-solid fa-handshake text-gede-500 mr-3 text-2xl"></i>
                Kemitraan Basecamp
            </h2>
            <p>
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('about_kemitraan', 'Seluruh transaksi dan pendaftaran tiket di platform ini terhubung langsung dengan sistem pengelola basecamp fisik demi menjamin legalitas perjalanan Anda.'))) !!}
            </p>
        </section>
    </div>
</div>
</div>

<!-- ── MOBILE VIEW (< 1024px) ── -->
<div class="block lg:hidden bg-slate-50 min-h-screen pb-12">
    <!-- Header Banner -->
    <div class="bg-gede-600 text-white pt-5 pb-14 px-4">
        <p class="text-[9px] font-black text-white/70 uppercase tracking-widest mb-0.5">Mengenal GedeBooking</p>
        <h1 class="text-base font-black font-outfit leading-tight mb-1.5">Tentang Kami</h1>
        <p class="text-[10px] text-white/80 font-medium leading-relaxed">
            {{ \App\Domain\Settings\Models\Setting::getValue('about_hero_desc', 'Platform booking terintegrasi untuk layanan Basecamp, paket pendakian, dan pemesanan logistik pendakian Gunung Gede.') }}
        </p>
    </div>

    <!-- Content Sections -->
    <div class="px-4 -mt-8 space-y-4">
        <!-- Visi Misi -->
        <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm">
            <div class="flex items-center gap-2.5 mb-2.5">
                <div class="w-8 h-8 bg-teal-50 text-secondary rounded-full flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-mountain text-xs"></i>
                </div>
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide">Visi & Misi</h2>
            </div>
            <p class="text-[10px] text-slate-600 leading-relaxed font-medium">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('about_visi_misi', 'Menjadi platform marketplace pendakian Gunung Gede nomor satu yang mengintegrasikan registrasi tiket basecamp, penyewaan alat outdoor, serta pemesanan jasa guide dan porter lokal secara aman, praktis, dan transparan.'))) !!}
            </p>
        </div>

        <!-- Nilai Utama -->
        <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm">
            <div class="flex items-center gap-2.5 mb-2.5">
                <div class="w-8 h-8 bg-teal-50 text-secondary rounded-full flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-shield-halved text-xs"></i>
                </div>
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide">Nilai Utama</h2>
            </div>
            <p class="text-[10px] text-slate-600 leading-relaxed font-medium">
                {!! nl2br(strip_tags(\App\Domain\Settings\Models\Setting::getValue('about_nilai_utama', 'Kami berkomitmen menjaga keamanan pendaki melalui integrasi asuransi, melakukan pemberdayaan ekonomi lokal bagi porter dan pemandu setempat, serta mengedukasi pendaki untuk aktif menjaga kelestarian alam dengan prinsip tanpa sampah plastik.'), '<strong><em><u><b><i><br><a>')) !!}
            </p>
        </div>

        <!-- Kemitraan Resmi -->
        <div class="bg-white border border-slate-100 rounded-[8px] p-4 shadow-sm">
            <div class="flex items-center gap-2.5 mb-2.5">
                <div class="w-8 h-8 bg-teal-50 text-secondary rounded-full flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-handshake text-xs"></i>
                </div>
                <h2 class="text-xs font-black font-outfit text-slate-800 uppercase tracking-wide">Kemitraan Basecamp</h2>
            </div>
            <p class="text-[10px] text-slate-600 leading-relaxed font-medium">
                {!! nl2br(e(\App\Domain\Settings\Models\Setting::getValue('about_kemitraan', 'Seluruh transaksi dan pendaftaran tiket di platform ini terhubung langsung dengan sistem pengelola basecamp fisik demi menjamin legalitas perjalanan Anda.'))) !!}
            </p>
        </div>
    </div>
</div>

@endsection
