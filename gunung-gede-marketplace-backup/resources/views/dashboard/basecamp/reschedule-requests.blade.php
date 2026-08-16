@extends('layouts.app')

@section('title', 'Permintaan Reschedule - Basecamp')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Toast Notification Container -->
    <div id="toastContainer" class="fixed top-5 right-5 z-50 space-y-2 pointer-events-none"></div>

    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col space-y-6">
            <div class="bg-white  border border-slate-100 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-xl font-black font-outfit text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-calendar-clock text-sky-500"></i> Permintaan Reschedule Jadwal
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Daftar permintaan perubahan tanggal pendakian dari pendaki.</p>
                    </div>
                    <span id="pendingCountBadge" class="bg-sky-50 text-sky-700 border border-sky-200 text-xs font-black px-3.5 py-1  uppercase tracking-wider">
                        {{ $requests->total() }} Menunggu
                    </span>
                </div>

                <div id="emptyState" class="{{ $requests->isEmpty() ? '' : 'hidden' }} text-center py-16">
                    <div class="w-16 h-16 bg-slate-50 text-slate-400  flex items-center justify-center mx-auto mb-4 border border-slate-200">
                        <i class="fa-solid fa-calendar-check text-2xl"></i>
                    </div>
                    <p class="text-slate-500 font-bold text-sm">Tidak ada permintaan reschedule yang menunggu persetujuan.</p>
                </div>

                @if($requests->isNotEmpty())
                <div id="rescheduleList" class="space-y-4">
                    @foreach($requests as $booking)
                        <div id="reschedule-card-{{ $booking->uuid }}" class="border border-slate-200/90  p-5 hover:border-sky-300 transition-all duration-300 bg-white">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-2 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-black text-gede-700 text-sm tracking-wider">{{ $booking->booking_code }}</span>
                                        <span class="bg-slate-100 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-md uppercase">{{ $booking->package->name }}</span>
                                    </div>
                                    <p class="text-xs text-slate-700 font-bold">
                                        <i class="fa-solid fa-user text-slate-400 mr-1"></i> {{ $booking->user->name }}
                                        <span class="text-slate-400 font-normal">({{ $booking->members->count() }} pendaki)</span>
                                    </p>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 bg-slate-50 p-3  border border-slate-100">
                                        <div>
                                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Tanggal Lama</span>
                                            <strong class="text-rose-600 font-bold line-through">{{ $booking->check_in_date->format('d M Y') }}</strong>
                                        </div>
                                        <i class="fa-solid fa-arrow-right text-slate-300 text-xs"></i>
                                        <div>
                                            <span class="text-slate-400 block text-[9px] uppercase font-bold">Diminta Baru</span>
                                            <strong class="text-gede-700 font-black text-sm">{{ $booking->reschedule_requested_to?->format('d M Y') ?? '-' }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-2 shrink-0 sm:self-center">
                                    <a href="{{ route('basecamp.booking.show', $booking->id) }}" class="bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold px-4 py-2.5  transition flex items-center gap-1.5">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </a>
                                    <button type="button" id="btn-approve-{{ $booking->uuid }}" onclick="processRescheduleAjax('{{ $booking->uuid }}', 'approve')" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                        <i class="fa-solid fa-check"></i> Setujui
                                    </button>
                                    <button type="button" id="btn-reject-{{ $booking->uuid }}" onclick="processRescheduleAjax('{{ $booking->uuid }}', 'reject')" class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold px-4 py-2.5  transition flex items-center gap-1.5 active:scale-95">
                                        <i class="fa-solid fa-xmark"></i> Tolak
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $requests->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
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

function processRescheduleAjax(uuid, action) {
    const isApprove = action === 'approve';
    const confirmMsg = isApprove ? 'Setujui perubahan tanggal pendakian ini?' : 'Tolak permintaan reschedule ini?';
    
    if (!confirm(confirmMsg)) return;

    const btn = document.getElementById(isApprove ? `btn-approve-${uuid}` : `btn-reject-${uuid}`);
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
    }

    const endpoint = isApprove 
        ? `{{ route('basecamp.booking.reschedule.approve', '_UUID_') }}`.replace('_UUID_', uuid)
        : `{{ route('basecamp.booking.reschedule.reject', '_UUID_') }}`.replace('_UUID_', uuid);

    fetch(endpoint, {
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
            const card = document.getElementById(`reschedule-card-${uuid}`);
            if (card) {
                card.style.transition = 'all 0.4s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    card.remove();
                    const remaining = document.querySelectorAll('[id^="reschedule-card-"]').length;
                    const badge = document.getElementById('pendingCountBadge');
                    if (badge) badge.innerText = `${remaining} Menunggu`;
                    if (remaining === 0) {
                        const emptyState = document.getElementById('emptyState');
                        if (emptyState) emptyState.classList.remove('hidden');
                    }
                }, 400);
            }
        } else {
            showToast(data.message || 'Gagal memproses permintaan reschedule.', 'error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = isApprove ? '<i class="fa-solid fa-check"></i> Setujui' : '<i class="fa-solid fa-xmark"></i> Tolak';
            }
        }
    })
    .catch(err => {
        showToast('Terjadi kesalahan koneksi server.', 'error');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = isApprove ? '<i class="fa-solid fa-check"></i> Setujui' : '<i class="fa-solid fa-xmark"></i> Tolak';
        }
    });
}
</script>
@endsection
