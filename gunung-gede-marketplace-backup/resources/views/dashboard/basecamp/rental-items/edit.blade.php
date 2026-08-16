@extends('layouts.app')

@section('title', 'Edit Item Rental - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col">
            <div class="card">
                <div class="flex items-center gap-3 mb-6">
                    <a href="{{ route('basecamp.rental-items.index') }}" class="text-slate-400 hover:text-gede-600 transition">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Edit Item Rental</h2>
                </div>

                <form action="{{ route('basecamp.rental-items.update', $item->id) }}" method="POST" enctype="multipart/form-data" class="max-w-2xl space-y-6">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Item <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required class="w-full  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm py-2.5 px-4 text-sm" value="{{ old('name', $item->name) }}">
                        @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
                        <textarea name="description" rows="3" class="w-full  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm py-2.5 px-4 text-sm">{{ old('description', $item->description) }}</textarea>
                        @error('description') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Harga per Hari <span class="text-rose-500">*</span></label>
                            <input type="number" name="price_per_day" required min="0" step="0.01" class="w-full  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm py-2.5 px-4 text-sm" value="{{ old('price_per_day', $item->price_per_day) }}">
                            @error('price_per_day') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Stok <span class="text-rose-500">*</span></label>
                            <input type="number" name="stock" required min="0" class="w-full  border-slate-200 focus:border-gede-500 focus:ring-gede-500 shadow-sm py-2.5 px-4 text-sm" value="{{ old('stock', $item->stock) }}">
                            @error('stock') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Gambar Cover</label>
                        @if($item->cover_image)
                            <div class="mb-2">
                                <img src="{{ asset('storage/' . $item->cover_image) }}" alt="{{ $item->name }}" class="h-32 w-auto  border border-slate-200">
                            </div>
                        @endif
                        <input type="file" name="cover_image" accept="image/*" class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:  file:border-0 file:text-xs file:font-bold file:bg-gede-50 file:text-gede-700 hover:file:bg-gede-100">
                        @error('cover_image') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ $item->is_active ? 'checked' : '' }} class="  border-slate-300 text-gede-600 focus:ring-gede-500">
                        <label for="is_active" class="text-xs font-bold text-slate-700">Aktif</label>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-6  shadow-sm transition text-sm">
                            <i class="fa-solid fa-save mr-1"></i> Update
                        </button>
                        <a href="{{ route('basecamp.rental-items.index') }}" class="border border-slate-200 hover:border-slate-300 text-slate-600 font-bold py-2.5 px-6  transition text-sm">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
