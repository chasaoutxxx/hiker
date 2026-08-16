@if($reviews->isEmpty())
    <p class="text-slate-500 text-sm text-center py-12">Belum ada ulasan pendaki terdaftar.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                    <th class="py-3 px-4">Basecamp / Pendaki</th>
                    <th class="py-3 px-4">Rating & Ulasan</th>
                    <th class="py-3 px-4">Balasan</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm text-slate-500">
                @foreach($reviews as $review)
                    <tr>
                        <td class="py-4 px-4 align-top">
                            <strong class="text-gede-700 block font-bold">{{ $review->basecamp?->name ?? '-' }}</strong>
                            <span class="text-xs text-slate-500 block font-semibold mt-0.5">{{ $review->user?->name ?? '-' }}</span>
                            @if($review->booking)
                            <span class="text-[9px] font-black text-gray-450 mt-1 block uppercase">Booking: {{ $review->booking->booking_code }}</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 align-top max-w-[280px]">
                            <div class="flex text-amber-500 text-[9px] mb-1.5 gap-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>
                                @endfor
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed italic bg-slate-50 p-3  border border-slate-100">
                                "{{ $review->comment }}"
                            </p>
                            <span class="text-[9px] text-slate-500 font-medium block mt-1.5">{{ $review->created_at->format('d M Y H:i') }}</span>
                        </td>
                        <td class="py-4 px-4 align-top max-w-[220px]">
                            @if($review->reply)
                                <p class="text-xs text-slate-500 leading-relaxed bg-gede-50/50 p-3  border border-gede-100">
                                    {{ $review->reply }}
                                </p>
                                <span class="text-[9px] text-slate-500 font-medium block mt-1.5">{{ $review->replied_at?->format('d M Y H:i') }}</span>
                            @else
                                <span class="text-xs text-slate-500 italic">Belum dibalas</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 align-top">
                            @if($review->is_published)
                                <span class="bg-gede-50 text-gede-600 border border-gede-100 text-[9px] font-black px-2 py-0.5  uppercase">PUBLIK</span>
                            @else
                                <span class="bg-rose-50 text-rose-600 border border-rose-100 text-[9px] font-black px-2 py-0.5  uppercase">DIARSIPKAN</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 align-top text-right">
                            <div class="flex flex-col items-end gap-2">
                                <form action="{{ route('admin.reviews.toggle-publish', $review->id) }}" method="POST" class="inline">
                                    @csrf
                                    <label class="toggle-switch">
                                        <input type="checkbox" {{ $review->is_published ? 'checked' : '' }} onchange="this.closest('form').submit()">
                                        <span class="toggle-slider"></span>
                                        <span class="toggle-label {{ $review->is_published ? 'text-gede-700' : 'text-slate-400' }}">{{ $review->is_published ? 'Publik' : 'Arsip' }}</span>
                                    </label>
                                </form>
                                <form action="{{ route('admin.reviews.delete', $review->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus ulasan ini secara permanen?')">
                                    @csrf
                                    <button type="submit" class="text-[10px] bg-white border border-rose-200 hover:bg-rose-50 text-rose-600 font-bold px-2.5 py-1.5  transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-6 p-4">
        {{ $reviews->links() }}
    </div>
@endif
