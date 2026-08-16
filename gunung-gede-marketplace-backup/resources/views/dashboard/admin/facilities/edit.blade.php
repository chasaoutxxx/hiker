@extends('layouts.app')

@section('title', 'Edit Fasilitas - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Form Content -->
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit Fasilitas Master</h2>

                <form action="{{ route('admin.facilities.update', $facility->id) }}" method="POST" class="space-y-6 max-w-lg">
                    @csrf
                    
                    <div class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Fasilitas</label>
                            <input type="text" name="name" id="name" required value="{{ old('name', $facility->name) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="icon" class="block text-sm font-bold text-slate-700 mb-2">Pilih Icon Fasilitas</label>
                            <select name="icon" id="icon" required
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                @php
                                    $availableIcons = [
                                        'fa-solid fa-bath' => 'Kamar Mandi / Toilet (Bath)',
                                        'fa-solid fa-shower' => 'Shower (Shower)',
                                        'fa-solid fa-square-parking' => 'Parkiran Luas (Parking)',
                                        'fa-solid fa-car' => 'Mobil / Transportasi (Car)',
                                        'fa-solid fa-motorcycle' => 'Motor / Ojek (Motorcycle)',
                                        'fa-solid fa-mosque' => 'Mushola / Tempat Ibadah (Mosque)',
                                        'fa-solid fa-plug' => 'Colokan Listrik / Charger (Plug)',
                                        'fa-solid fa-wifi' => 'Koneksi Wifi (Wifi)',
                                        'fa-solid fa-utensils' => 'Warung Makan / Kuliner (Utensils)',
                                        'fa-solid fa-coffee' => 'Kopi / Kantin (Coffee)',
                                        'fa-solid fa-bed' => 'Penginapan / Kasur (Bed)',
                                        'fa-solid fa-tent' => 'Sewa Tenda / Camp Area (Tent)',
                                        'fa-solid fa-store' => 'Toko Outdoor / Minimarket (Store)',
                                        'fa-solid fa-briefcase-medical' => 'Pos Medis / P3K (Medical)',
                                        'fa-solid fa-water' => 'Sumber Air Bersih (Water)',
                                        'fa-solid fa-trash' => 'Tempat Sampah / Kebersihan (Trash)',
                                        'fa-solid fa-bag-shopping' => 'Penyewaan Alat Outdoor (Bag Shopping)',
                                        'fa-solid fa-shield-halved' => 'Keamanan Pos / Guard (Shield)',
                                    ];
                                @endphp
                                @foreach($availableIcons as $class => $label)
                                    <option value="{{ $class }}" {{ old('icon', $facility->icon) == $class ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="w-10 h-10 bg-gede-50 text-gede-600  flex items-center justify-center text-lg shrink-0">
                                    <i id="icon-preview" class="{{ old('icon', $facility->icon) }}"></i>
                                </span>
                                <div>
                                    <span class="text-[10px] text-slate-400 block uppercase font-bold tracking-wider font-outfit">Preview Icon</span>
                                    <span class="text-xs text-slate-500 font-mono" id="icon-name">{{ old('icon', $facility->icon) }}</span>
                                </div>
                            </div>
                            @error('icon')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="category" class="block text-sm font-bold text-slate-700 mb-2">Kategori Fasilitas</label>
                            <select name="category" id="category" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="accommodation" {{ $facility->category == 'accommodation' ? 'selected' : '' }}>Akomodasi (Penginapan/Kasur)</option>
                                <option value="sanitation" {{ $facility->category == 'sanitation' ? 'selected' : '' }}>Sanitasi (Toilet/Shower)</option>
                                <option value="food" {{ $facility->category == 'food' ? 'selected' : '' }}>Makanan (Warung/Kantin)</option>
                                <option value="transport" {{ $facility->category == 'transport' ? 'selected' : '' }}>Transportasi (Parkir/Ojek)</option>
                                <option value="safety" {{ $facility->category == 'safety' ? 'selected' : '' }}>Keamanan (Medis/P3K)</option>
                                <option value="utility" {{ $facility->category == 'utility' ? 'selected' : '' }}>Utilitas (Mushola/Colokan/Wifi)</option>
                                <option value="other" {{ $facility->category == 'other' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi Singkat</label>
                            <textarea name="description" id="description" rows="3"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description', $facility->description) }}</textarea>
                        </div>

                        <div>
                            <label for="sort_order" class="block text-sm font-bold text-slate-700 mb-2">Urutan Tampilan</label>
                            <input type="number" name="sort_order" id="sort_order" required value="{{ old('sort_order', $facility->sort_order) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="is_active" class="block text-sm font-bold text-slate-700 mb-2">Status Aktif</label>
                            <select name="is_active" id="is_active" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="1" {{ $facility->is_active ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ !$facility->is_active ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-md transition duration-200">
                        Perbarui Fasilitas
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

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
