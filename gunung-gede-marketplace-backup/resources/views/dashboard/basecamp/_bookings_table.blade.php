@if($bookings->isEmpty())
    <p class="text-slate-500 text-sm text-center py-12">Belum ada pemesanan tiket.</p>
@else
    <!-- Desktop Table View -->
    <div class="hidden sm:block overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                    <th class="py-3 px-4">Kode Booking</th>
                    <th class="py-3 px-4">Nama Pemesan</th>
                    <th class="py-3 px-4">Basecamp</th>
                    <th class="py-3 px-4">Tanggal</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm text-slate-500">
                @foreach($bookings as $booking)
                    <tr>
                        <td class="py-4 px-4 font-bold text-gede-700">
                            {{ $booking->booking_code }}
                            @if($booking->source === 'mobile')
                                <span class="ml-1 inline-flex items-center bg-sky-100 text-sky-700 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari aplikasi">APP</span>
                            @else
                                <span class="ml-1 inline-flex items-center bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari web">WEB</span>
                            @endif
                        </td>
                        <td class="py-4 px-4">
                            {{ $booking->user->name }}
                        </td>
                        <td class="py-4 px-4 text-xs font-semibold text-slate-700">
                            {{ $booking->basecamp->name }}
                        </td>
                        <td class="py-4 px-4">
                            {{ $booking->check_in_date->format('d M Y') }}<br><span class="text-[10px] text-slate-400">Booking: {{ $booking->created_at->format('H:i') }} WIB</span>
                        </td>
                        <td class="py-4 px-4">
                            @if($booking->status === 'confirmed')
                                <span class="status-badge status-confirmed">Lunas</span>
                            @elseif($booking->status === 'pending')
                                <span class="status-badge status-pending">Pending</span>
                            @elseif($booking->status === 'menunggu_konfirmasi')
                                <span class="status-badge status-waiting">Menunggu Konfirmasi</span>
                            @elseif($booking->status === 'completed')
                                <span class="status-badge status-completed">Selesai</span>
                            @elseif($booking->status === 'ditolak')
                                <span class="status-badge status-cancelled">Ditolak</span>
                            @else
                                <span class="status-badge" style="background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0">Batal</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('basecamp.booking.show', $booking->id) }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2 px-4 text-xs rounded-xl transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-eye"></i> Detail
                                </a>
                                @if($booking->status === 'confirmed' && $booking->tickets->isNotEmpty() && $booking->tickets->first()->status !== 'checked_in')
                                <form action="{{ route('basecamp.ticket.checkin') }}" method="POST" class="inline m-0 p-0">
                                    @csrf
                                    <input type="hidden" name="ticket_code" value="{{ $booking->tickets->first()->ticket_code }}">
                                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition flex items-center gap-1.5">
                                        <i class="fa-solid fa-person-walking"></i> Check-In
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Mobile Card List View -->
    <div class="sm:hidden space-y-3">
        @foreach($bookings as $booking)
            <div class="p-4 bg-white border border-slate-100  shadow-sm space-y-3">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="font-bold text-gede-700 text-sm block">{{ $booking->booking_code }}
                            @if($booking->source === 'mobile')
                                <span class="ml-1 inline-flex items-center bg-sky-100 text-sky-700 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari aplikasi">APP</span>
                            @else
                                <span class="ml-1 inline-flex items-center bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari web">WEB</span>
                            @endif
                        </span>
                        <span class="text-[10px] text-slate-500 font-medium">{{ $booking->user->name }}</span>
                    </div>
                    <div>
                        @if($booking->status === 'confirmed')
                            <span class="status-badge status-confirmed">Lunas</span>
                        @elseif($booking->status === 'pending')
                            <span class="status-badge status-pending">Pending</span>
                        @elseif($booking->status === 'menunggu_konfirmasi')
                            <span class="status-badge status-waiting">Verifikasi</span>
                        @elseif($booking->status === 'completed')
                            <span class="status-badge status-completed">Selesai</span>
                        @elseif($booking->status === 'ditolak')
                            <span class="status-badge status-cancelled">Ditolak</span>
                        @else
                            <span class="status-badge" style="background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0">Batal</span>
                        @endif
                    </div>
                </div>
                <div class="flex justify-between items-center text-xs pt-2 border-t border-dashed border-slate-150">
                    <div>
                        <span class="text-[9px] text-slate-400 block uppercase font-bold">Basecamp</span>
                        <span class="font-semibold text-slate-700">{{ $booking->basecamp->name }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] text-slate-400 block uppercase font-bold">Tanggal</span>
                        <span class="font-semibold text-slate-700">{{ $booking->check_in_date->format('d M Y') }}</span>
                    </div>
                </div>
                <div class="flex gap-2 pt-2">
                    <a href="{{ route('basecamp.booking.show', $booking->id) }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2 px-4 text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-eye text-[10px]"></i> Detail
                    </a>
                    @if($booking->status === 'confirmed' && $booking->tickets->isNotEmpty() && $booking->tickets->first()->status !== 'checked_in')
                        <form action="{{ route('basecamp.ticket.checkin') }}" method="POST" class="flex-grow m-0 p-0">
                            @csrf
                            <input type="hidden" name="ticket_code" value="{{ $booking->tickets->first()->ticket_code }}">
                            <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2 px-4 rounded-xl shadow-sm transition w-full text-center text-xs">
                                Check-In
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $bookings->links() }}
    </div>
@endif
