@if($bookings->isEmpty())
    <div class="text-center py-16">
        <i class="fa-solid fa-ticket text-5xl text-gray-300 mb-4"></i>
        <p class="text-slate-500 text-sm">Belum ada pemesanan tiket.</p>
    </div>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                    <th class="py-2.5 px-3">Kode</th>
                    <th class="py-2.5 px-3">Pendaki</th>
                    <th class="py-2.5 px-3">Basecamp</th>
                    <th class="py-2.5 px-3">Jumlah Bayar</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-slate-500">
                @foreach($bookings as $booking)
                    <tr>
                        <td class="py-3 px-3 font-bold">
                            {{ $booking->booking_code }}
                            @if($booking->source === 'mobile')
                                <span class="ml-1 inline-flex items-center bg-sky-100 text-sky-700 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari aplikasi">APP</span>
                            @else
                                <span class="ml-1 inline-flex items-center bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded uppercase" title="Dibuat dari web">WEB</span>
                            @endif
                            @if($booking->notes)
                                <span title="{{ $booking->notes }}" class="ml-1 inline-flex items-center cursor-help" aria-label="Ada catatan">
                                    <i class="fa-solid fa-note-sticky text-amber-400 text-[10px]"></i>
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-3">{{ $booking->user->name ?? 'Pendaki (Dihapus)' }}</td>
                        <td class="py-3 px-3 text-xs">
                            <span class="font-bold text-slate-800">{{ $booking->basecamp->name ?? 'Basecamp (Dihapus)' }}</span>
                        </td>
                        <td class="py-3 px-3 font-bold text-gede-600">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</td>
                        <td class="py-3 px-3">
                            @if($booking->status === 'confirmed' || $booking->status === 'lunas')
                                <span class="bg-emerald-100 text-emerald-800 text-[9px] font-black px-2 py-0.5 rounded uppercase">LUNAS</span>
                            @elseif($booking->status === 'pending')
                                <span class="bg-amber-100 text-amber-800 text-[9px] font-black px-2 py-0.5 rounded uppercase">PENDING</span>
                            @elseif($booking->status === 'menunggu_konfirmasi')
                                <span class="bg-purple-100 text-purple-800 text-[9px] font-black px-2 py-0.5 rounded uppercase">VERIFIKASI BAYAR</span>
                            @elseif($booking->status === 'completed')
                                <span class="bg-blue-100 text-blue-800 text-[9px] font-black px-2 py-0.5 rounded uppercase">SELESAI</span>
                            @elseif($booking->status === 'ditolak')
                                <span class="bg-rose-100 text-rose-800 text-[9px] font-black px-2 py-0.5 rounded uppercase">DITOLAK</span>
                            @else
                                <span class="bg-gray-150 text-slate-500 text-[9px] font-black px-2 py-0.5 rounded uppercase">BATAL</span>
                            @endif
                        </td>
                        <td class="py-3 px-3">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('admin.bookings.show', $booking->uuid) }}" class="w-8 h-8 border border-slate-200 hover:border-gede-400 text-slate-400 hover:text-gede-600 rounded transition flex items-center justify-center bg-white" title="Detail Booking">
                                    <i class="fa-solid fa-eye text-[11px]"></i>
                                </a>
                                <a href="{{ route('user.invoice', $booking->uuid) }}" target="_blank" class="w-8 h-8 border border-slate-200 hover:border-gray-400 text-slate-400 hover:text-gede-600 rounded transition flex items-center justify-center bg-white" title="Lihat Invoice">
                                    <i class="fa-solid fa-file-invoice text-[11px]"></i>
                                </a>
                                <form action="{{ route('admin.send-invoice', $booking->uuid) }}" method="POST" class="inline m-0 p-0" onsubmit="return confirm('Kirim Invoice via WhatsApp ke pendaki?')">
                                    @csrf
                                    <button type="submit" class="w-8 h-8 bg-emerald-600 hover:bg-emerald-700 text-white rounded transition flex items-center justify-center shadow-sm" title="Kirim Invoice WA">
                                        <i class="fa-solid fa-paper-plane text-[11px]"></i>
                                    </button>
                                </form>
                                @if($booking->status === 'confirmed' || $booking->status === 'completed')
                                    <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="w-8 h-8 border border-slate-200 hover:border-gede-400 text-slate-400 hover:text-gede-600  transition flex items-center justify-center bg-white" title="Download E-Tiket PDF">
                                        <i class="fa-solid fa-download text-[11px]"></i>
                                    </a>
                                    <button type="button" onclick="showCheckinModal({{ $booking->id }})" class="w-8 h-8 border border-gede-200 hover:border-gede-400 text-gede-500 hover:text-gede-700  transition flex items-center justify-center bg-gede-50" title="Check-in">
                                        <i class="fa-solid fa-person-walking text-[11px]"></i>
                                    </button>
                                    <form action="{{ route('admin.send-ticket-info', $booking->uuid) }}" method="POST" class="inline m-0 p-0">
                                        @csrf
                                        <button type="submit" class="w-8 h-8 bg-gede-600 hover:bg-gede-500 text-white  transition flex items-center justify-center" title="Kirim E-Tiket ke Pendaki">
                                            <i class="fa-solid fa-ticket text-[11px]"></i>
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
@endif

<!-- Check-in Modal -->
<div id="checkinModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[80] hidden items-center justify-center" onclick="if(event.target===this) closeCheckinModal()">
    <div class="bg-white max-w-lg w-full mx-4 p-6 shadow-xl max-h-[80vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-black font-outfit text-gede-600">Check-in Pendaki</h3>
            <button type="button" onclick="closeCheckinModal()" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
        </div>
        <div id="checkinTicketsList" class="space-y-3">
            <p class="text-slate-400 text-sm">Memuat data tiket...</p>
        </div>
    </div>
</div>

@push('scripts')
<script>
let checkinBookingId = null;

function showCheckinModal(bookingId) {
    checkinBookingId = bookingId;
    document.getElementById('checkinModal').classList.remove('hidden');
    document.getElementById('checkinModal').classList.add('flex');
    document.getElementById('checkinTicketsList').innerHTML = '<p class="text-slate-400 text-sm">Memuat data tiket...</p>';

    fetch('{{ route("admin.bookings.all") }}?booking_id=' + bookingId + '&tickets=1')
        .then(r => r.json())
        .then(data => {
            if (data.tickets && data.tickets.length) {
                let html = '';
                data.tickets.forEach(t => {
                    const checkedIn = t.status === 'checked_in';
                    html += `
                        <div class="flex items-center justify-between border ${checkedIn ? 'border-gede-200 bg-gede-50' : 'border-slate-200'} p-3">
                            <div>
                                <strong class="text-sm text-slate-800">${t.member.name}</strong>
                                <span class="text-[10px] text-slate-500 block">${t.member.nik || '-'} ${checkedIn ? '— ✅ Check-in ' + t.checked_in_at : ''}</span>
                            </div>
                            ${!checkedIn ? `
                                <form method="POST" action="/admin/booking/${t.id}/check-in" class="m-0 p-0">
                                    @csrf
                                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">Check-in</button>
                                </form>
                            ` : `<span class="text-gede-700 font-bold text-xs">SELESAI</span>`}
                        </div>
                    `;
                });
                document.getElementById('checkinTicketsList').innerHTML = html;
            } else {
                document.getElementById('checkinTicketsList').innerHTML = '<p class="text-slate-500 text-sm">Tidak ada tiket ditemukan.</p>';
            }
        })
        .catch(() => {
            document.getElementById('checkinTicketsList').innerHTML = '<p class="text-red-500 text-sm">Gagal memuat data tiket.</p>';
        });
}

function closeCheckinModal() {
    document.getElementById('checkinModal').classList.add('hidden');
    document.getElementById('checkinModal').classList.remove('flex');
    checkinBookingId = null;
}
</script>
@endpush
