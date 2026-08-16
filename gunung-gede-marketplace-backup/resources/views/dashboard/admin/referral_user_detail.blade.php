@extends('layouts.app')

@section('title', 'Detail ' . $user->name . ' - Reward & Referral')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
    <div class="admin-layout-grid">
        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">
            <a href="{{ route('admin.referral-settings.index') }}" class="text-xs font-bold text-gede-600 hover:text-gede-700 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Reward & Referral
            </a>

            <!-- Identitas -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-gede-100 flex items-center justify-center text-gede-700 font-black text-lg">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div class="flex-1">
                    <h1 class="text-lg font-black text-slate-800">{{ $user->name }}</h1>
                    <div class="text-xs text-slate-500 space-x-4 mt-1">
                        @if($user->email)<span>{{ $user->email }}</span>@endif
                        @if($user->phone)<span>{{ $user->phone }}</span>@endif
                    </div>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 text-[10px] font-black font-mono bg-slate-100 text-slate-700 rounded-md border border-slate-200">{{ $user->referral_code ?? 'GEN-OFFLINE' }}</span>
                    <p class="text-[10px] text-slate-400 mt-1">Kode Referral</p>
                </div>
            </div>

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Teman Diajak</span>
                    <strong class="text-2xl font-black text-slate-800 block mt-1">{{ $downlinesCount }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Bonus Diterima</span>
                    <strong class="text-2xl font-black text-emerald-600 block mt-1">Rp {{ number_format($totalEarned, 0, ',', '.') }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sudah Dicairkan</span>
                    <strong class="text-2xl font-black text-blue-600 block mt-1">Rp {{ number_format($withdrawn, 0, ',', '.') }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sisa Saldo</span>
                    <strong class="text-2xl font-black text-gede-700 block mt-1">Rp {{ number_format(max(0, $totalEarned - $totalUsed), 0, ',', '.') }}</strong>
                </div>
            </div>

            <!-- Referral -->
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-700">Teman yang Diajak (Referral)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] text-slate-500 uppercase font-bold">
                                <th class="text-left py-3 px-4">Nama</th>
                                <th class="text-left py-3 px-4">Email / Telepon</th>
                                <th class="text-left py-3 px-4">Tanggal Daftar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($downlines as $dl)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 font-medium text-slate-700">{{ $dl->name }}</td>
                                <td class="py-3 px-4 text-slate-500">{{ $dl->email ?? $dl->phone ?? '-' }}</td>
                                <td class="py-3 px-4 text-slate-500">{{ $dl->created_at->format('d M Y') }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="py-8 text-center text-slate-400">Belum ada referral.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($downlines->hasPages())<div class="px-4 py-3 border-t border-slate-100">{{ $downlines->links() }}</div>@endif
            </div>

            <!-- Cashback History -->
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-700">Riwayat Cashback</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] text-slate-500 uppercase font-bold">
                                <th class="text-left py-3 px-4">Tanggal</th>
                                <th class="text-left py-3 px-4">Tipe</th>
                                <th class="text-right py-3 px-4">Jumlah</th>
                                <th class="text-left py-3 px-4">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($cashbacks as $cb)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $cb->created_at->format('d M Y H:i') }}</td>
                                <td class="py-3 px-4">
                                    @if($cb->type === 'earn')
                                        <span class="bg-emerald-100 text-emerald-700 text-[9px] font-black px-2 py-0.5 rounded-full uppercase">Earn</span>
                                    @else
                                        <span class="bg-rose-100 text-rose-700 text-[9px] font-black px-2 py-0.5 rounded-full uppercase">Use</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold {{ $cb->type === 'earn' ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $cb->type === 'earn' ? '+' : '-' }}Rp {{ number_format($cb->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-slate-500 max-w-[200px] truncate">{{ $cb->description ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada transaksi cashback.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($cashbacks->hasPages())<div class="px-4 py-3 border-t border-slate-100">{{ $cashbacks->links() }}</div>@endif
            </div>
        </div>
    </div>
</div>
@endsection
