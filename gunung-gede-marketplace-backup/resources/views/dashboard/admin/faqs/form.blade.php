@extends('layouts.app')

@section('title', ($faq->exists ? 'Edit FAQ' : 'Tambah FAQ') . ' - Admin Dashboard')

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
                            {{ $faq->exists ? 'Edit Pertanyaan (FAQ)' : 'Tambah FAQ Baru' }}
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Kelola pertanyaan umum yang tampil pada halaman publik.</p>
                    </div>
                    <a href="{{ route('admin.info-center', ['tab' => 'faqs']) }}" class="bg-slate-100 hover:bg-gray-200 text-slate-700 text-xs font-bold px-3.5 py-2  transition flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>

                <form action="{{ $faq->exists ? route('admin.faqs.update', $faq->id) : route('admin.faqs.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="category" class="block text-xs font-bold text-slate-700 mb-1">Kategori Pertanyaan</label>
                        <input type="text" name="category" id="category" value="{{ old('category', $faq->category ?? 'Umum') }}" required
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Contoh: Pemesanan Tiket, Pembayaran, Persyaratan">
                    </div>

                    <div>
                        <label for="question" class="block text-xs font-bold text-slate-700 mb-1">Pertanyaan (Question)</label>
                        <textarea name="question" id="question" rows="2" required
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Tuliskan pertanyaan disini...">{{ old('question', $faq->question ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="answer" class="block text-xs font-bold text-slate-700 mb-1">Jawaban (Answer)</label>
                        <textarea name="answer" id="answer" rows="5" required
                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border"
                            placeholder="Tuliskan penjelasan jawaban secara lengkap...">{{ old('answer', $faq->answer ?? '') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sort_order" class="block text-xs font-bold text-slate-700 mb-1">Urutan Tampil (Sort Order)</label>
                            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $faq->sort_order ?? 0) }}"
                                class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white border">
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="toggle-switch">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $faq->exists ? $faq->is_active : true) ? 'checked' : '' }} class="toggle-switch-input">
                                <span class="toggle-switch-slider"></span>
                                <span class="ml-3 text-xs font-bold text-slate-700">Tampilkan ke Publik (Aktif)</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t border-gray-150">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i> {{ $faq->exists ? 'Simpan Perubahan' : 'Tambah FAQ' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
