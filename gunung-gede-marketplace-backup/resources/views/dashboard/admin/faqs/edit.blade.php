@extends('layouts.app')

@section('title', 'Edit FAQ - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Form Content -->
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit FAQ</h2>

                <form action="{{ route('admin.faqs.update', $faq->id) }}" method="POST" class="space-y-6 max-w-lg">
                    @csrf
                    
                    <div class="space-y-4">
                        <div>
                            <label for="question" class="block text-sm font-bold text-slate-700 mb-2">Pertanyaan</label>
                            <input type="text" name="question" id="question" required value="{{ old('question', $faq->question) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('question')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="answer" class="block text-sm font-bold text-slate-700 mb-2">Jawaban</label>
                            <textarea name="answer" id="answer" rows="4" required
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('answer', $faq->answer) }}</textarea>
                            @error('answer')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="category" class="block text-sm font-bold text-slate-700 mb-2">Kategori FAQ</label>
                            <input type="text" name="category" id="category" required value="{{ old('category', $faq->category) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="sort_order" class="block text-sm font-bold text-slate-700 mb-2">Urutan Tampilan</label>
                            <input type="number" name="sort_order" id="sort_order" required value="{{ old('sort_order', $faq->sort_order) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="is_active" class="block text-sm font-bold text-slate-700 mb-2">Status Aktif</label>
                            <select name="is_active" id="is_active" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="1" {{ $faq->is_active ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ !$faq->is_active ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-md transition duration-200">
                        Perbarui FAQ
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
