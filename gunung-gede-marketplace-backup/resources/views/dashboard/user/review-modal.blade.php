<div id="reviewModal" class="fixed inset-0 z-[80] overflow-y-auto hidden" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 py-8 text-center sm:p-0">
        {{-- Backdrop overlay --}}
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeReviewModal()"></div>

        {{-- Modal box — must be relative + z-10 to sit above backdrop --}}
        <div class="relative z-10 inline-block w-full sm:max-w-lg bg-white  text-left overflow-hidden shadow-2xl transform transition-all border border-slate-100">
            <form id="reviewForm" method="POST" action="#">
                @csrf
                <div class="bg-white px-6 pt-6 pb-4 sm:p-8 sm:pb-4">
                    {{-- Header --}}
                    <div class="flex items-center gap-3 mb-5">
                        <div class="w-10 h-10  bg-gede-100 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-star text-gede-600 text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-slate-800">Berikan Ulasan</h3>
                            <p class="text-xs text-slate-500 font-semibold">Bagikan pengalamanmu di <span id="modalBasecampName" class="text-gede-600 font-bold">Basecamp</span>.</p>
                        </div>
                    </div>

                    {{-- Star Rating --}}
                    <div class="mb-5">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">Penilaian</label>
                        <div class="flex items-center gap-2">
                            <input type="hidden" name="rating" id="reviewRatingInput" value="5">
                            @for($i = 1; $i <= 5; $i++)
                                <button type="button" onclick="setRating({{ $i }})" id="star-{{ $i }}"
                                    class="focus:outline-none transition-transform hover:scale-125 active:scale-95">
                                    <i class="fa-solid fa-star text-amber-400 text-3xl"></i>
                                </button>
                            @endfor
                            <span id="ratingLabel" class="ml-2 text-xs font-bold text-gede-600">Sangat Bagus</span>
                        </div>
                    </div>

                    {{-- Comment --}}
                    <div>
                        <label for="comment" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Komentar <span class="text-slate-400 font-normal normal-case">(opsional)</span></label>
                        <textarea name="comment" id="comment" rows="4"
                            placeholder="Ceritakan pengalamanmu mendaki di sini..."
                            class="w-full  border border-slate-200 focus:border-gede-500 focus:ring-2 focus:ring-gede-500 outline-none p-3.5 text-xs text-slate-700 bg-white placeholder-gray-300 transition resize-none"></textarea>
                    </div>
                </div>

                {{-- Footer Buttons --}}
                <div class="bg-slate-50 px-6 py-4 sm:px-8 flex flex-col-reverse sm:flex-row-reverse gap-2 -b-3xl border-t border-slate-100">
                    <button type="submit"
                        class="w-full sm:w-auto bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition inline-flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> Kirim Ulasan
                    </button>
                    <button type="button" onclick="closeReviewModal()"
                        class="w-full sm:w-auto border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold py-2.5 px-5 text-xs rounded-xl transition inline-flex items-center justify-center">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const ratingLabels = ['', 'Buruk', 'Kurang', 'Cukup', 'Bagus', 'Sangat Bagus'];

    function openReviewModal(bookingUuid, basecampName) {
        const form = document.getElementById('reviewForm');
        form.action = '{{ route("user.booking.review.store", "_UUID_") }}'.replace('_UUID_', bookingUuid);
        document.getElementById('modalBasecampName').textContent = basecampName;
        document.getElementById('comment').value = '';
        setRating(5);
        document.getElementById('reviewModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeReviewModal() {
        document.getElementById('reviewModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function setRating(ratingValue) {
        document.getElementById('reviewRatingInput').value = ratingValue;
        document.getElementById('ratingLabel').textContent = ratingLabels[ratingValue] || '';

        for (let i = 1; i <= 5; i++) {
            const icon = document.getElementById('star-' + i).querySelector('i');
            if (i <= ratingValue) {
                icon.className = 'fa-solid fa-star text-amber-400 text-3xl';
            } else {
                icon.className = 'fa-regular fa-star text-gray-300 text-3xl';
            }
        }
    }

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeReviewModal();
    });
</script>
