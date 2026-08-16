@extends('layouts.app')

@section('title', 'Pilih Basecamp - ' . $booking->booking_code)

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-4">
        <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="text-xs font-bold text-gede-600 hover:text-gede-700 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Detail Booking
        </a>
    </div>

    <!-- Stepper -->
    <div class="bg-white border border-slate-100 rounded-xl p-4 sm:p-5 shadow-sm mb-6 overflow-x-hidden">
        <div class="flex items-center justify-between w-full max-w-4xl mx-auto text-[11px] md:text-xs font-bold text-slate-400 gap-1 sm:gap-2 py-1">
            <div class="flex items-center gap-1.5 text-gede-600 shrink-0">
                <span class="w-6 h-6 bg-gede-100 text-gede-700 rounded-full flex items-center justify-center text-[10px] font-black"><i class="fa-solid fa-check"></i></span>
                <span class="hidden md:inline font-outfit whitespace-nowrap">Jalur</span>
            </div>
            <div class="flex-1 h-0.5 bg-gede-500 min-w-[6px] max-w-[30px] transition-all"></div>
            <div class="flex items-center gap-1.5 text-gede-600 shrink-0">
                <span class="w-6 h-6 bg-gede-100 text-gede-700 rounded-full flex items-center justify-center text-[10px] font-black"><i class="fa-solid fa-check"></i></span>
                <span class="hidden md:inline font-outfit whitespace-nowrap">Booking</span>
            </div>
            <div class="flex-1 h-0.5 bg-gede-500 min-w-[6px] max-w-[30px] transition-all"></div>
            <div class="flex items-center gap-1.5 text-gede-600 shrink-0">
                <span class="w-6 h-6 bg-gede-100 text-gede-700 rounded-full flex items-center justify-center text-[10px] font-black"><i class="fa-solid fa-check"></i></span>
                <span class="hidden md:inline font-outfit whitespace-nowrap">Paket</span>
            </div>
            <div class="flex-1 h-0.5 bg-gede-500 min-w-[6px] max-w-[30px] transition-all"></div>
            <div class="flex items-center gap-1.5 text-gede-600 shrink-0">
                <span class="w-6 h-6 bg-gede-100 text-gede-700 rounded-full flex items-center justify-center text-[10px] font-black"><i class="fa-solid fa-check"></i></span>
                <span class="hidden md:inline font-outfit whitespace-nowrap">Bayar</span>
            </div>
            <div class="flex-1 h-0.5 bg-gede-500 min-w-[6px] max-w-[30px] transition-all"></div>
            <div class="flex items-center gap-1.5 text-gede-700 font-extrabold shrink-0">
                <span class="w-6 h-6 bg-gede-600 text-white rounded-full flex items-center justify-center text-[10px] font-black shadow-sm shadow-gede-600/20">5</span>
                <span class="font-outfit text-slate-800 whitespace-nowrap">Pilih Basecamp</span>
            </div>
            <div class="flex-1 h-0.5 bg-slate-200 min-w-[6px] max-w-[30px] transition-all"></div>
            <div class="flex items-center gap-1.5 text-slate-400 shrink-0">
                <span class="w-6 h-6 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center text-[10px] font-black">6</span>
                <span class="hidden md:inline font-outfit whitespace-nowrap">Selesai</span>
            </div>
        </div>
    </div>

    @if(session('success'))
        <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif
    @if(session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <!-- Info Banner -->
    <div class="bg-gede-600 text-white rounded-xl px-5 py-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-location-dot text-xl"></i>
            <div>
                <h3 class="font-bold text-sm">Pilih Basecamp Favoritmu</h3>
                <p class="text-[11px] text-gede-200">Pembayaran sudah lunas. Sekarang pilih basecamp untuk pendakian {{ $booking->check_in_date->format('d M Y') }}.</p>
            </div>
        </div>
        <span class="bg-white/20 text-white text-[10px] font-black px-3 py-1.5 rounded-full uppercase whitespace-nowrap">{{ $memberCount }} Pendaki</span>
    </div>

    <div class="flex flex-col lg:flex-row items-start gap-6">
        <div class="flex-1 min-w-0 w-full">
        <form action="{{ route('user.booking.pick-basecamp.store', $booking->uuid) }}" method="POST">
        @csrf
        <input type="hidden" name="basecamp_id" id="selectedBasecampId" value="{{ $booking->basecamp_id }}">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($result as $bc)
                <div class="cursor-pointer basecamp-card rounded-xl border-2 p-5 transition-all duration-200 bg-white shadow-sm hover:shadow-md"
                     data-id="{{ $bc->id }}"
                     style="{{ $bc->is_current ? 'border-color: #012D1D;' : 'border-color: #E2E8F0;' }}"
                     onclick="selectBasecamp({{ $bc->id }}, this)">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-gede-50 flex items-center justify-center">
                                <i class="fa-solid fa-campground text-gede-600 text-lg"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">{{ $bc->name }}</h4>
                                @if($bc->location)
                                    <p class="text-[11px] text-slate-500">{{ $bc->location }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            @if($bc->is_current)
                                <span class="bg-gede-100 text-gede-700 text-[9px] font-black px-2 py-0.5 rounded-full uppercase">Terpilih</span>
                            @endif
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $bc->is_sufficient ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $bc->is_sufficient ? 'Kuota Tersedia' : 'Kuota Habis' }}
                            </span>
                        </div>
                    </div>

                    <!-- Fasilitas Basecamp -->
                    @if(isset($bc->facilities) && count($bc->facilities) > 0)
                        <div class="pt-2.5 pb-3 border-t border-slate-100">
                            <span class="text-[9.5px] font-black uppercase text-slate-400 tracking-wider block mb-1.5">Fasilitas Basecamp:</span>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($bc->facilities as $fac)
                                    <span class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200/80 text-slate-600 text-[10px] font-semibold px-2 py-0.5 rounded-md">
                                        <i class="{{ $fac->icon ?: 'fa-solid fa-check' }} text-gede-600 text-[10px]"></i>
                                        <span>{{ $fac->name }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center gap-4 text-xs text-slate-600 pt-3 border-t border-slate-100">
                        <div class="flex items-center gap-1.5">
                            <i class="fa-solid fa-people-group text-slate-400 text-[11px]"></i>
                            <span>Sisa kuota: <strong>{{ $bc->available_quota }}</strong></span>
                        </div>
                        @if(!$bc->is_current)
                            <div class="flex items-center gap-1.5">
                                <i class="fa-regular fa-circle-check text-gede-500 text-[11px]"></i>
                                <span class="{{ $bc->is_sufficient ? 'text-gede-700 font-bold' : 'text-rose-600 font-bold' }}">
                                    {{ $bc->is_sufficient ? 'Bisa dipilih' : 'Tidak cukup' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Check indicator (hidden by default) -->
                    <div class="hidden mt-3 pt-3 border-t border-gede-200 bg-gede-50/50 -mx-5 -mb-5 px-5 py-3 rounded-b-xl selected-indicator">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-gede-600"></i>
                            <span class="text-xs font-bold text-gede-700">Basecamp dipilih</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 text-center py-12">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fa-solid fa-map-location-dot text-slate-400 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-slate-700">Tidak Ada Basecamp Tersedia</h3>
                    <p class="text-xs text-slate-500 mt-1">Tidak ada basecamp lain yang tersedia untuk jalur ini.</p>
                </div>
            @endforelse
        </div>

        @if(count($result) > 0)
        <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-end items-center">
            <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="w-full sm:w-auto text-center border border-slate-200 text-slate-600 hover:text-gede-600 font-bold text-xs py-3 px-6 rounded-xl transition">
                Batal
            </a>
            <button type="submit" id="submitBtn" class="w-full sm:w-auto text-center bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-check"></i> Konfirmasi Pilihan Basecamp
            </button>
        </div>
        @endif
        </form>
        </div>

        <!-- Right: Booking Summary (Desktop Sidebar) -->
        <div class="w-full lg:w-[340px] lg:max-w-[340px] shrink-0 block lg:block">
            <div class="lg:sticky lg:top-24 space-y-5">
                <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="bg-gradient-to-r from-gede-600 to-gede-700 text-white px-4 py-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-receipt text-sm"></i>
                            <h3 class="text-xs font-black text-white uppercase tracking-wider">Ringkasan Pesanan</h3>
                        </div>
                    </div>
                    <div class="p-4 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kode Booking</span>
                            <span class="font-black text-gede-700 font-mono text-right">{{ $booking->booking_code }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Basecamp</span>
                            <span class="font-bold text-slate-700 text-right leading-tight">{{ $booking->basecamp->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Paket</span>
                            <span class="font-bold text-slate-700 text-right leading-tight">{{ $booking->package->name }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tanggal Mendaki</span>
                            <span class="font-bold text-slate-700 text-right">{{ $booking->check_in_date->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jumlah Pendaki</span>
                            <span class="font-bold text-slate-700 text-right">{{ $memberCount }} Orang</span>
                        </div>

                        @if($booking->relationLoaded('rentals') && $booking->rentals->isNotEmpty())
                        <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Sewa Alat</span>
                            <span class="font-bold text-teal-700 text-right">Rp{{ number_format($booking->rentals->sum('subtotal'), 0, ',', '.') }}</span>
                        </div>
                        @endif

                        <div class="pt-2 flex items-center justify-between gap-2">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Pembayaran</span>
                            <span class="font-black text-gede-700 text-sm text-right">Rp{{ number_format($booking->total_amount, 0, ',', '.') }}</span>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</span>
                            <span class="bg-emerald-100 text-emerald-700 text-[9px] font-black px-2.5 py-1 rounded-full uppercase">Lunas</span>
                        </div>
                    </div>
                </div>

                <div class="bg-gede-50 border border-gede-200 rounded-2xl p-4">
                    <div class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-info text-gede-600 text-sm mt-0.5"></i>
                        <p class="text-[10.5px] text-gede-800 font-semibold leading-relaxed">
                            Pembayaran sudah lunas. Pilih basecamp lain di jalur yang sama bila ingin mengubah lokasi pendakian Anda.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function selectBasecamp(id, element) {
    // Update hidden input
    document.getElementById('selectedBasecampId').value = id;

    // Reset all cards
    document.querySelectorAll('.basecamp-card').forEach(function(card) {
        card.style.borderColor = '#E2E8F0';
        card.querySelector('.selected-indicator')?.classList.add('hidden');
    });

    // Highlight selected
    element.style.borderColor = '#012D1D';
    const indicator = element.querySelector('.selected-indicator');
    if (indicator) indicator.classList.remove('hidden');
}
</script>
@endsection
