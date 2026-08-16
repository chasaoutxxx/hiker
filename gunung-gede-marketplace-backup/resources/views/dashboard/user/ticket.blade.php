@extends('layouts.app')

@section('title', 'E-Tiket ' . $booking->booking_code . ' - GEDEBOOKING')

@push('styles')
<style>
@media print {
    body * { visibility: hidden; }
    #etiket-card, #etiket-card * { visibility: visible; }
    #etiket-card { position: absolute; left: 0; top: 0; width: 100%; max-width: 100%; margin: 0; padding: 0; }
    .no-print { display: none !important; }
    @page { margin: 0.8cm; size: A4 portrait; }
}
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 py-12">
    <div class="no-print flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
        <div>
            <nav class="flex mb-2 text-xs sm:text-sm text-slate-500">
                <a href="{{ route('home') }}" class="hover:text-gede-600 transition">Beranda</a>
                <span class="mx-2">&gt;</span>
                <a href="{{ route('user.index') }}" class="hover:text-gede-600 transition">Dashboard</a>
                <span class="mx-2">&gt;</span>
                <span class="text-slate-700">E-Tiket</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-black font-outfit text-gede-600">E-Tiket Kelompok Pendakian</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Tunjukkan e-tiket ini kepada petugas basecamp untuk check-in.</p>
        </div>
        <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-sm px-5 py-3  transition flex items-center shadow-md shadow-gede-600/10">
            <i class="fa-solid fa-download mr-2"></i> Download PDF
        </a>
    </div>

    @php
        $groupTicket = $booking->tickets->first();
        $webLogo     = \App\Domain\Settings\Models\Setting::getValue('web_logo');
        $siteName    = \App\Domain\Settings\Models\Setting::getValue('site_name', config('app.name', 'Gede Booking'));

        $statusColors = [
            'confirmed'           => ['bg' => '#dcfce7', 'text' => '#15803d', 'label' => 'LUNAS'],
            'completed'           => ['bg' => '#CCFBF1', 'text' => '#0D9488', 'label' => 'SELESAI'],
            'pending'             => ['bg' => '#fef3c7', 'text' => '#92400e', 'label' => 'MENUNGGU BAYAR'],
            'menunggu_konfirmasi' => ['bg' => '#f3e8ff', 'text' => '#6b21a8', 'label' => 'VERIFIKASI'],
            'ditolak'             => ['bg' => '#fee2e2', 'text' => '#991b1b', 'label' => 'DITOLAK'],
            'cancelled'           => ['bg' => '#f3f4f6', 'text' => '#374151', 'label' => 'BATAL'],
            'checked_in'          => ['bg' => '#CCFBF1', 'text' => '#0D9488', 'label' => 'CHECKED IN'],
        ];
        $sc = $statusColors[$groupTicket?->status === 'checked_in' ? 'checked_in' : $booking->status] ?? $statusColors['confirmed'];
    @endphp

    @if($groupTicket)
    <div id="etiket-card" class="bg-white  overflow-hidden border border-slate-200 shadow-lg max-w-3xl mx-auto">

        {{-- Header Band --}}
        <div class="bg-gede-700 px-8 py-5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    @if($webLogo)
                        <img src="{{ asset('storage/' . $webLogo) }}" alt="Logo" class="w-10 h-10 object-contain" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                    @else
                        <div class="w-10 h-10 flex items-center justify-center">
                            <i class="fa-solid fa-mountain text-white text-xl"></i>
                        </div>
                    @endif
                    <div>
                        <span class="text-white font-black font-outfit text-lg tracking-tight block leading-tight">{{ $siteName }}</span>
                        <span class="text-gede-200 text-[9px] font-semibold uppercase tracking-widest">E-Tiket Pendakian</span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-white/70 text-[9px] font-bold uppercase tracking-widest block">Dokumen Resmi</span>
                    <span class="text-white font-black font-outfit text-xl block leading-tight">E-TIKET</span>
                </div>
            </div>
        </div>

        {{-- Status Bar --}}
        <div class="flex items-center justify-between px-8 py-3 bg-slate-50 border-b border-slate-100">
            <div>
                <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Kode Booking</span>
                <span class="ml-2 font-black text-gede-700 tracking-wider font-mono">{{ $booking->booking_code }}</span>
            </div>
            <span class="text-[10px] font-black px-3 py-1.5  uppercase tracking-wider" style="background:{{ $sc['bg'] }}; color:{{ $sc['text'] }}">{{ $sc['label'] }}</span>
        </div>

        {{-- Two Column Layout --}}
        <div class="flex flex-col md:flex-row">
            {{-- Left: Info --}}
            <div class="flex-1 p-8">
                <h3 class="text-xs font-black text-gede-700 uppercase tracking-wider mb-4">Informasi Pendakian</h3>
                <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-sm">
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Basecamp</span>
                        <span class="text-slate-800 font-bold">{{ $booking->basecamp->name }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Jalur</span>
                        <span class="text-slate-800 font-bold">{{ $booking->basecamp->trail?->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Paket</span>
                        <span class="text-slate-800 font-bold">{{ $booking->package->name }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Jumlah Peserta</span>
                        <span class="text-slate-800 font-bold">{{ $booking->total_participants }} Orang</span>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Tanggal Naik</span>
                        <span class="text-gede-700 font-black">{{ $booking->check_in_date->format('d M Y') }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-slate-500 font-semibold uppercase tracking-wider block">Tanggal Turun</span>
                        <span class="text-slate-800 font-bold">{{ $booking->check_out_date?->format('d M Y') ?? '-' }}</span>
                    </div>
                </div>

                @php $leader = $booking->members->where('is_leader', true)->first(); @endphp
                @if($leader)
                <div class="mt-6 pt-4 border-t border-dashed border-slate-200">
                    <h3 class="text-xs font-black text-gede-700 uppercase tracking-wider mb-3">Ketua Kelompok</h3>
                    <div class="flex items-center gap-3 bg-amber-50 border border-amber-200  p-3">
                        <div class="w-9 h-9 bg-amber-200  flex items-center justify-center">
                            <i class="fa-solid fa-user text-amber-700 text-sm"></i>
                        </div>
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">{{ $leader->name }}</span>
                            <span class="text-xs text-slate-500">{{ $leader->nik ?? '-' }} &bull; {{ $leader->phone ?? '-' }}</span>
                        </div>
                        <span class="ml-auto text-[9px] font-black bg-amber-200 text-amber-800 px-2 py-0.5  uppercase">Ketua</span>
                    </div>
                </div>
                @endif
            </div>

            {{-- Right: QR --}}
            <div class="bg-gede-50 p-8 flex flex-col items-center justify-center min-w-[200px] text-center border-t md:border-t-0 md:border-l border-gede-100">
                <span class="text-xs text-slate-500 font-bold uppercase tracking-widest">Scan untuk Check-In</span>
                <div class="mt-3 p-2 bg-white  shadow-sm border border-gede-100">
                    {!! QrCode::size(150)->generate($booking->uuid) !!}
                </div>
                <span class="mt-3 font-mono font-black text-gede-700 tracking-wider text-sm">{{ $groupTicket->ticket_code }}</span>
                <span class="text-[9px] text-slate-400 mt-1">Tunjukkan kode ini ke petugas</span>
            </div>
        </div>

        {{-- Dashed separator --}}
        <div class="border-t-2 border-dashed border-gede-200 mx-8"></div>

        {{-- Members --}}
        @if($booking->members->isNotEmpty())
        <div class="px-8 py-6">
            <h3 class="text-xs font-black text-gede-700 uppercase tracking-wider mb-4">Daftar Anggota ({{ $booking->members->count() }} Orang)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($booking->members as $index => $member)
                <div class="flex items-center gap-3 p-3  {{ $member->is_leader ? 'bg-amber-50 border border-amber-200' : 'bg-slate-50' }}">
                    <span class="text-xs font-bold text-slate-400 w-5 text-center">{{ $index + 1 }}</span>
                    <div class="flex-1 min-w-0">
                        <span class="text-sm font-bold text-slate-800 block truncate">{{ $member->name }}</span>
                        <span class="text-xs text-slate-500">{{ $member->nik ?? '-' }}</span>
                    </div>
                    @if($member->is_leader)
                        <span class="text-[9px] font-extrabold bg-amber-200 text-amber-800 px-2 py-0.5  uppercase">Ketua</span>
                    @elseif(!$member->nik)
                        <span class="text-[9px] font-bold bg-yellow-100 text-yellow-700 px-2 py-0.5 ">Isi nanti</span>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Notice --}}
        <div class="mx-8 mb-6 bg-amber-50 border-l-4 border-amber-400 p-4 rounded-r-xl" style="color: #451a03 !important;">
            <span class="text-[10px] font-black uppercase tracking-wider block mb-1" style="color: #78350f !important;">[PENTING]</span>
            <p class="text-[11px] leading-relaxed" style="color: #451a03 !important;">
                Seluruh anggota kelompok <strong>wajib membawa dokumen asli</strong> (KTP/KIA/Paspor) dan <strong>Surat Keterangan Sehat</strong> dari dokter saat check-in di basecamp.
            </p>
        </div>

        {{-- Footer --}}
        <div class="border-t border-slate-100 px-8 py-3 flex items-center justify-between text-[9px] text-slate-400">
            <span>Diterbitkan: {{ $booking->created_at->format('d M Y, H:i') }} WIB</span>
            <span>&copy; {{ date('Y') }} {{ $siteName }}</span>
        </div>
    </div>
    @else
    <div class="text-center py-16">
        <i class="fa-solid fa-ticket text-6xl text-gray-200 mb-4"></i>
        <p class="text-slate-500 font-semibold">Tiket belum tersedia.</p>
        <p class="text-xs text-slate-400 mt-1">Tiket akan tersedia setelah pembayaran dikonfirmasi.</p>
    </div>
    @endif

    <div class="no-print text-center mt-8">
        <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="inline-flex items-center gap-2 bg-gede-600 hover:bg-gede-500 text-white font-bold text-sm px-6 py-3  transition shadow-md">
            <i class="fa-solid fa-file-pdf"></i> Cetak / Download E-Tiket (PDF)
        </a>
    </div>
</div>
@endSection