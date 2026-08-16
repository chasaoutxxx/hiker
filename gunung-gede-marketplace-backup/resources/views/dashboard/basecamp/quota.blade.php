@extends('layouts.app')

@section('title', 'Kelola Kuota - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Quota Content -->
        <div class="admin-main-col space-y-6">
            
            <!-- Update Quota Form -->
            <div class="card">
                <h2 class="text-xl font-bold font-outfit text-gede-600 mb-6">Atur Kuota Harian Baru ({{ $basecamp->name }})</h2>
                
                <form action="{{ route('basecamp.quota.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                    @csrf
                    <div>
                        <label for="date" class="block text-xs font-bold text-slate-500 mb-1.5">Pilih Tanggal</label>
                        <input type="date" name="date" id="date" required min="{{ now()->toDateString() }}"
                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                    </div>
                    <div>
                        <label for="quota_limit" class="block text-xs font-bold text-slate-500 mb-1.5">Batas Kuota (Slot)</label>
                        <input type="number" name="quota_limit" id="quota_limit" required min="1" placeholder="Contoh: 100"
                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white">
                    </div>
                    <button type="submit" class="w-full bg-gede-600 hover:bg-gede-500 text-white font-bold py-3 px-4  shadow-sm text-sm transition">
                        Simpan Batas Kuota
                    </button>
                </form>
            </div>

            <!-- Current Quota Calendar List -->
            <div class="card">
                <h2 class="text-xl font-bold font-outfit text-gede-600 mb-6">Jadwal Kuota Terdaftar (30 Hari Ke Depan) - {{ $basecamp->name }}</h2>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($quotas as $quota)
                        @php
                            $remaining = max(0, $quota->quota_limit - $quota->quota_used);
                            $quotaPercent = $quota->quota_limit > 0 ? min(100, round(($quota->quota_used / $quota->quota_limit) * 100)) : 0;
                            $barColorClass = $quotaPercent >= 90 ? 'bg-red-600' : ($quotaPercent >= 70 ? 'bg-amber-500' : 'bg-gede-600');
                            $textClass = $remaining > 50 ? 'text-gede-600' : ($remaining > 20 ? 'text-amber-600' : 'text-rose-600');
                        @endphp
                        <div class="border border-slate-200 p-4 rounded-2xl bg-white shadow-sm hover:shadow transition">
                            <span class="text-xs font-bold text-slate-700 block">{{ $quota->date->translatedFormat('d M Y') }}</span>
                            <span class="text-[10px] text-slate-500 font-semibold uppercase block mb-3">{{ $quota->date->translatedFormat('l') }}</span>
                            
                            <!-- Custom Progress Bar Row -->
                            <div class="flex items-center gap-1 font-mono text-[10px] justify-center py-1.5 text-slate-700">
                                <span class="font-bold text-slate-300 select-none text-xs">[</span>
                                <div class="w-full bg-slate-100 h-4 rounded overflow-hidden relative border border-slate-200/40">
                                    <div class="h-full {{ $barColorClass }} transition-all" style="width: {{ $quotaPercent }}%"></div>
                                    <div class="absolute inset-0 flex items-center justify-center text-[8px] font-black text-slate-700">
                                        {{ $quota->quota_used }} / {{ $quota->quota_limit }}
                                    </div>
                                </div>
                                <span class="text-slate-600 ml-0.5"><i class="fa-solid fa-person-hiking"></i></span>
                                <span class="font-bold text-slate-300 select-none text-xs">]</span>
                            </div>

                            <div class="flex justify-between items-center mt-3 pt-3 border-t border-slate-100 text-xs">
                                <span>Terisi: <strong class="text-slate-700">{{ $quota->quota_used }}</strong></span>
                                <span class="font-bold {{ $textClass }}">{{ $remaining }} Sisa</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
