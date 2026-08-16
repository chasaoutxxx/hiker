<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengeluaran Operasional - GEDEBOOKING</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            .mb-8 { margin-bottom: 12px !important; }
            .pb-8 { padding-bottom: 12px !important; }
            .mt-12 { margin-top: 15px !important; }
            .pt-8 { padding-top: 15px !important; }
            .py-12 { padding-top: 0 !important; padding-bottom: 0 !important; }
            table { font-size: 11px !important; }
            th, td { padding: 5px 7px !important; }
        }
        [class*="-"] {
            
        }
    </style>
</head>
<body class="text-gede-700 min-h-screen py-12 px-4 sm:px-6">

    <div class="main-card max-w-4xl mx-auto bg-white border border-slate-200 p-8 sm:p-12 shadow-md">

        <!-- Header Actions (No print) -->
        <div class="no-print flex justify-between items-center mb-8 border-b border-gray-150 pb-6">
            <a href="{{ route('admin.expenses') }}" class="text-xs font-bold text-slate-500 hover:text-gede-600 flex items-center transition">
                <i class="fa-solid fa-arrow-left mr-2"></i> Kembali
            </a>
            <button type="button" onclick="window.print()" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Cetak Laporan
            </button>
        </div>

        <!-- Filters -->
        <div class="no-print bg-slate-50 border border-slate-200 p-4 mb-8">
            <form method="GET" action="{{ route('admin.expenses.report') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="border border-gray-300 text-xs px-3 py-2 w-40">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="border border-gray-300 text-xs px-3 py-2 w-40">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Kategori</label>
                    <select name="category" class="border border-gray-300 text-xs px-3 py-2 w-40">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($cat)) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">Filter</button>
                @if(request('start_date') || request('end_date') || request('category'))
                    <a href="{{ route('admin.expenses.report') }}" class="text-xs text-slate-500 hover:text-gede-600 font-semibold">Reset</a>
                @endif
            </form>
        </div>

        <!-- Report Header -->
        @php
            $webLogo = \App\Domain\Settings\Models\Setting::getValue('web_logo');
            $appName = \App\Domain\Settings\Models\Setting::getValue('site_name', config('app.name', 'GedeMarket'));
            $tagline = \App\Domain\Settings\Models\Setting::getValue('meta_description', 'Platform booking tiket pendakian Gunung Gede.');
            $startLabel = request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : '-';
            $endLabel = request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : '-';
        @endphp
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 border-b border-slate-200 pb-8 mb-8">
            <div>
                <span class="text-xl font-bold font-outfit text-gede-600 flex items-center tracking-tight">
                    @if($webLogo)
                        <img src="{{ asset('storage/' . $webLogo) }}" alt="Logo" class="w-10 h-10 object-contain mr-2.5 bg-white p-1  border border-slate-200 shadow-sm" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                    @else
                        <div class="w-10 h-10 bg-gradient-to-br from-gede-400 to-gede-600  flex items-center justify-center mr-2.5 shadow-inner">
                            <i class="fa-solid fa-mountain text-white text-lg"></i>
                        </div>
                    @endif
                    <span>{{ $appName }}</span>
                </span>
                <p class="text-[10px] text-slate-500 mt-1.5 font-semibold">{{ $tagline }}</p>
            </div>
            <div class="text-left sm:text-right">
                <h1 class="text-2xl font-black font-outfit text-gede-600 uppercase tracking-wide">LAPORAN PENGELUARAN</h1>
                <span class="text-xs text-slate-500 font-bold block mt-1">PERIODE: <span class="text-gede-500">{{ $startLabel }} — {{ $endLabel }}</span></span>
            </div>
        </div>

        @if($expenses->isEmpty())
            <div class="text-center py-16">
                <i class="fa-solid fa-receipt text-5xl text-gray-300 mb-4"></i>
                <p class="text-slate-500 text-sm font-semibold">Tidak ada pengeluaran pada periode ini</p>
            </div>
        @else
            <!-- Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
                <div class="bg-slate-50 border border-slate-200 p-4 text-center">
                    <span class="text-[10px] font-black uppercase text-slate-500 tracking-wider">Total Transaksi</span>
                    <p class="text-2xl font-black text-gede-600 mt-1">{{ $expenses->count() }}</p>
                </div>
                <div class="bg-slate-50 border border-slate-200 p-4 text-center">
                    <span class="text-[10px] font-black uppercase text-slate-500 tracking-wider">Total Pengeluaran</span>
                    <p class="text-2xl font-black text-rose-600 mt-1">Rp {{ number_format($total, 0, ',', '.') }}</p>
                </div>
                <div class="bg-slate-50 border border-slate-200 p-4 text-center">
                    <span class="text-[10px] font-black uppercase text-slate-500 tracking-wider">Rata-rata</span>
                    <p class="text-2xl font-black text-gede-600 mt-1">Rp {{ number_format($total / $expenses->count(), 0, ',', '.') }}</p>
                </div>
            </div>

            <!-- Table -->
            <div class="border border-slate-200 overflow-hidden">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-gede-600 text-white uppercase text-[10px] tracking-wider font-bold">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Deskripsi</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Basecamp</th>
                            <th class="py-3 px-4 text-right">Jumlah</th>
                            <th class="py-3 px-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-slate-500">
                        @foreach($expenses as $index => $e)
                        <tr>
                            <td class="py-3 px-4 font-mono text-center">{{ $index + 1 }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-700">{{ $e->expense_date->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $e->description }}</td>
                            <td class="py-3 px-4">
                                <span class="text-[10px] font-bold px-2 py-0.5
                                    @switch($e->category)
                                        @case('gaji') bg-rose-100 text-rose-700 @break
                                        @case('listrik_air') bg-gede-100 text-gede-700 @break
                                        @case('sewa') bg-violet-100 text-violet-700 @break
                                        @case('marketing') bg-blue-100 text-blue-700 @break
                                        @case('transport') bg-cyan-100 text-cyan-700 @break
                                        @case('pembayaran_basecamp') bg-gede-100 text-gede-700 @break
                                        @default bg-slate-100 text-slate-600
                                    @endswitch
                                ">{{ str_replace('_', ' ', ucfirst($e->category)) }}</span>
                            </td>
                            <td class="py-3 px-4 text-xs">
                                {{ $e->basecamp ? $e->basecamp->name : '-' }}
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-rose-600">Rp {{ number_format($e->amount, 0, ',', '.') }}</td>
                            <td class="py-3 px-4 text-xs max-w-[150px] truncate">{{ $e->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-50 border-t-2 border-gede-600">
                            <td colspan="5" class="py-3 px-4 text-right font-black text-gede-700 uppercase text-sm">Total Pengeluaran</td>
                            <td class="py-3 px-4 text-right font-black text-rose-600 text-sm">Rp {{ number_format($total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <!-- Footer -->
        <div class="border-t border-slate-200 pt-8 mt-12 text-center text-[10px] text-slate-500 leading-relaxed">
            <p class="font-semibold">Laporan ini dibuat secara otomatis dari sistem GEDEBOOKING.</p>
            <p class="mt-1">Dicetak pada: <strong>{{ now()->format('d/m/Y H:i') }}</strong></p>
        </div>

    </div>

</body>
</html>
