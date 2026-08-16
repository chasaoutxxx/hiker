@extends('layouts.app')
@section('title', 'Edit Item - Admin Dashboard')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit Item</h2>
                <form action="{{ route('admin.why-us.update', $item->id) }}" method="POST" class="space-y-6 max-w-lg">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label for="title" class="block text-sm font-bold text-slate-700 mb-2">Judul</label>
                            <input type="text" name="title" id="title" required value="{{ old('title', $item->title) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi (Opsional)</label>
                            <textarea name="description" id="description" rows="3" placeholder="Tulis deskripsi singkat (opsional)..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description', $item->description) }}</textarea>
                        </div>
                        <div>
                            <label for="icon" class="block text-sm font-bold text-slate-700 mb-2">Pilih Icon</label>
                            <select name="icon" id="icon" required
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                @php
                                    $availableIcons = [
                                        'fa-solid fa-shield-halved' => 'Perlindungan / Keamanan (Shield)',
                                        'fa-solid fa-wand-magic-sparkles' => 'Layanan Praktis / Magic (Wand)',
                                        'fa-solid fa-user-check' => 'Pemandu / Porter Terverifikasi (User Check)',
                                        'fa-solid fa-credit-card' => 'Pembayaran Aman (Credit Card)',
                                        'fa-solid fa-headset' => 'Layanan Pelanggan 24/7 (Headset)',
                                        'fa-solid fa-mountain' => 'Gunung / Jalur (Mountain)',
                                        'fa-solid fa-person-hiking' => 'Pendakian / Petualangan (Hiker)',
                                        'fa-solid fa-campground' => 'Tenda / Basecamp (Campground)',
                                        'fa-solid fa-map-location-dot' => 'Peta / Rute (Map)',
                                        'fa-solid fa-briefcase-medical' => 'P3K / Emergency (Medical)',
                                        'fa-solid fa-star' => 'Bintang / Kualitas (Star)',
                                        'fa-solid fa-heart' => 'Favorit / Kepuasan (Heart)',
                                        'fa-solid fa-clock' => 'Waktu / Respon Cepat (Clock)',
                                        'fa-solid fa-tag' => 'Harga Terbaik / Diskon (Tag)',
                                        'fa-solid fa-wallet' => 'Dompet / Pembayaran (Wallet)',
                                        'fa-solid fa-route' => 'Rute / Perjalanan (Route)',
                                        'fa-solid fa-tree' => 'Hutan / Alam (Tree)',
                                        'fa-solid fa-circle-check' => 'Proses Sukses / Valid (Check)',
                                    ];
                                    $currentIcon = old('icon', $item->icon);
                                @endphp
                                @foreach($availableIcons as $class => $label)
                                    <option value="{{ $class }}" {{ $currentIcon == $class ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                                @if(!array_key_exists($currentIcon, $availableIcons))
                                    <option value="{{ $currentIcon }}" selected>Custom: {{ $currentIcon }}</option>
                                @endif
                            </select>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="w-10 h-10 bg-gede-50 text-gede-600  flex items-center justify-center text-lg shrink-0">
                                    <i id="icon-preview" class="{{ $currentIcon }}"></i>
                                </span>
                                <div>
                                    <span class="text-[10px] text-slate-400 block uppercase font-bold tracking-wider">Preview Icon</span>
                                    <span class="text-xs text-slate-500 font-mono" id="icon-name">{{ $currentIcon }}</span>
                                </div>
                            </div>
                            @error('icon')<p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="sort_order" class="block text-sm font-bold text-slate-700 mb-2">Urutan</label>
                            <input type="number" name="sort_order" id="sort_order" required value="{{ old('sort_order', $item->sort_order) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>
                        <div>
                            <label for="is_active" class="block text-sm font-bold text-slate-700 mb-2">Status</label>
                            <select name="is_active" id="is_active" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="1" {{ $item->is_active ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ !$item->is_active ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-md transition">Perbarui</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const iconSelect = document.getElementById('icon');
        const iconPreview = document.getElementById('icon-preview');
        const iconName = document.getElementById('icon-name');
        
        if (iconSelect && iconPreview && iconName) {
            iconSelect.addEventListener('change', function() {
                iconPreview.className = this.value;
                iconName.textContent = this.value;
            });
        }
    });
</script>
@endsection