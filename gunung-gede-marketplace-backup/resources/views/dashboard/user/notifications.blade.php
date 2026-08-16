@extends('layouts.app')

@section('title', 'Notifikasi Saya - GEDEBOOKING')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="dash-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.user.sidebar" col-class="dash-sidebar-col" />

        <div class="dash-main-col">
            <div class="card">
                <h2 class="text-lg font-black font-outfit text-gede-700 mb-5 flex items-center gap-2">
                    <i class="fa-solid fa-bell text-gede-500"></i> Notifikasi Saya
                </h2>



                @if($notifications->isEmpty())
                    <div class="text-center py-12 text-slate-500 text-sm">
                        <i class="fa-regular fa-bell-slash text-4xl text-gray-300 mb-3 block"></i>
                        Belum ada notifikasi untuk Anda.
                    </div>
                @else
                    <div class="space-y-4 mb-6">
                        @foreach($notifications as $notif)
                            @php
                                $bgColor = 'bg-slate-50';
                                $borderColor = 'border-slate-200';
                                $iconColor = 'text-slate-400';
                                $iconClass = 'fa-regular fa-bell';

                                if($notif->type === 'success') {
                                    $bgColor = 'bg-gede-50/40';
                                    $borderColor = 'border-gede-100';
                                    $iconColor = 'text-gede-500';
                                    $iconClass = 'fa-solid fa-circle-check';
                                } elseif(in_array($notif->type, ['danger', 'error'])) {
                                    $bgColor = 'bg-rose-50/40';
                                    $borderColor = 'border-rose-100';
                                    $iconColor = 'text-rose-500';
                                    $iconClass = 'fa-solid fa-circle-xmark';
                                } elseif($notif->type === 'warning') {
                                    $bgColor = 'bg-amber-50/40';
                                    $borderColor = 'border-amber-100';
                                    $iconColor = 'text-amber-500';
                                    $iconClass = 'fa-solid fa-circle-exclamation';
                                }
                            @endphp

                            <div class="border {{ $borderColor }} {{ $bgColor }} p-4  flex items-start gap-4 transition hover:shadow-sm">
                                <div class="text-xl {{ $iconColor }} mt-0.5">
                                    <i class="{{ $iconClass }}"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start gap-4">
                                        <h4 class="text-sm font-bold text-slate-800 leading-tight">{{ $notif->title }}</h4>
                                        <span class="text-[10px] text-slate-400 font-semibold whitespace-nowrap">{{ $notif->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $notif->message }}</p>
                                    @if($notif->reference_type === 'booking' && $notif->reference_id)
                                        @php
                                            $booking = \App\Domain\Booking\Models\Booking::find($notif->reference_id);
                                        @endphp
                                        @if($booking)
                                            <div class="mt-3">
                                                <a href="{{ route('user.booking.detail', $booking->uuid) }}" class="text-[11px] text-gede-700 hover:text-gede-600 font-bold inline-flex items-center gap-1">
                                                    Lihat Detail Booking <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                                </a>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
