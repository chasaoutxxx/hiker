@extends('layouts.app')
@section('title', 'Tambah Alat Sewa - Basecamp Dashboard')
@section('content')
<div class="max-w-2xl mx-auto px-4 py-6">
    <h2 class="text-lg font-black font-outfit text-slate-800 mb-4">Tambah Alat Sewa</h2>
    <form action="{{ route('basecamp.rental-items.store') }}" method="POST" enctype="multipart/form-data" class="bg-white border border-slate-200 p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Alat</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="w-full text-xs border-slate-200 py-2 px-3">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
            <textarea name="description" class="w-full text-xs border-slate-200 py-2 px-3" rows="3">{{ old('description') }}</textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Harga per Hari (Rp)</label>
                <input type="number" name="price_per_day" value="{{ old('price_per_day') }}" required min="0" class="w-full text-xs border-slate-200 py-2 px-3">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Stok</label>
                <input type="number" name="stock" value="{{ old('stock', 1) }}" required min="0" class="w-full text-xs border-slate-200 py-2 px-3">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Gambar Cover</label>
            <input type="file" name="cover_image" accept="image/*" class="w-full text-xs">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-6 py-2 bg-gede-700 text-white text-xs font-bold uppercase hover:bg-gede-800 transition">Simpan</button>
            <a href="{{ route('basecamp.rental-items.index') }}" class="px-6 py-2 border border-slate-200 text-slate-600 text-xs font-bold uppercase hover:bg-slate-50 transition">Batal</a>
        </div>
    </form>
</div>
@endsection
