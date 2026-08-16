@extends('layouts.app')
@section('title', 'Edit Alat Sewa - Basecamp Dashboard')
@section('content')
<div class="max-w-2xl mx-auto px-4 py-6">
    <h2 class="text-lg font-black font-outfit text-slate-800 mb-4">Edit Alat Sewa</h2>
    <form action="{{ route('basecamp.rental-items.update', $rentalItem->id) }}" method="POST" enctype="multipart/form-data" class="bg-white border border-slate-200 p-6 space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Alat</label>
            <input type="text" name="name" value="{{ old('name', $rentalItem->name) }}" required class="w-full text-xs border-slate-200 py-2 px-3">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
            <textarea name="description" class="w-full text-xs border-slate-200 py-2 px-3" rows="3">{{ old('description', $rentalItem->description) }}</textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga per Hari (Rp)</label>
                <input type="number" name="price_per_day" value="{{ old('price_per_day', $rentalItem->price_per_day) }}" required min="0" class="w-full text-xs border-slate-200 py-2 px-3">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Stok</label>
                <input type="number" name="stock" value="{{ old('stock', $rentalItem->stock) }}" required min="0" class="w-full text-xs border-slate-200 py-2 px-3">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Gambar Cover</label>
            @if($rentalItem->cover_image)
                <div class="mb-2">
                    <img src="{{ asset('storage/' . $rentalItem->cover_image) }}" alt="{{ $rentalItem->name }}" class="w-24 h-24 object-cover border border-slate-200">
                </div>
            @endif
            <input type="file" name="cover_image" accept="image/*" class="w-full text-xs">
            <p class="text-[10px] text-slate-400 mt-1">Kosongkan jika tidak ingin mengubah gambar</p>
        </div>
        <div class="flex items-center gap-2">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $rentalItem->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-gede-700 focus:ring-gede-500">
                <span class="text-xs font-bold text-slate-700">Aktif (tampilkan di halaman publik)</span>
            </label>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-6 py-2 bg-gede-700 text-white text-xs font-bold uppercase hover:bg-gede-800 transition">Simpan Perubahan</button>
            <a href="{{ route('basecamp.rental-items.index') }}" class="px-6 py-2 border border-slate-200 text-slate-600 text-xs font-bold uppercase hover:bg-slate-50 transition">Batal</a>
        </div>
    </form>
</div>
@endsection
