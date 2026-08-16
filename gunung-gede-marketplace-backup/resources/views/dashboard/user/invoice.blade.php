<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $booking->booking_code }} - Gede Booking</title>
    @vite(['resources/css/app.css'])
    <!-- Google Fonts & FontAwesome -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; margin: 0; padding: 0; }
            @page { margin: 1cm; size: A4 portrait; }
        }
        @media (max-width: 640px) {
            .invoice-grid { grid-template-columns: 1fr !important; }
            .invoice-header { flex-direction: column !important; text-align: center !important; gap: 0.5rem !important; }
            .invoice-header-right { text-align: center !important; }
        }
    </style>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc !important;
            background-image: none !important;
            background-attachment: scroll !important;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 1.2cm 1.5cm;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 11px !important;
            }
            .no-print {
                display: none !important;
            }
            .main-card {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            /* Compress whitespace for print to guarantee single-page fit */
            .mb-8 { margin-bottom: 12px !important; }
            .pb-8 { padding-bottom: 12px !important; }
            .mt-12 { margin-top: 15px !important; }
            .pt-8 { padding-top: 15px !important; }
            .py-12 { padding-top: 0 !important; padding-bottom: 0 !important; }
            table { font-size: 11px !important; }
            th, td { padding: 6px 8px !important; }
        }
        [class*="-"] {
            
        }
    </style>
</head>
<body class="text-gede-700 min-h-screen py-12 px-4 sm:px-6">

    <div class="main-card max-w-3xl mx-auto bg-white border border-slate-200 p-8 sm:p-12 shadow-md relative print-shadow-none">
        
        <!-- Header Actions (No print) -->
        <div class="no-print flex justify-between items-center mb-8 border-b border-gray-150 pb-6">
            <a href="{{ route('user.index') }}" class="text-xs font-bold text-slate-500 hover:text-gede-600 flex items-center transition">
                <i class="fa-solid fa-arrow-left mr-2"></i> Kembali ke Dashboard
            </a>
            <div class="flex space-x-3">
                <button type="button" onclick="window.print()" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-print"></i> Cetak Invoice
                </button>
            </div>
        </div>

        <!-- Invoice Header -->
        @php
            $webLogo = \App\Domain\Settings\Models\Setting::getValue('web_logo');
            $appName = \App\Domain\Settings\Models\Setting::getValue('site_name', config('app.name', 'GedeMarket'));
            $tagline = \App\Domain\Settings\Models\Setting::getValue('meta_description', 'Platform booking tiket pendakian Gunung Gede.');
        @endphp
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 border-b border-slate-200 pb-8 mb-8">
            <div>
                <span class="text-xl font-black font-outfit text-gede-600 flex items-center tracking-wider">
                    <span>GEDEBOOKING</span>
                </span>
                <p class="text-[10px] text-slate-500 mt-1.5 font-semibold">{{ $tagline }}</p>
            </div>
            <div class="text-left sm:text-right">
                <h1 class="text-2xl font-black font-outfit text-gede-600 uppercase tracking-wide">INVOICE</h1>
                <span class="text-xs text-slate-500 font-bold block mt-1">NO. PEMESANAN: <span class="text-gede-500 font-black tracking-wider">{{ $booking->booking_code }}</span></span>
            </div>
        </div>

        <!-- Billing Info -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 text-sm">
            <div>
                <h3 class="text-xs font-black uppercase text-slate-500 tracking-wider mb-2">Ditagihkan Kepada:</h3>
                <strong class="text-gede-600 font-bold text-base block">{{ $booking->user->name }}</strong>
                <span class="text-slate-500 text-xs block mt-1"><i class="fa-solid fa-envelope mr-1.5 text-slate-500"></i>{{ $booking->user->email }}</span>
                <span class="text-slate-500 text-xs block mt-1"><i class="fa-solid fa-phone mr-1.5 text-slate-500"></i>{{ $booking->user->phone ?: '-' }}</span>
            </div>
            <div>
                <h3 class="text-xs font-black uppercase text-slate-500 tracking-wider mb-2">Detail Transaksi:</h3>
                <div class="space-y-1.5 text-xs text-slate-500">
                    <div class="flex justify-between">
                        <span>Tanggal Invoice:</span>
                        <strong class="text-slate-700 font-semibold">{{ $booking->created_at->format('d/m/Y') }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Tanggal Pendakian:</span>
                        <strong class="text-slate-700 font-semibold">{{ $booking->check_in_date->format('d/m/Y') }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Waktu Booking:</span>
                        <strong class="text-slate-700 font-semibold">{{ $booking->created_at->format('H:i') }} WIB</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Metode Pembayaran:</span>
                        <strong class="text-slate-700 font-semibold">
                            @if($booking->payments->isNotEmpty())
                                {{ strtoupper($booking->payments->first()->payment_method) }}
                            @else
                                -
                            @endif
                        </strong>
                    </div>
                    <div class="flex justify-between items-center">
                        <span>Status Transaksi:</span>
                        @if(in_array($booking->status, ['confirmed', 'lunas']))
                            <span class="bg-gede-100 text-gede-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">LUNAS</span>
                        @elseif($booking->status === 'pending')
                            <span class="bg-amber-100 text-amber-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">PENDING</span>
                        @elseif($booking->status === 'menunggu_konfirmasi')
                            <span class="bg-purple-100 text-purple-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">PROSES VERIFIKASI</span>
                        @elseif($booking->status === 'checked_in')
                            <span class="bg-teal-100 text-teal-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">CHECK-IN</span>
                        @elseif($booking->status === 'completed')
                            <span class="bg-blue-100 text-blue-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">SELESAI</span>
                        @elseif($booking->status === 'ditolak')
                            <span class="bg-rose-100 text-rose-800 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">DITOLAK</span>
                        @else
                            @if($booking->cancellation_reason && str_contains(strtolower($booking->cancellation_reason), 'batas waktu'))
                                <span class="bg-gray-200 text-slate-600 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">KADALUWARSA</span>
                            @else
                                <span class="bg-gray-150 text-slate-500 text-[9px] font-black px-2 py-0.5 uppercase tracking-wide">BATAL</span>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Table Details -->
        <div class="border border-slate-200 mb-8 overflow-hidden">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-gede-600 text-white uppercase text-[10px] tracking-wider font-bold">
                        <th class="py-3 px-4">Deskripsi Layanan</th>
                        <th class="py-3 px-4 text-center">Jumlah Pendaki</th>
                        <th class="py-3 px-4 text-right">Harga Satuan</th>
                        <th class="py-3 px-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-slate-500">
                    <tr>
                        <td class="py-4 px-4">
                            <strong class="text-gede-700 font-bold block">{{ $booking->package->name }}</strong>
                            <span class="text-[11px] text-slate-500">Basecamp: {{ $booking->basecamp?->name ?? 'Basecamp' }} (Jalur {{ $booking->basecamp?->trail?->name ?? '-' }})</span>
                        </td>
                        <td class="py-4 px-4 text-center font-bold">
                            {{ $booking->members->count() }} orang
                        </td>
                        <td class="py-4 px-4 text-right">
                            Rp {{ number_format($booking->package->final_price, 0, ',', '.') }}
                        </td>
                        <td class="py-4 px-4 text-right font-bold text-gede-600">
                            Rp {{ number_format($booking->package->final_price * $booking->members->count(), 0, ',', '.') }}
                        </td>
                    </tr>

                    @if($booking->relationLoaded('rentals') && $booking->rentals->isNotEmpty())
                    @foreach($booking->rentals as $rental)
                    <tr>
                        <td class="py-4 px-4">
                            <strong class="text-gede-700 font-bold block">{{ $rental->rentalItem?->name ?? 'Peralatan Sewa' }}</strong>
                            <span class="text-[11px] text-slate-500">{{ $rental->quantity }} item × Rp{{ number_format($rental->price_per_day, 0, ',', '.') }}/hari × {{ $rental->duration_days }} hari</span>
                        </td>
                        <td class="py-4 px-4 text-center font-bold">1</td>
                        <td class="py-4 px-4 text-right">Rp {{ number_format($rental->subtotal, 0, ',', '.') }}</td>
                        <td class="py-4 px-4 text-right font-bold text-gede-600">Rp {{ number_format($rental->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    @endif

                </tbody>
            </table>
        </div>

        <!-- Bottom Totals -->
        <div class="flex justify-end mb-8">
            <div class="w-full sm:w-64 space-y-2.5 text-xs sm:text-sm text-slate-500 border-t border-gray-150 pt-4">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <strong class="text-slate-700">Rp {{ number_format($booking->subtotal, 0, ',', '.') }}</strong>
                </div>
                @if($booking->total_discount > 0)
                <div class="flex justify-between text-rose-600 font-semibold">
                    <span>Diskon Kupon Promo</span>
                    <strong class="text-rose-600 font-bold">-Rp {{ number_format($booking->total_discount, 0, ',', '.') }}</strong>
                </div>
                @endif
                <div class="flex justify-between">
                    <span>Biaya Layanan Admin</span>
                    <strong class="text-slate-700">Rp {{ number_format($booking->tax, 0, ',', '.') }}</strong>
                </div>
                @if($booking->ppn_amount > 0)
                <div class="flex justify-between">
                    <span>PPN {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }}%</span>
                    <strong class="text-slate-700">Rp {{ number_format($booking->ppn_amount, 0, ',', '.') }}</strong>
                </div>
                @endif
                @if(($booking->cashback_used ?? 0) > 0)
                <div class="flex justify-between text-emerald-700 font-semibold">
                    <span>Cashback Digunakan</span>
                    <strong class="text-emerald-700 font-bold">-Rp {{ number_format($booking->cashback_used, 0, ',', '.') }}</strong>
                </div>
                @endif
                <div class="flex justify-between border-t border-slate-100 pt-3 text-base text-gede-700">
                    <span class="font-bold">Total Pembayaran</span>
                    <strong class="font-black text-gede-600">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        <!-- Hiker (Ketua) Info -->
        <div class="border-t border-slate-200 pt-6 text-xs text-slate-500 space-y-2">
            <h4 class="font-bold text-gede-600 uppercase tracking-wider text-[10px] mb-2">Penanggung Jawab Kelompok (Leader):</h4>
            @if($booking->members->isNotEmpty())
                @php $leader = $booking->members->where('is_leader', true)->first() ?? $booking->members->first(); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 bg-slate-50 p-4 border border-gray-150">
                    <div>
                        <span class="block text-slate-500">Nama Lengkap:</span>
                        <strong class="text-slate-700 font-bold">{{ $leader->name }}</strong>
                    </div>
                    <div>
                        <span class="block text-slate-500">NIK / Identitas:</span>
                        <strong class="text-slate-700 font-bold">{{ $leader->nik }}</strong>
                    </div>
                </div>
            @endif
        </div>

        <!-- Footer terms info -->
        <div class="border-t border-slate-200 pt-8 mt-12 text-center text-[10px] text-slate-500 leading-relaxed">
            <p class="font-semibold">Terima kasih atas kepercayaan Anda memesan tiket basecamp melalui Gede Booking.</p>
            <p class="mt-1">Simpan invoice ini sebagai bukti registrasi yang sah. Hubungi CS di hotline pengaturan umum jika Anda membutuhkan bantuan.</p>
        </div>

    </div>

</body>
</html>
