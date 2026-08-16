@extends('layouts.app')

@section('title', 'Tambah Kupon Promo - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">

                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Tambah Kupon Promo Baru</h2>

                <form action="{{ route('admin.coupons.store') }}" method="POST" class="space-y-6 max-w-2xl">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="code" class="block text-sm font-bold text-slate-700 mb-2">Kode Kupon</label>
                            <input type="text" name="code" id="code" required value="{{ old('code') }}" placeholder="Contoh: PROMO50"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white uppercase">
                            @error('code')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Kupon</label>
                            <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="Contoh: Diskon Akhir Pekan"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi</label>
                        <textarea name="description" id="description" rows="2" placeholder="Deskripsi kupon (opsional)"
                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="type" class="block text-sm font-bold text-slate-700 mb-2">Tipe Diskon</label>
                            <select name="type" id="type" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="percentage" {{ old('type') === 'percentage' ? 'selected' : '' }}>Persentase (%)</option>
                                <option value="fixed" {{ old('type') === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                            </select>
                        </div>

                        <div>
                            <label for="value" class="block text-sm font-bold text-slate-700 mb-2">Nilai Diskon</label>
                            <input type="number" name="value" id="value" required step="0.01" min="0" value="{{ old('value') }}"
                                placeholder="Contoh: 50000 atau 10"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('value')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="min_order" class="block text-sm font-bold text-slate-700 mb-2">Min. Pesanan (Rp)</label>
                            <input type="number" name="min_order" id="min_order" step="0.01" min="0" value="{{ old('min_order') }}"
                                placeholder="Kosongi jika tanpa minimal"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="max_discount" class="block text-sm font-bold text-slate-700 mb-2">Maks. Diskon (Rp)</label>
                            <input type="number" name="max_discount" id="max_discount" step="0.01" min="0" value="{{ old('max_discount') }}"
                                placeholder="Khusus tipe persentase"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="usage_limit" class="block text-sm font-bold text-slate-700 mb-2">Batas Pemakaian</label>
                            <input type="number" name="usage_limit" id="usage_limit" min="0" value="{{ old('usage_limit') }}"
                                placeholder="Kosongi jika tanpa batas"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="is_active" class="block text-sm font-bold text-slate-700 mb-2">Status Aktif</label>
                            <select name="is_active" id="is_active" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="starts_at" class="block text-sm font-bold text-slate-700 mb-2">Mulai Berlaku</label>
                            <input type="datetime-local" name="starts_at" id="starts_at" value="{{ old('starts_at') }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="expires_at" class="block text-sm font-bold text-slate-700 mb-2">Berakhir Pada</label>
                            <input type="datetime-local" name="expires_at" id="expires_at" value="{{ old('expires_at') }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('expires_at')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Scope Selection -->
                    <div class="p-4 bg-slate-50 border border-slate-100 rounded-xl space-y-4">
                        <div>
                            <label for="scope" class="block text-sm font-bold text-slate-700 mb-2">Lingkup Promo</label>
                            <select id="scope" class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white rounded-lg">
                                <option value="global" {{ old('trail_id') == null && old('basecamp_id') == null ? 'selected' : '' }}>Global (Semua Jalur & Basecamp)</option>
                                <option value="trail" {{ old('trail_id') != null ? 'selected' : '' }}>Khusus Jalur Tertentu</option>
                                <option value="basecamp" {{ old('basecamp_id') != null ? 'selected' : '' }}>Khusus Basecamp Tertentu</option>
                            </select>
                        </div>

                        <div id="trail_container" style="display: {{ old('trail_id') != null ? 'block' : 'none' }};">
                            <label for="trail_id" class="block text-sm font-bold text-slate-700 mb-2">Pilih Jalur Pendakian</label>
                            <select name="trail_id" id="trail_id" class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white rounded-lg">
                                <option value="">-- Pilih Jalur --</option>
                                @foreach($trails as $trail)
                                    <option value="{{ $trail->id }}" {{ old('trail_id') == $trail->id ? 'selected' : '' }}>{{ $trail->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="basecamp_container" style="display: {{ old('basecamp_id') != null ? 'block' : 'none' }};">
                            <label for="basecamp_id" class="block text-sm font-bold text-slate-700 mb-2">Pilih Basecamp</label>
                            <select name="basecamp_id" id="basecamp_id" class="w-full text-sm border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white rounded-lg">
                                <option value="">-- Pilih Basecamp --</option>
                                @foreach($basecamps as $basecamp)
                                    <option value="{{ $basecamp->id }}" {{ old('basecamp_id') == $basecamp->id ? 'selected' : '' }}>{{ $basecamp->name }} ({{ $basecamp->trail->name ?? '' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        Simpan Kupon
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    document.getElementById('scope').addEventListener('change', function() {
        const val = this.value;
        const trailContainer = document.getElementById('trail_container');
        const basecampContainer = document.getElementById('basecamp_container');
        const trailSelect = document.getElementById('trail_id');
        const basecampSelect = document.getElementById('basecamp_id');

        if (val === 'global') {
            trailContainer.style.display = 'none';
            basecampContainer.style.display = 'none';
            trailSelect.value = '';
            basecampSelect.value = '';
        } else if (val === 'trail') {
            trailContainer.style.display = 'block';
            basecampContainer.style.display = 'none';
            basecampSelect.value = '';
        } else if (val === 'basecamp') {
            trailContainer.style.display = 'none';
            basecampContainer.style.display = 'block';
            trailSelect.value = '';
        }
    });
</script>
@endsection
