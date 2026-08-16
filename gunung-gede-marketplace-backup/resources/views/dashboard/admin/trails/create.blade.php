@extends('layouts.app')

@section('title', 'Tambah Jalur - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Create Form -->
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Tambah Jalur Pendakian Baru</h2>

                <form action="{{ route('admin.trails.store') }}" method="POST" class="space-y-6 max-w-lg" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="space-y-4">
                        <div>
                            <label for="code" class="block text-sm font-bold text-slate-700 mb-2">Kode Jalur</label>
                            <input type="text" name="code" id="code" required value="{{ old('code') }}" placeholder="Contoh: TR-GPR"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('code')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Jalur</label>
                            <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="Contoh: Jalur Gunung Putri"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi Jalur</label>
                            <textarea name="description" id="description" rows="3" placeholder="Tuliskan deskripsi jalur pendakian..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description') }}</textarea>
                        </div>

                        <div>
                            <label for="difficulty" class="block text-sm font-bold text-slate-700 mb-2">Tingkat Kesulitan</label>
                            <select name="difficulty" id="difficulty" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="easy" {{ old('difficulty') == 'easy' ? 'selected' : '' }}>Easy</option>
                                <option value="moderate" {{ old('difficulty', 'moderate') == 'moderate' ? 'selected' : '' }}>Moderate</option>
                                <option value="hard" {{ old('difficulty') == 'hard' ? 'selected' : '' }}>Hard</option>
                                <option value="expert" {{ old('difficulty') == 'expert' ? 'selected' : '' }}>Expert</option>
                            </select>
                        </div>

                        <div>
                            <label for="distance_km" class="block text-sm font-bold text-slate-700 mb-2">Jarak Jalur (Km)</label>
                            <input type="number" step="0.1" name="distance_km" id="distance_km" value="{{ old('distance_km') }}" placeholder="Contoh: 6.8"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="estimated_hours" class="block text-sm font-bold text-slate-700 mb-2">Estimasi Waktu (Jam)</label>
                            <input type="number" name="estimated_hours" id="estimated_hours" value="{{ old('estimated_hours') }}" placeholder="Contoh: 6"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="elevation_m" class="block text-sm font-bold text-slate-700 mb-2">Ketinggian (MDPL)</label>
                            <input type="number" name="elevation_m" id="elevation_m" value="{{ old('elevation_m', '') }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="temperature_min" class="block text-sm font-bold text-slate-700 mb-2">Suhu Min (°C)</label>
                                <input type="number" name="temperature_min" id="temperature_min" value="{{ old('temperature_min', '') }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="temperature_max" class="block text-sm font-bold text-slate-700 mb-2">Suhu Max (°C)</label>
                                <input type="number" name="temperature_max" id="temperature_max" value="{{ old('temperature_max', '') }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                        </div>

                        <div>
                            <label for="starting_point" class="block text-sm font-bold text-slate-700 mb-2">Titik Mulai</label>
                            <div class="flex gap-2">
                                <input type="text" name="starting_point" id="starting_point" value="{{ old('starting_point') }}" placeholder="Titik Mulai"
                                    class="flex-1 text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <button type="button" onclick="searchTrailCoords()"
                                    class="bg-gede-600 hover:bg-gede-500 text-white px-3.5 py-3  shadow-sm transition flex items-center gap-1.5 text-sm font-bold">
                                    <i class="fa-solid fa-magnifying-glass-location"></i>
                                </button>
                            </div>
                            <p id="coordsStatus" class="text-[10px] text-slate-400 mt-1"></p>
                        </div>

                        <div>
                            <label for="ending_point" class="block text-sm font-bold text-slate-700 mb-2">Titik Akhir</label>
                            <input type="text" name="ending_point" id="ending_point" value="{{ old('ending_point') }}" placeholder="Titik Akhir"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="latitude" class="block text-sm font-bold text-slate-700 mb-2">Latitude Koordinat</label>
                                <input type="number" step="any" name="latitude" id="latitude" value="{{ old('latitude') }}" placeholder="Contoh: -6.7915"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="longitude" class="block text-sm font-bold text-slate-700 mb-2">Longitude Koordinat</label>
                                <input type="number" step="any" name="longitude" id="longitude" value="{{ old('longitude') }}" placeholder="Contoh: 106.9791"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                        </div>
                        <p id="openMapLink" class="text-[11px] mt-1" style="display:none">
                            <a id="openMapLinkHref" href="#" target="_blank"
                                class="text-gede-600 hover:text-gede-500 font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-map-location-dot"></i> Buka di Google Maps
                            </a>
                        </p>

                        <div>
                            <label for="google_maps_url" class="block text-sm font-bold text-slate-700 mb-2">Google Maps URL</label>
                            <input type="url" name="google_maps_url" id="google_maps_url" value="{{ old('google_maps_url') }}" placeholder="https://maps.google.com/..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div>
                            <label for="highlights" class="block text-sm font-bold text-slate-700 mb-2">Keindahan & Daya Tarik</label>
                            <textarea name="highlights" id="highlights" rows="3" placeholder="Tuliskan keindahan dan daya tarik di jalur ini..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('highlights') }}</textarea>
                        </div>

                        <div>
                            <label for="precautions" class="block text-sm font-bold text-slate-700 mb-2">Aturan & Persiapan Khusus</label>
                            <textarea name="precautions" id="precautions" rows="3" placeholder="Persiapan wajib pendaki, aturan, dan larangan..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('precautions') }}</textarea>
                        </div>

                        <div>
                            <label for="route_description" class="block text-sm font-bold text-slate-700 mb-2">Rincian Rute Pos (Opsional)</label>
                            <textarea name="route_description" id="route_description" rows="3" placeholder="Contoh: Pos 1 (1.5 jam), Pos 2 (2 jam)..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('route_description') }}</textarea>
                        </div>

                        <div>
                            <label for="cover_image" class="block text-sm font-bold text-slate-700 mb-2">Gambar Sampul</label>
                            <input type="file" name="cover_image" id="cover_image" accept="image/*" onchange="previewImage(this, 'preview_cover')"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-4 text-slate-700 bg-white">
                            <img id="preview_cover" class="mt-2 h-32 w-48 object-cover  border hidden" src="">
                            @error('cover_image')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="gallery_images" class="block text-sm font-bold text-slate-700 mb-2">Galeri Foto</label>
                            <input type="file" name="gallery_images[]" id="gallery_images" multiple accept="image/*" onchange="previewMultipleImages(this, 'preview_gallery')"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-4 text-slate-700 bg-white">
                            <div id="preview_gallery" class="grid grid-cols-3 gap-3 mt-3"></div>
                            <span class="text-xs text-slate-500 mt-1 block">Pilih beberapa foto sekaligus. Foto akan dikonversi ke WebP.</span>
                            @error('gallery_images')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                            @error('gallery_images.*')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Floating Submit Button -->
                    <div class="fixed bottom-6 right-6 z-50 md:bottom-8 md:right-8">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-2xl transition duration-300 hover:scale-105 active:scale-95 flex items-center justify-center gap-2 border border-white/20 group">
                            <i class="fa-solid fa-floppy-disk text-base group-hover:animate-pulse"></i>
                            <span class="text-xs sm:text-sm font-black tracking-wider uppercase">Simpan Jalur</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function searchTrailCoords() {
    const name = document.getElementById('name').value.trim();
    const point = document.getElementById('starting_point').value.trim();
    const q = point ? `${name}, ${point}` : name;
    const status = document.getElementById('coordsStatus');
    if (!q) { status.innerHTML = '<span class="text-rose-500">Masukkan nama jalur atau titik mulai terlebih dahulu.</span>'; return; }
    status.innerHTML = '<span class="text-gede-500"><i class="fa-solid fa-spinner fa-spin"></i> Mencari koordinat...</span>';
    fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            if (data.length === 0) { status.innerHTML = '<span class="text-rose-500">Koordinat tidak ditemukan. Coba alamat yang lebih spesifik.</span>'; return; }
            const d = data[0];
            const lat = parseFloat(d.lat).toFixed(6);
            const lng = parseFloat(d.lon).toFixed(6);
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            updateMapLink();
            status.innerHTML = `<span class="text-emerald-600"><i class="fa-solid fa-check-circle"></i> Koordinat ditemukan: ${d.lat}, ${d.lon}</span>`;
        })
        .catch(() => { status.innerHTML = '<span class="text-rose-500">Gagal mencari koordinat. Coba lagi.</span>'; });
}
function updateMapLink() {
    const lat = document.getElementById('latitude').value.trim();
    const lng = document.getElementById('longitude').value.trim();
    const link = document.getElementById('openMapLink');
    if (lat && lng && !isNaN(lat) && !isNaN(lng)) {
        document.getElementById('openMapLinkHref').href = `https://www.google.com/maps?q=${lat},${lng}`;
        link.style.display = '';
    } else {
        link.style.display = 'none';
    }
}
document.getElementById('latitude').addEventListener('input', updateMapLink);
document.getElementById('longitude').addEventListener('input', updateMapLink);
</script>
@endpush
