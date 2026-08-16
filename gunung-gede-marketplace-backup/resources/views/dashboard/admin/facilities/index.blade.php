@extends('layouts.app')

@section('title', 'Kelola Fasilitas - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Facilities Content -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Fasilitas Master</h2>
                    <a href="{{ route('admin.facilities.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Fasilitas
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                <th class="py-3 px-4">Ikon & Nama</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4">Urutan</th>
                                <th class="py-3 px-4">Jumlah Basecamp</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-slate-500">
                            @foreach($facilities as $facility)
                                <tr>
                                    <td class="py-4 px-4 font-bold text-gede-700 flex items-center space-x-3">
                                        <span class="text-xl text-gede-500 bg-gede-50 h-10 w-10 flex items-center justify-center  border border-slate-100 shadow-sm">
                                            <i class="{{ $facility->icon }}"></i>
                                        </span>
                                        <div>
                                            <span class="block text-sm">{{ $facility->name }}</span>
                                            <span class="text-[10px] text-slate-500 font-mono block">{{ $facility->code }}</span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 uppercase text-xs font-bold text-slate-500">
                                        {{ str_replace('_', ' ', $facility->category) }}
                                    </td>
                                    <td class="py-4 px-4">
                                        @if($facility->is_active)
                                            <span class="bg-gede-100 text-gede-800 text-[10px] font-black px-2.5 py-1 ">AKTIF</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 text-[10px] font-black px-2.5 py-1 ">NONAKTIF</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        {{ $facility->sort_order }}
                                    </td>
                                    <td class="py-4 px-4 font-bold">
                                        {{ $facility->basecamps_count }} Basecamp
                                    </td>
                                    <td class="py-4 px-4 text-right">
                                        <div class="flex gap-2 justify-end">
                                            <a href="{{ route('admin.facilities.edit', $facility->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-2.5 py-1.5  transition">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.facilities.delete', $facility->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus fasilitas ini? Semua relasi pada basecamp dan paket juga akan dihapus.')">
                                                @csrf
                                                <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-2.5 py-1.5  transition">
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
