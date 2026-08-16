@extends('layouts.app')

@section('title', 'Layanan & Paket (' . $basecamp->name . ') - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Packages Content -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Layanan & Paket Pendakian ({{ $basecamp->name }})</h2>
                    <a href="{{ route('basecamp.packages.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Paket
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    @foreach($packages as $package)
                        <div class="border border-gray-150 p-6  flex flex-col sm:flex-row justify-between gap-6 bg-gede-50/10">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="bg-gede-100 text-gede-600 text-[10px] font-extrabold px-2.5 py-1  uppercase">
                                        {{ ucfirst($package->type) }}
                                    </span>
                                    <form action="{{ route('basecamp.packages.toggle-active', $package->id) }}" method="POST" class="inline">
                                        @csrf
                                        <label class="toggle-switch">
                                            <input type="checkbox" {{ $package->is_active ? 'checked' : '' }} onchange="this.closest('form').submit()">
                                            <span class="toggle-slider"></span>
                                            <span class="toggle-label {{ $package->is_active ? 'text-gede-700' : 'text-slate-400' }}">{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </label>
                                    </form>
                                </div>
                                <h3 class="text-lg font-bold font-outfit text-gede-600 mt-2">{{ $package->name }}</h3>
                                <p class="text-slate-500 text-xs leading-relaxed mt-1 max-w-xl">
                                    {{ $package->description }}
                                </p>
                                <div class="flex flex-wrap gap-1.5 mt-3">
                                    @foreach($package->facilities as $fac)
                                        <span class="text-[9px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 ">
                                            <i class="{{ $fac->icon }} mr-1"></i>{{ $fac->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="text-right flex flex-col justify-between items-end min-w-[160px]">
                                <div>
                                    @if(auth()->user()->isSuperAdmin())
                                        <span class="text-xs text-slate-500 block">Harga Jual / Biaya</span>
                                        <strong class="text-xl text-gede-600 font-extrabold">Rp {{ number_format($package->price, 0, ',', '.') }}</strong>
                                        @if($package->original_price > 0)
                                            <span class="text-[10px] text-slate-400 block mt-0.5">Asli: Rp {{ number_format($package->original_price, 0, ',', '.') }}</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-500 block">Harga Asli Basecamp</span>
                                        <strong class="text-xl text-gede-600 font-extrabold">Rp {{ number_format($package->original_price ?? 0, 0, ',', '.') }}</strong>
                                    @endif
                                    <span class="text-[10px] text-slate-500 block mt-1">Min. {{ $package->min_participants }} orang</span>
                                </div>
                                <div class="flex gap-2 mt-4">
                                    <a href="{{ route('basecamp.packages.edit', $package->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-3 py-1.5  transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('basecamp.packages.delete', $package->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus paket ini?')">
                                        @csrf
                                        <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-3 py-1.5  transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
