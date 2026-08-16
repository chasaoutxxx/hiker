@extends('layouts.app')
@section('title', 'Kelola Why Us - Admin Dashboard')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola "Mengapa Booking di Kami?"</h2>
                    <a href="{{ route('admin.why-us.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Item
                    </a>
                </div>
                <div class="space-y-3">
                    @forelse($items as $item)
                        <div class="border border-gray-150 p-5  bg-gede-50/10 flex justify-between items-start gap-4">
                            <div class="flex items-start space-x-3">
                                <div class="w-10 h-10 bg-gede-50 text-gede-600  flex items-center justify-center text-lg shrink-0">
                                    <i class="{{ $item->icon }}"></i>
                                </div>
                                <div>
                                    <div class="flex items-center space-x-2">
                                        <h3 class="font-bold text-gede-700">{{ $item->title }}</h3>
                                        <span class="text-[10px] text-slate-500 font-mono">Order: {{ $item->sort_order }}</span>
                                        @if($item->is_active)
                                            <span class="bg-gede-100 text-gede-800 text-[9px] font-bold px-2 py-0.5 ">AKTIF</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 text-[9px] font-bold px-2 py-0.5 ">NONAKTIF</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $item->description }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 min-w-[120px] justify-end shrink-0">
                                <a href="{{ route('admin.why-us.edit', $item->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-2.5 py-1.5  transition">Edit</a>
                                <form action="{{ route('admin.why-us.delete', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item ini?')">
                                    @csrf
                                    <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-2.5 py-1.5  transition">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500 text-sm text-center py-12">Belum ada item. Klik "Tambah Item" untuk menambahkan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection