@extends('layouts.app')

@section('title', 'Pembayaran Tiket Basecamp - GEDEBOOKING')

@section('content')

<style>
@media (max-width: 1023px) {
    .payment-root-container {
        padding-left: 0 !important;
        padding-right: 0 !important;
        padding-top: 0 !important;
    }
    .payment-header-section {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }
    .payment-flat-card {
        border-radius: 0px !important;
        border-left: none !important;
        border-right: none !important;
        box-shadow: none !important;
        border-color: #f1f5f9 !important;
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }
}
</style>

<div class="payment-root-container w-full max-w-6xl mx-auto px-4 py-4 sm:py-8">
    @php
        $payDone = [1, 2, 3];
        $isPaid = ($booking->status === 'menunggu_konfirmasi' || $booking->status === 'confirmed' || $booking->status === 'lunas');
    @endphp

    <!-- Header & Stepper -->
    <div class="mb-6 payment-header-section">
        <div class="flex items-center justify-between gap-4 flex-wrap mb-4">
            <div>
                <span class="text-xs font-black uppercase tracking-wider text-gede-600 bg-gede-50 px-3 py-1 rounded-full border border-gede-100">
                    <i class="fa-solid fa-file-invoice mr-1"></i> Tagihan {{ $booking->booking_code }}
                </span>
                <h1 class="text-xl sm:text-2xl font-black font-outfit text-slate-800 tracking-tight mt-2">
                    {{ $isPaid ? 'Status Pembayaran Tiket' : 'Pembayaran Tiket Basecamp' }}
                </h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-ticket"></i> Detail Booking
                </a>
            </div>
        </div>

        <x-booking-stepper :currentStep="3" :status="$booking->status" />
    </div>

    @if(session('success'))
        <div class="payment-header-section">
            <x-alert type="success" class="mb-6">{{ session('success') }}</x-alert>
        </div>
    @endif
    @if(session('error'))
        <div class="payment-header-section">
            <x-alert type="error" class="mb-6">{{ session('error') }}</x-alert>
        </div>
    @endif
    @if(session('warning'))
        <div class="payment-header-section">
            <x-alert type="warning" class="mb-6">{{ session('warning') }}</x-alert>
        </div>
    @endif
    @if(session('info'))
        <div class="payment-header-section">
            <x-alert type="info" class="mb-6">{{ session('info') }}</x-alert>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-8">
        
        <!-- Right: Summary Breakdown (Tampil Paling Atas di Mobile HP) -->
        <div class="order-first lg:order-last">
            <div class="payment-flat-card bg-white border border-slate-100 p-4 sm:p-6 shadow-xs space-y-4 lg:sticky lg:top-24 rounded-2xl">
                <div class="border-b border-slate-100 pb-2.5">
                    <h3 class="text-base font-bold font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-gede-600"></i> Rincian Tagihan Pembayaran
                    </h3>
                </div>

                <!-- Info Booking Ringkas -->
                <div class="space-y-2">
                    @php
                        $details = [
                            ['label' => 'KODE BOOKING', 'value' => $booking->booking_code, 'bold' => true, 'color' => 'text-gede-700 font-mono tracking-wider'],
                            ['label' => 'BASECAMP', 'value' => $booking->basecamp->name, 'bold' => true, 'color' => 'text-slate-800'],
                            ['label' => 'PAKET', 'value' => $booking->package->name, 'bold' => false],
                            ['label' => 'TANGGAL MENDAKI', 'value' => $booking->check_in_date->format('d M Y'), 'bold' => false],
                            ['label' => 'JUMLAH ORANG', 'value' => $booking->members->count() . ' orang', 'bold' => false],
                        ];
                    @endphp
                    @foreach($details as $i => $d)
                        <div class="flex items-center justify-between gap-2 py-1 {{ $i > 0 ? 'border-t border-slate-100/60' : '' }}">
                            <span class="text-[9.5px] font-extrabold tracking-wider text-slate-400 uppercase shrink-0">{{ $d['label'] }}</span>
                            <span class="text-xs {{ ($d['bold'] ?? false) ? 'font-black ' . ($d['color'] ?? 'text-slate-800') : 'font-bold text-slate-700' }} text-right truncate">{{ $d['value'] }}</span>
                        </div>
                    @endforeach
                </div>

                <!-- Detail Item Sewa Alat Terpisah & Transparan -->
                @if($booking->rentals && $booking->rentals->isNotEmpty())
                <div class="border-t border-slate-100 pt-3 pb-1">
                    <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <i class="fa-solid fa-toolbox text-teal-600"></i> Peralatan Sewa Terpilih
                    </h4>
                    <div class="space-y-1.5">
                        @foreach($booking->rentals as $rental)
                        <div class="flex items-center justify-between text-xs bg-slate-50/90 p-2 rounded-lg border border-slate-100">
                            <div>
                                <strong class="text-slate-800 block font-bold">{{ $rental->rentalItem?->name ?? 'Alat Sewa' }}</strong>
                                <span class="text-[10px] text-slate-400">{{ $rental->quantity }} pcs × Rp{{ number_format($rental->price_per_day, 0, ',', '.') }}/hr</span>
                            </div>
                            <strong class="text-teal-700 font-extrabold shrink-0">Rp{{ number_format($rental->subtotal, 0, ',', '.') }}</strong>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Perhitungan Rincian Harga Akhir -->
                <div class="border-t border-slate-100 pt-3 space-y-2 text-xs">
                    <!-- 1. Tiket Paket Basecamp -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-700 text-xs font-semibold">Harga Paket Tiket <span class="text-[10px] text-slate-500">({{ $booking->members->count() }} orang)</span></span>
                        <strong class="text-slate-900 font-extrabold shrink-0">Rp{{ number_format($booking->package->final_price * $booking->members->count(), 0, ',', '.') }}</strong>
                    </div>

                    <!-- 2. Subtotal Sewa Alat (jika ada) -->
                    @if($booking->rentals->isNotEmpty())
                    @php $rentalTotalSum = $booking->rentals->sum('subtotal'); @endphp
                    <div class="flex items-center justify-between bg-teal-50 px-3 py-1.5 border border-teal-200/80 rounded-xl">
                        <span class="text-teal-900 text-xs font-extrabold flex items-center gap-1.5">
                            <i class="fa-solid fa-toolbox text-teal-700"></i> Total Sewa Alat
                        </span>
                        <strong class="text-teal-950 font-black shrink-0">+Rp{{ number_format($rentalTotalSum, 0, ',', '.') }}</strong>
                    </div>
                    @endif

                    <!-- 3. Diskon Promo (jika ada) -->
                    @if($booking->discount > 0)
                    <div class="flex items-center justify-between bg-rose-50 px-3 py-1.5 border border-rose-200/80 rounded-xl">
                        <span class="text-rose-700 text-xs font-bold">Diskon Kupon Promo</span>
                        <strong class="text-rose-700 font-extrabold shrink-0">-Rp{{ number_format($booking->discount, 0, ',', '.') }}</strong>
                    </div>
                    @endif

                    <!-- 4. Tax / Admin -->
                    <div class="flex items-center justify-between gap-2 py-0.5">
                        <span class="text-slate-700 text-xs font-semibold">Biaya Administrasi</span>
                        <strong class="text-slate-900 font-extrabold shrink-0">Rp{{ number_format($booking->tax, 0, ',', '.') }}</strong>
                    </div>

                    <!-- 5. PPN (jika ada) -->
                    @if($booking->ppn_amount > 0)
                    <div class="flex items-center justify-between gap-2 py-0.5">
                        <span class="text-slate-700 text-xs font-semibold">PPN {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }}%</span>
                        <strong class="text-slate-900 font-extrabold shrink-0">Rp{{ number_format($booking->ppn_amount, 0, ',', '.') }}</strong>
                    </div>
                    @endif

                    <!-- 6. Cashback (jika digunakan) -->
                    @if(($booking->cashback_used ?? 0) > 0)
                    <div class="flex items-center justify-between bg-emerald-50 px-3 py-1.5 border border-emerald-200/80 rounded-xl">
                        <span class="text-emerald-800 text-xs font-bold"><i class="fa-solid fa-wallet mr-1"></i>Cashback Digunakan</span>
                        <strong class="text-emerald-800 font-extrabold shrink-0">-Rp{{ number_format($booking->cashback_used, 0, ',', '.') }}</strong>
                    </div>
                    @endif

                    <!-- Total Akhir Tagihan -->
                    <div class="mt-3 bg-gradient-to-br from-gede-50 via-gede-50 to-gede-100/40 p-3.5 border border-gede-200 shadow-2xs space-y-1 rounded-xl">
                        <span class="text-[10px] font-black text-gede-900 uppercase tracking-widest block">Total Pembayaran Transfer</span>
                        <strong class="text-xl sm:text-2xl font-black text-gede-800 tracking-tight block leading-none break-all">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Left: Payment Methods & Upload Form (2 cols) -->
        <div class="lg:col-span-2 space-y-5">
            @php
                $hasManualPayment = $gopayActive || $bcaActive || $danaActive || $qrisActive;
                $hasInstant = $ipaymuActive;
            @endphp

            <!-- Payment Methods Card -->
            <div class="payment-flat-card bg-white border border-slate-100 p-5 sm:p-6 shadow-sm space-y-5">
                @if($hasInstant && $hasManualPayment)
                <!-- Segmented Tab Navigation -->
                <div class="bg-slate-100 p-1.5 rounded-2xl flex items-center gap-1.5 border border-slate-200/70 mb-4">
                    <button type="button" data-tab="instant" onclick="switchPayTab('instant')" class="tab-pay active flex-1 py-3 px-2 sm:px-4 text-xs font-black rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 sm:gap-2" style="background-color:#0060C8 !important;color:#ffffff !important;">
                        <img src="{{ asset('images/ipaymu.png') }}" class="tab-pay-logo h-5 sm:h-6 object-contain inline-block shrink-0" style="filter: brightness(0) invert(1) !important; -webkit-filter: brightness(0) invert(1) !important;" alt="iPaymu" onerror="this.outerHTML='<i class=\'fa-solid fa-bolt text-amber-300 text-sm\'></i>'">
                        <span class="tab-pay-label font-black text-xs" style="color:#ffffff !important;">Instan (iPaymu)</span>
                    </button>
                    <button type="button" data-tab="manual" onclick="switchPayTab('manual')" class="tab-pay flex-1 py-3 px-2 sm:px-4 text-xs font-bold rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 sm:gap-2" style="background-color:transparent !important;color:#475569 !important;">
                        <i class="fa-solid fa-qrcode tab-pay-icon text-slate-500 text-sm shrink-0"></i>
                        <span class="tab-pay-label font-bold text-xs" style="color:#475569 !important;">Manual / QRIS</span>
                    </button>
                </div>
                @endif

                <div data-tab-panel="manual" class="space-y-5 {{ $hasInstant && $hasManualPayment ? 'hidden' : '' }}">
                @if($hasManualPayment)
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-building-columns text-gede-500"></i> 1. Metode Transfer Bank / E-Wallet
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Silakan transfer nominal sesuai tagihan ke salah satu rekening mitra di bawah ini.</p>
                </div>

                <div class="grid grid-cols-1 gap-3">
                    @if($gopayActive)
                        <div class="border border-slate-200/80 hover:border-gede-300 p-4 sm:p-5 bg-white shadow-2xs transition-all space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-black text-gede-800 uppercase px-2.5 py-0.5 bg-gede-50 rounded-md border border-gede-200 shrink-0">GoPay / QRIS</span>
                                    <span class="text-[11px] text-slate-400 font-medium truncate">Scan QRIS / E-Wallet</span>
                                </div>
                                <div class="shrink-0 bg-slate-50 border border-slate-100 px-3 py-2 sm:py-1.5 flex flex-wrap items-center justify-start sm:justify-center gap-2.5 rounded-lg">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/8/86/Gopay_logo.svg" alt="GoPay" class="h-3.5 object-contain" loading="lazy">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Logo_ovo_purple.svg" alt="OVO" class="h-3.5 object-contain" loading="lazy">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/7/72/Logo_dana_blue.svg" alt="DANA" class="h-3.5 object-contain" loading="lazy">
                                    <img src="{{ asset('images/ShopeePay.svg') }}" alt="ShopeePay" class="h-3.5 object-contain" loading="lazy">
                                    <div class="h-3.5 w-px bg-slate-300 hidden sm:block"></div>
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-4 object-contain" loading="lazy">
                                </div>
                            </div>

                            @if($gopayNumber)
                                <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-slate-100/80">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-mono text-base sm:text-lg font-black text-slate-800 tracking-wider block leading-none truncate">{{ $gopayNumber }}</span>
                                        <p class="text-[11px] text-slate-500 font-medium mt-1 truncate">a/n <strong class="text-slate-700 font-bold">{{ $gopayName }}</strong></p>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('{{ $gopayNumber }}', this)" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gede-700 bg-gede-50 hover:bg-gede-100 border border-gede-200/90 px-3 py-1.5 transition shrink-0 active:scale-95">
                                        <i class="fa-regular fa-copy"></i> <span>Salin</span>
                                    </button>
                                </div>
                            @endif

                            @if(!empty($qrisImageUrl))
                                <div class="pt-4 mt-2 border-t border-slate-100/80 flex flex-col items-center justify-center">
                                    <p class="text-xs font-bold text-slate-600 mb-3 text-center">Atau Scan QRIS di bawah ini:</p>
                                    <div class="bg-white p-2 rounded-xl border border-slate-200 shadow-sm inline-block">
                                        <img src="{{ $qrisImageUrl }}" alt="QRIS Code" class="max-w-[220px] w-full h-auto object-contain rounded-lg">
                                    </div>
                                    <a href="{{ $qrisImageUrl }}" download="QRIS_Payment.png" class="mt-3 text-[11px] font-bold text-teal-600 hover:text-teal-700 inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-download"></i> Simpan Gambar QRIS
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($bcaActive)
                        <div class="border border-slate-200/80 hover:border-gede-300 p-4 sm:p-5 bg-white shadow-2xs transition-all space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-black text-gede-800 uppercase px-2.5 py-0.5 bg-gede-50 rounded-md border border-gede-200 shrink-0">BCA Virtual Account</span>
                                    <span class="text-[11px] text-slate-400 font-medium truncate">BCA Mobile / KlikBCA / ATM BCA</span>
                                </div>
                                <div class="shrink-0 bg-slate-50 border border-slate-100 px-3 py-1.5 flex items-center justify-center">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" alt="BCA" class="h-3.5 object-contain" loading="lazy">
                                </div>
                            </div>

                            @if($bcaNumber)
                                <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-slate-100/80">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-mono text-base sm:text-lg font-black text-slate-800 tracking-wider block leading-none truncate">{{ $bcaNumber }}</span>
                                        <p class="text-[11px] text-slate-500 font-medium mt-1 truncate">a/n <strong class="text-slate-700 font-bold">{{ $bcaName }}</strong></p>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('{{ $bcaNumber }}', this)" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gede-700 bg-gede-50 hover:bg-gede-100 border border-gede-200/90 px-3 py-1.5 transition shrink-0 active:scale-95">
                                        <i class="fa-regular fa-copy"></i> <span>Salin</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($danaActive)
                        <div class="border border-slate-200/80 hover:border-gede-300 p-4 sm:p-5 bg-white shadow-2xs transition-all space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-black text-gede-800 uppercase px-2.5 py-0.5 bg-gede-50 rounded-md border border-gede-200 shrink-0">DANA E-Wallet</span>
                                    <span class="text-[11px] text-slate-400 font-medium truncate">Transfer via Aplikasi DANA</span>
                                </div>
                                <div class="shrink-0 bg-slate-50 border border-slate-100 px-3 py-1.5 flex items-center justify-center">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/7/72/Logo_dana_blue.svg" alt="DANA" class="h-3.5 object-contain" loading="lazy">
                                </div>
                            </div>

                            @if($danaNumber)
                                <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-slate-100/80">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-mono text-base sm:text-lg font-black text-slate-800 tracking-wider block leading-none truncate">{{ $danaNumber }}</span>
                                        <p class="text-[11px] text-slate-500 font-medium mt-1 truncate">a/n <strong class="text-slate-700 font-bold">{{ $danaName }}</strong></p>
                                    </div>
                                    <button type="button" onclick="copyToClipboard('{{ $danaNumber }}', this)" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gede-700 bg-gede-50 hover:bg-gede-100 border border-gede-200/90 px-3 py-1.5 transition shrink-0 active:scale-95">
                                        <i class="fa-regular fa-copy"></i> <span>Salin</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($qrisActive)
                        <div class="border border-slate-200/80 hover:border-gede-300 p-4 sm:p-5 bg-white shadow-2xs transition-all space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-black text-gede-800 uppercase px-2.5 py-0.5 bg-gede-50 rounded-md border border-gede-200 shrink-0">QRIS Statis</span>
                                    <span class="text-[11px] text-slate-400 font-medium truncate">Scan QRIS dari aplikasi e-wallet / m-banking</span>
                                </div>
                                <div class="shrink-0 bg-slate-50 border border-slate-100 px-3 py-1.5 flex items-center justify-center">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-4 object-contain" loading="lazy">
                                </div>
                            </div>

                            @if($qrisImageUrl)
                                <div class="flex flex-col sm:flex-row items-center gap-4 pt-3">
                                    <img src="{{ $qrisImageUrl }}" alt="QRIS Statis" class="w-40 h-40 object-contain bg-white border border-slate-100 rounded-xl shadow-2xs shrink-0">
                                    <div class="text-center sm:text-left text-xs text-slate-600 space-y-1">
                                        <p class="font-bold text-slate-800 flex items-center justify-center sm:justify-start gap-1.5"><i class="fa-solid fa-circle-info text-gede-500"></i> Cara bayar:</p>
                                        <ol class="text-[11px] text-slate-500 list-decimal list-inside space-y-1">
                                            <li>Buka aplikasi e-wallet / m-banking kamu.</li>
                                            <li>Pilih menu <strong>Scan QRIS</strong> atau <strong>Bayar QRIS</strong>.</li>
                                            <li>Scan kode QR di samping, masukkan nominal <strong class="text-slate-700">{{ 'Rp ' . number_format($booking->total_amount) }}</strong>.</li>
                                            <li>Screenshot bukti pembayaran lalu <strong>unggah</strong> pada form di bawah.</li>
                                        </ol>
                                        @if($qrisNumber || $qrisName)
                                        <p class="text-[11px] text-slate-400 pt-1">
                                            @if($qrisName)<span class="font-semibold text-slate-600">{{ $qrisName }}</span>@endif
                                            @if($qrisNumber)<span class="block font-mono">{{ $qrisNumber }}</span>@endif
                                        </p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="pt-2 text-xs text-slate-400 bg-slate-50 border border-slate-100 p-3 rounded-xl">
                                    <i class="fa-solid fa-circle-exclamation text-amber-500"></i> QRIS statis belum tersedia. Silakan hubungi admin untuk metode lain.
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
                @endif

                <!-- Upload Proof Form (bagian Manual) -->
                @if(!$isPaid && $hasManualPayment)
                <div class="border-t border-slate-100 pt-6">
                    <h2 class="text-base sm:text-lg font-bold font-outfit text-slate-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up text-gede-500"></i> 2. Upload Bukti Transfer
                    </h2>

                    <form action="{{ route('payment.upload-proof', $booking->uuid) }}" method="POST" enctype="multipart/form-data" id="paymentForm" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Pilih Metode Pembayaran</label>
                            <select name="payment_method" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200 px-4 py-3 text-slate-700 focus:outline-none focus:border-gede-500 focus:bg-white transition rounded-xl">
                                @if($qrisActive) <option value="qris">QRIS (Statis)</option> @endif
                                @if($gopayActive) <option value="gopay">GoPay / QRIS Platform</option> @endif
                                @if($bcaActive) <option value="bca">BCA Virtual Account Platform</option> @endif
                                @if($danaActive) <option value="dana">DANA E-Wallet Platform</option> @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">Upload Foto Bukti Transfer <span class="text-rose-500">*</span></label>
                            <div class="border-2 border-dashed border-gede-200 hover:border-gede-500 bg-gede-50/20 hover:bg-gede-50/40 p-6 text-center transition cursor-pointer rounded-xl" onclick="document.getElementById('proofInput').click()">
                                <div class="w-12 h-12 bg-white text-gede-600 flex items-center justify-center mx-auto mb-2 shadow-2xs border border-gede-100 rounded-xl">
                                    <i class="fa-solid fa-cloud-arrow-up text-xl"></i>
                                </div>
                                <p class="text-xs text-slate-700 font-bold">Klik di sini untuk memilih foto bukti transfer</p>
                                <p class="text-[10px] text-slate-400 mt-1">Format gambar: JPG, PNG, WebP (Maks 5MB)</p>
                                <input id="proofInput" type="file" name="proof_of_transfer" accept="image/*" required class="hidden" onchange="previewProof(event)">
                            </div>
                            <div id="proofPreview" class="hidden mt-3 relative">
                                <img id="proofImage" class="w-full max-h-52 object-contain border border-slate-200 shadow-2xs rounded-xl">
                                <button type="button" onclick="clearProof()" class="absolute top-2 right-2 bg-rose-500 text-white w-7 h-7 text-xs flex items-center justify-center hover:bg-rose-600 transition shadow-md rounded-full">&times;</button>
                            </div>
                            @error('proof_of_transfer')
                                <p class="text-rose-500 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="bg-slate-50 p-4 border border-slate-100 flex items-start gap-3 rounded-xl">
                            <i class="fa-solid fa-circle-info text-amber-500 mt-0.5 text-sm shrink-0"></i>
                            <div class="text-xs text-slate-600">
                                <strong class="text-slate-800 block mb-0.5 font-bold">Perhatian:</strong>
                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Harap lakukan pembayaran maksimal <strong>{{ $deadlineHours }} jam</strong> dari sekarang. Pastikan bukti transfer memperlihatkan nominal, tanggal, dan nama pengirim dengan jelas.
                                </p>
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2 mt-4">
                            <i class="fa-solid fa-paper-plane"></i> Kirim Bukti Pembayaran
                        </button>
                    </form>
                </div>
                @endif
                </div>

                <div data-tab-panel="instant" class="space-y-4">
                @php $hasInstantBtn = false; @endphp
                @if($ipaymuActive)
                    @php $hasInstantBtn = true; @endphp
                    <div class="rounded-2xl p-4 sm:p-5 shadow-xs space-y-4" style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%) !important; border: 1px solid #bae6fd !important;">
                        <div class="flex items-center justify-between gap-2.5 pb-3" style="border-bottom: 1px solid #bae6fd !important;">
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug truncate">Payment Gateway iPaymu</h3>
                            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full shadow-xs shrink-0" style="background-color: #0060C8 !important; color: #ffffff !important;">INSTAN 24/7</span>
                        </div>

                        <!-- CTA Button (iPaymu Brand Royal Blue Gradient #0060C8 with Real iPaymu Logo) -->
                        <button type="button" id="payIpaymuBtn" onclick="payWithIpaymu()"
                            class="w-full text-white font-extrabold py-3.5 px-4 sm:px-5 rounded-xl shadow-md hover:shadow-lg transition-all duration-200 flex items-center justify-center gap-2 text-xs sm:text-sm cursor-pointer active:scale-[0.99]"
                            style="background: linear-gradient(135deg, #0060C8 0%, #0045A5 100%) !important; color: #ffffff !important;">
                            <img src="{{ asset('images/ipaymu.png') }}" class="h-6 sm:h-7 object-contain inline-block shrink-0" style="filter: brightness(0) invert(1) !important; -webkit-filter: brightness(0) invert(1) !important;" alt="iPaymu" onerror="this.outerHTML='<i class=\'fa-solid fa-bolt text-amber-300 text-base\'></i>'">
                            <span style="color:#ffffff !important;" class="font-extrabold truncate">Bayar Instan via iPaymu</span>
                            <i class="fa-solid fa-arrow-right text-xs ml-1 shrink-0"></i>
                        </button>

                        <p class="text-xs sm:text-sm text-slate-600 text-center font-semibold pt-1 flex items-center justify-center gap-2">
                            <i class="fa-solid fa-shield-halved text-sm sm:text-base" style="color: #0060C8 !important;"></i>
                            Pembayaran resmi & aman terenkripsi via iPaymu Payment Gateway
                        </p>
                    </div>
                @endif
                @if(!$hasInstantBtn)
                    <p class="text-xs text-slate-500 text-center py-4">Metode pembayaran instan belum tersedia. Silakan gunakan metode transfer manual.</p>
                @endif
                </div>
            </div>
        </div>

    </div>
</div>

<script>
function switchPayTab(tab) {
    document.querySelectorAll('.tab-pay').forEach(btn => {
        const isInstantTab = btn.getAttribute('data-tab') === 'instant';
        const isActive = btn.getAttribute('data-tab') === tab;
        btn.classList.toggle('active', isActive);

        const activeBgColor = isInstantTab ? '#0060C8' : '#012D1D';
        btn.style.setProperty('background-color', isActive ? activeBgColor : 'transparent', 'important');
        btn.style.setProperty('color', isActive ? '#ffffff' : '#475569', 'important');

        const label = btn.querySelector('.tab-pay-label');
        if (label) {
            label.style.setProperty('color', isActive ? '#ffffff' : '#475569', 'important');
        }

        const logo = btn.querySelector('.tab-pay-logo');
        if (logo) {
            if (isActive) {
                logo.style.setProperty('filter', 'brightness(0) invert(1)', 'important');
                logo.style.setProperty('-webkit-filter', 'brightness(0) invert(1)', 'important');
            } else {
                logo.style.setProperty('filter', 'none', 'important');
                logo.style.setProperty('-webkit-filter', 'none', 'important');
            }
        }

        const icon = btn.querySelector('.tab-pay-icon');
        if (icon) {
            icon.style.setProperty('color', isActive ? '#ffffff' : '#64748b', 'important');
        }
    });
    document.querySelectorAll('[data-tab-panel]').forEach(panel => {
        panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== tab);
    });
}

function copyToClipboard(text, btn) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => showCopiedStatus(btn));
    } else {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showCopiedStatus(btn);
        } catch (err) {
            alert("Nomor rekening/virtual account: " + text);
        }
        document.body.removeChild(textArea);
    }
}

function showCopiedStatus(btn) {
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span>Tersalin!</span>';
    btn.classList.add('border-emerald-300', 'bg-emerald-50');
    setTimeout(() => {
        btn.innerHTML = origHtml;
        btn.classList.remove('border-emerald-300', 'bg-emerald-50');
    }, 2000);
}

function previewProof(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('proofImage').src = e.target.result;
            document.getElementById('proofPreview').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
}

function clearProof() {
    document.getElementById('proofInput').value = '';
    document.getElementById('proofPreview').classList.add('hidden');
}

function showPayToast(message, type) {
    const container = document.createElement('div');
    container.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[9999] px-5 py-3 rounded-xl shadow-xl text-white font-bold text-sm ' +
        (type === 'error' ? 'bg-red-600' : 'bg-sky-600');
    container.textContent = message;
    document.body.appendChild(container);
    setTimeout(() => {
        container.style.opacity = '0';
        container.style.transition = 'opacity 0.3s';
        setTimeout(() => container.remove(), 300);
    }, 4000);
}

@if($ipaymuActive)
function payWithIpaymu() {
    const btn = document.getElementById('payIpaymuBtn');
    if (!btn || btn.disabled) return;

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyiapkan halaman iPaymu...';

    fetch('{{ route('payment.ipaymu.checkout', $booking->uuid) }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'Content-Type': 'application/json',
        },
    })
    .then(res => res.json().then(data => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
        if (!ok || !data.payment_url) {
            throw new Error(data.message || 'Gagal membuat transaksi iPaymu. Pastikan kredensial iPaymu valid.');
        }
        window.location.href = data.payment_url;
    })
    .catch(err => {
        console.error('iPaymu checkout error:', err);
        btn.disabled = false;
        btn.innerHTML = '<img src="{{ asset('images/ipaymu.png') }}" class="h-6 sm:h-7 object-contain inline-block shrink-0" style="filter: brightness(0) invert(1) !important; -webkit-filter: brightness(0) invert(1) !important;" alt="iPaymu"> <span style="color:#ffffff !important;" class="font-extrabold truncate">Bayar Instan via iPaymu</span> <i class="fa-solid fa-arrow-right text-xs ml-1 shrink-0"></i>';
        showPayToast(err.message || 'Gagal menghubungi iPaymu.', 'error');
    });
}
@endif

try { sessionStorage.removeItem('gede_checkout_state_v1'); } catch (e) {}
</script>

@if(session('booking_just_created') || request()->has('success_modal'))
<!-- Success Booking Modal Overlay -->
<div id="successBookingModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-300" onclick="closeSuccessModal()"></div>

    <!-- Modal Content -->
    <div class="relative w-full max-w-md bg-white border border-slate-100 shadow-2xl rounded-3xl overflow-hidden transform transition-all duration-300 scale-95 opacity-0 animate-modal-enter z-10">
        <!-- Header -->
        <div class="px-6 pt-6 pb-2 text-center">
            <i class="fa-solid fa-circle-check text-5xl text-emerald-600 mb-3.5 block"></i>
            <h3 class="text-lg font-black font-outfit text-slate-800 tracking-tight">Pemesanan Berhasil!</h3>
            <p class="text-xs text-slate-500 mt-1 font-semibold">Tiket Anda telah diamankan sementara.</p>
        </div>

        <!-- Body -->
        <div class="px-6 pb-6 pt-2 space-y-4">
            <div class="bg-emerald-50/50 border border-emerald-100 p-4 space-y-2.5 rounded-2xl">
                <div class="flex items-center justify-between text-xs pb-1.5 border-b border-emerald-100/60">
                    <span class="text-slate-400 font-extrabold uppercase tracking-wider text-[9px]">Kode Booking</span>
                    <strong class="text-gede-800 font-mono font-black text-sm tracking-wider">{{ $booking->booking_code }}</strong>
                </div>
                <div class="flex items-center justify-between text-xs pb-1.5 border-b border-emerald-100/60">
                    <span class="text-slate-400 font-extrabold uppercase tracking-wider text-[9px]">Basecamp</span>
                    <strong class="text-slate-800 font-bold">{{ $booking->basecamp->name }}</strong>
                </div>
                <div class="flex items-center justify-between text-xs pb-1.5 border-b border-emerald-100/60">
                    <span class="text-slate-400 font-extrabold uppercase tracking-wider text-[9px]">Tanggal</span>
                    <strong class="text-slate-800 font-bold">{{ $booking->check_in_date->format('d M Y') }}</strong>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400 font-extrabold uppercase tracking-wider text-[9px]">Total Tagihan</span>
                    <strong class="text-gede-700 font-black">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div class="text-center space-y-1 py-1">
                <p class="text-xs text-slate-700 font-black flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left text-amber-500"></i> Batas Waktu Pembayaran {{ $deadlineHours }} Jam
                </p>
                <p class="text-[11px] text-slate-500 font-medium leading-relaxed">
                    Jika Anda tidak melakukan pembayaran dalam {{ $deadlineHours }} jam, sistem akan membatalkan tiket ini secara otomatis.
                </p>
            </div>

            <!-- Action -->
            <div class="space-y-2 pt-2">
                <button type="button" onclick="closeSuccessModal()" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                    <i class="fa-solid fa-credit-card"></i> Lanjut ke Pembayaran
                </button>
                <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="w-full border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-circle-info"></i> Detail Booking Lengkap
                </a>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes modal-enter {
    from { transform: scale(0.95); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}
.animate-modal-enter {
    animation: modal-enter 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}
</style>

<script>
function closeSuccessModal() {
    const modal = document.getElementById('successBookingModal');
    if (modal) {
        modal.classList.add('opacity-0', 'transition-opacity', 'duration-200');
        setTimeout(() => modal.remove(), 200);
    }
}
</script>
@endif
@endsection
