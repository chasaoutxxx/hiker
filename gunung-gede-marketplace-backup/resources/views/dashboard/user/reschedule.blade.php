@extends('layouts.app')

@section('title', 'Ubah Jadwal - ' . $booking->booking_code)

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-4">
        <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="text-xs font-bold text-gede-600 hover:text-gede-700 flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Detail Booking
        </a>
    </div>

    <div class="card mb-5">
        <h2 class="text-lg font-black font-outfit text-gede-700 mb-5 flex items-center gap-2">
            <i class="fa-solid fa-calendar-days text-gede-500"></i> Ubah Jadwal Pendakian
        </h2>

        <div class="bg-slate-50  p-4 mb-5 text-sm">
            <table class="w-full text-xs">
                <tr class="border-b border-slate-200">
                    <td class="py-2 text-slate-500 font-medium w-36">Kode Booking</td>
                    <td class="py-2 font-bold text-slate-800">{{ $booking->booking_code }}</td>
                </tr>
                <tr class="border-b border-slate-200">
                    <td class="py-2 text-slate-500 font-medium">Basecamp</td>
                    <td class="py-2 font-bold text-slate-800">{{ $booking->basecamp->name }}</td>
                </tr>
                <tr class="border-b border-slate-200">
                    <td class="py-2 text-slate-500 font-medium">Paket</td>
                    <td class="py-2 font-bold text-slate-800">{{ $booking->package->name }}</td>
                </tr>
                <tr class="border-b border-slate-200">
                    <td class="py-2 text-slate-500 font-medium">Tanggal Saat Ini</td>
                    <td class="py-2 font-bold text-amber-600">{{ $booking->check_in_date->format('d M Y') }}</td>
                </tr>
                <tr>
                    <td class="py-2 text-slate-500 font-medium">Waktu Booking</td>
                    <td class="py-2 font-bold text-slate-800">{{ $booking->created_at->format('H:i') }} WIB</td>
                </tr>
                <tr>
                    <td class="py-2 text-slate-500 font-medium">Status</td>
                    <td class="py-2 font-bold text-gede-600">{{ ucfirst($booking->status) }}</td>
                </tr>
            </table>
        </div>

        <div class="bg-blue-50 border border-blue-200  p-4 mb-5">
            <div class="flex items-start gap-3">
                <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
                <div class="text-xs text-blue-800">
                    <p class="font-bold mb-1">Perubahan jadwal akan melalui proses persetujuan</p>
                    <p>Setelah Anda mengirimkan permintaan, admin atau pihak basecamp akan memeriksa ketersediaan dan menyetujui perubahan jadwal Anda. Anda akan mendapatkan notifikasi setelah permintaan diproses.</p>
                </div>
            </div>
        </div>

        @if($quotas->isEmpty())
            <div class="text-center py-8">
                <i class="fa-solid fa-calendar-xmark text-4xl text-gray-300 mb-3"></i>
                <p class="text-sm text-slate-500">Tidak ada tanggal tersedia saat ini.</p>
            </div>
        @else
            <form method="POST" action="{{ route('user.booking.reschedule.process', $booking->uuid) }}" id="rescheduleForm">
                @csrf
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 mb-5">
                    @foreach($quotas as $quota)
                        @php
                            $available = $quota->quota_limit - $quota->quota_used;
                            $disabled = $available < $booking->members->count();
                        @endphp
                        <label class="relative block cursor-pointer {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}">
                            <input type="radio" name="new_date" value="{{ $quota->date->format('Y-m-d') }}" class="peer sr-only" {{ $disabled ? 'disabled' : '' }} required>
                            <div class="border-2 border-slate-200  p-3 text-center peer-checked:border-gede-500 peer-checked:bg-gede-50 peer-checked:ring-1 peer-checked:ring-gede-500 transition {{ $disabled ? 'bg-slate-100' : '' }}">
                                <div class="text-[10px] text-slate-500 font-semibold uppercase">{{ $quota->date->format('M') }}</div>
                                <div class="text-lg font-black text-slate-800">{{ $quota->date->format('d') }}</div>
                                <div class="text-[10px] text-slate-500">{{ $quota->date->format('Y') }}</div>
                                <div class="mt-1.5 text-[9px] font-bold {{ $available > 0 ? 'text-gede-600' : 'text-red-500' }}">
                                    @if($disabled)
                                        <span class="text-red-500">Kuota penuh</span>
                                    @else
                                        Sisa {{ $available }}
                                    @endif
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>

                @error('new_date')
                    <p class="text-xs text-red-500 mt-1 mb-3">{{ $message }}</p>
                @enderror

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs px-6 py-2.5  transition">Batal</a>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> Ajukan Perubahan Jadwal
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
