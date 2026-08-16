@extends('layouts.app')

@section('title', 'Jalur Pendakian - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Trails Content -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Jalur Pendakian</h2>
                    <a href="{{ route('admin.trails.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Jalur
                    </a>
                </div>

                <div class="grid grid-cols-1 gap-6">
                    @foreach($trails as $trail)
                        <div class="border border-gray-150 p-6  flex flex-col sm:flex-row justify-between gap-6 bg-gede-50/20">
                            <div>
                                <span class="bg-gede-100 text-gede-600 text-[10px] font-extrabold px-2.5 py-1  uppercase">
                                    {{ $trail->code }}
                                </span>
                                <h3 class="text-lg font-bold font-outfit text-gede-600 mt-2">{{ $trail->name }}</h3>
                                <p class="text-slate-500 text-xs leading-relaxed mt-1 max-w-xl">
                                    {{ $trail->description }}
                                </p>
                                <div class="flex items-center space-x-4 mt-3 text-xs text-slate-500 font-semibold">
                                    <span>Kesulitan: <strong class="text-slate-500">{{ ucfirst($trail->difficulty) }}</strong></span>
                                    <span>Jarak: <strong class="text-slate-500">{{ $trail->distance_km }} Km</strong></span>
                                    <span>Mitra Basecamp: <strong class="text-slate-500">{{ $trail->basecamps_count }} Mitra</strong></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <a href="{{ route('admin.trails.edit', $trail->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-3 py-1.5  transition">
                                    Edit
                                </a>
                                <form action="{{ route('admin.trails.delete', $trail->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jalur ini?')">
                                    @csrf
                                    <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-3 py-1.5  transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
