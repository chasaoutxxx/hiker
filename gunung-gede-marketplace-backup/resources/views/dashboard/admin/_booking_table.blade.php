@if($recentBookings->isEmpty())
    <div class=" border border-dashed border-slate-200 bg-slate-50/50 px-4 py-12 text-center">
        <div class="w-14 h-14  bg-white shadow-sm mx-auto mb-4 flex items-center justify-center text-gede-600 border border-slate-100">
            <i class="fa-solid fa-ticket text-xl"></i>
        </div>
        <p class="text-sm font-bold text-slate-700">Belum ada pemesanan tiket.</p>
        <p class="text-xs text-slate-400 mt-1">Data booking terbaru akan muncul di sini.</p>
    </div>
@else
    <!-- Desktop Table View -->
    <div class="hidden sm:block overflow-x-auto -mx-2">
        <table class="w-full text-left border-collapse text-xs min-w-[780px]">
            <thead>
                <tr class="border-b border-slate-100 text-[10px] text-slate-400 font-extrabold uppercase tracking-wide">
                    <th class="py-2.5 px-3">Kode & Paket</th>
                    <th class="py-2.5 px-3">Pendaki</th>
                    <th class="py-2.5 px-3">Mitra Basecamp</th>
                    <th class="py-2.5 px-3">Tgl. Pendakian</th>
                    <th class="py-2.5 px-3 text-right">Jumlah Bayar</th>
                    <th class="py-2.5 px-3 text-center">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @foreach($recentBookings as $booking)
                <tr class="hover:bg-slate-50/60 transition-colors group">
                    {{-- Kode & Paket --}}
                    <td class="py-3 px-3">
                        <div class="font-black text-gede-700 tracking-tight">{{ $booking->booking_code }}</div>
                        <div class="text-[10px] text-slate-400 mt-0.5 leading-tight max-w-[130px] truncate" title="{{ $booking->package->name ?? '-' }}">
                            {{ $booking->package->name ?? 'Paket tidak tersedia' }}
                        </div>
                        <div class="text-[9px] text-gray-300 mt-0.5">{{ $booking->created_at->format('d M Y H:i') }}</div>
                    </td>

                    {{-- Pendaki --}}
                    <td class="py-3 px-3">
                        <div class="font-semibold text-slate-700 leading-tight">{{ $booking->user->name ?? 'Pendaki (Dihapus)' }}</div>
                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $booking->user->email ?? '-' }}</div>
                        @if($booking->user->phone ?? false)
                            <div class="text-[10px] text-slate-400 mt-0.5"><i class="fa-solid fa-phone text-[10px] mr-1"></i>{{ $booking->user->phone }}</div>
                        @endif
                    </td>

                    {{-- Basecamp --}}
                    <td class="py-3 px-3">
                        <div class="font-semibold text-slate-700 leading-tight">{{ $booking->basecamp->name ?? 'Basecamp (Dihapus)' }}</div>
                        @if($booking->basecamp?->trail?->name ?? false)
                            <div class="text-[10px] text-slate-400 mt-0.5"><i class="fa-solid fa-route text-[10px] mr-1"></i>{{ $booking->basecamp->trail->name }}</div>
                        @endif
                    </td>

                    {{-- Tanggal --}}
                    <td class="py-3 px-3">
                        @if($booking->check_in_date)
                            <div class="font-semibold text-slate-700">{{ $booking->check_in_date->format('d M Y') }}<br><span class="text-[10px] text-slate-400">Booking: {{ $booking->created_at->format('H:i') }} WIB</span></div>
                            @php
                                $daysLeft = now()->startOfDay()->diffInDays($booking->check_in_date->startOfDay(), false);
                            @endphp
                            @if($daysLeft > 0)
                                <div class="text-[10px] text-gede-600 font-bold mt-0.5">{{ $daysLeft }}h lagi</div>
                            @elseif($daysLeft === 0)
                                <div class="text-[10px] text-gede-600 font-bold mt-0.5">Hari ini!</div>
                            @else
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ abs($daysLeft) }}h lalu</div>
                            @endif
                        @else
                            <span class="text-gray-300">-</span>
                        @endif
                        @if($booking->rescheduled_to ?? false)
                            <div class="text-[9px] text-sky-500 font-bold mt-0.5"><i class="fa-solid fa-calendar-xmark mr-1"></i>Reschedule</div>
                        @endif
                    </td>

                    {{-- Jumlah Bayar --}}
                    <td class="py-3 px-3 text-right">
                        <div class="font-black text-gede-600">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</div>
                        @if(($booking->ppn_amount ?? 0) > 0)
                            <div class="text-[9px] text-slate-400 mt-0.5">PPN: Rp {{ number_format($booking->ppn_amount, 0, ',', '.') }}</div>
                        @endif
                        @if(($booking->discount ?? 0) > 0)
                            <div class="text-[9px] text-gede-500 font-bold mt-0.5">-Rp {{ number_format($booking->discount, 0, ',', '.') }}</div>
                        @endif
                    </td>

                    {{-- Status --}}
                    <td class="py-3 px-3 text-center">
                        @php
                            $statusMap = [
                                'lunas'               => ['bg-emerald-100 text-emerald-800', 'LUNAS'],
                                'confirmed'           => ['bg-emerald-100 text-emerald-800', 'LUNAS'],
                                'checked_in'          => ['bg-teal-100 text-teal-800',       'CHECK-IN'],
                                'completed'           => ['bg-blue-100 text-blue-800',       'SELESAI'],
                                'menunggu_konfirmasi' => ['bg-purple-100 text-purple-800',   'MENUNGGU KONFIRMASI'],
                                'pending'             => ['bg-amber-100 text-amber-800',     'PENDING'],
                                'ditolak'             => ['bg-rose-100 text-rose-800',       'DITOLAK'],
                                'cancelled'           => ['bg-slate-100 text-slate-500',     'BATAL'],
                                'expired'             => ['bg-slate-100 text-slate-500',     'KADALUARSA'],
                            ];
                            [$badgeClass, $badgeLabel] = $statusMap[$booking->status] ?? ['bg-slate-100 text-slate-500', strtoupper($booking->status)];
                        @endphp
                        <span class="{{ $badgeClass }} text-[9px] font-black px-2 py-0.5  whitespace-nowrap">{{ $badgeLabel }}</span>

                        @if($booking->reschedule_status === 'pending')
                            <div class="mt-1">
                                <span class="bg-sky-100 text-sky-700 text-[10px] font-black px-1.5 py-0.5 ">Req. Reschedule</span>
                            </div>
                        @endif
                    </td>

                    {{-- Aksi --}}
                    <td class="py-3 px-3">
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            {{-- Invoice --}}
                            <a href="{{ route('user.invoice', $booking->uuid) }}" target="_blank"
                               class="inline-flex items-center gap-1  border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 hover:border-slate-300 hover:text-gede-600 transition-all"
                               title="Lihat Invoice">
                                <i class="fa-solid fa-file-invoice text-[9px]"></i> Invoice
                            </a>

                            {{-- Send Invoice --}}
                            <form action="{{ route('admin.send-invoice', $booking->uuid) }}" method="POST" class="inline m-0 p-0">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1  bg-gede-600 hover:bg-gede-500 text-white px-2.5 py-1.5 text-[10px] font-bold transition-all"
                                        title="Kirim Invoice ke Pendaki">
                                    <i class="fa-solid fa-paper-plane text-[9px]"></i> Kirim
                                </button>
                            </form>

                            @if(in_array($booking->status, ['confirmed', 'completed']))
                                {{-- Download E-Tiket --}}
                                <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank"
                                   class="inline-flex items-center gap-1  border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-bold text-slate-600 hover:border-gede-400 hover:text-gede-600 transition-all"
                                   title="Download E-Tiket PDF">
                                    <i class="fa-solid fa-download text-[9px]"></i> E-Tiket
                                </a>

                                {{-- Send Ticket --}}
                                <form action="{{ route('admin.send-ticket-info', $booking->uuid) }}" method="POST" class="inline m-0 p-0">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1  bg-gede-600 hover:bg-gede-500 text-white px-2.5 py-1.5 text-[10px] font-bold transition-all"
                                            title="Kirim Info E-Tiket ke Pendaki">
                                        <i class="fa-solid fa-ticket text-[9px]"></i> Tiket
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
        @foreach($recentBookings as $booking)
            <div class="p-4 bg-white border border-slate-100  shadow-sm space-y-3 text-xs">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="font-bold text-gede-700 text-sm block leading-tight">{{ $booking->booking_code }}</span>
                        <span class="text-[10px] text-slate-500 block mt-0.5">{{ $booking->package->name ?? 'Paket' }}</span>
                    </div>
                    <div>
                        @php
                            $statusMap = [
                                'lunas'               => ['bg-emerald-100 text-emerald-800', 'LUNAS'],
                                'confirmed'           => ['bg-emerald-100 text-emerald-800', 'LUNAS'],
                                'checked_in'          => ['bg-teal-100 text-teal-800',       'CHECK-IN'],
                                'completed'           => ['bg-blue-100 text-blue-800',       'SELESAI'],
                                'menunggu_konfirmasi' => ['bg-purple-100 text-purple-800',   'MENUNGGU'],
                                'pending'             => ['bg-amber-100 text-amber-800',     'PENDING'],
                                'ditolak'             => ['bg-rose-100 text-rose-800',       'DITOLAK'],
                                'cancelled'           => ['bg-slate-100 text-slate-500',     'BATAL'],
                                'expired'             => ['bg-slate-100 text-slate-500',     'KADALUARSA'],
                            ];
                            [$badgeClass, $badgeLabel] = $statusMap[$booking->status] ?? ['bg-slate-100 text-slate-500', strtoupper($booking->status)];
                        @endphp
                        <span class="{{ $badgeClass }} text-[9px] font-black px-2 py-0.5  uppercase">{{ $badgeLabel }}</span>
                    </div>
                </div>

                <div class="space-y-1.5 pt-2 border-t border-dashed border-slate-150">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Pendaki:</span>
                        <span class="font-semibold text-slate-700">{{ $booking->user->name ?? 'Pendaki (Dihapus)' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Basecamp:</span>
                        <span class="font-semibold text-slate-700">{{ $booking->basecamp->name ?? 'Basecamp (Dihapus)' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Tgl. Naik:</span>
                        <span class="font-semibold text-slate-700">{{ $booking->check_in_date ? $booking->check_in_date->format('d M Y') : '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400 font-bold">Total:</span>
                        <strong class="text-gede-600 font-black">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5 pt-2">
                    {{-- Invoice --}}
                    <a href="{{ route('user.invoice', $booking->uuid) }}" target="_blank" class="btn-ghost btn-sm flex-1 text-center py-2">
                        <i class="fa-solid fa-file-invoice text-[10px]"></i> Invoice
                    </a>

                    {{-- Send Invoice --}}
                    <form action="{{ route('admin.send-invoice', $booking->uuid) }}" method="POST" class="flex-1 m-0 p-0">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm w-full text-center py-2">
                            <i class="fa-solid fa-paper-plane text-[10px]"></i> Kirim
                        </button>
                    </form>

                    @if(in_array($booking->status, ['confirmed', 'completed']))
                        {{-- Download E-Tiket --}}
                        <a href="{{ route('user.ticket.pdf', $booking->uuid) }}" target="_blank" class="btn-ghost btn-sm flex-1 text-center py-2">
                            <i class="fa-solid fa-download text-[10px]"></i> Tiket PDF
                        </a>

                        {{-- Send Ticket --}}
                        <form action="{{ route('admin.send-ticket-info', $booking->uuid) }}" method="POST" class="flex-grow m-0 p-0">
                            @csrf
                            <button type="submit" class="btn-success btn-sm w-full text-center py-2">
                                <i class="fa-solid fa-ticket text-[10px]"></i> Kirim Tiket
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3  bg-slate-50 border border-slate-100 px-4 py-3 text-[11px] text-slate-500">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-gray-300"></i>
            <span>Menampilkan <strong class="text-slate-700">{{ $recentBookings->count() }}</strong> booking terbaru.</span>
        </div>
        <a href="{{ route('admin.bookings.all') }}" class="font-bold text-gede-600 hover:text-gede-500 flex items-center gap-1 transition-colors">
            Lihat semua booking <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>
@endif
