@extends('layouts.app')

@section('title', 'Edit Pengeluaran - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <div class="flex items-center gap-2 mb-6">
                    <a href="{{ route('admin.expenses') }}" class="text-xs font-bold text-gede-600 hover:text-gede-500 flex items-center gap-1">
                        <i class="fa-solid fa-arrow-left"></i> Kembali
                    </a>
                </div>
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit Pengeluaran</h2>

                <form action="{{ route('admin.expenses.update', $expense->id) }}" method="POST" class="space-y-6 max-w-xl">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi <span class="text-red-500">*</span></label>
                            <input type="text" name="description" id="description" required maxlength="255" value="{{ old('description', $expense->description) }}" placeholder="Masukkan deskripsi"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('description')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="amount" class="block text-sm font-bold text-slate-700 mb-2">Jumlah (Rp) <span class="text-red-500">*</span></label>
                                <input type="number" name="amount" id="amount" required min="0" step="1" value="{{ old('amount', $expense->amount) }}" placeholder="0"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                @error('amount')
                                    <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="expense_date" class="block text-sm font-bold text-slate-700 mb-2">Tanggal <span class="text-red-500">*</span></label>
                                <input type="date" name="expense_date" id="expense_date" required value="{{ old('expense_date', $expense->expense_date->format('Y-m-d')) }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                @error('expense_date')
                                    <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="category" class="block text-sm font-bold text-slate-700 mb-2">Kategori</label>
                            <select name="category" id="category" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="gaji" {{ $expense->category == 'gaji' ? 'selected' : '' }}>Gaji Karyawan</option>
                                <option value="listrik_air" {{ $expense->category == 'listrik_air' ? 'selected' : '' }}>Listrik & Air</option>
                                <option value="sewa" {{ $expense->category == 'sewa' ? 'selected' : '' }}>Sewa Tempat</option>
                                <option value="marketing" {{ $expense->category == 'marketing' ? 'selected' : '' }}>Marketing & Promosi</option>
                                <option value="transport" {{ $expense->category == 'transport' ? 'selected' : '' }}>Transportasi</option>
                                <option value="peralatan" {{ $expense->category == 'peralatan' ? 'selected' : '' }}>Peralatan & Perlengkapan</option>
                                <option value="makanan" {{ $expense->category == 'makanan' ? 'selected' : '' }}>Makanan & Konsumsi</option>
                                <option value="pembayaran_basecamp" {{ $expense->category == 'pembayaran_basecamp' ? 'selected' : '' }}>Pembayaran ke Basecamp</option>
                                <option value="lainnya" {{ $expense->category == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>

                        <div id="basecamp-select" class="{{ $expense->category == 'pembayaran_basecamp' ? '' : 'hidden' }}">
                            <label for="basecamp_id" class="block text-sm font-bold text-slate-700 mb-2">Basecamp</label>
                            <select name="basecamp_id" id="basecamp_id" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="">Pilih Basecamp</option>
                                @foreach($basecamps as $bc)
                                    <option value="{{ $bc->id }}" {{ $expense->basecamp_id == $bc->id ? 'selected' : '' }}>{{ $bc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-bold text-slate-700 mb-2">Keterangan</label>
                            <textarea name="notes" id="notes" rows="3" placeholder="Opsional" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('notes', $expense->notes) }}</textarea>
                        </div>
                    </div>

                    <div class="fixed bottom-6 right-6 z-50 md:bottom-8 md:right-8">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-2xl transition duration-300 hover:scale-105 active:scale-95 flex items-center justify-center gap-2 border border-white/20 group">
                            <i class="fa-solid fa-floppy-disk text-base group-hover:animate-pulse"></i>
                            <span class="text-xs sm:text-sm font-black tracking-wider uppercase">Update Pengeluaran</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const categorySelect = document.getElementById('category');
    const basecampSelect = document.getElementById('basecamp-select');

    categorySelect.addEventListener('change', function() {
        if (this.value === 'pembayaran_basecamp') {
            basecampSelect.classList.remove('hidden');
        } else {
            basecampSelect.classList.add('hidden');
        }
    });
</script>
@endsection
