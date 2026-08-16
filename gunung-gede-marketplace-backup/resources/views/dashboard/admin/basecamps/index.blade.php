@extends('layouts.app')

@section('title', 'Kelola Basecamp - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Basecamps Listing -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Basecamp</h2>
                    <a href="{{ route('admin.basecamps.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Basecamp
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                <th class="py-2.5 px-3">Nama Basecamp</th>
                                <th class="py-2.5 px-3">Jalur</th>
                                <th class="py-2.5 px-3">Kontak</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-slate-500">
                            @foreach($basecamps as $basecamp)
                                <tr>
                                    <td class="py-3 px-3 font-bold text-gede-700">
                                        {{ $basecamp->name }}
                                        <span class="text-[10px] text-slate-500 font-semibold block">{{ $basecamp->code }}</span>
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        {{ $basecamp->trail->name }}
                                    </td>
                                    <td class="py-3 px-3 text-xs">
                                        <span class="block">{{ $basecamp->owner ?: '-' }}</span>
                                        <span class="text-slate-500 block">{{ $basecamp->phone }}</span>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($basecamp->status === 'active')
                                            <span class="bg-gede-100 text-gede-800 text-[10px] font-bold px-2 py-0.5 ">AKTIF</span>
                                        @elseif($basecamp->status === 'pending')
                                            <span class="bg-gede-100 text-gede-800 text-[10px] font-bold px-2 py-0.5 ">PENDING</span>
                                        @elseif($basecamp->status === 'rejected')
                                            <span class="bg-rose-100 text-rose-800 text-[10px] font-bold px-2 py-0.5 ">DITOLAK</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 text-[10px] font-bold px-2 py-0.5 ">SUSPEND</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <div class="flex flex-wrap gap-1 justify-end">
                                            @if($basecamp->status === 'pending')
                                                <form action="{{ route('admin.basecamp.approve', $basecamp->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition">
                                                        Setujui
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('admin.switch-basecamp') }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="basecamp_id" value="{{ $basecamp->id }}">
                                                <input type="hidden" name="redirect_to" value="basecamp.packages">
                                                <button type="submit" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2 py-1  transition" title="Kelola Paket">
                                                    Paket
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.switch-basecamp') }}" method="POST" class="inline">
                                                @csrf
                                                <input type="hidden" name="basecamp_id" value="{{ $basecamp->id }}">
                                                <input type="hidden" name="redirect_to" value="basecamp.quota">
                                                <button type="submit" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2 py-1  transition" title="Kelola Kuota">
                                                    Kuota
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.basecamps.edit', $basecamp->id) }}" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2 py-1  transition">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.basecamps.delete', $basecamp->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus basecamp ini?')">
                                                @csrf
                                                <button type="submit" class="bg-gede-50 hover:bg-gede-100 text-gede-700 font-bold text-[10px] px-2 py-1  transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
