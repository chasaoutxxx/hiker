@extends('layouts.app')

@section('title', 'Pengaturan Basecamp - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Settings Content -->
        <div class="admin-main-col">
            <div class="bg-white  border border-slate-100 shadow-sm p-6 sm:p-8 transition duration-300">
                
                <!-- Page Header -->
                <div class="border-b border-slate-100 pb-6 mb-8">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-2.5 h-6 bg-gede-500 "></span>
                        <h2 class="text-2xl font-black font-outfit text-slate-800">Pengaturan Profil Basecamp</h2>
                    </div>
                    <p class="text-xs text-slate-400 font-medium">Kelola informasi profil publik, kontak, regulasi pendakian, serta rincian rekening mitra {{ $basecamp->name }}.</p>
                </div>

                <form action="{{ route('basecamp.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                    @csrf
                    
                    <!-- TWO COLUMN LAYOUT FOR DESKTOP COMPACTNESS -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        
                        <!-- COLUMN 1: Profil Dasar, Fasilitas, & Media -->
                        <div class="space-y-8">
                            
                            <!-- Card 1.1: Profil Dasar -->
                            <div class="bg-slate-50/50  border border-slate-100 p-5 space-y-4">
                                <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-2">
                                    <i class="fa-solid fa-campground text-gede-500"></i> Profil Utama
                                </h3>
                                
                                <div class="space-y-3">
                                    <div>
                                        <label for="description" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Deskripsi Basecamp</label>
                                        <textarea name="description" id="description" rows="4" placeholder="Tuliskan deskripsi lengkap mengenai basecamp Anda..."
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm resize-none">{{ old('description', $basecamp->description) }}</textarea>
                                    </div>

                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Foto Sampul</label>
                                            <div class="relative group border border-dashed border-slate-200  p-3 bg-white flex flex-col items-center justify-center min-h-[100px] transition hover:border-gede-500 cursor-pointer">
                                                @if($basecamp->cover_image)
                                                    <img src="{{ asset('storage/' . $basecamp->cover_image) }}" alt="Cover" class="w-16 h-12 object-cover  mb-2" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                                @else
                                                    <i class="fa-regular fa-images text-slate-300 text-xl mb-2"></i>
                                                @endif
                                                <input type="file" name="cover_image" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewImage(this, 'preview_cover')">
                                                <span class="text-[9px] text-slate-400 font-bold text-center">Ganti Banner</span>
                                                <img id="preview_cover" class="mt-2 max-h-20  border border-slate-100 object-contain hidden">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 1.2: Media & Galeri -->
                            <div class="bg-slate-50/50  border border-slate-100 p-5 space-y-4">
                                <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-2">
                                    <i class="fa-solid fa-images text-gede-500"></i> Galeri Foto Publik
                                </h3>

                                <div class="space-y-4">
                                    <div class="bg-white  p-3 border border-slate-100">
                                        <label class="flex items-center space-x-2.5 text-xs font-semibold text-slate-600 cursor-pointer">
                                            <input type="checkbox" name="is_gallery_active" value="1" {{ $basecamp->is_gallery_active ? 'checked' : '' }}
                                                class=" text-gede-500 border-slate-200 focus:ring-gede-500 h-4 w-4">
                                            <span>Aktifkan Galeri Publik</span>
                                        </label>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-2">Upload Galeri Foto Baru</label>
                                        <input type="file" name="gallery_photos[]" id="gallery_photos" accept="image/*" multiple
                                            class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-3 file: file:border-0 file:text-[10px] file:font-bold file:bg-gede-50 file:text-gede-700 hover:file:bg-gede-100 transition cursor-pointer"
                                            onchange="previewMultipleImages(this, 'preview_gallery')">
                                        <div id="preview_gallery" class="grid grid-cols-4 gap-2 mt-2"></div>
                                        
                                        @if($basecamp->photos->isNotEmpty())
                                            <div class="grid grid-cols-4 gap-2 mt-4">
                                                @foreach($basecamp->photos as $photo)
                                                    <div class="relative group h-14 overflow-hidden  border border-slate-200">
                                                        <img src="{{ asset('storage/' . $photo->path) }}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                                        <a href="{{ route('basecamp.settings.photo.delete', $photo->id) }}" onclick="return confirm('Hapus foto dari galeri?')" 
                                                            class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition text-white text-xs font-black">&times;</a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- COLUMN 2: Kontak, Lokasi, Rekening & Regulasi -->
                        <div class="space-y-8">
                            
                            <!-- Card 2.1: Kontak & Link Lokasi -->
                            <div class="bg-slate-50/50  border border-slate-100 p-5 space-y-4">
                                <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-2">
                                    <i class="fa-solid fa-map-location-dot text-gede-500"></i> Kontak & Lokasi
                                </h3>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label for="whatsapp" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">No. WhatsApp</label>
                                        <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp', $basecamp->whatsapp) }}" placeholder="Contoh: 0812-3456-7890"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                        <label class="flex items-center mt-1 text-[10px] text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="is_whatsapp_active" value="1" {{ $basecamp->is_whatsapp_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                            <span>Tampilkan WhatsApp</span>
                                        </label>
                                        <p class="text-[9px] text-gede-600 mt-1 flex items-center gap-1">
                                            <i class="fa-brands fa-whatsapp"></i> Nomor ini digunakan untuk notifikasi booking otomatis
                                        </p>
                                    </div>

                                    <div>
                                        <label for="phone_owner" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Telepon Pemilik</label>
                                        <input type="text" name="phone_owner" id="phone_owner" value="{{ old('phone_owner', $basecamp->phone_owner) }}" placeholder="Contoh: 0812-3456-7890"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                        <label class="flex items-center mt-1 text-[10px] text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="is_phone_active" value="1" {{ $basecamp->is_phone_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                            <span>Tampilkan Telepon</span>
                                        </label>
                                    </div>

                                    <div class="col-span-2">
                                        <label for="email" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Email Basecamp</label>
                                        <input type="email" name="email" id="email" value="{{ old('email', $basecamp->email) }}" placeholder="Contoh: contact@basecampgede.com"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                        <label class="flex items-center mt-1 text-[10px] text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="is_email_active" value="1" {{ $basecamp->is_email_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                            <span>Tampilkan Email</span>
                                        </label>
                                    </div>

                                    <div class="col-span-2">
                                        <label for="website" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Link Website</label>
                                        <input type="text" name="website" id="website" value="{{ old('website', $basecamp->website) }}" placeholder="Contoh: www.basecampgede.com"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                        <label class="flex items-center mt-1 text-[10px] text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="is_website_active" value="1" {{ $basecamp->is_website_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                            <span>Tampilkan Website</span>
                                        </label>
                                    </div>

                                    <div class="col-span-2">
                                        <label for="google_maps_url" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Link Google Maps</label>
                                        <input type="text" name="google_maps_url" id="google_maps_url" value="{{ old('google_maps_url', $basecamp->google_maps_url) }}" placeholder="https://maps.app.goo.gl/XXXXXXXX"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                        <p class="text-[9px] text-blue-600 mt-1.5 flex items-start gap-1.5">
                                            <i class="fa-solid fa-circle-info mt-0.5 shrink-0"></i>
                                            <span><strong>Cara dapat:</strong> Buka Google Maps → Cari lokasi basecamp → Klik Share → Copy link</span>
                                        </p>
                                    </div>

                                    <div class="col-span-2">
                                        <label for="address" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Alamat Lengkap</label>
                                        <div class="flex gap-2">
                                            <textarea name="address" id="address" rows="2" placeholder="Tuliskan alamat lengkap basecamp..."
                                                class="flex-1 text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm resize-none">{{ old('address', $basecamp->address) }}</textarea>
                                            <button type="button" onclick="searchCoords()"
                                                class="bg-gede-600 hover:bg-gede-500 text-white px-3  shadow-sm transition flex items-center gap-1.5 text-sm font-bold self-start mt-0.5">
                                                <i class="fa-solid fa-magnifying-glass-location"></i>
                                            </button>
                                        </div>
                                        <p id="coordsStatus" class="text-[9px] text-slate-400 mt-1"></p>
                                    </div>
                                    <div>
                                        <label for="latitude" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Latitude</label>
                                        <input type="number" step="any" name="latitude" id="latitude" value="{{ old('latitude', $basecamp->latitude) }}" placeholder="-6.7915"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                    </div>
                                    <div>
                                        <label for="longitude" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wide mb-1">Longitude</label>
                                        <input type="number" step="any" name="longitude" id="longitude" value="{{ old('longitude', $basecamp->longitude) }}" placeholder="106.9791"
                                            class="w-full text-xs  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-2.5 px-3 text-slate-700 bg-white shadow-sm">
                                    </div>
                                    <div class="col-span-2">
                                        <p id="openMapLink" class="text-[11px]" style="{{ $basecamp->latitude && $basecamp->longitude ? '' : 'display:none' }}">
                                            <a id="openMapLinkHref" href="https://www.google.com/maps?q={{ $basecamp->latitude }},{{ $basecamp->longitude }}" target="_blank"
                                                class="text-gede-600 hover:text-gede-500 font-bold flex items-center gap-1.5">
                                                <i class="fa-solid fa-map-location-dot"></i> Buka di Google Maps
                                            </a>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Card 2.2: Informasi Rekening (ATM Card Style) -->
                            <div class="bg-gradient-to-tr from-slate-800 to-slate-900  p-6 text-white space-y-4 shadow-sm relative overflow-hidden">
                                <span class="absolute top-0 right-0 w-28 h-28 bg-white/5  -mr-8 -mt-8"></span>
                                <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-2">
                                    <i class="fa-solid fa-credit-card text-gede-400"></i> Informasi Rekening Bank
                                </h3>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="col-span-2">
                                        <label for="bank_name" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide mb-1">Nama Bank</label>
                                        <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $basecamp->bank_name) }}" placeholder="Contoh: Bank Mandiri"
                                            class="w-full text-xs  border-slate-700 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-white bg-slate-800/80 placeholder-slate-500 shadow-inner">
                                    </div>

                                    <div>
                                        <label for="account_number" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide mb-1">Nomor Rekening</label>
                                        <input type="text" name="account_number" id="account_number" value="{{ old('account_number', $basecamp->account_number) }}" placeholder="Contoh: 123-00-12345"
                                            class="w-full text-xs  border-slate-700 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-white bg-slate-800/80 placeholder-slate-500 shadow-inner">
                                    </div>

                                    <div>
                                        <label for="account_holder" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide mb-1">Atas Nama Pemilik</label>
                                        <input type="text" name="account_holder" id="account_holder" value="{{ old('account_holder', $basecamp->account_holder) }}" placeholder="Nama Sesuai Buku Tabungan"
                                            class="w-full text-xs  border-slate-700 focus:border-gede-500 focus:ring-gede-500 py-2 px-3 text-white bg-slate-800/80 placeholder-slate-500 shadow-inner">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- FULL WIDTH ROW: Fasilitas Basecamp (Premium Check Card) -->
                    <div class="bg-slate-50/50  border border-slate-100 p-5 space-y-4">
                        <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-gede-500"></i> Fasilitas Tersedia
                        </h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach($facilities as $fac)
                            <label class="flex items-start gap-2.5 p-3  border {{ in_array($fac->id, $selectedFacilities) ? 'border-gede-500 bg-gede-50/50' : 'border-slate-200 bg-white' }} cursor-pointer hover:shadow-sm transition select-none">
                                <input type="checkbox" name="facilities[]" value="{{ $fac->id }}" {{ in_array($fac->id, $selectedFacilities) ? 'checked' : '' }}
                                    class="mt-0.5  text-gede-600 border-slate-200 focus:ring-gede-500 h-4.5 w-4.5">
                                <div class="overflow-hidden">
                                    <span class="text-xs font-bold text-slate-700 block truncate leading-tight">{{ $fac->name }}</span>
                                    @if($fac->description)
                                    <span class="text-[9px] text-slate-400 block truncate mt-0.5">{{ $fac->description }}</span>
                                    @endif
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- ACTION BUTTONS -->
                    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-6">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                            Simpan Perubahan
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
function searchCoords() {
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
            status.innerHTML = `<span class="text-emerald-600"><i class="fa-solid fa-check-circle"></i> Koordinat ditemukan: ${d.lat}, ${d.lon} (${d.display_name?.split(',').slice(0,3).join(',')})</span>`;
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
