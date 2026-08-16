@extends('layouts.app')

@section('title', ($item->exists ? 'Edit Item Kelebihan' : 'Tambah Item Kelebihan') . ' - Admin Dashboard')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Content -->
        <div class="admin-main-col">
            <div class="card space-y-6">
                <div class="flex items-center justify-between border-b border-gray-150 pb-4">
                    <div>
                        <h2 class="text-xl font-black font-outfit text-gede-600">
                            {{ $item->exists ? 'Edit Item Kelebihan' : 'Tambah Kelebihan Baru' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Kelola poin kelebihan "Mengapa Booking di Platform Kami?".</p>
                    </div>
                    <a href="{{ route('admin.info-center', ['tab' => 'why-us']) }}" class="bg-slate-100 hover:bg-gray-200 text-slate-700 text-xs font-bold px-3.5 py-2  transition flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>

                <form action="{{ $item->exists ? route('admin.why-us.update', $item->id) : route('admin.why-us.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="title" class="block text-xs font-bold text-slate-700 mb-1">Judul Kelebihan (Title)</label>
                        <input type="text" name="title" id="title" value="{{ old('title', $item->title ?? '') }}" required
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Contoh: Tiket Terintegrasi & Asuransi Resmi">
                    </div>

                    <div>
                        <label for="icon" class="block text-xs font-bold text-slate-700 mb-1">Class Ikon FontAwesome</label>
                        <input type="text" name="icon" id="icon" value="{{ old('icon', $item->icon ?? 'fa-solid fa-star') }}" required
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Contoh: fa-solid fa-shield-halved, fa-solid fa-ticket">
                        <p class="text-[10px] text-slate-400 mt-1">Gunakan kode ikon FontAwesome v6 (contoh: <code>fa-solid fa-shield-check</code>).</p>
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat (Opsional)</label>
                        <textarea name="description" id="description" rows="4"
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Tuliskan penjabaran singkat mengenai kelebihan ini (opsional)...">{{ old('description', $item->description ?? '') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sort_order" class="block text-xs font-bold text-slate-700 mb-1">Urutan Tampil (Sort Order)</label>
                            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $item->sort_order ?? 0) }}"
                                class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="toggle-switch">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $item->exists ? $item->is_active : true) ? 'checked' : '' }} class="toggle-switch-input">
                                <span class="toggle-switch-slider"></span>
                                <span class="ml-3 text-xs font-bold text-slate-700">Tampilkan ke Publik (Aktif)</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-150">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i> {{ $item->exists ? 'Simpan Perubahan' : 'Tambah Kelebihan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
