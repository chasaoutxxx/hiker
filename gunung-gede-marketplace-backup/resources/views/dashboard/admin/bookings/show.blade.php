@extends('layouts.app')

@section('title', 'Rincian Pesanan - ' . $booking->booking_code)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">

                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col space-y-6">
            <div class="card">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-4 mb-6 gap-4">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold font-outfit text-gede-600">Rincian Booking: {{ $booking->booking_code }}</h2>
                        <span class="text-xs text-slate-500">Basecamp: <strong>{{ $booking->basecamp->name }}</strong> &middot; Dibuat: {{ $booking->created_at->format('d-m-Y H:i') }}</span>
                    </div>
                    <div>
                        @if($booking->status === 'confirmed' || $booking->status === 'lunas')
                            <span class="bg-gede-100 text-gede-800 text-xs font-bold px-3 py-1  uppercase">LUNAS</span>
                        @elseif($booking->status === 'pending')
                            <span class="bg-gede-100 text-gede-800 text-xs font-bold px-3 py-1  uppercase">PENDING</span>
                        @elseif($booking->status === 'menunggu_konfirmasi')
                            <span class="bg-purple-100 text-purple-800 text-xs font-bold px-3 py-1  uppercase">MENUNGGU KONFIRMASI</span>
                        @elseif($booking->status === 'completed')
                            <span class="bg-blue-100 text-blue-800 text-xs font-bold px-3 py-1  uppercase">SELESAI</span>
                        @elseif($booking->status === 'checked_in')
                            <span class="bg-teal-100 text-teal-800 text-xs font-bold px-3 py-1  uppercase">CHECK-IN</span>
                        @elseif($booking->status === 'ditolak')
                            <span class="bg-rose-100 text-rose-800 text-xs font-bold px-3 py-1  uppercase">DITOLAK</span>
                        @elseif($booking->status === 'cancelled')
                            <span class="bg-gray-150 text-slate-500 text-xs font-bold px-3 py-1  uppercase">BATAL</span>
                        @elseif($booking->status === 'expired')
                            <span class="bg-gray-150 text-slate-500 text-xs font-bold px-3 py-1  uppercase">KADALUWARSA</span>
                        @else
                            <span class="bg-gray-150 text-slate-500 text-xs font-bold px-3 py-1  uppercase">BATAL</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm text-slate-500 mb-8">
                    <div>
                        <strong class="text-slate-700 block mb-1">Pimpinan Kelompok / Pemesan</strong>
                        {{ $booking->user->name }} | {{ $booking->user->email }} | {{ $booking->user->phone }}
                    </div>
                    <div>
                        <strong class="text-slate-700 block mb-1">Tanggal Pendakian</strong>
                        <i class="fa-solid fa-calendar-day text-gede-500 mr-1"></i> {{ $booking->check_in_date->format('d M Y') }}<br>
                        <span class="text-[10px] text-slate-400">Booking: {{ $booking->created_at->format('H:i') }} WIB</span>
                    </div>
                    <div>
                        <strong class="text-slate-700 block mb-1">Layanan Paket</strong>
                        {{ $booking->package->name }}
                    </div>
                    <div>
                        <strong class="text-slate-700 block mb-1">Jumlah Anggota</strong>
                        <span class="text-slate-800 font-bold">{{ $booking->members->count() }} Orang</span>
                    </div>
                    <div>
                        <strong class="text-slate-700 block mb-1">Total Pembayaran</strong>
                        <span class="text-slate-800 font-bold">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        @if(($booking->cashback_used ?? 0) > 0)
                            <div class="text-[10px] text-emerald-700 font-bold mt-0.5">Cashback: -Rp {{ number_format($booking->cashback_used, 0, ',', '.') }}</div>
                        @endif
                    </div>
                    <div>
                        <strong class="text-slate-700 block mb-1">Basecamp Operasional</strong>
                        @if(in_array($booking->status, ['confirmed', 'lunas', 'completed', 'checked_in']))
                            <span class="text-slate-800 font-bold">{{ $booking->basecamp->name }}</span>
                        @else
                            <span class="text-amber-700 font-bold bg-amber-50 px-2.5 py-1 rounded border border-amber-200/60 inline-flex items-center gap-1 text-xs">
                                <i class="fa-solid fa-lock text-[10px]"></i> Basecamp Terkonfirmasi (Terkunci Permanen)
                            </span>
                        @endif
                        @if(auth()->user()->isSuperAdmin())
                            <button type="button" onclick="document.getElementById('reassignModal').classList.remove('hidden')" class="text-xs text-gede-600 hover:text-gede-700 font-bold underline ml-2">Ubah Basecamp</button>
                        @endif
                    </div>
                </div>

                @php
                    $unitCost = $booking->unit_cost ?? 0;
                    $memberCount = $booking->members->count();
                    $ticketRevenue = $unitCost * $memberCount;
                    $rentalRevenue = $booking->relationLoaded('rentals') ? $booking->rentals->sum('subtotal') : 0;
                    $totalRevenue = $ticketRevenue + $rentalRevenue;
                @endphp
                <div class="bg-gede-50/40 border border-gede-200 p-6  mb-8">
                    <h3 class="text-base font-bold font-outfit text-gede-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice"></i> Rincian Pendapatan
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Harga Tiket/Paket per Orang (Original)</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format($unitCost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Jumlah Anggota</span>
                            <span class="font-bold text-slate-800">{{ $memberCount }} Orang</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-gede-100 pb-2">
                            <span class="text-slate-600">Subtotal Tiket/Paket (Basecamp)</span>
                            <span class="font-bold text-gede-700">Rp {{ number_format($ticketRevenue, 0, ',', '.') }}</span>
                        </div>

                        @if($rentalRevenue > 0)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Pendapatan Sewa Alat</span>
                            <span class="font-bold text-gede-700">Rp {{ number_format($rentalRevenue, 0, ',', '.') }}</span>
                        </div>
                        @endif

                        <div class="flex justify-between items-center text-base">
                            <span class="font-bold text-gede-900">Total Pendapatan Basecamp</span>
                            <span class="font-black text-gede-700 text-lg">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs text-slate-400 pt-1 border-t border-dashed border-gede-100">
                            <span>Harga Jual (Markup)</span>
                            <span class="font-bold text-gede-500">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-gede-600 font-bold">Laba Platform (Markup)</span>
                            <span class="font-bold text-gede-600">Rp {{ number_format($booking->total_amount - $ticketRevenue, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Rental Items Table -->
                @if($booking->relationLoaded('rentals') && $booking->rentals->isNotEmpty())
                <div class="bg-white border border-slate-200 p-4 mb-6">
                    <h4 class="text-sm font-bold text-gede-700 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-toolbox"></i> Peralatan Sewa
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-[10px] text-slate-500 font-extrabold uppercase">
                                    <th class="py-2 px-3">Nama Alat</th>
                                    <th class="py-2 px-3 text-center">Jumlah</th>
                                    <th class="py-2 px-3 text-right">Harga/Hari</th>
                                    <th class="py-2 px-3 text-center">Hari</th>
                                    <th class="py-2 px-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($booking->rentals as $rental)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium text-slate-700">{{ $rental->rentalItem?->name ?? 'Alat' }}</td>
                                    <td class="py-2.5 px-3 text-center text-slate-500">{{ $rental->quantity }}</td>
                                    <td class="py-2.5 px-3 text-right text-slate-600">Rp{{ number_format($rental->price_per_day, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-center text-slate-500">{{ $rental->duration_days }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-gede-700">Rp{{ number_format($rental->subtotal, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <h3 class="text-lg font-bold font-outfit text-gede-600 mb-4 border-t border-slate-100 pt-6">Data Pimpinan Kelompok & Anggota</h3>
                <div class="space-y-4">
                    <div class="bg-blue-50/50 border border-blue-200 p-5  flex items-center justify-between text-sm">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 bg-blue-100 text-blue-600  flex items-center justify-center text-lg">
                                <i class="fa-solid fa-users"></i>
                            </span>
                            <div>
                                <strong class="text-blue-900 block font-bold">Total Anggota Kelompok</strong>
                                <span class="text-xs text-blue-700">Termasuk ketua kelompok</span>
                            </div>
                        </div>
                        <strong class="text-2xl font-black font-outfit text-blue-900">{{ $booking->members->count() }} Orang</strong>
                    </div>

                    @php
                        $leader = $booking->members->firstWhere('is_leader', true) ?? $booking->members->first();
                    @endphp

                    @if($leader)
                        <div class="border border-gray-150 p-6  space-y-4 bg-gede-50/20">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <strong class="text-sm font-bold text-gede-700">{{ $leader->name }}</strong>
                                        <span class="text-xs uppercase font-extrabold tracking-widest px-2 py-0.5  bg-gede-accent/20 text-gede-700">
                                            Ketua Kelompok
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        <span>NIK: {{ $leader->nik }}</span> | <span>Gender: {{ ucfirst($leader->gender) }}</span> | <span>No HP: {{ $leader->phone ?? '-' }}</span>
                                    </div>
                                </div>

                                @php $groupTicket = $booking->tickets->first(); @endphp
                                @if($groupTicket)
                                    <div class="text-right">
                                        @if($groupTicket->status === 'checked_in')
                                            <span class="bg-blue-100 text-blue-800 text-[10px] font-bold px-3 py-1  uppercase">CHECKED-IN</span>
                                        @else
                                            <form action="{{ route('basecamp.ticket.checkin') }}" method="POST" class="inline m-0 p-0">
                                                @csrf
                                                <input type="hidden" name="ticket_code" value="{{ $groupTicket->ticket_code }}">
                                                <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                                                    Check-In Sekarang
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs text-slate-500 border-t border-slate-100 pt-3">
                                <div>
                                    <strong class="text-slate-700 block mb-1">Alamat Domisili</strong>
                                    {{ $leader->address ?? 'Belum diisi' }}
                                </div>
                                <div>
                                    <strong class="text-slate-700 block mb-1">Kontak Darurat</strong>
                                    {{ $leader->emergency_contact_name ?? '-' }} ({{ $leader->emergency_contact_phone ?? '-' }}) - Hubungan: {{ $leader->emergency_contact_relation ?? '-' }}
                                </div>
                            </div>

                            <div class="flex gap-3 pt-2">
                                @if($leader->ktp_path)
                                    <a href="{{ route('private.file', $leader->ktp_path) }}" target="_blank" class="bg-white hover:bg-slate-50 text-gede-600 border border-slate-200 text-xs font-bold px-3.5 py-2  shadow-sm transition flex items-center">
                                        <i class="fa-solid fa-id-card mr-1.5 text-gede-500"></i> Lihat Foto KTP
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500 border border-dashed border-slate-200 px-3.5 py-2 "><i class="fa-solid fa-ban mr-1"></i> KTP belum diunggah</span>
                                @endif

                                @if($leader->health_certificate_path)
                                    <a href="{{ route('private.file', $leader->health_certificate_path) }}" target="_blank" class="bg-white hover:bg-slate-50 text-gede-600 border border-slate-200 text-xs font-bold px-3.5 py-2  shadow-sm transition flex items-center">
                                        <i class="fa-solid fa-file-medical mr-1.5 text-gede-500"></i> Lihat Surat Sehat
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500 border border-dashed border-slate-200 px-3.5 py-2 "><i class="fa-solid fa-ban mr-1"></i> Surat Sehat belum diunggah</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if(in_array($booking->status, ['ditolak', 'cancelled']) && $booking->cancellation_reason)
                    <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-5 -r-3xl mt-6 text-sm">
                        <strong class="font-bold block mb-1">Alasan Pembatalan / Penolakan:</strong>
                        <p class="text-xs text-rose-700 leading-relaxed">{{ $booking->cancellation_reason }}</p>
                        @if($booking->cancelled_at)
                            <span class="text-[10px] text-slate-400 mt-2 block">Dibatalkan pada: {{ $booking->cancelled_at->format('d-m-Y H:i') }}</span>
                        @endif
                    </div>
                @endif

                @php
                    $latestPayment = $booking->payments()->latest()->first();
                @endphp

                @if($latestPayment)
                    <h3 class="text-lg font-bold font-outfit text-gede-600 mb-4 border-t border-slate-100 pt-6">Detail Pembayaran & Bukti Transfer</h3>
                    <div class="border border-gray-150 p-6  bg-gede-50/20 mb-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm text-slate-500 mb-6">
                            <div>
                                <strong class="text-slate-700 block mb-1">Metode Pembayaran</strong>
                                <span class="uppercase font-bold text-gede-700">{{ $latestPayment->payment_method }}</span>
                            </div>
                            <div>
                                <strong class="text-slate-700 block mb-1">ID Transaksi</strong>
                                <span class="font-mono text-xs">{{ $latestPayment->transaction_id }}</span>
                            </div>
                            <div>
                                <strong class="text-slate-700 block mb-1">Dibayar Transfer</strong>
                                <span class="font-extrabold text-gede-600">Rp {{ number_format($latestPayment->amount ?? $booking->total_amount, 0, ',', '.') }}</span>
                                @if(($booking->cashback_used ?? 0) > 0)
                                    <div class="text-[10px] text-emerald-700 font-bold mt-0.5">
                                        Cashback: -Rp {{ number_format($booking->cashback_used, 0, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        Total tagihan akhir: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>
                            <div>
                                <strong class="text-slate-700 block mb-1">Status Pembayaran</strong>
                                @if($latestPayment->status === 'paid')
                                    <span class="bg-gede-100 text-gede-800 text-xs font-bold px-2.5 py-0.5  uppercase">LUNAS / BERHASIL</span>
                                @elseif($latestPayment->status === 'pending')
                                    <span class="bg-purple-100 text-purple-800 text-xs font-bold px-2.5 py-0.5  uppercase">MENUNGGU VERIFIKASI</span>
                                @elseif($latestPayment->status === 'expired')
                                    <span class="bg-gede-100 text-gede-800 text-xs font-bold px-2.5 py-0.5  uppercase">KEDALUWARSA</span>
                                @else
                                    <span class="bg-rose-100 text-rose-800 text-xs font-bold px-2.5 py-0.5  uppercase">GAGAL / DITOLAK</span>
                                @endif
                            </div>
                        </div>

                        @if($latestPayment->proof_of_transfer)
                            <div class="bg-white border border-slate-200 p-4  mb-4">
                                <h4 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                                    <i class="fa-solid fa-receipt text-gede-500"></i> Bukti Transfer
                                </h4>
                                <a href="{{ route('private.file', $latestPayment->proof_of_transfer) }}" target="_blank">
                                    <img src="{{ route('private.file', $latestPayment->proof_of_transfer) }}" alt="Bukti Transfer" class="w-full  border border-slate-100 max-h-80 object-contain">
                                </a>
                            </div>
                        @endif

                        @if($booking->status === 'menunggu_konfirmasi')
                            <div class="border-t border-slate-100 pt-6 flex flex-col sm:flex-row gap-4 justify-end">
                                <div class="flex-1 sm:flex-initial">
                                    <button type="button" onclick="toggleRejectionForm()" class="w-full bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-bold text-xs px-6 py-3  transition flex items-center justify-center gap-1.5 shadow-sm">
                                        <i class="fa-solid fa-xmark"></i> Tolak Pembayaran
                                    </button>
                                </div>

                                <form action="{{ route('admin.booking.confirm', $booking->uuid) }}" method="POST" class="m-0 p-0 flex-1 sm:flex-initial">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin mengonfirmasi pembayaran ini dan menerbitkan tiket?')" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-check"></i> Konfirmasi & Terbitkan Tiket
                                    </button>
                                </form>
                            </div>

                            <div id="rejectionFormContainer" class="hidden border-t border-slate-100 pt-6 mt-4">
                                <form action="{{ route('admin.booking.reject', $booking->uuid) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Alasan Penolakan <span class="text-rose-500">*</span></label>
                                        <textarea name="rejection_reason" required rows="3" placeholder="Masukkan alasan penolakan pembayaran..." class="w-full text-sm border border-slate-200  px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent"></textarea>
                                        @error('rejection_reason')
                                            <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="flex justify-end gap-3">
                                        <button type="button" onclick="toggleRejectionForm()" class="bg-slate-100 hover:bg-gray-200 text-slate-600 font-bold text-xs px-4 py-2  transition">Batal</button>
                                        <button type="submit" class="bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs px-4 py-2  transition">Kirim Penolakan</button>
                                    </div>
                                </form>
                            </div>

                            <script>
                                function toggleRejectionForm() {
                                    var container = document.getElementById('rejectionFormContainer');
                                    container.classList.toggle('hidden');
                                    if(!container.classList.contains('hidden')){
                                        container.scrollIntoView({ behavior: 'smooth' });
                                    }
                                }
                            </script>
                        @endif

                        @if($booking->status === 'confirmed' || $booking->status === 'completed')
                            <div class="border-t border-slate-100 pt-6 flex flex-col sm:flex-row gap-4 justify-end">
                                <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="w-full sm:w-auto border border-gede-300 hover:border-gede-500 text-gede-700 hover:text-gede-600 font-bold text-xs px-6 py-3  transition flex items-center justify-center gap-1.5 bg-white shadow-sm">
                                    <i class="fa-solid fa-download"></i> Download E-Tiket (PDF)
                                </a>
                            </div>
                        @endif

                        @if(in_array($booking->status, ['confirmed', 'lunas', 'completed']))
                            <div class="border-t border-slate-100 pt-6 mt-2">
                                <h4 class="text-sm font-bold text-gede-600 mb-3 flex items-center gap-2">
                                    <i class="fa-solid fa-money-bill-wave"></i> Refund
                                </h4>
                                <form action="{{ route('basecamp.booking.refund', $booking->uuid) }}" method="POST" class="flex flex-col sm:flex-row gap-3 items-end">
                                    @csrf
                                    <div class="flex-1 w-full">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Jumlah Refund (maks Rp {{ number_format($booking->total_amount, 0, ',', '.') }})</label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-bold">Rp</span>
                                            <input type="number" name="refund_amount" min="0" max="{{ $booking->total_amount }}" step="1" required placeholder="0" class="w-full border border-slate-200  pl-9 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-gede-500 focus:border-transparent">
                                        </div>
                                    </div>
                                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin memproses refund ini?')" class="w-full sm:w-auto bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-rotate-left"></i> Proses Refund
                                    </button>
                                </form>
                                @if($booking->refund_amount > 0)
                                    <div class="mt-3 bg-blue-50 border border-blue-200  px-4 py-2.5 text-xs">
                                        <span class="font-bold text-blue-700">Refund telah diproses:</span>
                                        <span class="text-blue-800">Rp {{ number_format($booking->refund_amount, 0, ',', '.') }}</span>
                                        @if($booking->refunded_at)
                                            <span class="text-blue-500">({{ $booking->refunded_at->format('d M Y H:i') }})</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-6 border-t border-slate-100 pt-6">
                                    <h4 class="text-sm font-bold text-gede-600 mb-3 flex items-center gap-2">
                                        <i class="fa-solid fa-file-invoice"></i> Pengajuan Refund (User)
                                    </h4>
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-xs text-slate-500 font-semibold">
                                            @if($booking->refund_request_allowed)
                                                Pengajuan refund <span class="text-gede-600 font-black">AKTIF</span> — user dapat mengajukan refund di aplikasi.
                                            @else
                                                Pengajuan refund <span class="text-red-500 font-black">NONAKTIF</span> — aktifkan setelah user menghubungi CS.
                                            @endif
                                        </p>
                                        <form action="{{ route('basecamp.booking.refund-request.toggle', $booking->uuid) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center gap-1.5">
                                                <i class="fa-solid {{ $booking->refund_request_allowed ? 'fa-toggle-on text-gede-500' : 'fa-toggle-off' }}"></i>
                                                {{ $booking->refund_request_allowed ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(auth()->user()->isSuperAdmin() && $booking->basecamp->trail_id)
    @php
        $trailBasecamps = \App\Domain\Basecamp\Models\Basecamp::where('trail_id', $booking->basecamp->trail_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    @endphp
    <div id="reassignModal" class="hidden fixed inset-0 z-[80] flex items-center justify-center bg-black/50">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
            <h3 class="text-lg font-bold font-outfit text-slate-800 mb-2">Ubah Basecamp</h3>
            <p class="text-xs text-slate-500 mb-4">Pilih basecamp baru untuk booking <strong>{{ $booking->booking_code }}</strong>.</p>
            <form action="{{ route('admin.booking.reassign-basecamp', $booking->uuid) }}" method="POST">
                @csrf
                <select name="basecamp_id" class="w-full border border-slate-200 rounded px-3 py-2 text-sm font-bold text-slate-700 mb-4">
                    @foreach($trailBasecamps as $bc)
                        <option value="{{ $bc->id }}" {{ $bc->id === $booking->basecamp_id ? 'selected' : '' }}>
                            {{ $bc->name }} {{ $bc->id === $booking->basecamp_id ? '(saat ini)' : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('reassignModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 rounded hover:bg-slate-200">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-gede-600 rounded hover:bg-gede-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
