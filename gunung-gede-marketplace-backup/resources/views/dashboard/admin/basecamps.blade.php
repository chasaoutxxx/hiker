@extends('layouts.app')

@section('title', 'Persetujuan Basecamp - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Basecamps Listing -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Mitra Basecamp</h2>
                    <a href="{{ route('admin.basecamps.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition text-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-plus text-xs"></i> Tambah Basecamp
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                <th class="py-3 px-4">Nama Basecamp</th>
                                <th class="py-3 px-4">Jalur</th>
                                <th class="py-3 px-4">Kontak / Pemilik</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-slate-500">
                            @foreach($basecamps as $basecamp)
                                <tr>
                                    <td class="py-4 px-4 font-bold text-gede-700">
                                        {{ $basecamp->name }}
                                        <span class="text-[10px] text-slate-500 font-semibold block">{{ $basecamp->code }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        {{ $basecamp->trail->name }}
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="block">{{ $basecamp->owner ?: 'Tidak Ada' }}</span>
                                        <span class="text-xs text-slate-500 block">{{ $basecamp->phone }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($basecamp->status === 'active')
                                            <span class="bg-gede-100 text-gede-800 text-[10px] font-black px-2.5 py-1 ">AKTIF</span>
                                        @elseif($basecamp->status === 'pending')
                                            <span class="bg-gede-100 text-gede-800 text-[10px] font-black px-2.5 py-1 ">PENDING</span>
                                        @elseif($basecamp->status === 'rejected')
                                            <span class="bg-rose-100 text-rose-800 text-[10px] font-black px-2.5 py-1 ">DITOLAK</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 text-[10px] font-black px-2.5 py-1 ">SUSPEND</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right">
                                        <div class="flex gap-2 justify-end items-center flex-wrap">
                                            @if($basecamp->status === 'pending')
                                                <form action="{{ route('admin.basecamp.approve', $basecamp->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition">
                                                        Setujui
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.basecamp.reject', $basecamp->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="rejection_reason" value="Dokumen pendaftaran tidak lengkap">
                                                    <button type="submit" class="bg-red-600 hover:bg-red-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @endif

                                            <a href="{{ route('admin.basecamps.edit', $basecamp->id) }}" class="border border-slate-200 hover:border-gede-500 hover:bg-gede-50 text-slate-600 hover:text-gede-700 font-bold text-[10px] px-3 py-1.5 rounded-lg transition inline-flex items-center gap-1">
                                                <i class="fa-solid fa-edit"></i> Edit
                                            </a>

                                            <form action="{{ route('admin.basecamps.delete', $basecamp->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus basecamp {{ $basecamp->name }}?')">
                                                @csrf
                                                <button type="submit" class="bg-red-600 hover:bg-red-500 text-white font-bold text-[10px] px-3 py-1.5 rounded-lg transition inline-flex items-center gap-1">
                                                    <i class="fa-solid fa-trash"></i> Hapus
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
