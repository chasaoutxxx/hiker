@extends('layouts.app')

@section('title', 'Laporan Harian Revenue - Gede Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
    <div class="admin-layout-grid">
        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black font-outfit text-gede-700">Laporan Harian Revenue</h1>
                    <p class="text-xs text-slate-500 mt-1">Revenue & transaksi per hari dalam rentang tanggal.</p>
                </div>
            </div>

            <!-- Filter Tanggal & Basecamp -->
            <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Basecamp</label>
                        <select name="basecamp_id" class="text-xs rounded-lg border-slate-200 py-2 px-4 bg-white min-w-[200px] focus:outline-none">
                            <option value="">Semua Basecamp</option>
                            @foreach($basecampList as $bc)
                                <option value="{{ $bc->id }}" {{ $basecampId == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari</label>
                        <input type="date" name="start" value="{{ $startDate }}" class="text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai</label>
                        <input type="date" name="end" value="{{ $endDate }}" class="text-xs rounded-lg border-slate-200 py-2 px-3 bg-white">
                    </div>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">Tampilkan</button>
                    @if($basecampId || request('start') || request('end'))
                        <a href="{{ route('admin.reports.daily-revenue') }}" class="border border-rose-200 hover:bg-rose-50 text-rose-600 font-bold py-2.5 px-4 rounded-xl text-xs text-center transition flex items-center justify-center">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Stat Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                {{-- Total Transaksi --}}
                <div class="bg-white rounded-xl border border-slate-100 p-4 text-center hover:border-slate-200 hover:shadow-xs transition-all duration-300 shadow-sm flex flex-col justify-between min-h-[105px]">
                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Total Transaksi</span>
                    <strong class="text-xl font-black text-slate-800 block mt-1.5">{{ $totals->orders }}</strong>
                    <span class="text-[9px] text-slate-400 mt-1 block">{{ count($rows) }} hari</span>
                </div>

                {{-- Total Penjualan --}}
                <div class="bg-white rounded-xl border border-slate-100 p-4 text-center hover:border-slate-200 hover:shadow-xs transition-all duration-300 shadow-sm flex flex-col justify-between min-h-[105px]">
                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Total Penjualan</span>
                    <strong class="text-sm sm:text-base font-black text-blue-600 block mt-1.5 whitespace-nowrap">Rp {{ number_format($totals->revenue, 0, ',', '.') }}</strong>
                    <span class="text-[9px] text-slate-400 mt-1 block">Harga Jual Pendaki</span>
                </div>

                {{-- Cashback Terpakai --}}
                <div class="bg-white rounded-xl border border-slate-100 p-4 text-center hover:border-slate-200 hover:shadow-xs transition-all duration-300 shadow-sm flex flex-col justify-between min-h-[105px]">
                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Cashback Terpakai</span>
                    <strong class="text-sm sm:text-base font-black text-rose-600 block mt-1.5 whitespace-nowrap">Rp {{ number_format($totals->cashback, 0, ',', '.') }}</strong>
                    <span class="text-[9px] text-slate-400 mt-1 block">Potongan Kupon</span>
                </div>

                {{-- Modal Basecamp --}}
                <div class="bg-white rounded-xl border border-slate-100 p-4 text-center hover:border-slate-200 hover:shadow-xs transition-all duration-300 shadow-sm flex flex-col justify-between min-h-[105px]">
                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Modal Basecamp</span>
                    <strong class="text-sm sm:text-base font-black text-amber-600 block mt-1.5 whitespace-nowrap">Rp {{ number_format($totals->modal, 0, ',', '.') }}</strong>
                    <span class="text-[9px] text-slate-400 mt-1 block">Biaya Asli Basecamp</span>
                </div>

                {{-- Laba Platform --}}
                <div class="bg-white rounded-xl border border-slate-100 p-4 text-center hover:border-slate-200 hover:shadow-xs transition-all duration-300 shadow-sm flex flex-col justify-between min-h-[105px]">
                    <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block">Laba Platform</span>
                    <strong class="text-sm sm:text-base font-black text-emerald-600 block mt-1.5 whitespace-nowrap">Rp {{ number_format($totals->profit, 0, ',', '.') }}</strong>
                    <span class="text-[9px] text-slate-400 mt-1 block">Margin Keuntungan</span>
                </div>
            </div>

            <!-- Chart -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-700 mb-4">Grafik Revenue Harian</h3>
                <canvas id="revenueChart" height="100"></canvas>
            </div>

            <!-- Tabel Harian -->
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-700">Rincian Per Hari</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] text-slate-500 uppercase font-bold">
                                <th class="text-left py-3 px-4">Tanggal</th>
                                <th class="text-center py-3 px-4">Transaksi</th>
                                <th class="text-right py-3 px-4">Penjualan (Revenue)</th>
                                <th class="text-right py-3 px-4">Cashback</th>
                                <th class="text-right py-3 px-4">Modal Basecamp</th>
                                <th class="text-right py-3 px-4">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($rows as $row)
                            <tr onclick="toggleDayDetails('{{ $row->date }}')" class="cursor-pointer hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 font-medium text-slate-700">
                                    <span class="inline-flex items-center">
                                        <i class="fa-solid fa-chevron-right text-[9px] text-slate-400 mr-2 transition-transform duration-200" id="icon-{{ $row->date }}"></i>
                                        <span>{{ $row->label }}</span>
                                    </span>
                                    <span class="text-[10px] text-slate-400 ml-1">{{ $row->day }}</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($row->orders > 0)
                                        <span class="bg-gede-100 text-gede-700 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $row->orders }}</span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold {{ $row->revenue > 0 ? 'text-blue-600' : 'text-slate-300' }}">
                                    Rp {{ number_format($row->revenue, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right {{ $row->cashback > 0 ? 'text-rose-600 font-bold' : 'text-slate-300' }}">
                                    @if($row->cashback > 0)
                                        (Rp {{ number_format($row->cashback, 0, ',', '.') }})
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold {{ $row->modal > 0 ? 'text-amber-600' : 'text-slate-300' }}">
                                    Rp {{ number_format($row->modal, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold {{ $row->profit > 0 ? 'text-gede-700' : ($row->profit < 0 ? 'text-rose-700' : 'text-slate-300') }}">
                                    Rp {{ number_format($row->profit, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr id="details-{{ $row->date }}" class="hidden bg-slate-50/40">
                                <td colspan="6" class="px-5 py-4 border-t border-slate-200/60">
                                    @if($row->bookings->count() > 0)
                                        <div class="overflow-hidden rounded-xl border border-slate-200/60 bg-white shadow-xs">
                                            <table class="w-full text-left text-[11px] text-slate-600">
                                                <thead class="bg-slate-50 font-bold uppercase text-[9px] text-slate-500 border-b border-slate-200/60">
                                                    <tr>
                                                        <th class="py-2.5 px-3">Kode Booking</th>
                                                        <th class="py-2.5 px-3">Basecamp</th>
                                                        <th class="py-2.5 px-3">Pendaki</th>
                                                        <th class="py-2.5 px-3 text-right">Total Bayar</th>
                                                        <th class="py-2.5 px-3 text-right">Modal Basecamp</th>
                                                        <th class="py-2.5 px-3 text-right">Laba Platform</th>
                                                        <th class="py-2.5 px-3 text-center">Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($row->bookings as $b)
                                                        @php
                                                            $bModal = \App\Helpers\BookingHelper::basecampRevenueAmount($b);
                                                            $bRental = (float) $b->rentals()->sum('subtotal');
                                                            $bProfit = $b->total_amount - $bModal;
                                                        @endphp
                                                        <tr class="hover:bg-slate-50/50 transition">
                                                            <td class="py-2.5 px-3 font-bold text-slate-800">
                                                                <a href="{{ route('admin.bookings.show', $b->uuid) }}" class="text-gede-600 hover:underline">
                                                                    {{ $b->booking_code }}
                                                                </a>
                                                            </td>
                                                            <td class="py-2.5 px-3">{{ $b->basecamp->name ?? '-' }}</td>
                                                            <td class="py-2.5 px-3 font-medium">{{ $b->user->name ?? '-' }}</td>
                                                            <td class="py-2.5 px-3 text-right font-semibold text-blue-600">Rp {{ number_format($b->total_amount, 0, ',', '.') }}</td>
                                                            <td class="py-2.5 px-3 text-right text-amber-600">
                                                                Rp {{ number_format($bModal, 0, ',', '.') }}
                                                                @if($bRental > 0)
                                                                    <div class="text-[10px] text-teal-600 font-semibold">termasuk sewa Rp {{ number_format($bRental, 0, ',', '.') }}</div>
                                                                @endif
                                                            </td>
                                                            <td class="py-2.5 px-3 text-right font-bold text-gede-700">Rp {{ number_format($bProfit, 0, ',', '.') }}</td>
                                                             <td class="py-2.5 px-3 text-center">
                                                                 @php
                                                                     $tTotal = $b->tickets->count();
                                                                     $tChecked = $b->tickets->where('status', 'checked_in')->count();
                                                                     
                                                                     if ($tChecked > 0 && $tChecked === $tTotal) {
                                                                         $statusLabel = 'Selesai';
                                                                         $statusClass = 'bg-blue-100 text-blue-800';
                                                                     } elseif ($tChecked > 0) {
                                                                         $statusLabel = 'Check-in';
                                                                         $statusClass = 'bg-indigo-100 text-indigo-800';
                                                                     } elseif ($b->status === 'completed') {
                                                                         $statusLabel = 'Selesai';
                                                                         $statusClass = 'bg-blue-100 text-blue-800';
                                                                     } elseif ($b->status === 'checked_in') {
                                                                         $statusLabel = 'Check-in';
                                                                         $statusClass = 'bg-indigo-100 text-indigo-800';
                                                                     } else {
                                                                         $statusLabel = 'Lunas';
                                                                         $statusClass = 'bg-emerald-100 text-emerald-800';
                                                                     }
                                                                 @endphp
                                                                 <span class="px-2 py-0.5 rounded-full text-[8.5px] font-black uppercase {{ $statusClass }}">
                                                                     {{ $statusLabel }}
                                                                 </span>
                                                             </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-center py-4 text-slate-400 text-xs font-semibold">
                                            Tidak ada transaksi terkonfirmasi untuk tanggal ini.
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Penjualan (Rp)',
                    data: @json($chartRevenue),
                    backgroundColor: 'rgba(59, 130, 246, 0.65)',
                    borderColor: '#3b82f6',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    yAxisID: 'y',
                },
                {
                    label: 'Modal Basecamp (Rp)',
                    data: @json($chartModal),
                    backgroundColor: 'rgba(245, 158, 11, 0.65)',
                    borderColor: '#f59e0b',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    yAxisID: 'y',
                },
                {
                    label: 'Laba Bersih (Rp)',
                    data: @json($chartProfit),
                    backgroundColor: 'rgba(1, 45, 29, 0.75)',
                    borderColor: '#012D1D',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    yAxisID: 'y',
                },
                {
                    label: 'Transaksi',
                    data: @json($chartOrders),
                    backgroundColor: 'rgba(13, 148, 136, 0.35)',
                    borderColor: '#0D9488',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { position: 'top', labels: { font: { size: 11 }, boxWidth: 14, padding: 12 } },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    ticks: { font: { size: 10 }, callback: function(v) { return 'Rp' + (v/1000).toFixed(0) + 'k'; } },
                    grid: { color: 'rgba(0,0,0,0.05)' },
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    ticks: { font: { size: 10 } },
                    grid: { display: false },
                }
            }
        }
    });
});

function toggleDayDetails(date) {
    const detailsRow = document.getElementById('details-' + date);
    const icon = document.getElementById('icon-' + date);
    if (detailsRow) {
        detailsRow.classList.toggle('hidden');
        if (icon) {
            if (detailsRow.classList.contains('hidden')) {
                icon.style.transform = 'rotate(0deg)';
            } else {
                icon.style.transform = 'rotate(90deg)';
            }
        }
    }
}
</script>
@endsection
