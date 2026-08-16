@extends('layouts.app')

@section('title', 'Kelola Ulasan (' . $basecamp->name . ') - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Reviews Content -->
        <div class="admin-main-col space-y-6">
            
            <!-- Summary Stats Card -->
            <div class="card flex flex-col sm:flex-row justify-between items-center p-6 gap-6">
                <div>
                    <h2 class="text-2xl font-black font-outfit text-gede-600 mb-1">Ulasan & Penilaian Pendaki ({{ $basecamp->name }})</h2>
                    <p class="text-xs text-slate-500 font-semibold">Tanggapan dan masukan dari pendaki yang telah menginap atau check-in di {{ $basecamp->name }}.</p>
                </div>
                <div class="flex items-center gap-4 bg-gede-50/50 border border-slate-100 p-4  shrink-0">
                    <div class="text-center border-r border-slate-200 pr-4">
                        <span class="text-3xl font-black text-gede-700 block leading-tight">{{ number_format($basecamp->rating_average, 1) }}</span>
                        <span class="text-[9px] text-slate-500 font-bold block uppercase tracking-wider">Rating Rata-rata</span>
                    </div>
                    <div class="text-center">
                        <div class="flex text-amber-500 text-xs mb-1 gap-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-{{ $i <= round($basecamp->rating_average) ? 'solid' : 'regular' }} fa-star"></i>
                            @endfor
                        </div>
                        <span class="text-[10px] text-slate-500 font-semibold block">{{ $basecamp->rating_count }} Total Ulasan</span>
                    </div>
                </div>
            </div>

            <!-- Reviews List Card -->
            <div class="card">
                @if($reviews->isEmpty())
                    <div class="text-center py-12">
                        <i class="fa-solid fa-star-half-stroke text-5xl text-gray-200 mb-4"></i>
                        <p class="text-slate-500 text-sm">Belum ada ulasan yang masuk untuk basecamp Anda.</p>
                    </div>
                @else
                    <div class="space-y-8 divide-y divide-gray-150">
                        @foreach($reviews as $index => $review)
                            <div class="pt-6 first:pt-0">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <h4 class="font-bold text-sm text-gede-700 leading-tight">{{ $review->user->name }}</h4>
                                        <div class="flex items-center gap-2 mt-1.5">
                                            <div class="flex text-amber-500 text-[10px] gap-0.5">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>
                                                @endfor
                                            </div>
                                            <span class="text-[10px] text-slate-500 font-semibold">{{ $review->created_at->format('d M Y H:i') }}</span>
                                            @if($review->booking)
                                                <span class="text-[9px] font-black text-slate-500 bg-slate-50 border border-gray-150 px-2 py-0.5  uppercase">Booking: {{ $review->booking->booking_code }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        @if(!$review->is_published)
                                            <span class="bg-rose-50 text-rose-600 border border-rose-100 text-[9px] font-black px-2.5 py-1  uppercase">Diarsipkan Admin</span>
                                        @else
                                            <span class="bg-gede-50 text-gede-600 border border-gede-100 text-[9px] font-black px-2.5 py-1  uppercase">Publik</span>
                                        @endif
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500 leading-relaxed italic bg-slate-50 p-4  border border-slate-100 mb-4">
                                    "{{ $review->comment }}"
                                </p>

                                <!-- Reply Section -->
                                @if($review->reply)
                                    <div class="ml-6 bg-gede-50/50 border-l-4 border-gede-500 p-4 -r-2xl mb-4 text-xs relative">
                                        <div class="flex justify-between items-center mb-1">
                                            <span class="font-bold text-gede-700 block">Balasan Basecamp</span>
                                            <span class="text-[10px] text-slate-500 font-semibold">{{ $review->replied_at?->format('d M Y H:i') }}</span>
                                        </div>
                                        <p class="text-gray-655 font-semibold text-slate-700">{{ $review->reply }}</p>
                                        
                                        <button type="button" onclick="openReplyModal(@js($review->id), @js($review->reply))" class="text-gede-600 font-bold hover:underline mt-2 inline-flex items-center gap-1">
                                            <i class="fa-solid fa-pen text-[10px]"></i> Edit Balasan
                                        </button>
                                    </div>
                                @else
                                    <div class="mb-4">
                                        <button type="button" onclick="openReplyModal({{ $review->id }}, '')" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition inline-flex items-center gap-2">
                                            <i class="fa-solid fa-reply"></i> Balas Ulasan
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $reviews->links() }}
                    </div>
                @endif
            </div>

        </div>

    </div>
</div>

<!-- Reply Modal -->
<div id="replyModal" class="fixed inset-0 z-[80] overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-500/75 backdrop-blur-sm transition-opacity" onclick="closeReplyModal()"></div>

        <!-- Panel -->
        <div class="inline-block align-bottom bg-white  text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-100 relative z-10">
            <form id="replyForm" method="POST" action="#">
                @csrf
                <div class="bg-white px-6 pt-6 pb-4 sm:p-8 sm:pb-4">
                    <div>
                        <h3 class="text-xl font-black font-outfit text-gede-600 mb-2" id="modal-title">
                            Balas Ulasan Pendaki
                        </h3>
                        <p class="text-xs text-slate-500 font-semibold mb-6">Berikan tanggapan basecamp Anda terhadap masukan pendaki.</p>
                        
                        <div class="mb-4">
                            <label for="replyInput" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Teks Balasan</label>
                            <textarea name="reply" id="replyInput" rows="5" required placeholder="Tuliskan apresiasi dan tanggapan dari pihak basecamp..."
                                class="w-full  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm p-4 text-xs text-slate-700 bg-white placeholder-gray-300"></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-4 sm:px-8 sm:flex sm:flex-row-reverse gap-3 -b-3xl">
                    <button type="submit" class="w-full sm:w-auto bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition inline-flex items-center justify-center">
                        Simpan Balasan
                    </button>
                    <button type="button" onclick="closeReplyModal()" class="mt-3 w-full inline-flex justify-center  border border-slate-200 shadow-sm px-6 py-3 bg-white text-xs font-bold text-slate-500 hover:bg-slate-50 focus:outline-none transition sm:mt-0 sm:w-auto">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openReplyModal(reviewId, existingReply) {
        const form = document.getElementById('replyForm');
            form.action = '{{ route("basecamp.reviews.reply", "_ID_") }}'.replace('_ID_', reviewId);
        
        document.getElementById('replyInput').value = existingReply;
        document.getElementById('replyModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeReplyModal() {
        document.getElementById('replyModal').classList.add('hidden');
        document.body.style.overflow = '';
    }
</script>
@endsection
