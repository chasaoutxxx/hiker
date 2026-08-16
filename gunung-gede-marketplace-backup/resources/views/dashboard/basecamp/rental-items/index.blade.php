@extends('layouts.app')

@section('title', 'Item Rental (' . $basecamp->name . ') - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Item Rental ({{ $basecamp->name }})</h2>
                    <a href="{{ route('basecamp.rental-items.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Item
                    </a>
                </div>

                @if($items->isEmpty())
                    <div class="text-center py-12">
                        <i class="fa-solid fa-box text-4xl text-gray-200 mb-3"></i>
                        <p class="text-sm text-slate-400">Belum ada item rental.</p>
                        <a href="{{ route('basecamp.rental-items.create') }}" class="text-gede-600 font-bold text-xs hover:underline mt-2 inline-block">Tambah item pertama &rarr;</a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($items as $item)
                            <div class="border border-slate-200  overflow-hidden hover:shadow-lg transition">
                                @if($item->cover_image)
                                    <img src="{{ asset('storage/' . $item->cover_image) }}" alt="{{ $item->name }}" class="w-full h-40 object-cover">
                                @else
                                    <div class="w-full h-40 bg-slate-100 flex items-center justify-center">
                                        <i class="fa-solid fa-box text-4xl text-slate-300"></i>
                                    </div>
                                @endif
                                <div class="p-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <h3 class="font-bold text-gede-700">{{ $item->name }}</h3>
                                        <span class="text-[9px] font-black px-2 py-1  {{ $item->is_active ? 'bg-gede-100 text-gede-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Non-aktif' }}
                                        </span>
                                    </div>
                                    @if($item->description)
                                        <p class="text-xs text-slate-500 mb-3">{{ Str::limit($item->description, 100) }}</p>
                                    @endif
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-bold text-gede-600">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}/hari</span>
                                        <span class="text-xs {{ $item->stock <= 5 ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                            Stok: {{ $item->stock }}
                                        </span>
                                    </div>
                                    <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                                        <a href="{{ route('basecamp.rental-items.edit', $item->id) }}" class="text-[10px] font-bold text-gede-600 hover:bg-gede-50 px-3 py-1.5  transition">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </a>
                                        <form action="{{ route('basecamp.rental-items.delete', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus item rental ini?')">
                                            @csrf
                                            <button type="submit" class="text-[10px] font-bold text-rose-600 hover:bg-rose-50 px-3 py-1.5  transition">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
