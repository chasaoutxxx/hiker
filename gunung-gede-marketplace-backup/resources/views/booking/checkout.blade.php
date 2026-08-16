@extends('layouts.app')

@section('title', 'Formulir Booking Tiket - Gede Booking')

@push('styles')
<style>
/* =========================================
   CHECKOUT PAGE — CLEAN REBUILD
   ========================================= */

/* Base input styles */
.co-input {
  width: 100%;
  padding: 9px 12px;
  border: 1.5px solid #e2e8f0;
  border-radius: 8px;
  font-size: 13px;
  color: #1e293b;
  background: #f8fafc;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.co-input:focus {
  border-color: #012D1D;
  background: #fff;
  box-shadow: 0 0 0 3px rgba(1,45,29,0.08);
}
.co-label {
  display: block;
  font-size: 10px;
  font-weight: 800;
  color: #475569;
  margin-bottom: 4px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.co-card {
  background: #fff;
  border-radius: 14px;
  padding: 1.25rem;
  border: 1px solid #f1f5f9;
  box-shadow: 0 1px 6px rgba(0,0,0,0.04);
  margin-bottom: 14px;
}
.co-section-label {
  font-size: 15px;
  font-weight: 900;
  color: #012D1D;
  margin: 0 0 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.co-badge {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  background: #012D1D;
  color: #fff;
  font-size: 10px;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.co-warn {
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 10px;
  padding: 8px 12px;
  display: flex;
  gap: 8px;
  align-items: flex-start;
  font-size: 11.5px;
  margin-bottom: 12px;
}
.co-err {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 10px;
  padding: 8px 12px;
  margin-bottom: 12px;
  font-size: 12px;
}
.btn-next {
  background: linear-gradient(135deg, #012D1D 0%, #0d9488 100%);
  color: #ffffff;
  font-weight: 800;
  font-size: 13.5px;
  padding: 11px 24px;
  border-radius: 9999px;
  border: none;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 14px rgba(1, 45, 29, 0.22);
  transition: all 0.2s ease;
}
.btn-next:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(13, 148, 136, 0.3);
  opacity: 0.96;
}
.btn-next:disabled {
  background: #cbd5e1 !important;
  color: #94a3b8 !important;
  box-shadow: none !important;
  cursor: not-allowed !important;
  transform: none !important;
}

.btn-back {
  border: 1.5px solid #e2e8f0;
  background: #ffffff;
  color: #475569;
  font-weight: 700;
  font-size: 13px;
  padding: 10px 20px;
  border-radius: 9999px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s ease;
}
.btn-back:hover {
  background: #f8fafc;
  border-color: #cbd5e1;
  color: #1e293b;
}

.co-badge {
  width: 24px;
  height: 24px;
  border-radius: 8px;
  background: #012D1D;
  color: #ffffff;
  font-size: 11px;
  font-weight: 900;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.co-nav-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding-top: 16px;
  margin-top: 16px;
  border-top: 1px solid #f1f5f9;
}

/* Premium File Upload input styling */
.co-file-input {
  width: 100%;
  font-size: 11.5px;
  color: #334155;
  background: #ffffff;
  border: 1.5px solid #cbd5e1;
  border-radius: 8px;
  padding: 5px;
  cursor: pointer;
  box-sizing: border-box;
}
.co-file-input::file-selector-button {
  background-color: #012D1D;
  color: #ffffff;
  border: none;
  padding: 6px 12px;
  border-radius: 6px;
  font-weight: 800;
  font-size: 11px;
  cursor: pointer;
  margin-right: 8px;
  transition: background-color 0.2s;
}
.co-file-input::file-selector-button:hover {
  background-color: #0d9488;
}

/* Hide spinner on number input */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type="number"] { -moz-appearance: textfield; appearance: textfield; }

/* Quota info & alternative basecamps */
.quota-info {
  margin-top: 12px;
  padding: 12px 14px;
  border-radius: 12px;
  display: flex;
  gap: 10px;
  align-items: flex-start;
  font-size: 12px;
  line-height: 1.5;
  box-shadow: 0 8px 16px rgba(15, 23, 42, 0.05);
  border-left: 4px solid transparent;
}
.quota-info.ok {
  background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%);
  border: 1px solid #bbf7d0;
  border-left-color: #16a34a;
  color: #166534;
}
.quota-info.low {
  background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
  border: 1px solid #fde68a;
  border-left-color: #d97706;
  color: #92400e;
}
.quota-info.err {
  background: linear-gradient(135deg, #fef2f2 0%, #fff5f5 100%);
  border: 1px solid #fecaca;
  border-left-color: #dc2626;
  color: #991b1b;
}
.quota-info .qi-icon { flex-shrink: 0; margin-top: 2px; font-size: 14px; }
.quota-info .qi-content {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 4px;
}
.quota-info .qi-title {
  font-size: 10px;
  font-weight: 900;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  opacity: 0.9;
}
.quota-info .qi-message {
  font-size: 12px;
  font-weight: 600;
  line-height: 1.5;
}

/* Mobile styling */
@media (max-width: 1023px) {
  .checkout-root-container {
    padding-left: 0.5rem !important;
    padding-right: 0.5rem !important;
    padding-top: 0.5rem !important;
  }
  .co-card { 
    padding: 1rem 0.875rem !important; 
    margin-bottom: 12px !important; 
    border-radius: 12px !important; 
    border: 1px solid #f1f5f9 !important; 
    box-shadow: 0 1px 4px rgba(0,0,0,0.03) !important;
  }
  .co-sub-box {
    border-radius: 10px !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
  }
  .co-section-label { font-size: 14px; margin-bottom: 10px; }
  .co-label { font-size: 9.5px; }
  .co-input, select.co-input, textarea.co-input { 
    font-size: 16px !important; /* Prevents auto-zoom on iOS Safari */
    padding: 9px 11px !important; 
  }
  
  /* Ensure alerts, errors, and bottom buttons maintain container padding */
  #checkoutGlobalErrors, .co-err, .co-warn {
    margin-left: 0 !important;
    margin-right: 0 !important;
  }
  .co-nav-row {
    padding-left: 0 !important;
    padding-right: 0 !important;
    flex-wrap: wrap !important;
  }
}

/* Responsive Grid Classes for Checkout Form */
.co-grid-2 {
  display: grid !important;
  grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
  gap: 10px !important;
}
.co-grid-3 {
  display: grid !important;
  grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
  gap: 8px !important;
}

@media (max-width: 1023px) {
  .co-grid-2 {
    grid-template-columns: 1fr !important; /* Stack vertically on mobile */
  }
  .co-grid-3 {
    grid-template-columns: 1fr !important; /* Stack vertically on mobile */
  }
}
</style>
@endpush

@section('content')

{{-- ============================================================
     HERO HEADER
     ============================================================ --}}
<div style="background:linear-gradient(135deg,#012D1D 0%,#014D33 60%,#0D9488 100%);color:#fff;padding:1rem 1rem;position:relative;overflow:hidden;">
    <div style="position:absolute;top:-30px;right:-30px;width:200px;height:200px;background:rgba(255,255,255,0.04);border-radius:50%;"></div>
    <div style="position:absolute;bottom:-40px;left:-20px;width:160px;height:160px;background:rgba(13,148,136,0.15);border-radius:50%;filter:blur(20px);"></div>
    <div class="max-w-6xl mx-auto" style="position:relative;z-index:2;">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;">
                    <a href="{{ url('/') }}" style="font-size:11px;color:rgba(255,255,255,0.85);font-weight:600;text-decoration:none;">Beranda</a>
                    <i class="fa-solid fa-chevron-right" style="font-size:8px;color:rgba(255,255,255,0.5);"></i>
                    <a href="{{ route('public.basecamps.index') }}" style="font-size:11px;color:rgba(255,255,255,0.85);font-weight:600;text-decoration:none;">Basecamp</a>
                    <i class="fa-solid fa-chevron-right" style="font-size:8px;color:rgba(255,255,255,0.5);"></i>
                    <span style="font-size:11px;color:#FBBF24;font-weight:700;">Booking</span>
                </div>
                <h1 style="font-size:1.45rem;font-weight:900;color:#fff;margin:0 0 6px;line-height:1.2;">Formulir Pendaftaran Pendakian</h1>
                <p style="font-size:12px;color:rgba(255,255,255,0.85);margin:0;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span id="heroBasecampName"><i class="fa-solid fa-campground" style="margin-right:4px;"></i>{{ $basecamp->name }}</span>
                    <span style="opacity:0.4;">|</span>
                    <span id="heroPackageName"><i class="fa-solid fa-route" style="margin-right:4px;"></i>{{ $package->name }}</span>
                </p>
            </div>
            <div class="block">
                <div class="text-left sm:text-right" style="background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);border-radius:14px;padding:10px 14px;backdrop-filter:blur(8px);">
                    <span style="font-size:9px;font-weight:800;color:rgba(255,255,255,0.7);text-transform:uppercase;letter-spacing:0.1em;display:block;margin-bottom:3px;">Harga / Orang</span>
                    <strong id="heroPackagePrice" style="font-size:1.35rem;font-weight:900;color:#fff;">Rp {{ number_format($package->final_price, 0, ',', '.') }}</strong>
                    <span style="font-size:10px;color:rgba(255,255,255,0.75);display:block;margin-top:2px;">{{ $package->type_label ?? ucfirst($package->type ?? 'Reguler') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     PROGRESS BAR (3 Langkah - Flutter Parity)
     ============================================================ --}}
<div style="background:#012D1D;border-bottom:1px solid rgba(255,255,255,0.1);padding:0.6rem 1rem;">
    <div class="max-w-6xl mx-auto">
        <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
            {{-- Step 1 --}}
            <div class="flex items-center gap-1.5 shrink-0" id="progress-step-1" onclick="goToStepHeader(1)" style="cursor:pointer;">
                <span style="width:26px;height:26px;border-radius:50%;background:#10B981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;box-shadow:0 0 10px rgba(16,185,129,0.4);" id="progress-badge-1">1</span>
                <span style="font-size:11px;font-weight:700;color:#34d399;" id="progress-text-1" class="hidden sm:inline whitespace-nowrap">Basecamp &amp; Tanggal</span>
            </div>
            <div style="flex:1;height:2px;background:rgba(255,255,255,0.15);min-width:12px;margin:0 12px;" id="progress-line-1"></div>
            {{-- Step 2 --}}
            <div class="flex items-center gap-1.5 shrink-0" id="progress-step-2" onclick="goToStepHeader(2)" style="cursor:pointer;">
                <span style="width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,0.15);color:rgba(255,255,255,0.6);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;" id="progress-badge-2">2</span>
                <span style="font-size:11px;font-weight:600;color:rgba(255,255,255,0.6);" id="progress-text-2" class="hidden sm:inline whitespace-nowrap">Data Pendaki &amp; Sewa Alat</span>
            </div>
            <div style="flex:1;height:2px;background:rgba(255,255,255,0.15);min-width:12px;margin:0 12px;" id="progress-line-2"></div>
            {{-- Step 3 --}}
            <div class="flex items-center gap-1.5 shrink-0" id="progress-step-3" onclick="goToStepHeader(3)" style="cursor:pointer;">
                <span style="width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,0.15);color:rgba(255,255,255,0.6);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;" id="progress-badge-3">3</span>
                <span style="font-size:11px;font-weight:600;color:rgba(255,255,255,0.6);" id="progress-text-3" class="hidden sm:inline whitespace-nowrap">Konfirmasi &amp; Bayar</span>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================
     MAIN CONTENT — 2/3 FORM + 1/3 SIDEBAR
     ============================================================ --}}
<div class="bg-slate-50 min-h-screen">
<div class="checkout-root-container max-w-6xl mx-auto px-3 sm:px-4 pt-5 pb-12">

    {{-- Global error box --}}
    @if($errors->any())
        <div id="checkoutGlobalErrors" class="co-err mb-4">
            <p style="font-size:12px;font-weight:800;color:#dc2626;margin:0 0 6px;">Mohon perbaiki kesalahan berikut:</p>
            <ul style="font-size:12px;color:#ef4444;padding-left:16px;margin:0;">
                @foreach($errors->all() as $err)
                    @if(!Str::contains($err, 'checkout_error'))
                        <li>{{ $err }}</li>
                    @endif
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('booking.process') }}" method="POST" enctype="multipart/form-data" id="checkoutForm" data-has-ktp="{{ Auth::user()->ktp_path ? '1' : '0' }}" novalidate>
        @csrf
        {{-- honeypot --}}
        <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <input type="text" name="fax_number" tabindex="-1" autocomplete="off">
        </div>
        <input type="hidden" name="package_id" id="hiddenPackageId" value="{{ $package->id }}">
        <input type="hidden" name="coupon_code" id="hiddenCouponCode" value="{{ old('coupon_code') }}">

        {{-- ===== GRID LAYOUT: Form (2/3) + Sidebar (1/3) ===== --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- ================================================
                 LEFT: MULTI-STEP FORM (lg:col-span-2)
                 ================================================ --}}
            <div class="lg:col-span-2 min-w-0">

                {{-- ──────────────────────────────────────────
                     STEP 1 — Pilih Basecamp & Tanggal
                     ────────────────────────────────────────── --}}
                <div id="step-1-container">

                    {{-- Basecamp card --}}
                    @if($isBasecampFixed)
                        <input type="hidden" name="is_basecamp_locked" value="1">
                        <input type="hidden" name="basecamp_id" value="{{ $basecamp->id }}">
                        <div class="co-card" style="background:#f0fdf4;border-color:#bbf7d0;">
                            <div style="display:flex;align-items:center;justify-content:space-between;">
                                <div>
                                    <span style="font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:#15803d;display:block;margin-bottom:2px;">Basecamp Terpilih</span>
                                    <h3 style="font-size:15px;font-weight:900;color:#1e293b;margin:0 0 2px;" id="selectedBasecampCardTitle">{{ $basecamp->name }}</h3>
                                    <span style="font-size:12px;color:#64748b;">Jalur: <strong style="color:#334155;" id="selectedBasecampCardTrail">{{ $basecamp->trail->name ?? 'Gunung Gede' }}</strong></span>
                                </div>
                                <span style="font-size:10px;font-weight:800;background:#dcfce7;color:#15803d;padding:4px 14px;border-radius:100px;border:1px solid #bbf7d0;white-space:nowrap;">✓ Terpilih</span>
                            </div>
                        </div>
                    @else
                        <input type="hidden" name="is_basecamp_locked" value="0">
                        <div class="co-card">
                            <div class="co-section-label">
                                <span class="co-badge">1</span>
                                Pilih Basecamp Kedatangan
                                <span style="font-size:9.5px;font-weight:700;background:#dcfce7;color:#15803d;padding:3px 10px;border-radius:100px;border:1px solid #bbf7d0;margin-left:auto;">
                                    Jalur: {{ $package->basecamp->trail->name ?? 'Gunung Gede' }}
                                </span>
                            </div>
                            <p style="font-size:12px;color:#64748b;margin:0 0 12px;">Pilih Basecamp Mitra resmi di jalur ini tempat titik kumpul &amp; check-in rombongan Anda.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($availableBasecamps as $bc)
                                    @php $bcPkg = $bc->packages->first() ?? $package; @endphp
                                    <label style="display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:12px;background:#fff;cursor:pointer;transition:all 0.2s;" class="bc-radio-label">
                                        <input type="radio" name="basecamp_id" value="{{ $bc->id }}"
                                            data-name="{{ $bc->name }}"
                                            data-package-id="{{ $bcPkg->id }}"
                                            data-package-name="{{ $bcPkg->name }}"
                                            data-package-desc="{{ $bcPkg->description ?? '' }}"
                                            data-package-price="{{ $bcPkg->final_price }}"
                                            data-trail-id="{{ $bc->trail_id }}"
                                            {{ (old('basecamp_id', $basecamp->id) == $bc->id) ? 'checked' : '' }}
                                            style="margin-top:2px;accent-color:#012D1D;">
                                        <div>
                                            <strong style="font-size:12.5px;font-weight:900;color:#1e293b;display:block;">{{ $bc->name }}</strong>
                                            <span style="font-size:11px;font-weight:700;color:#059669;display:block;margin-top:2px;">{{ $bcPkg->name }}</span>
                                            @if($bcPkg->description)
                                                <span style="font-size:10px;color:#64748b;display:block;margin-top:2px;">{{ Str::limit($bcPkg->description, 55) }}</span>
                                            @endif
                                            <span style="font-size:10px;color:#94a3b8;display:block;margin-top:2px;"><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i>{{ $bc->location ?? 'Jalur ' . ($bc->trail->name ?? 'Gunung Gede') }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Tanggal & Jumlah Pendaki --}}
                    <div class="co-card">
                        <p class="co-section-label">
                            <span class="co-badge">2</span>
                            Pilih Tanggal &amp; Jumlah Pendaki
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="check_in_date" class="co-label">Tanggal Pendakian</label>
                                <input type="date" name="check_in_date" id="check_in_date" required
                                    min="{{ now()->toDateString() }}"
                                    max="{{ now()->addDays(30)->toDateString() }}"
                                    class="co-input"
                                    value="{{ old('check_in_date', request('check_in_date')) }}">
                                @error('check_in_date')
                                    <p style="color:#e11d48;font-size:11px;font-weight:600;margin-top:4px;">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="group_size" class="co-label">Jumlah Anggota Kelompok</label>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <button type="button" onclick="decrementGroupSize()"
                                        style="width:38px;height:38px;border-radius:50%;border:1.5px solid #cbd5e1;background:#f8fafc;color:#012D1D;font-weight:900;font-size:16px;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;transition:all 0.2s;">
                                        <i class="fa-solid fa-minus" style="font-size:11px;"></i>
                                    </button>
                                    <input type="number" id="group_size" name="group_size"
                                        min="{{ $package->min_participants }}"
                                        max="{{ $package->max_participants ?? 15 }}"
                                        value="{{ max($package->min_participants, old('group_size', request('group_size', 1))) }}"
                                        class="co-input" style="text-align:center;font-weight:800;font-size:15px;color:#012D1D;flex:1;">
                                    <button type="button" onclick="incrementGroupSize()"
                                        style="width:38px;height:38px;border-radius:50%;border:none;background:linear-gradient(135deg,#012D1D 0%,#0d9488 100%);color:#fff;font-weight:900;font-size:16px;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;box-shadow:0 4px 10px rgba(1,45,29,0.2);transition:all 0.2s;">
                                        <i class="fa-solid fa-plus" style="font-size:11px;"></i>
                                    </button>
                                </div>
                                <span style="font-size:10.5px;color:#64748b;font-weight:600;display:block;margin-top:5px;">Min. {{ $package->min_participants }} | Max. {{ $package->max_participants ?? 15 }} orang</span>
                            </div>
                        </div>

                        <div id="quotaInfoBox" style="margin-top:12px;display:none;"></div>

                        {{-- Section B: Data Pendaki (Leader & Members in Step 1) --}}
                        <div style="margin-top:20px;padding-top:18px;border-top:1.5px dashed #e2e8f0;">
                            <h4 style="font-size:13px;font-weight:900;color:#012D1D;margin:0 0 10px;display:flex;align-items:center;gap:6px;">
                                <i class="fa-solid fa-users" style="color:#0D9488;"></i> Data Pendaki (Ketua &amp; Anggota)
                            </h4>

                            <div class="co-warn" style="margin-bottom:14px;">
                                <i class="fa-solid fa-circle-info" style="color:#d97706;font-size:14px;flex-shrink:0;margin-top:1px;"></i>
                                <div>
                                    <strong style="display:block;margin-bottom:2px;color:#92400e;font-weight:800;">Penting: Dokumen Fisik Wajib</strong>
                                    <span style="color:#78350f;line-height:1.45;">Pendaftaran online diisi oleh Ketua Kelompok &amp; Anggota. Seluruh anggota wajib membawa KTP/KIA asli &amp; Surat Sehat Dokter saat check-in.</span>
                                </div>
                            </div>

                            <div id="membersContainer" class="space-y-4"></div>
                        </div>

                        <div class="co-nav-row">
                            <div></div>
                            <button type="button" id="step1NextBtn" onclick="nextStep()" class="btn-next">
                                Lanjut ke Sewa Alat <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>{{-- end step-1 --}}

                {{-- ──────────────────────────────────────────
                     STEP 2 — Sewa Alat & Catatan (Logistik milik Basecamp Terpilih)
                     ────────────────────────────────────────── --}}
                <div id="step-2-container" class="hidden">
                    <div class="co-card">
                        <p class="co-section-label">
                            <span class="co-badge">2</span>
                            Sewa Alat &amp; Catatan Opsional
                        </p>

                        <p style="font-size:12px;color:#64748b;margin:0 0 12px;">Sewa perlengkapan pendakian dari basecamp terpilih. Biaya sewa dihitung per item per hari.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" id="rentalItemsContainer" style="display:{{ $rentalItems->isNotEmpty() ? 'grid' : 'none' }};">
                            @foreach($rentalItems as $item)
                                <div class="flex items-center justify-between p-3 border border-slate-200 rounded-xl bg-white gap-2"
                                    data-rental-id="{{ $item->id }}"
                                    data-price="{{ $item->price_per_day }}">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                        @if($item->cover_image)
                                            <img src="{{ asset('storage/' . $item->cover_image) }}" class="w-10 h-10 object-cover rounded-lg shrink-0 border border-slate-100" alt="{{ $item->name }}">
                                        @else
                                            <i class="fa-solid fa-toolbox text-xl text-emerald-600 shrink-0"></i>
                                        @endif
                                        <div class="min-w-0">
                                            <strong class="rental-item-name text-xs font-extrabold text-slate-900 block truncate">{{ $item->name }}</strong>
                                            <p class="text-[11px] font-black text-emerald-700 mt-0.5">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}<span class="font-normal text-slate-400 text-[9px]">/hari</span></p>
                                            <p class="text-[9.5px] text-slate-400 mt-0.5">Stok: {{ $item->stock }} pcs</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0 bg-slate-100 p-1 rounded-xl">
                                        <button type="button" onclick="decrementRental({{ $item->id }})"
                                            class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-emerald-700 flex items-center justify-center text-xs font-black cursor-pointer">−</button>
                                        <span id="rental_qty_display_{{ $item->id }}" class="min-w-[20px] text-center text-xs font-black text-slate-900 select-none">0</span>
                                        <input type="hidden" name="rentals[{{ $item->id }}][quantity]" value="0" id="rental_qty_input_{{ $item->id }}" class="rental-qty">
                                        <input type="hidden" name="rentals[{{ $item->id }}][rental_item_id]" value="{{ $item->id }}">
                                        <button type="button" onclick="incrementRental({{ $item->id }}, {{ $item->stock }})"
                                            class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-emerald-700 flex items-center justify-center text-xs font-black cursor-pointer">+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div id="rentalEmptyState" style="display:{{ $rentalItems->isEmpty() ? 'block' : 'none' }};text-align:center;padding:16px 0;color:#94a3b8;">
                            <i class="fa-solid fa-toolbox fa-xl" style="margin-bottom:6px;display:block;"></i>
                            <span style="font-size:12px;">Basecamp ini belum menyediakan paket sewa alat.</span>
                        </div>

                        <div id="rentalSummaryBlock" class="hidden mt-4 p-3 bg-emerald-50 border border-emerald-100 rounded-xl">
                            <div class="flex justify-between text-xs font-bold text-slate-700">
                                <span>Total Sewa Alat</span>
                                <strong class="text-emerald-700" id="rentalTotalDisplay">Rp 0</strong>
                            </div>
                        </div>
                        <input type="hidden" id="rentalTotalInput" name="rental_total" value="0">

                        <div style="margin-top:14px;padding-top:12px;border-top:1px solid #f1f5f9;">
                            <label for="notes" style="display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:6px;">Catatan Tambahan <span style="font-weight:400;color:#94a3b8;">(Opsional)</span></label>
                            <textarea name="notes" id="notes" rows="3"
                                placeholder="Contoh: Ada anggota dengan riwayat asam lambung, dll."
                                class="co-input" style="resize:vertical;">{{ old('notes') }}</textarea>
                        </div>

                        <div class="co-nav-row">
                            <button type="button" onclick="prevStep()" class="btn-back">Kembali</button>
                            <button type="button" onclick="nextStep()" class="btn-next">
                                Lanjut ke Konfirmasi &amp; Bayar <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>{{-- end step-2 --}}

                {{-- ──────────────────────────────────────────
                     STEP 3 — Konfirmasi Data & Submit (Step Akhir)
                     ────────────────────────────────────────── --}}
                <div id="step-3-container" class="hidden">
                    <div class="co-card">
                        <p class="co-section-label">
                            <span class="co-badge">3</span>
                            Konfirmasi Data &amp; Pembayaran
                        </p>

                        {{-- Promo & Cashback --}}
                        <div class="co-sub-box" style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; margin-bottom:14px;">
                            <div style="background:#f8fafc; padding:10px 14px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:8px;">
                                <i class="fa-solid fa-gift" style="color:#0D9488;"></i>
                                <h4 style="font-size:11px; font-weight:800; color:#1e293b; margin:0; text-transform:uppercase; letter-spacing:0.05em;">Promo &amp; Potongan</h4>
                            </div>
                            
                            {{-- Coupon input --}}
                            <div style="padding:14px; border-bottom:1px solid #e2e8f0;">
                                <label style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:0.07em; display:block; margin-bottom:6px;">Kode Promo / Voucher</label>
                                <div style="display:flex; gap:6px;">
                                    <input type="text" id="couponCodeInput" placeholder="KODE PROMO" value="{{ old('coupon_code') }}"
                                        style="flex:1; border:1.5px solid #e2e8f0; border-radius:8px; padding:7px 10px; font-size:11px; font-weight:700; text-transform:uppercase; color:#1e293b; background:#f8fafc; outline:none;">
                                    <button type="button" onclick="validateAndApplyCoupon()"
                                        style="background:#012D1D; color:#fff; font-weight:800; font-size:11px; padding:7px 14px; border-radius:8px; border:none; cursor:pointer; white-space:nowrap;">Pakai</button>
                                </div>
                                <p id="couponMessage" class="text-[10px] hidden font-semibold mt-1.5"></p>

                                {{-- Available Promos --}}
                                @if($activeCoupons->isNotEmpty())
                                    <div class="mt-3 pt-3 border-t border-slate-100" id="promoListContainer">
                                        <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Info Promo Tersedia:</span>
                                        <div class="space-y-1.5 max-h-32 overflow-y-auto pr-1" id="promoList">
                                            @foreach($activeCoupons as $c)
                                                <div onclick="applyPromoCode('{{ $c->code }}')"
                                                    class="promo-card p-2 rounded-lg border border-dashed border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 transition cursor-pointer flex items-center justify-between gap-1"
                                                    data-basecamp-id="{{ $c->basecamp_id }}" data-trail-id="{{ $c->trail_id }}">
                                                    <div class="min-w-0">
                                                        <span class="font-mono font-black text-xs text-emerald-800 block leading-tight">{{ $c->code }}</span>
                                                        <span class="text-[9.5px] text-slate-500 block truncate mt-0.5" title="{{ $c->name }}">{{ $c->name }}</span>
                                                    </div>
                                                    <span class="text-[9px] font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-1 rounded shrink-0 transition">Klaim</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Cashback toggle --}}
                            @if(($cashbackActive ?? false) && ($cashbackBalance ?? 0) > 0)
                                <div style="background:#f0fdf4; padding:14px; border-bottom:none;">
                                    <label for="useCashback" style="display:flex; align-items:flex-start; gap:8px; cursor:pointer;">
                                        <input type="checkbox" id="useCashback" name="use_cashback" value="1"
                                            style="width:15px; height:15px; accent-color:#012D1D; margin-top:1px; flex-shrink:0;"
                                            {{ old('use_cashback') ? 'checked' : '' }}>
                                        <span>
                                            <span style="display:block; font-size:11px; font-weight:800; color:#065f46;">Pakai saldo cashback</span>
                                            <span style="display:block; font-size:10px; color:#059669; margin-top:1.5px;">Saldo Anda saat ini: <strong>Rp {{ number_format($cashbackBalance, 0, ',', '.') }}</strong></span>
                                        </span>
                                    </label>
                                </div>
                            @endif
                        </div>

                        {{-- Summary Box --}}
                        <div class="co-sub-box" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;margin-bottom:14px;">
                            <div style="background:linear-gradient(135deg,#012D1D,#014D33);padding:10px 14px;display:flex;align-items:center;gap:8px;">
                                <i class="fa-solid fa-clipboard-check" style="color:#6ee7b7;"></i>
                                <h4 style="font-size:12px;font-weight:800;color:#fff;margin:0;text-transform:uppercase;letter-spacing:0.05em;">Tinjauan Pendaftaran</h4>
                                <span style="margin-left:auto;font-size:9px;background:rgba(255,255,255,0.2);padding:2px 8px;border-radius:6px;font-weight:700;color:#fff;">Langkah Akhir</span>
                            </div>
                            <div class="p-3.5">
                                <div class="grid grid-cols-2 gap-2.5 text-xs pb-3" style="border-bottom:1px solid #f1f5f9;">
                                    <div>
                                        <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;">Basecamp</span>
                                        <strong id="confirmBasecamp" style="display:block;color:#1e293b;margin-top:2px;">—</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;">Tanggal Naik</span>
                                        <strong id="confirmDate" style="display:block;color:#1e293b;margin-top:2px;">—</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;">Jumlah Pendaki</span>
                                        <strong id="confirmQty" style="display:block;color:#1e293b;margin-top:2px;">—</strong>
                                    </div>
                                    <div>
                                        <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;">Ketua Kelompok</span>
                                        <strong id="confirmLeader" style="display:block;color:#1e293b;margin-top:2px;">—</strong>
                                    </div>
                                    <div class="col-span-2">
                                        <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;">NIK Ketua</span>
                                        <strong id="confirmNik" style="display:block;color:#1e293b;font-family:monospace;margin-top:2px;">—</strong>
                                    </div>
                                </div>

                                <div id="confirmRentalsRow" style="display:none;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                                    <span style="font-size:9px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:0.06em;display:block;margin-bottom:4px;">Sewa Alat</span>
                                    <p id="confirmRentalsList" style="font-size:12px;font-weight:700;color:#1e293b;margin:0;">—</p>
                                </div>

                                {{-- Mobile-only price breakdown --}}
                                <div class="block md:hidden pt-3 space-y-2 text-xs">
                                    <div class="flex justify-between text-slate-600">
                                        <span>Harga Paket Tiket</span>
                                        <strong id="mobileConfirmSubtotal" class="text-slate-800">Rp 0</strong>
                                    </div>
                                    <div id="mobileConfirmRentalRow" style="display:none;" class="flex justify-between text-slate-600">
                                        <span><i class="fa-solid fa-toolbox mr-1"></i>Sewa Alat</span>
                                        <strong id="mobileConfirmRental" class="text-slate-800">Rp 0</strong>
                                    </div>
                                    <div class="flex justify-between text-slate-600">
                                        <span>Biaya Admin ({{ $taxPercent }}%)</span>
                                        <strong id="mobileConfirmTax" class="text-slate-800">Rp 0</strong>
                                    </div>
                                    <div id="mobileConfirmPpnRow" style="display:none;" class="flex justify-between text-slate-600">
                                        <span>PPN {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }}%</span>
                                        <strong id="mobileConfirmPpn" class="text-slate-800">Rp 0</strong>
                                    </div>
                                    <div id="mobileConfirmDiscountRow" style="display:none;" class="flex justify-between text-emerald-600 font-bold">
                                        <span><i class="fa-solid fa-tag mr-1"></i>Diskon Promo</span>
                                        <strong id="mobileConfirmDiscount" class="text-emerald-600">−Rp 0</strong>
                                    </div>
                                    <div id="mobileConfirmCashbackRow" style="display:none;" class="flex justify-between text-emerald-600 font-bold">
                                        <span><i class="fa-solid fa-wallet mr-1"></i>Cashback Dipakai</span>
                                        <strong id="mobileConfirmCashback" class="text-emerald-600">−Rp 0</strong>
                                    </div>

                                    <div style="padding-top:8px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;padding:10px;border-radius:10px;border:1px solid #bbf7d0;">
                                        <div>
                                            <span style="font-size:9.5px;font-weight:800;color:#065f46;text-transform:uppercase;display:block;">Total Pembayaran</span>
                                            <span style="font-size:9px;color:#059669;">Sudah termasuk semua biaya</span>
                                        </div>
                                        <strong id="mobileConfirmTotal" style="font-size:18px;font-weight:900;color:#065f46;">Rp 0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Terms checkbox --}}
                        <label class="co-sub-box" style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:14px;">
                            <input type="checkbox" id="agree_terms" name="agree_terms" required
                                style="width:16px;height:16px;accent-color:#012D1D;margin-top:2px;flex-shrink:0;">
                            <span style="font-size:12px;color:#475569;line-height:1.55;">
                                Saya menyetujui semua syarat dan ketentuan pendakian, serta menyatakan bahwa seluruh data yang diisi adalah benar dan sah.
                            </span>
                        </label>

                        <div class="co-nav-row">
                            <button type="button" onclick="prevStep()" class="btn-back">Kembali</button>
                            <button type="submit" class="btn-next">
                                <i class="fa-solid fa-credit-card"></i> Kirim Pendaftaran &amp; Bayar
                            </button>
                        </div>
                    </div>
                </div>{{-- end step-3 --}}

            </div>{{-- end md:col-span-2 --}}

            {{-- ================================================
                 RIGHT: STICKY SIDEBAR (md:col-span-1)
                 Desktop only — hidden on mobile
                 ================================================ --}}
            <div class="hidden md:block col-span-1">
                <div style="position:sticky;top:80px;border-radius:14px;overflow:hidden;box-shadow:0 4px 20px rgba(1,45,29,0.1);">
                    {{-- Sidebar Header --}}
                    <div style="background:linear-gradient(135deg,#012D1D 0%,#014D33 60%,#0D9488 100%);padding:14px 16px;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                            <div style="width:24px;height:24px;background:rgba(255,255,255,0.2);border-radius:6px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa-solid fa-receipt" style="font-size:11px;color:#fff;"></i>
                            </div>
                            <h3 style="font-size:13px;font-weight:900;margin:0;color:#fff;letter-spacing:0.02em;">Ringkasan Pesanan</h3>
                        </div>
                        <div style="background:#fff;border-radius:10px;padding:10px 12px;">
                            <div style="margin-bottom:8px;">
                                <span style="font-size:8.5px;font-weight:800;color:#0D9488;text-transform:uppercase;letter-spacing:0.08em;display:block;margin-bottom:1px;">Basecamp</span>
                                <strong style="font-size:12.5px;font-weight:900;color:#0f172a;display:block;line-height:1.2;" id="summaryBasecampName">{{ $basecamp->name }}</strong>
                                <span style="font-size:10px;color:#475569;font-weight:600;"><i class="fa-solid fa-route" style="margin-right:3px;color:#0D9488;"></i>Jalur {{ $basecamp->trail->name ?? '' }}</span>
                            </div>
                            <div style="border-top:1px solid #f1f5f9;padding-top:8px;">
                                <span style="font-size:8.5px;font-weight:800;color:#0D9488;text-transform:uppercase;letter-spacing:0.08em;display:block;margin-bottom:1px;">Paket</span>
                                <strong style="font-size:12px;font-weight:900;color:#0f172a;display:block;line-height:1.2;" id="summaryPackageName">{{ $package->name }}</strong>
                                <span style="font-size:10px;color:#475569;font-weight:600;" id="summaryPackagePriceLabel">Rp {{ number_format($package->final_price, 0, ',', '.') }}/orang</span>
                            </div>
                        </div>
                    </div>

                    {{-- Price Breakdown --}}
                    <div style="background:#fff;padding:12px 14px;">
                        <div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;">
                            <span style="color:#64748b;">Harga Paket × <span id="summaryQty" style="font-weight:700;">1</span></span>
                            <strong style="color:#374151;" id="summarySubtotal">Rp 0</strong>
                        </div>
                        <div style="display:none;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;" id="rentalSummaryRow">
                            <span style="color:#64748b;">Sewa Alat</span>
                            <strong style="color:#059669;" id="summaryRental">Rp 0</strong>
                        </div>
                        <div id="summaryRentalItemsDetail" style="display:none;" class="bg-emerald-50 p-2 rounded-lg my-1.5 border border-emerald-100 text-xs"></div>
                        <div style="display:none;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;" id="discountRow">
                            <span style="color:#059669;font-weight:700;"><i class="fa-solid fa-tag mr-1"></i>Diskon Promo</span>
                            <strong style="color:#059669;" id="summaryDiscount">−Rp 0</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;">
                            <span style="color:#64748b;">Biaya Admin ({{ $taxPercent }}%)</span>
                            <strong style="color:#374151;" id="summaryTax">Rp 0</strong>
                        </div>
                        <div style="display:none;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;" id="ppnRow">
                            <span style="color:#64748b;">PPN {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }}%</span>
                            <strong style="color:#374151;" id="summaryPpn">Rp 0</strong>
                        </div>
                        <div style="display:none;justify-content:space-between;font-size:11px;margin-bottom:6px;align-items:center;" id="cashbackRow">
                            <span style="color:#059669;font-weight:700;"><i class="fa-solid fa-wallet mr-1"></i>Cashback Dipakai</span>
                            <strong style="color:#059669;" id="summaryCashback">−Rp 0</strong>
                        </div>
                        {{-- Total --}}
                        <div style="margin-top:10px;background:linear-gradient(135deg,#012D1D,#0D9488);border-radius:12px;padding:12px 14px;">
                            <span style="font-size:9px;font-weight:800;color:rgba(255,255,255,0.8);text-transform:uppercase;letter-spacing:0.08em;display:block;margin-bottom:2px;">Total Pembayaran</span>
                            <strong style="font-size:1.35rem;font-weight:900;color:#fff;display:block;line-height:1.1;" id="summaryTotal">Rp 0</strong>
                            <span style="font-size:9.5px;color:rgba(255,255,255,0.8);margin-top:2px;display:block;">Sudah termasuk semua biaya</span>
                        </div>
                        {{-- hidden refs --}}
                        <input type="hidden" id="summaryPackageDesc" value="{{ $package->description ?? '' }}">
                    </div>
                </div>
            </div>{{-- end sidebar --}}

        </div>{{-- end grid --}}
    </form>
</div>
</div>

{{-- ============================================================
     JAVASCRIPT — CLEAN SINGLE-FILE, NO DUPLICATES
     ============================================================ --}}
<script>
/* ============================================================
   CONSTANTS & STATE
   ============================================================ */
let packagePrice     = {{ $package->final_price }};
const taxPercent     = {{ $taxPercent }};
const ppnActive      = {{ \App\Domain\Settings\Models\Setting::getValue('ppn_active', 0) ? 'true' : 'false' }};
const ppnPercent     = {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }};
const cashbackBalance= {{ (int)($cashbackBalance ?? 0) }};
const rentalDays     = {{ (int)($package->duration_days ?? 1) }};
const packageType    = '{{ $package->type }}';
const packageTrailId = '{{ $basecamp->trail_id ?? '' }}';
const isBasecampLocked = '{{ $isBasecampFixed ? 1 : 0 }}';
const quotaEndpoint  = '{{ url('/api/v1/basecamps/by-package-type') }}/' + packageType;
let altBasecampCache = {}; // { dateStr: [basecamps] }

let currentStep   = 1;
let currentDiscount = 0;
let rentalTotal   = 0;
let selectedRentalsText = '';

const STATE_KEY = 'gede_checkout_state_v1';
let toastTimer = null;

const groupSizeInput = document.getElementById('group_size');

/* ============================================================
   GROUP SIZE CONTROLS
   ============================================================ */
function incrementGroupSize() {
    const max = parseInt(groupSizeInput.getAttribute('max')) || 15;
    let val = parseInt(groupSizeInput.value) || 1;
    if (val < max) { 
        groupSizeInput.value = ++val; 
        updatePricing(val); 
        groupSizeInput.dispatchEvent(new Event('change'));
        saveCheckoutState(); 
    }
}
function decrementGroupSize() {
    const min = parseInt(groupSizeInput.getAttribute('min')) || 1;
    let val = parseInt(groupSizeInput.value) || 1;
    if (val > min) { 
        groupSizeInput.value = --val; 
        updatePricing(val); 
        groupSizeInput.dispatchEvent(new Event('change'));
        saveCheckoutState(); 
    }
}
groupSizeInput?.addEventListener('input', function() {
    const val = parseInt(this.value);
    if (!isNaN(val)) updatePricing(val);
});
groupSizeInput?.addEventListener('change', function() {
    let val = parseInt(this.value);
    const min = parseInt(this.getAttribute('min')) || 1;
    const max = parseInt(this.getAttribute('max')) || 15;
    if (isNaN(val) || val < min) val = min;
    if (val > max) val = max;
    this.value = val;
    const couponCode = document.getElementById('hiddenCouponCode')?.value;
    if (couponCode) validateAndApplyCoupon(); else updatePricing(val);
});

/* ============================================================
   PRICING
   ============================================================ */
function updatePricing(count) {
    const packageSubtotal = packagePrice * count;
    const subtotal = packageSubtotal + (rentalTotal || 0);
    const discountedSubtotal = Math.max(0, subtotal - currentDiscount);
    const tax = Math.round(discountedSubtotal * (taxPercent / 100));
    let ppn = 0;
    const ppnRowEl = document.getElementById('ppnRow');
    if (ppnActive) {
        ppn = Math.round(discountedSubtotal * (ppnPercent / 100));
        if (ppnRowEl) ppnRowEl.style.display = 'flex';
    } else {
        if (ppnRowEl) ppnRowEl.style.display = 'none';
    }
    const useCashbackEl = document.getElementById('useCashback');
    const useCashback = useCashbackEl?.checked || false;
    const totalBeforeCashback = discountedSubtotal + tax + ppn;
    const cashbackUsed = useCashback ? Math.min(cashbackBalance, totalBeforeCashback) : 0;
    const total = Math.max(0, totalBeforeCashback - cashbackUsed);

    // Sidebar desktop
    const el = (id) => document.getElementById(id);
    if (el('summaryQty')) el('summaryQty').innerText = count;
    if (el('summarySubtotal')) el('summarySubtotal').innerText = 'Rp ' + packageSubtotal.toLocaleString('id-ID');
    if (el('summaryTax')) el('summaryTax').innerText = 'Rp ' + tax.toLocaleString('id-ID');
    if (el('summaryPpn') && ppnActive) el('summaryPpn').innerText = 'Rp ' + ppn.toLocaleString('id-ID');
    const discountRow = el('discountRow');
    if (discountRow) {
        discountRow.style.display = currentDiscount > 0 ? 'flex' : 'none';
        if (currentDiscount > 0 && el('summaryDiscount')) {
            el('summaryDiscount').innerText = '−Rp ' + currentDiscount.toLocaleString('id-ID');
        }
    }

    const cashbackRow = el('cashbackRow');
    if (cashbackRow) {
        cashbackRow.style.display = cashbackUsed > 0 ? 'flex' : 'none';
        if (cashbackUsed > 0 && el('summaryCashback')) el('summaryCashback').innerText = '−Rp ' + cashbackUsed.toLocaleString('id-ID');
    }
    
    if (el('summaryTotal')) el('summaryTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');

    // Mobile (step-4 confirm box)
    if (el('mobileConfirmSubtotal')) el('mobileConfirmSubtotal').innerText = 'Rp ' + packageSubtotal.toLocaleString('id-ID');
    if (el('mobileConfirmTax')) el('mobileConfirmTax').innerText = 'Rp ' + tax.toLocaleString('id-ID');
    if (el('mobileConfirmTotal')) el('mobileConfirmTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
    const mobPpnRow = el('mobileConfirmPpnRow');
    if (mobPpnRow) {
        mobPpnRow.style.display = ppnActive ? 'flex' : 'none';
        if (ppnActive && el('mobileConfirmPpn')) el('mobileConfirmPpn').innerText = 'Rp ' + ppn.toLocaleString('id-ID');
    }
    const mobRentalRow = el('mobileConfirmRentalRow');
    if (mobRentalRow) {
        mobRentalRow.style.display = rentalTotal > 0 ? 'flex' : 'none';
        if (rentalTotal > 0 && el('mobileConfirmRental')) el('mobileConfirmRental').innerText = '+Rp ' + rentalTotal.toLocaleString('id-ID');
    }
    const mobDiscountRow = el('mobileConfirmDiscountRow');
    if (mobDiscountRow) {
        mobDiscountRow.style.display = currentDiscount > 0 ? 'flex' : 'none';
        if (currentDiscount > 0 && el('mobileConfirmDiscount')) el('mobileConfirmDiscount').innerText = '−Rp ' + currentDiscount.toLocaleString('id-ID');
    }
    const mobCashbackRow = el('mobileConfirmCashbackRow');
    if (mobCashbackRow) {
        mobCashbackRow.style.display = cashbackUsed > 0 ? 'flex' : 'none';
        if (cashbackUsed > 0 && el('mobileConfirmCashback')) el('mobileConfirmCashback').innerText = '−Rp ' + cashbackUsed.toLocaleString('id-ID');
    }
}

document.getElementById('useCashback')?.addEventListener('change', function() {
    updatePricing(parseInt(groupSizeInput?.value) || 1);
});

/* ============================================================
   COUPON & PROMO
   ============================================================ */
function applyPromoCode(code) {
    const input = document.getElementById('couponCodeInput');
    if (input) {
        input.value = code;
        validateAndApplyCoupon();
    }
}

async function validateAndApplyCoupon() {
    const input = document.getElementById('couponCodeInput');
    const msg = document.getElementById('couponMessage');
    const code = input.value.trim().toUpperCase();
    if (!code) {
        msg.className = 'text-[10px] text-rose-500 font-semibold mt-1 block';
        msg.innerText = 'Masukkan kode kupon terlebih dahulu.';
        msg.classList.remove('hidden');
        return;
    }
    const count = parseInt(groupSizeInput?.value) || 1;
    const packageSubtotal = packagePrice * count;
    const subtotal = packageSubtotal + (typeof rentalTotal !== 'undefined' ? rentalTotal : 0);
    try {
        const currentPkgId = document.getElementById('hiddenPackageId')?.value || '{{ $package->id ?? '' }}';
        const res = await fetch('{{ route('booking.apply-coupon') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ code, subtotal, package_id: currentPkgId }),
        });
        const textRes = await res.text();
        if (!res.ok) {
            let errorText = 'HTTP ' + res.status;
            try {
                const errData = JSON.parse(textRes);
                errorText = errData.message || textRes;
            } catch (err) {
                errorText = textRes; // could be HTML
            }
            throw new Error(errorText);
        }
        const data = JSON.parse(textRes);
        if (data.success) {
            currentDiscount = parseFloat(data.discount);
            document.getElementById('hiddenCouponCode').value = data.code;
            msg.className = 'text-[10px] text-emerald-600 font-semibold mt-1 block';
            msg.innerText = data.message;
        } else {
            currentDiscount = 0;
            document.getElementById('hiddenCouponCode').value = '';
            msg.className = 'text-[10px] text-rose-500 font-semibold mt-1 block';
            msg.innerText = data.message;
        }
        msg.classList.remove('hidden');
        updatePricing(count);
        saveCheckoutState();
    } catch(e) {
        msg.className = 'text-[10px] text-rose-500 font-semibold mt-1 block';
        msg.innerText = 'Terjadi kesalahan: ' + e.message;
        msg.classList.remove('hidden');
    }
}

/* ============================================================
   BASECAMP RADIO — update sidebar
   ============================================================ */
document.querySelectorAll('input[name="basecamp_id"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        // Clear override when user manually toggles a radio
        selectedAltBasecampIdOverride = null;

        // Highlight selected label, preserving disabled state for full basecamps
        document.querySelectorAll('.bc-radio-label').forEach(label => {
            const r = label.querySelector('input[name="basecamp_id"]');
            if (r && r.disabled) {
                label.style.borderColor = '#fecaca';
                label.style.background = '#fff5f5';
                label.style.opacity = '0.55';
                label.style.pointerEvents = 'none';
            } else {
                label.style.borderColor = '#e2e8f0';
                label.style.background = '#fff';
                label.style.opacity = '1';
                label.style.pointerEvents = 'auto';
            }
        });
        const activeLabel = this.closest('.bc-radio-label');
        if (activeLabel && !this.disabled) {
            activeLabel.style.borderColor = '#059669';
            activeLabel.style.background = '#ecfdf5'; // light emerald background
        }

        if (this.dataset.name) {
            const el = document.getElementById('summaryBasecampName');
            if (el) el.textContent = this.dataset.name;
            const heroBc = document.getElementById('heroBasecampName');
            if (heroBc) heroBc.innerHTML = '<i class="fa-solid fa-campground" style="margin-right:4px;"></i>' + this.dataset.name;
            const cardTitle = document.getElementById('selectedBasecampCardTitle');
            if (cardTitle) cardTitle.textContent = this.dataset.name;
        }
        if (this.dataset.packageName) {
            const el = document.getElementById('summaryPackageName');
            if (el) el.textContent = this.dataset.packageName;
            const heroPkg = document.getElementById('heroPackageName');
            if (heroPkg) heroPkg.innerHTML = '<i class="fa-solid fa-route" style="margin-right:4px;"></i>' + this.dataset.packageName;
        }
        if (this.dataset.packageId) {
            document.getElementById('hiddenPackageId').value = this.dataset.packageId;
        }
        if (this.dataset.packagePrice) {
            const newPrice = parseFloat(this.dataset.packagePrice);
            if (!isNaN(newPrice)) {
                packagePrice = newPrice;
                const el = document.getElementById('summaryPackagePriceLabel');
                if (el) el.textContent = 'Rp ' + newPrice.toLocaleString('id-ID') + '/orang';
                const heroPrice = document.getElementById('heroPackagePrice');
                if (heroPrice) heroPrice.textContent = 'Rp ' + newPrice.toLocaleString('id-ID');
                
                // Filter Promo Cards dynamically based on new basecamp
                const basecampId = this.value;
                const trailId = this.dataset.trailId;
                let visiblePromos = 0;
                document.querySelectorAll('.promo-card').forEach(card => {
                    const cBcId = card.dataset.basecampId;
                    const cTrailId = card.dataset.trailId;
                    let show = true;
                    if (cBcId && cBcId !== basecampId) show = false;
                    if (cTrailId && cTrailId !== trailId) show = false;
                    card.style.display = show ? 'flex' : 'none';
                    if (show) visiblePromos++;
                });
                
                const promoContainer = document.getElementById('promoListContainer');
                if (promoContainer) {
                    promoContainer.style.display = visiblePromos > 0 ? 'block' : 'none';
                }

                const code = document.getElementById('hiddenCouponCode')?.value;
                if (code) {
                    validateAndApplyCoupon().then(() => {
                        if (!document.getElementById('hiddenCouponCode').value) {
                            document.getElementById('couponCodeInput').value = '';
                        }
                    });
                } else {
                    const couponInput = document.getElementById('couponCodeInput');
                    if (couponInput) couponInput.value = '';
                    updatePricing(parseInt(groupSizeInput?.value) || 1);
                }

                renderQuotaInfo();
            }
        }
        resetRentalSelection();
    });
});

/* ============================================================
   RENTAL
   ============================================================ */
const allBasecampRentals = {!! json_encode($basecampRentalsMap) !!};

function renderRentalItemsForBasecamp(basecampId) {
    const container = document.getElementById('rentalItemsContainer');
    const emptyBox = document.getElementById('rentalEmptyState');
    if (!container) return;

    const items = allBasecampRentals[basecampId] || [];
    if (items.length === 0) {
        container.style.display = 'none';
        container.innerHTML = '';
        if (emptyBox) emptyBox.style.display = 'block';
    } else {
        if (emptyBox) emptyBox.style.display = 'none';
        container.style.display = 'grid';
        let html = '';
        items.forEach(function(item) {
            const imgHtml = item.cover_image
                ? `<img src="${item.cover_image}" class="w-10 h-10 object-cover rounded-lg shrink-0 border border-slate-100" alt="${item.name}">`
                : `<i class="fa-solid fa-toolbox text-xl text-emerald-600 shrink-0"></i>`;

            html += `<div class="flex items-center justify-between p-3 border border-slate-200 rounded-xl bg-white gap-2"
                data-rental-id="${item.id}"
                data-price="${item.price_per_day}">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    ${imgHtml}
                    <div class="min-w-0">
                        <strong class="rental-item-name text-xs font-extrabold text-slate-900 block truncate">${item.name}</strong>
                        <p class="text-[11px] font-black text-emerald-700 mt-0.5">Rp ${item.price_per_day.toLocaleString('id-ID')}<span class="font-normal text-slate-400 text-[9px]">/hari</span></p>
                        <p class="text-[9.5px] text-slate-400 mt-0.5">Stok: ${item.stock} pcs</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0 bg-slate-100 p-1 rounded-xl">
                    <button type="button" onclick="decrementRental(${item.id})"
                        class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-emerald-700 flex items-center justify-center text-xs font-black cursor-pointer">−</button>
                    <span id="rental_qty_display_${item.id}" class="min-w-[20px] text-center text-xs font-black text-slate-900 select-none">0</span>
                    <input type="hidden" name="rentals[${item.id}][quantity]" value="0" id="rental_qty_input_${item.id}" class="rental-qty">
                    <input type="hidden" name="rentals[${item.id}][rental_item_id]" value="${item.id}">
                    <button type="button" onclick="incrementRental(${item.id}, ${item.stock})"
                        class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-700 hover:text-emerald-700 flex items-center justify-center text-xs font-black cursor-pointer">+</button>
                </div>
            </div>`;
        });
        container.innerHTML = html;
    }
    calculateRentalTotal();
}

function resetRentalSelection() {
    const bcId = getCurrentBasecampId();
    if (bcId) {
        renderRentalItemsForBasecamp(bcId);
    } else {
        document.querySelectorAll('.rental-qty').forEach(function(input) { input.value = 0; });
        document.querySelectorAll('[id^="rental_qty_display_"]').forEach(function(disp) { disp.innerText = '0'; });
        calculateRentalTotal();
    }
}

function calculateRentalTotal() {
    let total = 0;
    let itemsHtml = '';
    let listText = '';

    document.querySelectorAll('#rentalItemsContainer [data-rental-id]').forEach(function(container) {
        const rentalId = container.dataset.rentalId;
        const input = document.getElementById('rental_qty_input_' + rentalId);
        if (!input) return;
        const qty = parseInt(input.value) || 0;
        const price = parseFloat(container.dataset.price) || 0;
        const nameEl = container.querySelector('.rental-item-name');
        const name = nameEl ? nameEl.innerText.trim() : 'Item';
        const subtotal = qty * price * rentalDays;
        total += subtotal;

        if (qty > 0) {
            container.style.borderColor = '#059669';
            container.style.background = 'rgba(209,250,229,0.15)';
            itemsHtml += `<div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;padding:4px 0;border-bottom:1px solid rgba(167,243,208,0.6);">
                <span style="color:#1e293b;"><i class="fa-solid fa-check-circle" style="color:#059669;margin-right:4px;font-size:10px;"></i>${name} (${qty}×)</span>
                <strong style="color:#065f46;">Rp ${subtotal.toLocaleString('id-ID')}</strong>
            </div>`;
            listText += `${name} (${qty}×), `;
        } else {
            container.style.borderColor = '#e2e8f0';
            container.style.background = '#fff';
        }
    });

    rentalTotal = total;
    selectedRentalsText = listText.replace(/, $/, '');

    // Update rental block inside step-3
    const rentalBlock = document.getElementById('rentalSummaryBlock');
    const rentalDisplay = document.getElementById('rentalTotalDisplay');
    const rentalInput = document.getElementById('rentalTotalInput');
    if (rentalBlock) rentalBlock.classList.toggle('hidden', total === 0);
    if (rentalDisplay) rentalDisplay.innerText = 'Rp ' + total.toLocaleString('id-ID');
    if (rentalInput) rentalInput.value = total;

    // Update sidebar
    const rentalSummaryRow = document.getElementById('rentalSummaryRow');
    const summaryRental = document.getElementById('summaryRental');
    if (rentalSummaryRow) rentalSummaryRow.style.display = total > 0 ? 'flex' : 'none';
    if (summaryRental && total > 0) summaryRental.innerText = '+Rp ' + total.toLocaleString('id-ID');

    // Update detail inside sidebar
    const detailContainer = document.getElementById('summaryRentalItemsDetail');
    if (detailContainer) {
        detailContainer.innerHTML = itemsHtml;
        detailContainer.style.display = total > 0 ? 'block' : 'none';
    }

    updatePricing(parseInt(groupSizeInput?.value) || 1);
}

function incrementRental(rentalId, maxStock) {
    const input = document.getElementById('rental_qty_input_' + rentalId);
    const display = document.getElementById('rental_qty_display_' + rentalId);
    if (!input) return;
    let val = parseInt(input.value) || 0;
    if (val < maxStock) {
        input.value = ++val;
        if (display) display.innerText = val;
        calculateRentalTotal();
        saveCheckoutState();
    }
}
function decrementRental(rentalId) {
    const input = document.getElementById('rental_qty_input_' + rentalId);
    const display = document.getElementById('rental_qty_display_' + rentalId);
    if (!input) return;
    let val = parseInt(input.value) || 0;
    if (val > 0) {
        input.value = --val;
        if (display) display.innerText = val;
        calculateRentalTotal();
        saveCheckoutState();
    }
}

/* ============================================================
   MEMBER FORM RENDERING
   ============================================================ */
function renderMemberForms(count) {
    const container = document.getElementById('membersContainer');
    if (!container) return;
    container.innerHTML = '';

    // Leader form
    container.insertAdjacentHTML('beforeend', `
        <div class="co-leader-card">
            <h3 style="font-size:13px;font-weight:900;color:#065f46;margin:0 0 12px;display:flex;align-items:center;gap:6px;">
                <i class="fa-solid fa-crown" style="color:#059669;"></i> Identitas Ketua Kelompok
            </h3>
            <div class="co-grid-2">
                <div>
                    <label class="co-label">Nama Lengkap</label>
                    <input type="text" name="members[0][name]" required class="co-input"
                        placeholder="Nama Lengkap Ketua"
                        value="{{ old('members.0.name', Auth::user()->name ?? '') }}">
                </div>
                <div>
                    <label class="co-label">NIK (KTP, 16 Digit)</label>
                    <input type="text" name="members[0][nik]" required
                        inputmode="numeric" maxlength="16" minlength="16"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                        class="co-input" placeholder="NIK 16 Digit"
                        value="{{ old('members.0.nik', Auth::user()->nik ?? '') }}">
                </div>
                <div>
                    <label class="co-label">Jenis Kelamin</label>
                    <select name="members[0][gender]" required class="co-input">
                        <option value="male" {{ old('members.0.gender','male')==='male'?'selected':'' }}>Laki-laki</option>
                        <option value="female" {{ old('members.0.gender','male')==='female'?'selected':'' }}>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="co-label">No. Telepon</label>
                    <input type="text" name="members[0][phone]" required
                        inputmode="numeric" maxlength="14"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                        class="co-input" placeholder="08xxxxxxxxxx"
                        value="{{ old('members.0.phone', Auth::user()->phone ?? '') }}">
                </div>
                <div style="grid-column:1/-1;">
                    <label class="co-label">Alamat Lengkap</label>
                    <input type="text" name="members[0][address]" required class="co-input"
                        placeholder="Alamat asal ketua kelompok"
                        value="{{ old('members.0.address', Auth::user()->address ?? '') }}">
                </div>
            </div>
            <div style="border-top:1px solid #e2e8f0;margin-top:12px;padding-top:12px;">
                <span style="font-size:9.5px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;display:block;margin-bottom:10px;">Kontak Darurat (Keluarga Terdekat)</span>
                <div class="co-grid-3">
                    <div>
                        <label class="co-label">Nama Kontak</label>
                        <input type="text" name="members[0][emergency_contact_name]" required class="co-input"
                            placeholder="Nama Orang Tua/Kerabat"
                            value="{{ old('members.0.emergency_contact_name', Auth::user()->emergency_contact_name ?? '') }}">
                    </div>
                    <div>
                        <label class="co-label">No. Telp Darurat</label>
                        <input type="text" name="members[0][emergency_contact_phone]" required
                            inputmode="numeric" maxlength="14"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            class="co-input" placeholder="08xxxxxxxxxx"
                            value="{{ old('members.0.emergency_contact_phone', Auth::user()->emergency_contact_phone ?? '') }}">
                    </div>
                    <div>
                        <label class="co-label">Hubungan</label>
                        <input type="text" name="members[0][emergency_contact_relation]" required class="co-input"
                            placeholder="Orang Tua / Saudara"
                            value="{{ old('members.0.emergency_contact_relation', Auth::user()->emergency_contact_relation ?? '') }}">
                    </div>
                </div>
            </div>
            <div style="border-top:1px solid #e2e8f0;margin-top:12px;padding-top:12px;" class="co-grid-2">
                <div>
                    <label class="co-label">Foto KTP/KIA ${document.getElementById('checkoutForm')?.dataset.hasKtp === '1' ? '<span style="color:#059669;font-weight:700;">(✓ Tersimpan di Profil)</span>' : '<span style="color:#dc2626;">(Wajib)</span>'}</label>
                    <input type="file" name="members[0][ktp]" accept="image/*" ${document.getElementById('checkoutForm')?.dataset.hasKtp === '1' ? '' : 'required'} onchange="previewImage(this,'preview_ktp')"
                        class="co-file-input">
                    <img id="preview_ktp" class="hidden mt-2 h-24 rounded-lg border object-cover" src="">
                </div>
                <div>
                    <label class="co-label">Surat Sehat <span style="color:#94a3b8;font-weight:400;">(Opsional)</span></label>
                    <input type="file" name="members[0][health_certificate]" accept="image/*" onchange="previewImage(this,'preview_health')"
                        class="co-file-input">
                    <img id="preview_health" class="hidden mt-2 h-24 rounded-lg border object-cover" src="">
                </div>
            </div>
        </div>
    `);

    updatePricing(count);
}

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (!preview) return;
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => { preview.src = e.target.result; preview.classList.remove('hidden'); };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = ''; preview.classList.add('hidden');
    }
}

/* ============================================================
   MULTI-STEP WIZARD
   ============================================================ */
function showStep(step) {
    for (let i = 1; i <= 3; i++) {
        const el = document.getElementById('step-' + i + '-container');
        if (el) el.classList.add('hidden');
    }
    const active = document.getElementById('step-' + step + '-container');
    if (active) active.classList.remove('hidden');
    currentStep = step;
    updateProgressBar(step);
    if (step === 3) populateConfirmData();
    saveCheckoutState();
    document.getElementById('checkoutForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function nextStep() {
    if (validateCurrentStep()) showStep(currentStep + 1);
}
function prevStep() {
    if (currentStep > 1) showStep(currentStep - 1);
}
function goToStepHeader(targetStep) {
    if (targetStep === currentStep) return;
    if (targetStep < currentStep) {
        showStep(targetStep);
    } else {
        if (validateCurrentStep()) showStep(targetStep);
    }
}

function validateCurrentStep(stepToValidate) {
    const step = stepToValidate || currentStep;
    if (step === 1) {
        const dateEl = document.getElementById('check_in_date');
        if (!dateEl?.value) { showToast('Pilih tanggal pendakian terlebih dahulu.'); dateEl?.focus(); return false; }
        const fixedBc = document.querySelector('input[name="basecamp_id"][type="hidden"]');
        if (!fixedBc) {
            const checkedBc = document.querySelector('input[name="basecamp_id"]:checked');
            if (!checkedBc) { showToast('Pilih basecamp kedatangan terlebih dahulu.'); return false; }
        }

        // Validasi ketersediaan kuota sebelum lanjut ke langkah berikutnya
        const dateStr = getQuotaDate();
        if (dateStr) {
            const bcId = getCurrentBasecampId();
            const groupSize = getQuotaGroupSize();
            const list = altBasecampCache[dateStr];
            const bc = Array.isArray(list) ? list.find(function (b) { return String(b.id) === String(bcId); }) : null;
            if (bc && bc.quota) {
                const available = parseInt(bc.quota.available, 10);
                if (bc.quota.has_quota === true && available < groupSize) {
                    showToast('Kuota tidak mencukupi untuk tanggal dan basecamp terpilih.');
                    return false;
                }
            }
        }
    }

    if (step === 2) {
        // Validasi Data Ketua Kelompok di Step 2
        const name = document.querySelector('input[name="members[0][name]"]');
        if (!name?.value.trim()) { showToast('Nama Ketua Kelompok harus diisi.'); if(currentStep !== 2) showStep(2); name?.focus(); return false; }
        const nik = document.querySelector('input[name="members[0][nik]"]');
        if (!nik || nik.value.length !== 16) { showToast('NIK harus 16 digit.'); if(currentStep !== 2) showStep(2); nik?.focus(); return false; }
        const phone = document.querySelector('input[name="members[0][phone]"]');
        if (!phone || phone.value.length < 10) { showToast('Nomor telepon minimal 10 digit.'); if(currentStep !== 2) showStep(2); phone?.focus(); return false; }
        const address = document.querySelector('input[name="members[0][address]"]');
        if (!address?.value.trim()) { showToast('Alamat harus diisi.'); if(currentStep !== 2) showStep(2); address?.focus(); return false; }
        const ecName = document.querySelector('input[name="members[0][emergency_contact_name]"]');
        if (!ecName?.value.trim()) { showToast('Nama Kontak Darurat harus diisi.'); if(currentStep !== 2) showStep(2); ecName?.focus(); return false; }
        const ecPhone = document.querySelector('input[name="members[0][emergency_contact_phone]"]');
        if (!ecPhone || ecPhone.value.length < 9) { showToast('No. Telepon Darurat harus diisi.'); if(currentStep !== 2) showStep(2); ecPhone?.focus(); return false; }
        const ecRel = document.querySelector('input[name="members[0][emergency_contact_relation]"]');
        if (!ecRel?.value.trim()) { showToast('Hubungan Kontak Darurat harus diisi.'); if(currentStep !== 2) showStep(2); ecRel?.focus(); return false; }

        const userHasKtp = document.getElementById('checkoutForm')?.dataset.hasKtp === '1';
        const ktpInput = document.querySelector('input[name="members[0][ktp]"]');
        if (!userHasKtp && (!ktpInput || !ktpInput.files || ktpInput.files.length === 0)) {
            showToast('Harap unggah foto KTP/KIA Ketua Kelompok.'); if(currentStep !== 2) showStep(2); ktpInput?.focus(); return false;
        }
    }
    return true;
}

function populateConfirmData() {
    // Basecamp name
    let bcName = '';
    const fixedBc = document.querySelector('input[name="basecamp_id"][type="hidden"]');
    if (fixedBc) {
        bcName = document.getElementById('summaryBasecampName')?.textContent.trim() || '';
    } else {
        const checked = document.querySelector('input[name="basecamp_id"]:checked');
        if (checked) bcName = checked.dataset.name || '';
    }
    const cbEl = document.getElementById('confirmBasecamp'); if (cbEl) cbEl.textContent = bcName || '—';

    const dateVal = document.getElementById('check_in_date')?.value;
    const cdEl = document.getElementById('confirmDate');
    if (cdEl) {
        if (dateVal) {
            cdEl.textContent = new Date(dateVal).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' });
        } else { cdEl.textContent = '—'; }
    }

    const qty = document.getElementById('group_size')?.value || '—';
    const cqEl = document.getElementById('confirmQty'); if (cqEl) cqEl.textContent = qty + ' Orang';

    const nameEl = document.querySelector('input[name="members[0][name]"]');
    const clEl = document.getElementById('confirmLeader'); if (clEl) clEl.textContent = nameEl?.value || '—';

    const nikEl = document.querySelector('input[name="members[0][nik]"]');
    const cnEl = document.getElementById('confirmNik'); if (cnEl) cnEl.textContent = nikEl?.value || '—';

    const crRow = document.getElementById('confirmRentalsRow');
    const crList = document.getElementById('confirmRentalsList');
    if (crRow && crList) {
        if (selectedRentalsText) {
            crRow.style.display = 'block';
            crList.textContent = selectedRentalsText;
        } else {
            crRow.style.display = 'none';
        }
    }
}

/* ============================================================
   PROGRESS BAR
   ============================================================ */
function updateProgressBar(wizardStep) {
    const DONE   = 'width:26px;height:26px;border-radius:50%;background:#0D9488;color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;';
    const ACTIVE = 'width:26px;height:26px;border-radius:50%;background:#10B981;color:#fff;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;box-shadow:0 0 10px rgba(16,185,129,0.4);';
    const IDLE   = 'width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,0.15);color:rgba(255,255,255,0.6);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;';
    const CHECK  = '<i class="fa-solid fa-check" style="font-size:10px;"></i>';

    function setStep(n, state) {
        const badge = document.getElementById('progress-badge-' + n);
        const text  = document.getElementById('progress-text-'  + n);
        if (badge) {
            badge.setAttribute('style', state === 'done' ? DONE : state === 'active' ? ACTIVE : IDLE);
            badge.innerHTML = state === 'done' ? CHECK : '' + n;
        }
        if (text) {
            text.style.color = state === 'done' ? '#0D9488' : state === 'active' ? '#34d399' : 'rgba(255,255,255,0.6)';
            text.style.fontWeight = state === 'done' || state === 'active' ? '700' : '600';
        }
        const line = document.getElementById('progress-line-' + n);
        if (line) line.style.background = state === 'done' ? 'rgba(13,148,136,0.6)' : 'rgba(255,255,255,0.15)';
    }

    if (wizardStep === 1) {
        setStep(1,'active'); setStep(2,'idle');   setStep(3,'idle');
    } else if (wizardStep === 2) {
        setStep(1,'done');   setStep(2,'active'); setStep(3,'idle');
    } else if (wizardStep === 3) {
        setStep(1,'done');   setStep(2,'done');   setStep(3,'active');
    }
}

/* ============================================================
   TOAST NOTIFICATION
   ============================================================ */
function showToast(message, type = 'error') {
    let toast = document.getElementById('checkoutToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'checkoutToast';
        toast.setAttribute('role', 'alert');
        document.body.appendChild(toast);
    }
    const isError = type === 'error';
    toast.style.cssText = [
        'position:fixed', 'top:18px', 'left:50%', 'transform:translateX(-50%)',
        'z-index:99999', 'max-width:min(92vw,480px)', 'width:auto',
        'background:' + (isError ? 'linear-gradient(135deg,#dc2626,#b91c1c)' : 'linear-gradient(135deg,#059669,#047857)'),
        'color:#fff', 'font-size:12.5px', 'font-weight:700', 'line-height:1.45',
        'padding:12px 18px', 'border-radius:12px', 'box-shadow:0 10px 30px rgba(0,0,0,0.22)',
        'display:flex', 'align-items:center', 'gap:10px',
        'transition:opacity 0.25s ease, transform 0.25s ease', 'opacity:0', 'pointer-events:none',
        'font-family:inherit'
    ].join(';');
    toast.innerHTML = '<i class="fa-solid ' + (isError ? 'fa-circle-exclamation' : 'fa-circle-check') + '" style="font-size:15px;flex-shrink:0;"></i><span>' + message + '</span>';
    requestAnimationFrame(function() { toast.style.opacity = '1'; toast.style.transform = 'translateX(-50%) translateY(6px)'; });
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(-6px)';
    }, 4000);
}

/* ============================================================
   STATE PERSISTENCE — keep wizard data across page refresh
   ============================================================ */
function saveCheckoutState() {
    const state = {
        step: currentStep,
        package_id: document.getElementById('hiddenPackageId')?.value || '',
        check_in_date: document.getElementById('check_in_date')?.value || '',
        group_size: groupSizeInput?.value || '',
        basecamp_id: getCurrentBasecampId(),
        is_locked: document.querySelector('input[name="is_basecamp_locked"]')?.value || '0',
        member: {},
        notes: document.getElementById('notes')?.value || '',
        coupon_code: document.getElementById('couponCodeInput')?.value || '',
        hidden_coupon: document.getElementById('hiddenCouponCode')?.value || '',
        discount: currentDiscount || 0,
        use_cashback: document.getElementById('useCashback')?.checked || false,
        agree_terms: document.getElementById('agree_terms')?.checked || false,
        rentals: {}
    };
    ['name', 'nik', 'gender', 'phone', 'address', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation'].forEach(function(f) {
        const el = document.querySelector('input[name="members[0][' + f + ']"]') || document.querySelector('select[name="members[0][' + f + ']"]');
        if (el) state.member[f] = el.value;
    });
    const ktpInput = document.querySelector('input[name="members[0][ktp]"]');
    state.member.has_ktp = !!(ktpInput && ktpInput.files && ktpInput.files.length > 0);
    document.querySelectorAll('.rental-qty').forEach(function(inp) {
        state.rentals[inp.id.replace('rental_qty_input_', '')] = inp.value;
    });
    try { sessionStorage.setItem(STATE_KEY, JSON.stringify(state)); } catch (e) {}
}

function restoreCheckoutState() {
    let state = null;
    try { state = JSON.parse(sessionStorage.getItem(STATE_KEY)); } catch (e) { state = null; }
    if (!state) return;
    const currentPackage = document.getElementById('hiddenPackageId')?.value || '';
    if (state.package_id && currentPackage && state.package_id !== currentPackage) {
        try { sessionStorage.removeItem(STATE_KEY); } catch (e) {}
        return;
    }
    currentStep = parseInt(state.step) || 1;
    if (state.check_in_date) { const el = document.getElementById('check_in_date'); if (el) el.value = state.check_in_date; }
    if (state.group_size) { if (groupSizeInput) groupSizeInput.value = state.group_size; }
    if (state.basecamp_id) {
        const radio = document.querySelector('input[name="basecamp_id"][value="' + state.basecamp_id + '"]');
        if (radio) {
            radio.checked = true;
            radio.dispatchEvent(new Event('change'));
        }
    }
    if (state.notes) { const el = document.getElementById('notes'); if (el) el.value = state.notes; }
    if (state.use_cashback) { const el = document.getElementById('useCashback'); if (el) el.checked = true; }
    if (state.agree_terms) { const el = document.getElementById('agree_terms'); if (el) el.checked = true; }
    if (state.coupon_code) { const el = document.getElementById('couponCodeInput'); if (el) el.value = state.coupon_code; }
    if (state.hidden_coupon) { document.getElementById('hiddenCouponCode').value = state.hidden_coupon; }
    currentDiscount = parseFloat(state.discount) || 0;
    Object.keys(state.rentals || {}).forEach(function(id) {
        const inp = document.getElementById('rental_qty_input_' + id);
        const disp = document.getElementById('rental_qty_display_' + id);
        if (inp) { inp.value = state.rentals[id]; if (disp) disp.innerText = state.rentals[id]; }
    });
    if (currentStep >= 2) {
        renderMemberForms(parseInt(groupSizeInput?.value) || 1);
        ['name', 'nik', 'gender', 'phone', 'address', 'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relation'].forEach(function(f) {
            if (!state.member || !state.member[f]) return;
            const el = document.querySelector('input[name="members[0][' + f + ']"]') || document.querySelector('select[name="members[0][' + f + ']"]');
            if (el) el.value = state.member[f];
        });
    }
    calculateRentalTotal();
    if (currentStep >= 3) populateConfirmData();
    updatePricing(parseInt(groupSizeInput?.value) || 1);
    showStep(currentStep);
    const needsKtp = currentStep >= 2 && state.member && state.member.has_ktp;
    showToast(needsKtp
        ? 'Data tersimpan. Pilih ulang foto KTP/KIA, lalu lanjutkan di langkah ' + currentStep + '.'
        : 'Perubahan tersimpan. Anda dikembalikan ke langkah ' + currentStep + '.', 'success');
}

document.getElementById('checkoutForm')?.addEventListener('input', function() {
    if (document.body.dataset.restoring !== '1') saveCheckoutState();
});
document.getElementById('checkoutForm')?.addEventListener('change', function() {
    if (document.body.dataset.restoring !== '1') saveCheckoutState();
});

/* ============================================================
   FORM SUBMIT GUARD
   ============================================================ */
document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
    if (!validateCurrentStep(1) || !validateCurrentStep(2)) {
        e.preventDefault();
        return false;
    }
    const agree = document.getElementById('agree_terms');
    if (agree && !agree.checked) {
        e.preventDefault();
        showToast('Anda harus menyetujui Syarat & Ketentuan pendakian terlebih dahulu.');
        agree.focus();
        return false;
    }
    const btn = this.querySelector('button[type="submit"]');
    if (btn) {
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }
});

/* ============================================================
   QUOTA CHECK + ALTERNATIVE BASECAMPS
   ============================================================ */
altBasecampCache = {!! json_encode($prefilledQuotaCache ?? []) !!};
let quotaCheckInFlight = false;

function getCurrentBasecampId() {
    if (typeof selectedAltBasecampIdOverride !== 'undefined' && selectedAltBasecampIdOverride) {
        return String(selectedAltBasecampIdOverride);
    }
    const lockedInput = document.querySelector('input[name="is_basecamp_locked"]');
    if (lockedInput && lockedInput.value === '1') {
        const lockedBc = document.querySelector('input[name="basecamp_id"]');
        if (lockedBc) return lockedBc.value;
    }
    const checked = document.querySelector('input[name="basecamp_id"]:checked');
    if (checked) return checked.value;
    const hidden = document.querySelector('input[name="basecamp_id"]');
    return hidden ? hidden.value : '{{ $basecamp->id ?? '' }}';
}

function getQuotaGroupSize() {
    return parseInt(groupSizeInput?.value) || 1;
}

function getQuotaDate() {
    let val = document.getElementById('check_in_date')?.value || '';
    if (!val) return '';
    val = val.trim();
    if (val.includes('/')) {
        const p = val.split('/');
        if (p.length === 3) {
            if (p[0].length === 4) return p[0] + '-' + p[1].padStart(2, '0') + '-' + p[2].padStart(2, '0');
            if (p[2].length === 4) return p[2] + '-' + p[1].padStart(2, '0') + '-' + p[0].padStart(2, '0');
        }
    } else if (val.includes('-')) {
        const p = val.split('-');
        if (p.length === 3) {
            if (p[0].length === 4) return val;
            if (p[2].length === 4) return p[2] + '-' + p[1].padStart(2, '0') + '-' + p[0].padStart(2, '0');
        }
    }
    return val;
}

function formatQuotaDateLabel(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length !== 3) return dateStr;
    const monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const m = parseInt(parts[1], 10) - 1;
    return parts[2] + ' ' + (monthNames[m] || parts[1]) + ' ' + parts[0];
}

function updateBasecampRadiosQuota() {
    const dateStr = getQuotaDate();
    const groupSize = Math.max(1, getQuotaGroupSize());
    const list = altBasecampCache[dateStr];
    if (!dateStr || !Array.isArray(list)) return;

    document.querySelectorAll('input[name="basecamp_id"][type="radio"]').forEach(function (radio) {
        const bcId = radio.value;
        const label = radio.closest('.bc-radio-label');
        const bc = list.find(function (b) { return String(b.id) === String(bcId); });

        const badgeEl = label ? label.querySelector('.bc-quota-badge') : null;
        const statusNote = label ? label.querySelector('.bc-status-note') : null;

        const resetLabelStyle = function () {
            if (!label) return;
            label.style.opacity = '1';
            label.style.cursor = 'pointer';
            label.style.pointerEvents = 'auto';
            label.style.borderColor = '#e2e8f0';
            label.style.background = '#fff';
            label.style.boxShadow = 'none';
        };

        if (label) {
            label.style.transition = 'all 0.2s ease';
            label.style.borderRadius = '12px';
            label.style.pointerEvents = 'auto';
            label.style.cursor = 'pointer';
            label.style.opacity = '1';
            resetLabelStyle();
        }

        radio.disabled = false;
        radio.setAttribute('aria-disabled', 'false');

        if (badgeEl) {
            badgeEl.textContent = 'Cek kuota';
            badgeEl.style.background = '#eff6ff';
            badgeEl.style.color = '#1d4ed8';
            badgeEl.style.border = '1px solid #bfdbfe';
        }

        if (statusNote) {
            statusNote.textContent = 'Status kuota belum diperbarui.';
            statusNote.style.color = '#1d4ed8';
            statusNote.style.display = 'block';
        }

        if (bc && bc.quota) {
            const available = parseInt(bc.quota.available, 10);
            const isFull = bc.quota.has_quota === true && available <= 0;
            const isInsufficient = bc.quota.has_quota === true && available > 0 && available < groupSize;

            if (isFull || isInsufficient) {
                radio.disabled = true;
                radio.setAttribute('aria-disabled', 'true');
                if (label) {
                    label.style.opacity = '0.72';
                    label.style.cursor = 'not-allowed';
                    label.style.pointerEvents = 'none';
                    label.style.borderColor = '#fecaca';
                    label.style.background = '#fff5f5';
                    label.style.boxShadow = 'inset 0 0 0 1px rgba(239, 68, 68, 0.08)';
                }
                if (badgeEl) {
                    badgeEl.style.background = '#fef2f2';
                    badgeEl.style.color = '#dc2626';
                    badgeEl.style.border = '1px solid #fecaca';
                    badgeEl.textContent = isFull ? 'Kuota Penuh (0 slot)' : ('Sisa ' + available + ' slot (Kurang)');
                }
                if (statusNote) {
                    statusNote.textContent = isFull ? 'Tersedia 0 slot untuk rombongan ini.' : 'Kuota belum cukup untuk rombongan ini.';
                    statusNote.style.color = '#b91c1c';
                    statusNote.style.display = 'block';
                } else if (label) {
                    const note = document.createElement('div');
                    note.className = 'bc-status-note';
                    note.style.cssText = 'margin-top:4px;font-size:10px;font-weight:700;line-height:1.35;color:#b91c1c;';
                    note.textContent = isFull ? 'Tersedia 0 slot untuk rombongan ini.' : 'Kuota belum cukup untuk rombongan ini.';
                    const infoDiv = label.querySelector('div');
                    if (infoDiv) infoDiv.appendChild(note);
                }
                return;
            }

            radio.disabled = false;
            radio.setAttribute('aria-disabled', 'false');
            if (label) {
                if (radio.checked) {
                    label.style.borderColor = '#059669';
                    label.style.background = '#ecfdf5';
                    label.style.boxShadow = '0 8px 18px rgba(5, 150, 105, 0.08)';
                } else {
                    resetLabelStyle();
                }
            }

            if (badgeEl) {
                badgeEl.style.background = '#f0fdf4';
                badgeEl.style.color = '#166534';
                badgeEl.style.border = '1px solid #bbf7d0';
                badgeEl.textContent = 'Sisa ' + available + ' slot';
            }

            if (statusNote) {
                statusNote.textContent = 'Cukup untuk rombongan Anda.';
                statusNote.style.color = '#166534';
                statusNote.style.display = 'block';
            } else if (label) {
                const note = document.createElement('div');
                note.className = 'bc-status-note';
                note.style.cssText = 'margin-top:4px;font-size:10px;font-weight:700;line-height:1.35;color:#166534;';
                note.textContent = 'Cukup untuk rombongan Anda.';
                const infoDiv = label.querySelector('div');
                if (infoDiv) infoDiv.appendChild(note);
            }
            return;
        }

        radio.disabled = false;
        radio.setAttribute('aria-disabled', 'false');
        if (label) {
            if (radio.checked) {
                label.style.borderColor = '#059669';
                label.style.background = '#ecfdf5';
            } else {
                resetLabelStyle();
            }
        }

        if (badgeEl) {
            badgeEl.style.background = '#eff6ff';
            badgeEl.style.color = '#1d4ed8';
            badgeEl.style.border = '1px solid #bfdbfe';
            badgeEl.textContent = 'Cek kuota';
        }
        if (statusNote) {
            statusNote.textContent = 'Status kuota belum diperbarui.';
            statusNote.style.color = '#1d4ed8';
            statusNote.style.display = 'block';
        } else if (label) {
            const note = document.createElement('div');
            note.className = 'bc-status-note';
            note.style.cssText = 'margin-top:4px;font-size:10px;font-weight:700;line-height:1.35;color:#1d4ed8;';
            note.textContent = 'Status kuota belum diperbarui.';
            const infoDiv = label.querySelector('div');
            if (infoDiv) infoDiv.appendChild(note);
        }
    });
}

function clearCheckoutState() {
    try {
        sessionStorage.removeItem(STATE_KEY);
    } catch (e) {}
}

function updateStep1Button(isBlocked) {
    const btn = document.getElementById('step1NextBtn');
    if (!btn) return;

    if (isBlocked) {
        btn.innerHTML = '<i class="fa-solid fa-arrow-left" style="font-size:11px;margin-right:6px;"></i> Pilih Basecamp Lain';
        btn.style.background = 'linear-gradient(135deg, #dc2626 0%, #991b1b 100%)';
        btn.style.boxShadow = '0 4px 12px rgba(220, 38, 38, 0.3)';
        btn.onclick = function() {
            clearCheckoutState();
            window.location.href = '{{ route('public.basecamps.index') }}';
        };
    } else {
        btn.innerHTML = 'Lanjut ke Data Ketua <i class="fa-solid fa-arrow-right" style="font-size:11px;margin-left:6px;"></i>';
        btn.style.background = '';
        btn.style.boxShadow = '';
        btn.onclick = function() {
            nextStep();
        };
    }
}

function selectAltBasecamp(id) {
    id = String(id);
    selectedAltBasecampIdOverride = id;

    var pickedBcName = '';

    // Update all basecamp_id inputs (hidden or radio) and unlock basecamp
    var inputs = document.querySelectorAll('input[name="basecamp_id"]');
    inputs.forEach(function (inp) {
        if (inp.type === 'hidden') {
            inp.value = id;
        }
    });
    var lockedInput = document.querySelector('input[name="is_basecamp_locked"]');
    if (lockedInput) {
        lockedInput.value = '0';
    }

    // 1. Check if radio button exists in DOM
    var radio = document.querySelector('input[name="basecamp_id"][type="radio"][value="' + id + '"]');
    if (radio) {
        pickedBcName = radio.dataset.name || '';
        radio.disabled = false;
        radio.setAttribute('aria-disabled', 'false');

        document.querySelectorAll('input[name="basecamp_id"][type="radio"]').forEach(function (item) {
            item.checked = false;
        });

        radio.checked = true;

        const label = radio.closest('.bc-radio-label');
        if (label) {
            label.style.pointerEvents = 'auto';
            label.style.cursor = 'pointer';
            label.style.opacity = '1';
            label.style.borderColor = '#059669';
            label.style.background = '#ecfdf5';
        }

        radio.dispatchEvent(new Event('change', { bubbles: true }));
    } else {
        // 2. If radio does not exist (single basecamp mode / $isBasecampFixed), update UI headers & summary
        const dateStr = getQuotaDate();
        const list = altBasecampCache[dateStr];
        const bc = Array.isArray(list) ? list.find(function (b) { return String(b.id) === id; }) : null;

        if (bc) {
            pickedBcName = bc.name || '';
            var titleEl = document.getElementById('selectedBasecampTitle');
            if (titleEl) titleEl.textContent = bc.name;

            var heroBc = document.getElementById('heroBasecampName');
            if (heroBc) heroBc.innerHTML = '<i class="fa-solid fa-campground" style="margin-right:4px;"></i>' + bc.name;

            var summaryBc = document.getElementById('summaryBasecampName');
            if (summaryBc) summaryBc.textContent = bc.name;

            var cardTitle = document.getElementById('selectedBasecampCardTitle');
            if (cardTitle) cardTitle.textContent = bc.name;

            var cardTrail = document.getElementById('selectedBasecampCardTrail');
            if (cardTrail && bc.trail && bc.trail.name) cardTrail.textContent = bc.trail.name;

            // Update Package ID & Price from alt basecamp's package list
            var pkg = (Array.isArray(bc.packages) && bc.packages.length > 0) ? bc.packages[0] : null;
            if (pkg) {
                var hiddenPkg = document.getElementById('hiddenPackageId');
                if (hiddenPkg) hiddenPkg.value = pkg.id;

                var newPrice = parseFloat(pkg.final_price || pkg.price);
                if (!isNaN(newPrice)) {
                    packagePrice = newPrice;
                    var summaryPkgPrice = document.getElementById('summaryPackagePriceLabel');
                    if (summaryPkgPrice) summaryPkgPrice.textContent = 'Rp ' + newPrice.toLocaleString('id-ID') + '/orang';

                    var heroPrice = document.getElementById('heroPackagePrice');
                    if (heroPrice) heroPrice.textContent = 'Rp ' + newPrice.toLocaleString('id-ID');
                }

                if (pkg.name) {
                    var summaryPkgName = document.getElementById('summaryPackageName');
                    if (summaryPkgName) summaryPkgName.textContent = pkg.name;

                    var heroPkgName = document.getElementById('heroPackageName');
                    if (heroPkgName) heroPkgName.innerHTML = '<i class="fa-solid fa-route" style="margin-right:4px;"></i>' + pkg.name;
                }
            }

            // Filter Promo Cards for new basecamp
            var basecampId = String(bc.id);
            var trailId = bc.trail_id || (bc.trail ? bc.trail.id : null);
            var visiblePromos = 0;
            document.querySelectorAll('.promo-card').forEach(function (card) {
                var cBcId = card.dataset.basecampId;
                var cTrailId = card.dataset.trailId;
                var show = true;
                if (cBcId && String(cBcId) !== basecampId) show = false;
                if (cTrailId && String(cTrailId) !== String(trailId)) show = false;
                card.style.display = show ? 'flex' : 'none';
                if (show) visiblePromos++;
            });
            var promoContainer = document.getElementById('promoListContainer');
            if (promoContainer) {
                promoContainer.style.display = visiblePromos > 0 ? 'block' : 'none';
            }

            // Reset rental selection for new basecamp
            if (typeof resetRentalSelection === 'function') resetRentalSelection();

            // Recalculate total payment
            updatePricing(parseInt(groupSizeInput?.value) || 1);
        }
    }

    setTimeout(function () {
        renderQuotaInfo();
        if (typeof saveCheckoutState === 'function') saveCheckoutState();
        showToast('Basecamp diganti ke ' + (pickedBcName || 'basecamp baru') + ' — kuota mencukupi untuk rombongan Anda.', 'success');
    }, 0);
}

function renderAltBasecampRecommendations(list, currentId, groupSize) {
    var box = document.getElementById('quotaInfoBox');
    if (!box) return;

    var alternatives = (Array.isArray(list) ? list : []).filter(function(b) {
        return String(b.id) !== String(currentId) && b.quota && b.quota.has_quota === true && parseInt(b.quota.available, 10) >= groupSize;
    });

    var wrap = document.createElement('div');
    wrap.style.cssText = 'margin-top:10px;padding-top:8px;border-top:1px dashed rgba(0,0,0,0.12);width:100%;box-sizing:border-box;';

    if (alternatives.length > 0) {
        var header = document.createElement('div');
        header.style.cssText = 'font-size:11px;font-weight:800;color:#065f46;margin-bottom:6px;';
        header.textContent = 'Basecamp lain yang masih tersedia di tanggal ini:';
        wrap.appendChild(header);

        alternatives.forEach(function(b) {
            var av = parseInt(b.quota.available, 10);
            var row = document.createElement('button');
            row.type = 'button';
            row.style.cssText = 'width:100%;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;background:#ffffff;border:1.5px solid #bbf7d0;border-radius:10px;margin-top:8px;font-size:12px;cursor:pointer;color:#0f172a;text-align:left;transition:all 0.2s ease;box-shadow:0 2px 8px rgba(0,0,0,0.04);pointer-events:auto;position:relative;z-index:5;';

            row.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                selectAltBasecamp(b.id);
            });
            row.onmouseover = function () { this.style.transform = 'translateY(-1px)'; this.style.boxShadow = '0 6px 14px rgba(22,163,74,0.15)'; this.style.borderColor = '#86efac'; };
            row.onmouseout = function () { this.style.transform = 'none'; this.style.boxShadow = '0 2px 8px rgba(0,0,0,0.04)'; this.style.borderColor = '#bbf7d0'; };

            var left = document.createElement('span');
            left.style.cssText = 'display:flex;align-items:center;gap:10px;flex:1;min-width:0;';

            var dot = document.createElement('span');
            dot.style.cssText = 'width:10px;height:10px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34, 197, 94, 0.14);flex-shrink:0;';

            var meta = document.createElement('span');
            meta.style.cssText = 'display:flex;flex-direction:column;gap:2px;min-width:0;';

            var nameStrong = document.createElement('strong');
            nameStrong.style.cssText = 'color:#065f46;font-size:12.5px;font-weight:900;line-height:1.35;word-break:break-word;';
            var trailText = (b.trail && b.trail.name) ? ' (' + b.trail.name + ')' : '';
            nameStrong.textContent = (b.name || 'Basecamp') + trailText;

            var slotSpan = document.createElement('span');
            slotSpan.style.cssText = 'color:#475569;font-size:10.5px;line-height:1.35;font-weight:700;';
            slotSpan.textContent = 'Sisa kuota: ' + av + ' orang';

            meta.appendChild(nameStrong);
            meta.appendChild(slotSpan);
            left.appendChild(dot);
            left.appendChild(meta);

            var right = document.createElement('span');
            right.style.cssText = 'display:flex;align-items:center;gap:6px;flex-shrink:0;margin-left:8px;';

            var countBadge = document.createElement('span');
            countBadge.style.cssText = 'font-size:10px;font-weight:800;background:#dcfce7;color:#15803d;padding:5px 8px;border-radius:9999px;border:1px solid #bbf7d0;white-space:nowrap;';
            countBadge.textContent = av + ' slot';

            var pick = document.createElement('span');
            pick.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;background:linear-gradient(135deg,#16a34a 0%,#15803d 100%);color:#fff;padding:6px 11px;border-radius:9999px;white-space:nowrap;box-shadow:0 4px 10px rgba(22,163,74,0.22);';
            pick.textContent = 'Pilih';

            right.appendChild(countBadge);
            right.appendChild(pick);
            row.appendChild(left);
            row.appendChild(right);
            wrap.appendChild(row);
        });
    } else {
        var card = document.createElement('div');
        card.style.cssText = 'padding:10px 12px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;margin-top:6px;';

        var title = document.createElement('div');
        title.style.cssText = 'font-size:11px;font-weight:800;color:#065f46;margin-bottom:4px;';
        title.textContent = 'Tidak ada alternatif di jalur ini';

        var note = document.createElement('div');
        note.style.cssText = 'font-size:11px;line-height:1.5;color:#047857;';
        note.textContent = 'Tidak ada basecamp lain di jalur ini yang memiliki kuota cukup untuk ' + groupSize + ' pendaki. Silakan coba pilih tanggal pendakian atau jenis paket lain.';

        var actionWrap = document.createElement('div');
        actionWrap.style.cssText = 'margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;';

        var backBtn = document.createElement('button');
        backBtn.type = 'button';
        backBtn.style.cssText = 'padding:7px 10px;border-radius:8px;border:1px solid #86efac;background:#f0fdf4;color:#065f46;font-weight:700;font-size:11px;cursor:pointer;';
        backBtn.textContent = 'Kembali ke Daftar Basecamp';
        backBtn.onclick = function (e) {
            e.preventDefault();
            clearCheckoutState();
            window.location.href = '{{ route('public.basecamps.index') }}';
        };

        actionWrap.appendChild(backBtn);
        card.appendChild(title);
        card.appendChild(note);
        card.appendChild(actionWrap);
        wrap.appendChild(card);
    }

    box.appendChild(wrap);
}

function renderQuotaInfo() {
    updateBasecampRadiosQuota();

    const dateStr = getQuotaDate();
    const box = document.getElementById('quotaInfoBox');
    if (!box) return;
    if (!dateStr) {
        box.style.display = 'none';
        box.innerHTML = '';
        updateStep1Button(false);
        return;
    }

    const bcId = getCurrentBasecampId();
    const groupSize = getQuotaGroupSize();
    const list = altBasecampCache[dateStr];
    const bc = Array.isArray(list) ? list.find(function (b) { return String(b.id) === String(bcId); }) : null;

    if (!bc || !bc.quota) {
        box.style.display = 'block';
        box.className = 'quota-info err';
        box.innerHTML = '<div style="display:flex;align-items:flex-start;gap:10px;"><i class="fa-solid fa-circle-exclamation qi-icon"></i><div class="qi-content"><div class="qi-title">Status Kuota Belum Dimuat</div><div class="qi-message">Informasi kuota untuk tanggal ' + formatQuotaDateLabel(dateStr) + ' belum dapat dibaca. Klik tombol di bawah untuk memuat ulang.</div><button type="button" onclick="delete altBasecampCache[\'' + dateStr + '\']; checkQuota();" style="margin-top:8px;padding:5px 12px;background:#dc2626;color:#fff;border:none;border-radius:6px;font-size:11px;font-weight:700;cursor:pointer;">Muat Ulang Kuota</button></div></div>';
        updateStep1Button(true);
        return;
    }

    const quota = bc.quota;
    const available = parseInt(quota.available, 10);
    const limit = parseInt(quota.quota_limit, 10);
    const isFull = quota.has_quota === true && available <= 0;
    const isInsufficient = quota.has_quota === true && available > 0 && available < groupSize;

    let cls = 'quota-info ok';
    let icon = 'fa-circle-check';
    let title = 'Kuota Tersedia';
    let msg = 'Kuota tersedia: ' + available + ' dari ' + limit + ' slot untuk ' + formatQuotaDateLabel(dateStr) + '. Silakan lanjutkan pendaftaran.';
    let isBlocked = false;

    if (isFull) {
        cls = 'quota-info err';
        icon = 'fa-circle-xmark';
        title = 'Kuota Penuh';
        msg = 'Kuota penuh untuk ' + formatQuotaDateLabel(dateStr) + '. Silakan pilih basecamp lain di bawah atau ubah tanggal pendakian.';
        isBlocked = true;
    } else if (isInsufficient) {
        cls = 'quota-info err';
        icon = 'fa-circle-exclamation';
        title = 'Kuota Kurang';
        msg = 'Sisa kuota ' + available + ' pendaki, kurang untuk rombongan Anda (' + groupSize + ' pendaki). Silakan kurangi jumlah peserta, pilih tanggal lain, atau kembali ke daftar basecamp.';
        isBlocked = true;
    } else if (available <= 5) {
        cls = 'quota-info low';
        icon = 'fa-triangle-exclamation';
        title = 'Kuota Menipis';
        msg = 'Sisa kuota tinggal ' + available + ' slot untuk ' + formatQuotaDateLabel(dateStr) + '. Segera selesaikan pendaftaran.';
    }

    box.style.display = 'block';
    box.className = 'quota-info ' + cls;
    box.innerHTML = '<div style="display:flex;align-items:flex-start;gap:10px;"><i class="fa-solid ' + icon + ' qi-icon"></i><div class="qi-content"><div class="qi-title">' + title + '</div><div class="qi-message">' + msg + '</div></div></div>';

    if (isBlocked && (isFull || isInsufficient)) {
        renderAltBasecampRecommendations(list, bcId, groupSize);
    }

    updateStep1Button(isBlocked);
}

async function checkQuota() {
    const dateStr = getQuotaDate();
    const box = document.getElementById('quotaInfoBox');
    if (!box) return;

    if (!dateStr) {
        box.style.display = 'none';
        updateStep1Button(false);
        return;
    }

    if (altBasecampCache[dateStr] && Array.isArray(altBasecampCache[dateStr]) && altBasecampCache[dateStr].length > 0) {
        renderQuotaInfo();
        return;
    }

    if (quotaCheckInFlight) return;
    quotaCheckInFlight = true;
    box.style.display = 'flex';
    box.className = 'quota-info ok';
    box.innerHTML = '<i class="fa-solid fa-spinner fa-spin qi-icon"></i><div>Memeriksa kuota tanggal ' + formatQuotaDateLabel(dateStr) + '...</div>';
    updateStep1Button(true); // Block while loading

    try {
        let url = quotaEndpoint + '?date=' + encodeURIComponent(dateStr) + '&_t=' + new Date().getTime();
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (Array.isArray(json.data) && json.data.length > 0) {
            altBasecampCache[dateStr] = json.data;
        }
        renderQuotaInfo();
    } catch (e) {
        box.style.display = 'block';
        box.className = 'quota-info err';
        box.innerHTML = '<div style="display:flex;align-items:flex-start;gap:10px;"><i class="fa-solid fa-circle-exclamation qi-icon"></i><div class="qi-content"><div class="qi-title">Gagal Memeriksa Kuota</div><div class="qi-message">Terjadi kesalahan koneksi saat memeriksa kuota. Silakan klik muat ulang.</div><button type="button" onclick="checkQuota()" style="margin-top:8px;padding:5px 12px;background:#dc2626;color:#fff;border:none;border-radius:6px;font-size:11px;font-weight:700;cursor:pointer;">Muat Ulang Kuota</button></div></div>';
        updateStep1Button(true);
    } finally {
        quotaCheckInFlight = false;
    }
}

const checkInDateInput = document.getElementById('check_in_date');
if (checkInDateInput) {
    ['change', 'input', 'blur'].forEach(function(evt) {
        checkInDateInput.addEventListener(evt, function () { checkQuota(); saveCheckoutState(); });
    });
}
groupSizeInput?.addEventListener('input', function () { renderQuotaInfo(); });
groupSizeInput?.addEventListener('change', function () { renderQuotaInfo(); });

/* ============================================================
   INIT
   ============================================================ */
renderMemberForms(parseInt(groupSizeInput?.value) || 1);
calculateRentalTotal();
updateProgressBar(1);
checkQuota();

// Trigger change on currently selected basecamp to sync pricing and sidebar
const initialCheckedBasecamp = document.querySelector('input[name="basecamp_id"]:checked');
if (initialCheckedBasecamp) {
    initialCheckedBasecamp.dispatchEvent(new Event('change'));
}

// If server-side errors, jump to correct step (do NOT override old() values)
@if($errors->any())
    @if($errors->has('agree_terms'))
        showStep(3);
    @elseif($errors->hasAny(['rentals', 'rentals.*', 'notes']))
        showStep(2);
    @elseif($errors->hasAny(['members', 'members.*']))
        showStep(1);
    @elseif($errors->has('checkout_error'))
        showStep(1);
    @else
        showStep(1);
    @endif
@else
    // No server errors — restore wizard state from sessionStorage after refresh
    document.body.dataset.restoring = '1';
    restoreCheckoutState();
    document.body.dataset.restoring = '0';
@endif
</script>

@endsection
