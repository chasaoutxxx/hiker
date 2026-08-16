@extends('layouts.app')

@section('title', 'Reward & Referral - Gede Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
    <div class="admin-layout-grid">

        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Main Content -->
        <div class="admin-main-col space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black font-outfit text-gede-700">Reward &amp; Referral</h1>
                    <p class="text-xs text-slate-500 mt-1">Laporan pendapatan referral dan cashback pendaki.</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Reward Dibagikan</span>
                    <strong class="text-2xl font-black text-gede-700 block mt-1">Rp {{ number_format($stats['total_earned'] ?? 0, 0, ',', '.') }}</strong>
                    <span class="text-[10px] text-slate-400 mt-1 block">{{ $stats['total_users'] ?? 0 }} pendaki</span>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Cashback Terpakai</span>
                    <strong class="text-2xl font-black text-rose-600 block mt-1">Rp {{ number_format($stats['total_used'] ?? 0, 0, ',', '.') }}</strong>
                    <span class="text-[10px] text-slate-400 mt-1 block">Telah digunakan booking</span>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sisa Beredar</span>
                    <strong class="text-2xl font-black text-emerald-600 block mt-1">Rp {{ number_format(max(0, ($stats['total_earned'] ?? 0) - ($stats['total_used'] ?? 0)), 0, ',', '.') }}</strong>
                    <span class="text-[10px] text-slate-400 mt-1 block">Belum dipakai pendaki</span>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Menunggu Pencairan</span>
                    <strong class="text-2xl font-black text-blue-600 block mt-1">{{ $stats['pending_withdrawals'] ?? 0 }}</strong>
                    <span class="text-[10px] text-slate-400 mt-1 block">Permintaan pencairan</span>
                </div>
            </div>

            <!-- Tabel Laporan -->
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h3 class="text-sm font-bold text-slate-700">Laporan Pendapatan Referral &amp; Cashback Pendaki</h3>
                    <form method="GET" action="{{ route('admin.referral-settings.index') }}" class="flex items-center gap-2">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pendaki..." class="w-48 text-xs rounded-lg border-slate-200 py-2 px-3 bg-white font-medium text-slate-700 focus:ring-gede-500" onchange="this.form.submit()">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-search"></i></button>
                        @if(request('search'))
                            <a href="{{ route('admin.referral-settings.index') }}" class="px-3 py-2 border border-slate-200 text-slate-500 rounded-lg text-xs font-bold hover:bg-slate-50 transition"><i class="fa-solid fa-times"></i></a>
                        @endif
                    </form>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700">
                        <thead class="bg-slate-50 text-[11px] font-black uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Nama Pendaki</th>
                                <th class="py-3 px-4">Kode Referral</th>
                                <th class="py-3 px-4 text-center">Teman Diajak</th>
                                <th class="py-3 px-4 text-right">Total Bonus Diterima</th>
                                <th class="py-3 px-4 text-right">Sudah Dicairkan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($users as $user)
                            <tr class="hover:bg-slate-50/80 transition cursor-pointer" onclick="window.location='{{ route('admin.referral-settings.user-detail', $user->id) }}'">
                                <td class="py-3 px-4">
                                    <a href="{{ route('admin.referral-settings.user-detail', $user->id) }}" class="font-bold text-gede-600 hover:text-gede-700 hover:underline">{{ $user->name }}</a>
                                    <div class="text-[11px] text-slate-400">{{ $user->email ?? $user->phone }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-1 text-[11px] font-black font-mono bg-slate-100 text-slate-700 rounded-md border border-slate-200">
                                        {{ $user->referral_code ?? 'GEN-OFFLINE' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 text-xs font-black rounded-full {{ $user->downlines_count > 0 ? 'bg-teal-50 text-teal-700 border border-teal-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $user->downlines_count }} Orang
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right font-black text-emerald-600">
                                    Rp {{ number_format($user->total_earned ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-600">
                                    Rp {{ number_format($user->total_withdrawn ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 font-bold">
                                    Belum ada data pengguna terdaftar.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($users->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $users->links() }}
                </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
