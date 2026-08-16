@extends('layouts.app')

@section('title', 'Notifikasi - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-xl font-black font-outfit text-gede-600">Notifikasi</h2>
                    @if($notifications->total() > 0)
                        <span class="text-[10px] text-slate-400">{{ $notifications->total() }} notifikasi</span>
                    @endif
                </div>

                @if($notifications->isEmpty())
                    <div class="text-center py-16 text-slate-400">
                        <i class="fa-solid fa-bell-slash text-4xl mb-4"></i>
                        <p class="text-sm font-semibold">Belum ada notifikasi</p>
                        <p class="text-xs mt-1">Notifikasi akan muncul saat ada aktivitas booking atau pembayaran.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($notifications as $notif)
                            <div class="flex items-start gap-3.5 p-4  transition {{ $notif->is_read ? 'bg-white' : 'bg-gede-50/50 border border-gede-100' }}">
                                <div class="w-9 h-9  flex items-center justify-center flex-shrink-0 mt-0.5
                                    @if($notif->type === 'success') bg-gede-100 text-gede-600
                                    @elseif($notif->type === 'danger') bg-rose-100 text-rose-600
                                    @elseif($notif->type === 'warning') bg-gede-100 text-gede-600
                                    @else bg-slate-100 text-slate-500 @endif">
                                    <i class="fa-solid
                                        @if($notif->type === 'success') fa-circle-check
                                        @elseif($notif->type === 'danger') fa-circle-xmark
                                        @elseif($notif->type === 'warning') fa-clock
                                        @else fa-bell @endif text-sm"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-800">{{ $notif->title }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $notif->message }}</p>
                                    <p class="text-[10px] text-slate-400 mt-1.5">{{ $notif->created_at->diffForHumans() }}</p>
                                </div>
                                @if(!$notif->is_read)
                                    <span class="w-2 h-2  bg-gede-500 flex-shrink-0 mt-2"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if($notifications->hasPages())
                        <div class="mt-6">
                            {{ $notifications->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
