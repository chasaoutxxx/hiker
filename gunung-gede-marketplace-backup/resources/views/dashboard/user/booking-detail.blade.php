@extends('layouts.app')

@section('title', 'Detail Booking - ' . $booking->booking_code)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-4">
        <a href="{{ route('user.index') }}" class="text-xs font-bold text-gede-600 hover:text-gede-700 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <!-- Status Banner -->
    <div class="rounded-2xl overflow-hidden mb-5 border border-slate-200/80 shadow-xs p-0">
        @if(in_array($booking->status, ['confirmed', 'lunas', 'paid']))
            <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background: linear-gradient(135deg, #012d1d 0%, #059669 100%); color: #ffffff;">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-check-circle text-2xl" style="color: #6ee7b7;"></i>
                    <div>
                        <h3 class="font-bold text-sm" style="color: #ffffff !important;">Pembayaran Lunas</h3>
                        <p class="text-[11px]" style="color: #d1fae5 !important;">Tiket sudah diterbitkan. Selamat mendaki!</p>
                    </div>
                </div>
            </div>
        @elseif($booking->status === 'pending')
            <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%); color: #ffffff;">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-clock text-2xl" style="color: #fde68a;"></i>
                    <div>
                        <h3 class="font-bold text-sm" style="color: #ffffff !important;">Menunggu Pembayaran</h3>
                        <p class="text-[11px]" style="color: #fef3c7 !important;">Silakan selesaikan pembayaran untuk menerbitkan tiket.</p>
                    </div>
                </div>
                <a href="{{ route('payment.show', $booking->uuid) }}" class="bg-white text-amber-900 hover:bg-amber-50 font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-xs transition flex items-center justify-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-credit-card text-amber-700"></i> Selesaikan Pembayaran (iPaymu / Transfer)
                </a>
            </div>
        @elseif($booking->status === 'menunggu_konfirmasi')
            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #6b21a8 0%, #7e22ce 100%); color: #ffffff;">
                <i class="fa-solid fa-hourglass-half text-2xl" style="color: #e9d5ff;"></i>
                <div>
                    <h3 class="font-bold text-sm" style="color: #ffffff !important;">Proses Pengecekan / Verifikasi</h3>
                    <p class="text-[11px]" style="color: #f3e8ff !important;">Bukti pembayaran Anda sudah kami terima dan sedang diverifikasi oleh admin/basecamp.</p>
                </div>
            </div>
        @elseif($booking->status === 'ditolak')
            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%); color: #ffffff;">
                <i class="fa-solid fa-circle-xmark text-2xl" style="color: #fca5a5;"></i>
                <div>
                    <h3 class="font-bold text-sm" style="color: #ffffff !important;">Pembayaran Ditolak</h3>
                    <p class="text-[11px]" style="color: #ffe4e6 !important;">Pembayaran ditolak. Silakan hubungi admin atau unggah bukti transfer yang valid.</p>
                </div>
            </div>
        @elseif($booking->status === 'completed')
            <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); color: #ffffff;">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-flag-checkered text-2xl" style="color: #93c5fd;"></i>
                    <div>
                        <h3 class="font-bold text-sm" style="color: #ffffff !important;">Pendakian Selesai</h3>
                        <p class="text-[11px]" style="color: #dbeafe !important;">Terima kasih telah menggunakan layanan kami.</p>
                    </div>
                </div>
            </div>
        @elseif($booking->status === 'checked_in')
            <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%); color: #ffffff;">
                <div class="flex items-center gap-3">
                    <i class="fa-solid fa-user-check text-2xl" style="color: #99f6e4;"></i>
                    <div>
                        <h3 class="font-bold text-sm" style="color: #ffffff !important;">Sudah Check-In di Basecamp</h3>
                        <p class="text-[11px]" style="color: #ccfbf1 !important;">Selamat mendaki! Harap utamakan keselamatan dan ikuti aturan pendakian.</p>
                    </div>
                </div>
            </div>
        @elseif($booking->status === 'cancelled')
            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: #ffffff;">
                <i class="fa-solid fa-ban text-2xl" style="color: #f87171;"></i>
                <div>
                    <h3 class="font-bold text-sm" style="color: #ffffff !important;">Pemesanan Dibatalkan</h3>
                    <p class="text-[11px]" style="color: #e2e8f0 !important;">Pemesanan ini telah dibatalkan. {{ $booking->cancellation_reason ? 'Alasan: ' . $booking->cancellation_reason : '' }}</p>
                </div>
            </div>
        @elseif($booking->status === 'expired')
            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #334155 0%, #475569 100%); color: #ffffff;">
                <i class="fa-solid fa-clock text-2xl" style="color: #fb923c;"></i>
                <div>
                    <h3 class="font-bold text-sm" style="color: #ffffff !important;">Batas Waktu Pembayaran Habis</h3>
                    <p class="text-[11px]" style="color: #e2e8f0 !important;">Waktu pembayaran telah kadaluarsa. Silakan lakukan pemesanan ulang.</p>
                </div>
            </div>
        @else
            <div class="px-5 py-4 flex items-center gap-3" style="background: linear-gradient(135deg, #475569 0%, #64748b 100%); color: #ffffff;">
                <i class="fa-solid fa-circle-question text-2xl" style="color: #e2e8f0;"></i>
                <div>
                    <h3 class="font-bold text-sm" style="color: #ffffff !important;">{{ ucfirst($booking->status) }}</h3>
                    <p class="text-[11px]" style="color: #f1f5f9 !important;">Status tidak dikenal. Hubungi admin jika ada kendala.</p>
                </div>
            </div>
        @endif
        @if($booking->reschedule_status === 'pending')
            <div class="px-5 py-3 flex items-center gap-3" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%); color: #ffffff;">
                <i class="fa-solid fa-calendar-clock text-xl" style="color: #fde68a;"></i>
                <div>
                    <h3 class="font-bold text-xs" style="color: #ffffff !important;">Permintaan Ubah Jadwal Menunggu Konfirmasi</h3>
                    <p class="text-[10px]" style="color: #fef3c7 !important;">Permintaan perubahan jadwal ke {{ $booking->reschedule_requested_to?->format('d M Y') }} sedang diproses admin.</p>
                </div>
            </div>
        @elseif($booking->reschedule_status === 'approved')
            <div class="px-5 py-3 flex items-center gap-3" style="background: linear-gradient(135deg, #012d1d 0%, #059669 100%); color: #ffffff;">
                <i class="fa-solid fa-check-circle text-xl" style="color: #6ee7b7;"></i>
                <div>
                    <h3 class="font-bold text-xs" style="color: #ffffff !important;">Permintaan Ubah Jadwal Disetujui</h3>
                    <p class="text-[10px]" style="color: #d1fae5 !important;">Jadwal telah diubah ke {{ $booking->rescheduled_to?->format('d M Y') }}.</p>
                </div>
            </div>
        @elseif($booking->reschedule_status === 'rejected')
            <div class="px-5 py-3 flex items-center gap-3" style="background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%); color: #ffffff;">
                <i class="fa-solid fa-circle-xmark text-xl" style="color: #fca5a5;"></i>
                <div>
                    <h3 class="font-bold text-xs" style="color: #ffffff !important;">Permintaan Ubah Jadwal Ditolak</h3>
                    <p class="text-[10px]" style="color: #ffe4e6 !important;">Permintaan perubahan jadwal ditolak. Silakan hubungi admin.</p>
                </div>
            </div>
        @endif
    </div>

        @php
            $latestRefundRequest = $booking->refundRequests->sortByDesc('id')->first();
        @endphp
        @if($latestRefundRequest)
            @if($latestRefundRequest->status === 'pending')
                <div class="bg-gradient-to-r from-amber-400 to-yellow-500 text-white px-5 py-3 flex items-center gap-3">
                    <i class="fa-solid fa-clock text-xl"></i>
                    <div>
                        <h3 class="font-bold text-xs">Pengajuan Refund Menunggu Konfirmasi</h3>
                        <p class="text-[10px] text-amber-100">Permintaan pengembalian dana sedang diproses oleh admin/CS.</p>
                    </div>
                </div>
            @elseif($latestRefundRequest->status === 'approved')
                <div class="bg-gradient-to-r from-gede-400 to-gede-500 text-white px-5 py-3 flex items-center gap-3">
                    <i class="fa-solid fa-check-circle text-xl"></i>
                    <div>
                        <h3 class="font-bold text-xs">Pengajuan Refund Disetujui</h3>
                        <p class="text-[10px] text-gede-100">Dana sebesar Rp {{ number_format($booking->refund_amount, 0, ',', '.') }} telah diproses untuk dikembalikan.</p>
                    </div>
                </div>
            @elseif($latestRefundRequest->status === 'rejected')
                <div class="bg-gradient-to-r from-rose-400 to-red-500 text-white px-5 py-3 flex items-center gap-3">
                    <i class="fa-solid fa-circle-xmark text-xl"></i>
                    <div>
                        <h3 class="font-bold text-xs">Pengajuan Refund Ditolak</h3>
                        <p class="text-[10px] text-rose-100">Pengajuan refund ditolak oleh admin. Alasan: {{ $latestRefundRequest->admin_note ?? 'Tidak ada catatan.' }}</p>
                    </div>
                </div>
            @endif
        @endif

        @if($booking->refund_amount > 0 && (!$latestRefundRequest || $latestRefundRequest->status !== 'approved'))
            <div class="bg-gradient-to-r from-blue-400 to-indigo-500 text-white px-5 py-3 flex items-center gap-3">
                <i class="fa-solid fa-money-bill-transfer text-xl"></i>
                <div>
                    <h3 class="font-bold text-xs">Refund Telah Diproses</h3>
                    <p class="text-[10px] text-blue-100">Refund sebesar Rp {{ number_format($booking->refund_amount, 0, ',', '.') }} telah diproses pada tanggal {{ $booking->refunded_at?->format('d M Y') }}.</p>
                </div>
            </div>
        @endif
    </div>

    <div class="dash-detail-grid">
        <!-- Main Info -->
        <div class="dash-detail-main space-y-5">
            <div class="card">
                <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2 mb-4">
                    <i class="fa-solid fa-receipt"></i> Informasi Booking
                </h3>
                <table class="w-full text-xs">
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium w-36">Kode Booking</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->booking_code }}</td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Basecamp</td>
                        <td class="py-2.5 font-bold text-slate-800 flex items-center justify-between">
                            <span>{{ $booking->basecamp->name }}</span>
                            @if(in_array($booking->status, ['confirmed', 'lunas', 'completed', 'checked_in']))
                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-emerald-200" title="Basecamp sudah dikonfirmasi dan tidak dapat diubah lagi">
                                    <i class="fa-solid fa-lock text-[9px]"></i> Terkunci Permanen
                                </span>
                            @endif
                        </td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Jalur</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->basecamp->trail?->name ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Paket</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->package->name }}</td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Tanggal Naik</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->check_in_date->format('d M Y') }}</td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Waktu Booking</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->created_at->format('H:i') }} WIB</td>
                    </tr>
                    <tr class="border-b border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium">Tanggal Turun</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->check_out_date?->format('d M Y') ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-500 font-medium">Jumlah Pendaki</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->total_participants }} Orang</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 text-slate-500 font-medium">Email Pemesan</td>
                        <td class="py-2.5 font-bold text-slate-800">{{ $booking->user->email }}</td>
                    </tr>
                    @if($booking->notes)
                    <tr class="border-t border-slate-100">
                        <td class="py-2.5 text-slate-500 font-medium align-top">Catatan</td>
                        <td class="py-2.5 text-slate-700 italic">{{ $booking->notes }}</td>
                    </tr>
                    @endif
                </table>
            </div>

            <!-- Members -->
            <div class="card">
                <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2 mb-4">
                    <i class="fa-solid fa-users"></i> Data Anggota
                </h3>
                @if($booking->members->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase font-bold border-b border-slate-200">
                                    <th class="py-2 text-left px-2">#</th>
                                    <th class="py-2 text-left px-2">Nama</th>
                                    <th class="py-2 text-left px-2">No. Identitas</th>
                                    <th class="py-2 text-left px-2">No. Telepon</th>
                                    <th class="py-2 text-left px-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($booking->members as $index => $member)
                                    <tr class="border-b border-slate-100">
                                        <td class="py-2 px-2 text-slate-500">{{ $index + 1 }}</td>
                                        <td class="py-2 px-2 font-medium">{{ $member->name }}</td>
                                        <td class="py-2 px-2 text-slate-500">{{ $member->nik ?? '-' }}</td>
                                        <td class="py-2 px-2 text-slate-500">{{ $member->phone ?? '-' }}</td>
                                        <td class="py-2 px-2">
                                            @if($booking->tickets->isNotEmpty())
                                                <span class="text-[9px] bg-gede-100 text-gede-700 font-bold px-1.5 py-0.5 ">Tiket</span>
                                            @else
                                                <span class="text-[9px] bg-slate-100 text-slate-500 font-bold px-1.5 py-0.5 ">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-xs text-slate-500">Data anggota tidak tersedia.</p>
                @endif
            </div>

            <!-- Rental Items (Basecamp) -->
            @if($booking->relationLoaded('rentals') && $booking->rentals->isNotEmpty())
            <div class="card">
                <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2 mb-4">
                    <i class="fa-solid fa-toolbox"></i> Peralatan Sewa (Basecamp)
                </h3>
                <div class="space-y-2">
                    @foreach($booking->rentals as $rental)
                    <div class="flex items-center justify-between p-3 bg-slate-50 border border-slate-100">
                        <div>
                            <strong class="text-xs font-bold text-slate-700 block">{{ $rental->rentalItem?->name ?? 'Alat' }}</strong>
                            <span class="text-[10px] text-slate-500">{{ $rental->quantity }} × Rp{{ number_format($rental->price_per_day, 0, ',', '.') }}/hari × {{ $rental->duration_days }} hari</span>
                        </div>
                        <strong class="text-xs font-bold text-gede-600">Rp{{ number_format($rental->subtotal, 0, ',', '.') }}</strong>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Pernyataan Pendaki -->
            <div class="card border-2 border-amber-400 bg-amber-50/10 p-6 sm:p-8">
                <div class="flex flex-col items-center text-center mb-6">
                    <h3 class="font-extrabold text-amber-900 text-lg font-outfit">Pernyataan & Checklist Pendaki (TNGGP)</h3>
                    <p class="text-xs text-amber-600 font-semibold mt-1">Wajib dibaca, dipahami, dan dilengkapi oleh seluruh pendaki sebelum pendakian</p>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-start gap-3 bg-amber-50/50  p-3 border border-amber-100">
                        <span class="w-5 h-5  bg-amber-200 text-amber-800 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                        <p class="text-slate-700 leading-relaxed">Download formulir pernyataan di bawah, lalu <strong>isi dan perbanyak (rangkap dua)</strong> oleh setiap pendaki. Formulir diperiksa dan ditandatangani oleh <strong>petugas basecamp</strong> dan <strong>pendaki</strong>.</p>
                    </div>
                    <div class="flex items-start gap-3 pl-3">
                        <span class="w-5 h-5  bg-slate-100 text-slate-500 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                        <p class="text-slate-700 leading-relaxed"><strong>Satu rangkap</strong> ditinggal di pintu masuk basecamp dan <strong>satu rangkap</strong> lainnya sebagai bahan bantu pemeriksaan petugas di <strong>pintu keluar</strong>.</p>
                    </div>
                    <div class="flex items-start gap-3 pl-3">
                        <span class="w-5 h-5  bg-red-100 text-red-600 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                        <p class="text-slate-700 leading-relaxed">Jika <strong>sampah bawaan tidak dibawa kembali</strong>, yang bersangkutan dan/atau organisasi ybs akan di-<em>blacklist</em> dan <strong>tidak boleh melakukan pendakian lagi</strong> di TNGGP.</p>
                    </div>
                    <div class="flex items-start gap-3 pl-3">
                        <span class="w-5 h-5  bg-gede-100 text-gede-600 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">4</span>
                        <p class="text-slate-700 leading-relaxed">Pendaki <strong>diwajibkan membawa <em>trash bag</em>/kantong sampah</strong> masing-masing.</p>
                    </div>
                    <div class="flex items-start gap-3 pl-3">
                        <span class="w-5 h-5  bg-blue-100 text-blue-600 font-black text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">5</span>
                        <p class="text-slate-700 leading-relaxed">Yang bersangkutan <strong>menandatangani lembar pernyataan</strong> ini sebagai pernyataan kesanggupan terhadap kesepakatan yang dibuat.</p>
                    </div>
                </div>

                <div class="mt-4 p-3 bg-gradient-to-r from-sky-50 to-sky-100/50  border border-sky-200">
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-sky-500 text-sm mt-0.5"></i>
                        <p class="text-[10px] text-sky-700 font-semibold leading-relaxed">Data ini bisa diisi dengan cara dicetak mandiri untuk mempermudah saat check in atau dapat diisi saat akan melakukan pendakian di basecamp.</p>
                    </div>
                </div>

                @php $formPdf = \App\Domain\Settings\Models\Setting::getValue('form_pendaki_pdf'); @endphp
                <div class="mt-6 flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
                    @if($formPdf)
                        <a href="{{ route('download-form') }}" class="flex-1 text-center bg-gede-600 hover:bg-gede-500 text-white font-bold text-xs py-3 rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-download"></i> Download Formulir (PDF)
                        </a>
                    @else
                        <span class="flex-1 text-center bg-gray-200 text-slate-400 font-bold text-xs py-3 rounded-xl cursor-not-allowed flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-download"></i> Formulir belum tersedia
                        </span>
                    @endif
                    <button type="button" onclick="this.innerHTML = '<i class=\'fa-solid fa-check mr-1.5\'></i> Sudah dibaca'; this.className = 'flex-1 text-center bg-gede-100 text-gede-700 font-bold text-xs py-3 rounded-xl transition cursor-default flex items-center justify-center gap-1.5';" class="flex-1 text-center border border-sky-300 text-sky-700 hover:bg-sky-50 font-bold text-xs py-3 rounded-xl transition flex items-center justify-center gap-1.5">
                        <i class="fa-regular fa-square-check"></i> Saya sudah membaca
                    </button>
                </div>
            </div>
        </div>

        <!-- Side Info -->
        <div class="space-y-5">
            @if(in_array($booking->status, ['confirmed', 'completed']))
            @php $groupTicket = $booking->tickets->first(); @endphp
            @if($groupTicket)
            <!-- E-Tiket Card -->
            <div class="card bg-gradient-to-br from-gede-50 to-white border border-gede-200">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-ticket"></i> E-Tiket Kelompok
                    </h3>
                    @if($groupTicket->status === 'checked_in')
                        <span class="bg-blue-100 text-blue-700 text-[9px] font-black px-2 py-0.5  uppercase">Check-In</span>
                    @else
                        <span class="bg-gede-100 text-gede-700 text-[9px] font-black px-2 py-0.5  uppercase">Aktif</span>
                    @endif
                </div>
                <div class="text-center py-3">
                    <div class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider mb-1">Kode Tiket</div>
                    <div class="text-lg font-black text-gede-700 tracking-widest font-mono">{{ $groupTicket->ticket_code }}</div>
                    <div class="mt-3 mb-2 flex justify-center">
                        {!! QrCode::size(120)->generate($booking->uuid) !!}
                    </div>
                    <p class="text-[9px] text-slate-400">Tunjukkan QR code ini ke petugas basecamp saat check-in</p>
                </div>
            </div>
            @endif
            @endif

            <!-- Payment Info -->
            <div class="card">
                <h3 class="font-bold text-gede-700 text-sm flex items-center gap-2 mb-4 pb-3 border-b border-slate-100">
                    <i class="fa-solid fa-credit-card"></i> Rincian Pembayaran
                </h3>
                <div class="space-y-3 text-xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Kode Booking</span>
                            <span class="font-black text-slate-800 text-sm text-right">{{ $booking->booking_code }}</span>
                        </div>
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Basecamp</span>
                            <span class="font-bold text-slate-700 text-xs text-right leading-tight">{{ $booking->basecamp->name }}</span>
                        </div>
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Paket</span>
                            <span class="font-bold text-slate-700 text-xs text-right leading-tight">{{ $booking->package->name }}</span>
                        </div>
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Tanggal Mendaki</span>
                            <span class="font-bold text-slate-700 text-xs text-right">{{ $booking->check_in_date->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Waktu Booking</span>
                            <span class="font-bold text-slate-700 text-xs text-right">{{ $booking->created_at->format('H:i') }} WIB</span>
                        </div>
                        <div class="flex items-start justify-between py-1">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wide block">Jumlah Orang</span>
                            <span class="font-bold text-slate-700 text-xs text-right">{{ $booking->total_participants }} orang</span>
                        </div>
                    </div>

                    <div class="border-t border-gray-150 pt-3 space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Harga Paket ({{ $booking->members->count() }} x Rp{{ number_format($booking->package_price ?? 0, 0, ',', '.') }})</span>
                            <span class="font-bold text-slate-800">Rp{{ number_format($booking->subtotal ?? 0, 0, ',', '.') }}</span>
                        </div>
                        @if($booking->relationLoaded('rentals') && $booking->rentals->isNotEmpty())
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Sewa Alat</span>
                            <span class="font-bold text-gede-600">Rp{{ number_format($booking->rentals->sum('subtotal'), 0, ',', '.') }}</span>
                        </div>
                        @endif
                        @if($booking->total_discount > 0)
                        <div class="flex justify-between items-center text-rose-600">
                            <span class="font-semibold">Diskon Kupon Promo</span>
                            <span class="font-bold">-Rp{{ number_format($booking->total_discount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Biaya Administrasi</span>
                            <span class="font-bold text-slate-800">Rp{{ number_format($booking->tax, 0, ',', '.') }}</span>
                        </div>
                        @if($booking->ppn_amount > 0)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600 font-medium">PPN {{ \App\Domain\Settings\Models\Setting::getValue('ppn_percent', 11) }}%</span>
                            <span class="font-bold text-slate-800">Rp{{ number_format($booking->ppn_amount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        @if(($booking->cashback_used ?? 0) > 0)
                        <div class="flex justify-between items-center text-emerald-700">
                            <span class="font-semibold">Cashback Digunakan</span>
                            <span class="font-bold">-Rp{{ number_format($booking->cashback_used, 0, ',', '.') }}</span>
                        </div>
                        @endif
                    </div>

                    <div class="border-t-2 border-slate-200 pt-3 mt-3">
                        <div class="flex justify-between items-center">
                            <span class="font-extrabold text-slate-700 text-sm">Total Pembayaran</span>
                            <span class="font-black text-gede-600 text-lg">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if($booking->payments->isNotEmpty())
                        @foreach($booking->payments as $payment)
                            <div class="border-t border-slate-100 pt-3 mt-3 space-y-1.5">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500 text-[10px] font-bold uppercase">Status Pembayaran</span>
                                    <span class="font-bold text-xs px-2.5 py-1 rounded-full {{ in_array($payment->status, ['success', 'paid', 'lunas']) ? 'bg-gede-100 text-gede-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ in_array($payment->status, ['success', 'paid', 'lunas']) ? 'LUNAS' : strtoupper($payment->status) }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500">Metode</span>
                                    <span class="font-medium">{{ $payment->payment_method ?? '-' }}</span>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="flex justify-between border-t border-slate-100 pt-3 mt-3">
                            <span class="text-slate-500">Status</span>
                            <span class="font-bold text-amber-600">Belum Dibayar</span>
                        </div>
                    @endif
                </div>
                @if($booking->status === 'pending')
                    <a href="{{ route('payment.show', $booking->uuid) }}" class="mt-4 block w-full text-center bg-[#0d9488] hover:bg-[#0b7a70] text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        Bayar Sekarang
                    </a>
                @endif
            </div>

            <!-- Actions -->
            <div class="card space-y-2">
                <h3 class="font-bold text-slate-700 text-xs flex items-center gap-2 mb-2">
                    <i class="fa-solid fa-file-lines"></i> Dokumen
                </h3>
                @if(in_array($booking->status, ['confirmed', 'lunas', 'paid', 'completed']))
                    <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" class="block w-full text-center bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-download mr-1"></i> Download E-Tiket (PDF)
                    </a>
                @endif

                <a href="{{ route('user.invoice', $booking->uuid) }}" class="block w-full text-center border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition">
                    <i class="fa-solid fa-file-invoice mr-1"></i> Lihat Invoice
                </a>
                @if($booking->status === 'completed' && !$booking->review)
                    <button type="button" onclick="openReviewModal(@js($booking->uuid), @js($booking->basecamp->name))" class="block w-full text-center bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-star mr-1"></i> Beri Ulasan
                    </button>
                @endif
                @if(in_array($booking->status, ['confirmed', 'lunas', 'paid']) && $booking->reschedule_status !== 'pending')
                    <a href="{{ route('user.booking.reschedule', $booking->uuid) }}" class="block w-full text-center border border-blue-200 text-blue-600 hover:bg-blue-50 font-bold py-2.5 px-5 text-xs rounded-xl transition">
                        <i class="fa-solid fa-calendar-days mr-1"></i> Ubah Jadwal
                    </a>
                @endif
                @if($booking->reschedule_status === 'pending')
                    <div class="block w-full text-center border border-amber-200 text-amber-500 bg-amber-50 font-bold text-xs py-2.5 rounded-xl">
                        <i class="fa-solid fa-clock mr-1"></i> Menunggu Konfirmasi
                    </div>
                @endif
                @if($booking->refund_request_allowed && 
                    in_array($booking->status, ['confirmed', 'lunas']) && 
                    $booking->refundRequests->where('status', 'pending')->isEmpty() && 
                    $booking->refundRequests->where('status', 'approved')->isEmpty())
                    <button type="button" onclick="openRefundModal(@js($booking->uuid))" class="block w-full text-center bg-amber-500 hover:bg-amber-600 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-money-bill-wave mr-1"></i> 
                        {{ $booking->refundRequests->where('status', 'rejected')->isNotEmpty() ? 'Ajukan Ulang Refund' : 'Ajukan Refund' }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

@include('dashboard.user.review-modal')
@include('dashboard.user.refund-modal')
@endsection
