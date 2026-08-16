@extends('layouts.app')

@section('title', 'Konfirmasi Pembayaran - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <!-- Toast Notification Container -->
            <div id="toastContainer" class="fixed top-5 right-5 z-50 space-y-2 pointer-events-none"></div>

            <div class="card p-6  border border-slate-100 shadow-sm bg-white">
                <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                    <h2 class="text-xl font-black font-outfit text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-money-check-dollar text-gede-600"></i> Konfirmasi Pembayaran
                    </h2>
                    <span id="pendingCountBadge" class="bg-purple-100 text-purple-800 text-xs font-black px-3.5 py-1  uppercase tracking-wider">{{ $bookings->count() }} menunggu</span>
                </div>

                <div id="emptyState" class="{{ $bookings->isEmpty() ? '' : 'hidden' }} text-center py-16">
                    <div class="w-16 h-16 bg-gede-50 text-gede-600  flex items-center justify-center mx-auto mb-4 border border-gede-100">
                        <i class="fa-solid fa-circle-check text-3xl"></i>
                    </div>
                    <p class="text-slate-500 font-bold text-sm">Tidak ada pembayaran yang menunggu konfirmasi.</p>
                </div>

                @if(!$bookings->isEmpty())
                    <div id="bookingList" class="space-y-4">
                        @foreach($bookings as $booking)
                            @php
                                $payment = $booking->payments->first();
                            @endphp
                            <div id="booking-card-{{ $booking->uuid }}" class="border border-slate-200/90  p-5 hover:border-purple-300 transition-all duration-300 bg-white">
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="flex-1 space-y-2">
                                        <div class="flex items-center gap-2">
                                            <strong class="text-gede-700 font-black font-mono tracking-wider text-base">{{ $booking->booking_code }}</strong>
                                            @if($payment)
                                                <span class="bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-black px-2.5 py-0.5 rounded-md uppercase">{{ $payment->payment_method }}</span>
                                            @endif
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-xs text-slate-500">
                                            <span><strong class="text-slate-700">Pendaki:</strong> {{ $booking->user->name ?? 'Pendaki (Dihapus)' }}</span>
                                            <span><strong class="text-slate-700">Basecamp:</strong> {{ $booking->basecamp->name ?? 'Basecamp (Dihapus)' }}</span>
                                            <span><strong class="text-slate-700">Tanggal Mendaki:</strong> {{ $booking->check_in_date ? $booking->check_in_date->format('d M Y') : '-' }}</span>
                                            <span><strong class="text-slate-700">Total Tagihan:</strong> <strong class="text-gede-700 font-black">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></span>
                                            <span><strong class="text-slate-700">Paket:</strong> {{ $booking->package->name ?? '-' }}</span>
                                            <span><strong class="text-slate-700">Jumlah Peserta:</strong> {{ $booking->members->count() }} orang</span>
                                        </div>
                                        @if($booking->notes)
                                        <div class="mt-2 bg-amber-50 border border-gede-200/80  px-3 py-2 flex items-start gap-2">
                                            <i class="fa-solid fa-note-sticky text-amber-500 text-xs mt-0.5 shrink-0"></i>
                                            <span class="text-xs text-gede-800 italic leading-snug">{{ $booking->notes }}</span>
                                        </div>
                                        @endif
                                    </div>

                                    @if($payment && $payment->proof_of_transfer)
                                        <div class="shrink-0 text-center">
                                            <a href="{{ route('private.file', $payment->proof_of_transfer) }}" target="_blank" class="block w-24 h-24 bg-slate-50  overflow-hidden border border-slate-200 hover:border-gede-500 transition shadow-2xs group relative">
                                                <img src="{{ route('private.file', $payment->proof_of_transfer) }}" alt="Bukti Transfer" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                                <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white text-xs">
                                                    <i class="fa-solid fa-magnifying-glass-plus text-lg"></i>
                                                </div>
                                            </a>
                                            <span class="text-[10px] text-slate-400 mt-1 block">Klik foto untuk lihat</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 mt-4 pt-4 border-t border-slate-100">
                                    <button type="button" id="btn-confirm-{{ $booking->uuid }}" onclick="confirmPaymentAjax('{{ $booking->uuid }}')" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                        <i class="fa-solid fa-circle-check"></i> <span>Konfirmasi Pembayaran</span>
                                    </button>

                                    <button type="button" onclick="openRejectModal('{{ $booking->uuid }}')" class="border border-rose-200 hover:bg-rose-50 text-rose-600 font-bold text-xs px-5 py-2.5  transition flex items-center gap-1.5 active:scale-95">
                                        <i class="fa-solid fa-ban"></i> Tolak
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="fixed inset-0 z-[80] hidden bg-slate-900/40 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white  max-w-lg w-full p-6 shadow-2xl border border-slate-100 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-lg font-black font-outfit text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-ban text-rose-500"></i> Tolak Pembayaran
            </h3>
            <button type="button" onclick="closeRejectModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <p class="text-xs text-slate-500 leading-relaxed">Masukkan alasan penolakan. Pendaki akan menerima notifikasi dan kuota akan otomatis dikembalikan ke sistem.</p>
        <form id="rejectForm" onsubmit="submitRejectAjax(event)">
            @csrf
            <textarea name="rejection_reason" id="rejectionReasonInput" rows="3" required class="w-full text-xs font-semibold bg-slate-50 border border-slate-200  px-4 py-3 focus:outline-none focus:border-rose-500 focus:bg-white transition" placeholder="Tuliskan alasan penolakan bukti transfer..."></textarea>
            <div class="flex gap-3 mt-4">
                <button type="button" onclick="closeRejectModal()" class="flex-1 border border-slate-200 hover:bg-slate-50 text-slate-600 font-bold py-2.5  text-xs transition">Batal</button>
                <button type="submit" id="btnRejectSubmit" class="flex-1 bg-rose-600 hover:bg-rose-500 text-white font-extrabold py-2.5  text-xs transition shadow-sm flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-ban"></i> <span>Tolak Pembayaran</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentRejectUuid = '';

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3  shadow-xl border text-xs font-bold transition-all duration-300 transform translate-y-2 opacity-0 ${
        type === 'success' ? 'bg-gede-600 text-white border-gede-500' : 'bg-rose-600 text-white border-rose-500'
    }`;
    toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'} text-base"></i> <span>${message}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    }, 10);

    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-2');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

function updatePendingBadgeCount() {
    const list = document.getElementById('bookingList');
    const cards = list ? list.querySelectorAll('[id^="booking-card-"]') : [];
    const count = cards.length;
    const badge = document.getElementById('pendingCountBadge');
    if (badge) badge.innerText = `${count} menunggu`;

    if (count === 0) {
        const emptyState = document.getElementById('emptyState');
        if (emptyState) emptyState.classList.remove('hidden');
    }
}

function confirmPaymentAjax(uuid) {
    if (!confirm('Konfirmasi pembayaran ini? Tiket akan langsung diterbitkan ke pendaki.')) {
        return;
    }

    const btn = document.getElementById(`btn-confirm-${uuid}`);
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }

    fetch(`{{ url('/admin/booking') }}/${uuid}/confirm`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            const card = document.getElementById(`booking-card-${uuid}`);
            if (card) {
                card.style.transition = 'all 0.4s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    card.remove();
                    updatePendingBadgeCount();
                }, 400);
            }
        } else {
            showToast(data.message || 'Gagal mengonfirmasi pembayaran.', 'error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Konfirmasi Pembayaran';
            }
        }
    })
    .catch(err => {
        showToast('Terjadi kesalahan koneksi server.', 'error');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Konfirmasi Pembayaran';
        }
    });
}

function openRejectModal(uuid) {
    currentRejectUuid = uuid;
    document.getElementById('rejectionReasonInput').value = '';
    document.getElementById('rejectModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeRejectModal() {
    currentRejectUuid = '';
    document.getElementById('rejectModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function submitRejectAjax(e) {
    e.preventDefault();
    if (!currentRejectUuid) return;

    const reason = document.getElementById('rejectionReasonInput').value;
    const submitBtn = document.getElementById('btnRejectSubmit');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';

    fetch(`{{ url('/admin/booking') }}/${currentRejectUuid}/reject`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ rejection_reason: reason })
    })
    .then(res => res.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Tolak Pembayaran';
        closeRejectModal();

        if (data.success) {
            showToast(data.message, 'success');
            const card = document.getElementById(`booking-card-${currentRejectUuid}`);
            if (card) {
                card.style.transition = 'all 0.4s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    card.remove();
                    updatePendingBadgeCount();
                }, 400);
            }
        } else {
            showToast(data.message || 'Gagal menolak pembayaran.', 'error');
        }
    })
    .catch(err => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Tolak Pembayaran';
        showToast('Terjadi kesalahan koneksi server.', 'error');
    });
}
</script>
@endsection
