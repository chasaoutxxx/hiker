@extends('layouts.app')

@section('title', 'Tambah Basecamp - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Create Form -->
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Tambah Mitra Basecamp Baru</h2>

                @if($errors->any())
                    <div class="mb-6 bg-rose-50 border border-rose-200 p-4 rounded-xl">
                        <div class="flex items-center gap-2 text-rose-600 font-bold mb-2">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Terdapat Kesalahan Pengisian:</span>
                        </div>
                        <ul class="list-disc list-inside text-sm text-rose-600">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.basecamps.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-xl">
                    @csrf
                    
                    <div class="space-y-4">
                        <div>
                            <label for="trail_id" class="block text-sm font-bold text-slate-700 mb-2">Jalur Pendakian</label>
                            <select name="trail_id" id="trail_id" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="">Pilih Jalur</option>
                                @foreach($trails as $trail)
                                    <option value="{{ $trail->id }}" {{ old('trail_id') == $trail->id ? 'selected' : '' }}>{{ $trail->name }}</option>
                                @endforeach
                            </select>
                            @error('trail_id')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="owner" class="block text-sm font-bold text-slate-700 mb-2">Pemilik / Owner - Opsional</label>
                            <input type="text" name="owner" id="owner" value="{{ old('owner') }}" placeholder="Nama pemilik basecamp"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('owner')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <h4 class="font-bold text-gede-600 mb-3">Akun Login Operator Basecamp</h4>
                            <p class="text-[10px] text-slate-400 mb-4">Operator basecamp akan login menggunakan email & password ini untuk mengecek pendaftaran dan tiket pendaki.</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="email_login" class="block text-sm font-bold text-slate-700 mb-2">Email Login</label>
                                    <input type="email" name="email_login" id="email_login" value="{{ old('email_login') }}" placeholder="operator@basecamp.com"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                    @error('email_login')
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="password" class="block text-sm font-bold text-slate-700 mb-2">Password</label>
                                    <input type="password" name="password" id="password" placeholder="Min 8 karakter"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                    @error('password')
                                        <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="password_confirmation" class="block text-sm font-bold text-slate-700 mb-2">Konfirmasi Password</label>
                                    <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Ulangi password"
                                        class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="code" class="block text-sm font-bold text-slate-700 mb-2">Kode Basecamp</label>
                            <input type="text" name="code" id="code" required value="{{ old('code', $autoCode) }}" placeholder="Contoh: BC-CBD-02"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('code')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Basecamp</label>
                            <input type="text" name="name" id="name" required value="{{ old('name') }}" placeholder="Nama Basecamp"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi</label>
                            <textarea name="description" id="description" rows="3" placeholder="Deskripsi basecamp"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description') }}</textarea>
                        </div>

                         <div>
                             <label for="address" class="block text-sm font-bold text-slate-700 mb-2">Alamat</label>
                             <div class="flex gap-2">
                                 <input type="text" name="address" id="address" required value="{{ old('address') }}" placeholder="Alamat lengkap"
                                     class="flex-1 text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                 <button type="button" id="searchCoords" onclick="searchCoordinates()"
                                     class="bg-gede-600 hover:bg-gede-500 text-white px-3.5 py-3  shadow-sm transition flex items-center gap-1.5 text-sm font-bold">
                                     <i class="fa-solid fa-magnifying-glass-location"></i>
                                 </button>
                             </div>
                             <p id="coordsStatus" class="text-[10px] text-slate-400 mt-1"></p>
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
                            <input type="url" name="google_maps_url" id="google_maps_url" value="{{ old('google_maps_url') }}" placeholder="https://maps.app.goo.gl/..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="whatsapp" class="block text-sm font-bold text-slate-700 mb-2">No. WhatsApp Basecamp</label>
                                <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp') }}" placeholder="08xxxxxxxx"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-bold text-slate-700 mb-2">Email Basecamp</label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="email@basecamp.com"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="website" class="block text-sm font-bold text-slate-700 mb-2">Website Basecamp</label>
                                <input type="text" name="website" id="website" value="{{ old('website') }}" placeholder="www.basecamp.com"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="phone_owner" class="block text-sm font-bold text-slate-700 mb-2">No. Telepon Pemilik <span class="text-[10px] text-slate-400 font-normal">(internal admin)</span></label>
                                <input type="text" name="phone_owner" id="phone_owner" value="{{ old('phone_owner') }}" placeholder="08xxxxxxxx"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label class="flex items-center text-xs text-slate-500 cursor-pointer">
                                    <input type="checkbox" name="is_phone_active" value="1" checked class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5">
                                    <span class="font-semibold text-slate-700">Tampilkan Telepon</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="cover_image" class="block text-sm font-bold text-slate-700 mb-2">Foto Cover Basecamp</label>
                            <input type="file" name="cover_image" id="cover_image" accept="image/*" onchange="previewImage(this, 'preview_cover')"
                                class="w-full text-sm  border-slate-200 py-2.5 px-4 text-slate-700 bg-white border">
                            <img id="preview_cover" class="mt-2 h-28 w-48 object-cover  border hidden" src="">
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <h4 class="font-bold text-gede-600 mb-3">Galeri Foto</h4>
                            <div class="space-y-4">
                                <div>
                                    <label class="flex items-center space-x-2 text-xs text-slate-500 cursor-pointer">
                                        <input type="checkbox" name="is_gallery_active" value="1" checked class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                        <span class="font-semibold text-slate-700">Aktifkan Galeri Foto Publik</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <h4 class="font-bold text-gede-600 mb-3">Pilih Fasilitas Basecamp</h4>
                            <div class="grid grid-cols-2 gap-3 bg-slate-50/50 p-4 border border-gray-150 ">
                                @foreach($facilities as $fac)
                                    <label class="flex items-center space-x-2 text-xs text-slate-500 cursor-pointer hover:text-gede-600 transition">
                                        <input type="checkbox" name="facilities[]" value="{{ $fac->id }}" class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                        <span class="flex items-center"><i class="{{ $fac->icon }} mr-1.5 text-gede-500"></i>{{ $fac->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Floating Submit Button -->
                    <div class="fixed bottom-6 right-6 z-50 md:bottom-8 md:right-8">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6 rounded-xl shadow-2xl transition duration-300 hover:scale-105 active:scale-95 flex items-center justify-center gap-2 border border-white/20 group">
                            <i class="fa-solid fa-floppy-disk text-base text-white group-hover:animate-pulse"></i>
                            <span class="text-xs sm:text-sm text-white font-black tracking-wider uppercase">Simpan Basecamp</span>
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
function searchCoordinates() {
    const address = document.getElementById('address').value.trim();
    const status = document.getElementById('coordsStatus');
    if (!address) { status.innerHTML = '<span class="text-rose-500">Masukkan alamat terlebih dahulu.</span>'; return; }
    status.innerHTML = '<span class="text-gede-500"><i class="fa-solid fa-spinner fa-spin"></i> Mencari koordinat...</span>';
    fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(address)}`)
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
