@extends('layouts.app')

@section('title', 'Permintaan Reschedule - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">
            <div class="card p-6">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-1">Permintaan Reschedule</h2>
                <p class="text-xs text-slate-500 font-semibold">Daftar permintaan perubahan jadwal dari pendaki yang perlu dikonfirmasi.</p>
            </div>

            @if($requests->isEmpty())
                <div class="card p-12 text-center">
                    <i class="fa-solid fa-calendar-check text-5xl text-gray-200 mb-4"></i>
                    <p class="text-sm text-slate-400 font-semibold">Tidak ada permintaan reschedule yang menunggu konfirmasi.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($requests as $booking)
                        <div class="card p-5 border-l-4 border-gede-400">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="text-xs font-black text-gede-600 bg-gede-50 px-2 py-0.5 ">{{ $booking->booking_code }}</span>
                                        <span class="text-[10px] bg-gede-100 text-gede-700 font-bold px-2 py-0.5 ">Menunggu</span>
                                    </div>
                                    <h4 class="font-bold text-sm text-slate-800">{{ $booking->user->name ?? '-' }}</h4>
                                    <div class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <span>Basecamp: <strong class="text-slate-700">{{ $booking->basecamp->name ?? '-' }}</strong></span>
                                        <span>Paket: <strong class="text-slate-700">{{ $booking->package->name ?? '-' }}</strong></span>
                                        <span>Tanggal Lama: <strong class="text-red-500">{{ $booking->check_in_date->format('d M Y') }}</strong><br><span class="text-[10px] text-slate-400">Booking: {{ $booking->created_at->format('H:i') }} WIB</span></span>
                                        <span>Tanggal Baru: <strong class="text-gede-600">{{ $booking->reschedule_requested_to->format('d M Y') }}</strong></span>
                                        <span>Jumlah: <strong class="text-slate-700">{{ $booking->members->count() }} org</strong></span>
                                        <span>Diminta: <strong class="text-slate-700">{{ $booking->rescheduled_at?->diffForHumans() }}</strong></span>
                                    </div>
                                </div>
                                <div class="flex gap-2 shrink-0">
                                    <form method="POST" action="{{ route('admin.booking.reschedule.approve', $booking->uuid) }}" onsubmit="return confirm('Setujui perubahan jadwal ini?')">
                                        @csrf
                                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                            <i class="fa-solid fa-check"></i> Setujui
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.booking.reschedule.reject', $booking->uuid) }}" onsubmit="return confirm('Tolak permintaan reschedule ini?')">
                                        @csrf
                                        <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-600 text-xs font-bold px-4 py-2  transition flex items-center gap-1.5">
                                            <i class="fa-solid fa-xmark"></i> Tolak
                                        </button>
                                    </form>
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
@endsection
