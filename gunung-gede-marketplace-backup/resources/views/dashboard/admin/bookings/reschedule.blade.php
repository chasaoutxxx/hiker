<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Jadwal - {{ $booking->booking_code }}</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc !important; background-image: none !important; background-attachment: scroll !important; }
        @media print { @page { size: A4 portrait; margin: 1.2cm; } body { background: #fff !important; } .no-print { display: none !important; } }
    </style>
</head>
<body class="text-gede-700 min-h-screen py-12 px-4 sm:px-6">
    <div class="max-w-4xl mx-auto">
        <div class="mb-4 no-print">
            <a href="{{ route('admin.bookings.all') }}" class="text-xs font-bold text-gede-600 hover:text-gede-500 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Semua Booking
            </a>
        </div>

        <div class="bg-white border border-slate-200 p-8 sm:p-10">
            <h2 class="text-lg font-black font-outfit text-gede-600 mb-6 flex items-center gap-2">
                <i class="fa-solid fa-calendar-days text-gede-500"></i> Ubah Jadwal Pendakian
            </h2>

            <div class="bg-slate-50 border border-slate-200 p-5 mb-6 text-sm">
                <table class="w-full text-xs">
                    <tr class="border-b border-slate-200">
                        <td class="py-2 text-slate-500 font-medium w-36">Kode Booking</td>
                        <td class="py-2 font-bold text-slate-800">{{ $booking->booking_code }}</td>
                    </tr>
                    <tr class="border-b border-slate-200">
                        <td class="py-2 text-slate-500 font-medium">Pendaki</td>
                        <td class="py-2 font-bold text-slate-800">{{ $booking->user->name ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-slate-200">
                        <td class="py-2 text-slate-500 font-medium">Basecamp</td>
                        <td class="py-2 font-bold text-slate-800">{{ $booking->basecamp->name ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-slate-200">
                        <td class="py-2 text-slate-500 font-medium">Paket</td>
                        <td class="py-2 font-bold text-slate-800">{{ $booking->package->name ?? '-' }}</td>
                    </tr>
                    <tr class="border-b border-slate-200">
                        <td class="py-2 text-slate-500 font-medium">Tanggal Saat Ini</td>
                    <td class="py-2 font-bold text-gede-600">{{ $booking->check_in_date->format('d M Y') }}<br><span class="text-[10px] text-slate-400">Booking: {{ $booking->created_at->format('H:i') }} WIB</span></td>
                </tr>
                <tr>
                    <td class="py-2 text-slate-500 font-medium">Jumlah Anggota</td>
                        <td class="py-2 font-bold text-slate-800">{{ $booking->members->count() }} orang</td>
                    </tr>
                </table>
            </div>

            @if($quotas->isEmpty())
                <div class="text-center py-10">
                    <i class="fa-solid fa-calendar-xmark text-4xl text-gray-300 mb-3"></i>
                    <p class="text-sm text-slate-500">Tidak ada tanggal tersedia saat ini.</p>
                </div>
            @else
                <form method="POST" action="{{ route('admin.booking.reschedule.process', $booking->uuid) }}">
                    @csrf
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 mb-6">
                        @foreach($quotas as $quota)
                            @php
                                $available = $quota->quota_limit - $quota->quota_used;
                                $disabled = $available < $booking->members->count();
                            @endphp
                            <label class="relative block cursor-pointer {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}">
                                <input type="radio" name="new_date" value="{{ $quota->date->format('Y-m-d') }}" class="peer sr-only" {{ $disabled ? 'disabled' : '' }} required>
                                <div class="border-2 border-slate-200 p-3 text-center peer-checked:border-gede-500 peer-checked:bg-gede-50 peer-checked:ring-1 peer-checked:ring-gede-500 transition {{ $disabled ? 'bg-slate-100' : 'hover:border-gede-300' }}">
                                    <div class="text-[10px] text-slate-500 font-semibold uppercase">{{ $quota->date->format('M') }}</div>
                                    <div class="text-lg font-black text-slate-800">{{ $quota->date->format('d') }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $quota->date->format('Y') }}</div>
                                    <div class="mt-1.5 text-[9px] font-bold {{ $available > 0 ? 'text-gede-600' : 'text-red-500' }}">
                                        @if($disabled) <span class="text-red-500">Kuota penuh</span>
                                        @else Sisa {{ $available }} @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    @error('new_date')
                        <p class="text-xs text-red-500 mb-4">{{ $message }}</p>
                    @enderror

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 no-print">
                        <a href="{{ route('admin.bookings.all') }}" class="bg-slate-100 hover:bg-gray-200 text-slate-600 font-bold text-xs px-6 py-2.5 transition">Batal</a>
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-check"></i> Konfirmasi Perubahan
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
