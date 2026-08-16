@extends('layouts.app')

@section('title', 'Rincian Pesanan (' . $booking->basecamp->name . ') - ' . $booking->booking_code)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar (Hidden on mobile) -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Booking Details Content (Full width on mobile) -->
        <div class="admin-main-col space-y-6">
            <div class="card">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-4 mb-6 gap-4">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold font-outfit text-gede-600">Rincian Booking: {{ $booking->booking_code }} ({{ $booking->basecamp->name }})</h2>
                        <span class="text-xs text-slate-500">Dibuat pada: {{ $booking->created_at->format('d-m-Y H:i') }}</span>
                    </div>
                    <div>
                        @if($booking->source === 'mobile')
                            <span class="bg-sky-100 text-sky-700 text-xs font-bold px-3 py-1 rounded uppercase mr-1" title="Dibuat dari aplikasi">APP</span>
                        @else
                            <span class="bg-slate-100 text-slate-600 text-xs font-bold px-3 py-1 rounded uppercase mr-1" title="Dibuat dari web">WEB</span>
                        @endif
                        @if($booking->status === 'confirmed' || $booking->status === 'lunas')
                            <span class="bg-gede-100 text-gede-800 text-xs font-bold px-3 py-1  uppercase">LUNAS</span>
                        @elseif($booking->status === 'pending')
                            <span class="bg-gede-100 text-amber-800 text-xs font-bold px-3 py-1  uppercase">PENDING</span>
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
                            <span class="bg-gray-150 text-gray-500 text-xs font-bold px-3 py-1  uppercase">BATAL</span>
                        @endif
                    </div>
                </div>

                <!-- Info Grid -->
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
                </div>

                <!-- Rincian Pendapatan Basecamp -->
                @php
                    $unitCost = $booking->unit_cost ?? 0;
                    $memberCount = $booking->members->count();
                    $ticketRevenue = $unitCost * $memberCount;
                    $rentalRevenue = $booking->relationLoaded('rentals') ? $booking->rentals->sum('subtotal') : 0;
                    $totalRevenue = $ticketRevenue + $rentalRevenue;
                @endphp
                <div class="bg-gede-50/40 border border-gede-200 p-6  mb-8">
                    <h3 class="text-base font-bold font-outfit text-gede-800 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice"></i> Rincian Pendapatan Basecamp
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Harga Tiket/Paket per Orang</span>
                            <span class="font-bold text-slate-800">Rp {{ number_format($unitCost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Jumlah Anggota</span>
                            <span class="font-bold text-slate-800">{{ $memberCount }} Orang</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-gede-100 pb-2">
                            <span class="text-slate-600">Subtotal Tiket/Paket</span>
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

                <!-- List of hikers / members -->
                <h3 class="text-lg font-bold font-outfit text-gede-600 mb-4 border-t border-slate-100 pt-6">Data Pimpinan Kelompok & Anggota</h3>
                <div class="space-y-4">
                    <!-- Total Count Card -->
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
                                
                                <!-- Ticket & Check-in status -->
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

                            <!-- Document verify buttons -->
                            <div class="flex gap-3 pt-2">
                                @if($leader->ktp_path)
                                    <a href="{{ route('private.file', $leader->ktp_path) }}" target="_blank" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center gap-2">
                                        <i class="fa-solid fa-id-card mr-1.5 text-gede-500"></i> Lihat Foto KTP
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500 border border-dashed border-slate-200 px-3.5 py-2 "><i class="fa-solid fa-ban mr-1"></i> KTP belum diunggah</span>
                                @endif

                                @if($leader->health_certificate_path)
                                    <a href="{{ route('private.file', $leader->health_certificate_path) }}" target="_blank" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center gap-2">
                                        <i class="fa-solid fa-file-medical mr-1.5 text-gede-500"></i> Lihat Surat Sehat
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500 border border-dashed border-slate-200 px-3.5 py-2 "><i class="fa-solid fa-ban mr-1"></i> Surat Sehat belum diunggah</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Rejection Alert -->
                @if(in_array($booking->status, ['ditolak', 'cancelled']) && $booking->cancellation_reason)
                    <div class="bg-rose-50 border-l-4 border-rose-500 text-rose-800 p-5 -r-3xl mt-6 text-sm">
                        <strong class="font-bold block mb-1">Alasan Pembatalan / Penolakan:</strong>
                        <p class="text-xs text-rose-700 leading-relaxed">{{ $booking->cancellation_reason }}</p>
                        @if($booking->cancelled_at)
                            <span class="text-[10px] text-slate-400 mt-2 block">Dibatalkan pada: {{ $booking->cancelled_at->format('d-m-Y H:i') }}</span>
                        @endif
                    </div>
                @endif

                <!-- Payment Verification Section -->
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
                                <strong class="text-slate-700 block mb-1">Total Pendapatan Basecamp</strong>
                                <span class="font-extrabold text-gede-600">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</span>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    Tiket: Rp {{ number_format($ticketRevenue, 0, ',', '.') }}
                                    @if($rentalRevenue > 0)
                                    <span class="mx-1">|</span> Sewa: Rp {{ number_format($rentalRevenue, 0, ',', '.') }}
                                    @endif
                                </div>
                            </div>
                            <div>
                                <strong class="text-slate-700 block mb-1">Status Pembayaran</strong>
                                @if($latestPayment->status === 'paid')
                                    <span class="bg-gede-100 text-gede-800 text-xs font-bold px-2.5 py-0.5  uppercase">LUNAS / BERHASIL</span>
                                @elseif($latestPayment->status === 'pending')
                                    <span class="bg-purple-100 text-purple-800 text-xs font-bold px-2.5 py-0.5  uppercase">MENUNGGU VERIFIKASI</span>
                                @elseif($latestPayment->status === 'expired')
                                    <span class="bg-gede-100 text-amber-800 text-xs font-bold px-2.5 py-0.5  uppercase">KEDALUWARSA</span>
                                @else
                                    <span class="bg-rose-100 text-rose-800 text-xs font-bold px-2.5 py-0.5  uppercase">GAGAL / DITOLAK</span>
                                @endif
                            </div>
                        </div>

                        <!-- Bukti Transfer (Hanya Super Admin) -->
                        @if(auth()->user()->isSuperAdmin() && $latestPayment->proof_of_transfer)
                            <div class="bg-white border border-slate-200 p-4  mb-4">
                                <h4 class="text-sm font-bold text-slate-700 mb-3 flex items-center gap-2">
                                    <i class="fa-solid fa-receipt text-gede-500"></i> Bukti Transfer
                                </h4>
                                <a href="{{ route('private.file', $latestPayment->proof_of_transfer) }}" target="_blank">
                                    <img src="{{ route('private.file', $latestPayment->proof_of_transfer) }}" alt="Bukti Transfer" class="w-full  border border-slate-100 max-h-80 object-contain">
                                </a>
                            </div>
                        @endif

                        <!-- Admin Action Buttons (Super Admin only) -->
                        @if(auth()->user()->isSuperAdmin() && $booking->status === 'menunggu_konfirmasi')
                            <div class="border-t border-slate-100 pt-6 flex flex-col sm:flex-row gap-4 justify-end">
                                <div class="flex-1 sm:flex-initial">
                                    <button type="button" onclick="toggleRejectionForm()" class="w-full bg-red-600 hover:bg-red-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-xmark"></i> Tolak Pembayaran
                                    </button>
                                </div>
                                
                                <form action="{{ route('basecamp.booking.confirm', $booking->uuid) }}" method="POST" class="m-0 p-0 flex-1 sm:flex-initial">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin mengonfirmasi pembayaran ini dan menerbitkan tiket?')" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-check"></i> Konfirmasi & Terbitkan Tiket
                                    </button>
                                </form>
                            </div>

                            <!-- Rejection Form (Hidden by default) -->
                            <div id="rejectionFormContainer" class="hidden border-t border-slate-100 pt-6 mt-4">
                                <form action="{{ route('basecamp.booking.reject', $booking->uuid) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Alasan Penolakan <span class="text-rose-500">*</span></label>
                                        <textarea name="rejection_reason" required rows="3" placeholder="Masukkan alasan penolakan pembayaran, alasan ini akan ditampilkan kepada pendaki..." class="w-full text-sm border border-slate-200  px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-transparent"></textarea>
                                        @error('rejection_reason')
                                            <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="flex justify-end gap-3">
                                        <button type="button" onclick="toggleRejectionForm()" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition">Batal</button>
                                        <button type="submit" class="bg-red-600 hover:bg-red-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">Kirim Penolakan</button>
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

                        <!-- Download E-Tiket -->
                        @if($booking->status === 'confirmed' || $booking->status === 'completed')
                            <div class="border-t border-slate-100 pt-6 flex flex-col sm:flex-row gap-4 justify-end">
                                <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-download"></i> Download E-Tiket (PDF)
                                </a>
                            </div>
                        @endif

                        @if(auth()->user()->isSuperAdmin() && in_array($booking->status, ['confirmed', 'lunas', 'completed']))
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
                                    <button type="submit" onclick="return confirm('Apakah Anda yakin ingin memproses refund ini?')" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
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

                                <div class="mt-4 border-t border-slate-100 pt-4">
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
                                    @php
                                        $refundReqs = $booking->refundRequests()->latest('id')->get();
                                    @endphp
                                    @if($refundReqs->isNotEmpty())
                                        <div class="mt-3 space-y-3">
                                            @foreach($refundReqs as $refundReq)
                                                <div class="bg-slate-50 border border-slate-200  px-4 py-3">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <div class="flex-1 min-w-0">
                                                            <div class="flex items-center gap-2 mb-1">
                                                                <span class="text-[10px] font-black text-slate-600 bg-white border border-slate-200 px-2 py-0.5 ">#{{ $refundReq->id }}</span>
                                                                <span class="text-[10px] font-black px-2 py-0.5 
                                                                    @if($refundReq->status === 'pending') bg-amber-100 text-amber-700
                                                                    @elseif($refundReq->status === 'approved') bg-emerald-100 text-emerald-700
                                                                    @else bg-red-100 text-red-600 @endif">
                                                                    {{ strtoupper($refundReq->status) }}
                                                                </span>
                                                                <span class="text-[10px] text-slate-400">{{ $refundReq->created_at->format('d M Y H:i') }}</span>
                                                            </div>
                                                            <p class="text-xs text-slate-600 font-semibold">{{ $refundReq->reason }}</p>
                                                            @if($refundReq->admin_note)
                                                                <p class="text-[11px] text-slate-400 mt-1"><strong>Catatan admin:</strong> {{ $refundReq->admin_note }}</p>
                                                            @endif
                                                        </div>
                                                        @if($refundReq->status === 'pending')
                                                            <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                                                                <form method="POST" action="{{ route('basecamp.refund-request.approve', $refundReq->id) }}" onsubmit="return confirm('Setujui dan proses refund ini?')">
                                                                    @csrf
                                                                    <input type="hidden" name="refund_amount" value="{{ $booking->total_amount }}">
                                                                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                                                                        <i class="fa-solid fa-check"></i> Setujui & Refund
                                                                    </button>
                                                                </form>
                                                                <form method="POST" action="{{ route('basecamp.refund-request.reject', $refundReq->id) }}" onsubmit="return confirm('Tolak pengajuan refund ini?')">
                                                                    @csrf
                                                                    <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-600 text-[10px] font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1">
                                                                        <i class="fa-solid fa-xmark"></i> Tolak
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
