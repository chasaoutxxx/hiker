@extends('layouts.app')

@section('title', 'Edit Basecamp - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Edit Form -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 border-b border-slate-100 pb-4 gap-4">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Edit Mitra Basecamp</h2>
                    <div class="flex flex-wrap gap-2">
                        <form action="{{ route('admin.switch-basecamp') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="basecamp_id" value="{{ $basecamp->id }}">
                            <input type="hidden" name="redirect_to" value="basecamp.packages">
                            <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                <i class="fa-solid fa-box"></i> Kelola Paket
                            </button>
                        </form>
                        <form action="{{ route('admin.switch-basecamp') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="basecamp_id" value="{{ $basecamp->id }}">
                            <input type="hidden" name="redirect_to" value="basecamp.quota">
                            <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                                <i class="fa-solid fa-calendar-check"></i> Kelola Kuota
                            </button>
                        </form>
                    </div>
                </div>

                <form action="{{ route('admin.basecamps.update', $basecamp->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-xl">
                     @csrf
                     
                     @if($errors->any())
                     <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm p-4  mb-4">
                         <strong class="block mb-1">Terjadi kesalahan:</strong>
                         <ul class="list-disc list-inside space-y-1">
                             @foreach($errors->all() as $error)
                                 <li>{{ $error }}</li>
                             @endforeach
                         </ul>
                     </div>
                     @endif
                     
                     <div class="space-y-4">
                         <div>
                             <label for="trail_id" class="block text-sm font-bold text-slate-700 mb-2">Jalur Pendakian</label>
                             <select name="trail_id" id="trail_id" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                 @foreach($trails as $trail)
                                     <option value="{{ $trail->id }}" {{ $basecamp->trail_id == $trail->id ? 'selected' : '' }}>{{ $trail->name }}</option>
                                 @endforeach
                             </select>
                             @error('trail_id')
                                 <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                             @enderror
                         </div>
 
                          <div>
                              <label for="owner" class="block text-sm font-bold text-slate-700 mb-2">Pemilik / Owner - Opsional</label>
                              <input type="text" name="owner" id="owner" value="{{ old('owner', $basecamp->owner) }}" placeholder="Nama pemilik basecamp"
                                  class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                              @error('owner')
                                  <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                              @enderror
                          </div>

                          <div class="border-t border-slate-100 pt-4">
                              <h4 class="font-bold text-gede-600 mb-3">Akun Login Operator Basecamp</h4>
                              <p class="text-[10px] text-slate-400 mb-4">Operator basecamp akan login menggunakan email & password ini.</p>
                              @php $user = $basecamp->users()->whereHas('role', fn($q) => $q->where('name', 'admin_basecamp'))->first(); @endphp
                              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                  <div>
                                      <label for="email_login" class="block text-sm font-bold text-slate-700 mb-2">Email Login</label>
                                      <input type="email" name="email_login" id="email_login" value="{{ old('email_login', $user->email ?? '') }}" placeholder="operator@basecamp.com"
                                          class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                      @error('email_login')
                                          <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                      @enderror
                                  </div>
                                  <div>
                                      <label for="password" class="block text-sm font-bold text-slate-700 mb-2">Password <span class="text-[10px] text-slate-400 font-normal">(biarkan kosong jika tidak diubah)</span></label>
                                      <input type="password" name="password" id="password" placeholder="Min 8 karakter"
                                          class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                      @error('password')
                                          <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                                      @enderror
                                  </div>
                              </div>
                          </div>
 
                         <div>
                             <label for="code" class="block text-sm font-bold text-slate-700 mb-2">Kode Basecamp</label>
                             <input type="text" name="code" id="code" required value="{{ old('code', $basecamp->code) }}"
                                 class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                             @error('code')
                                 <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                             @enderror
                         </div>
 
                         <div>
                             <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Basecamp</label>
                             <input type="text" name="name" id="name" required value="{{ old('name', $basecamp->name) }}"
                                 class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                             @error('name')
                                 <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                             @enderror
                         </div>
 
                         <div>
                             <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi</label>
                             <textarea name="description" id="description" rows="3"
                                 class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description', $basecamp->description) }}</textarea>
                         </div>
 
                         <div>
                             <label for="address" class="block text-sm font-bold text-slate-700 mb-2">Alamat</label>
                             <div class="flex gap-2">
                                 <input type="text" name="address" id="address" value="{{ old('address', $basecamp->address) }}"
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
                                <input type="number" step="any" name="latitude" id="latitude" value="{{ old('latitude', $basecamp->latitude) }}" placeholder="Contoh: -6.7915"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="longitude" class="block text-sm font-bold text-slate-700 mb-2">Longitude Koordinat</label>
                                <input type="number" step="any" name="longitude" id="longitude" value="{{ old('longitude', $basecamp->longitude) }}" placeholder="Contoh: 106.9791"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                        </div>
                        <p id="openMapLink" class="text-[11px] mt-1" style="{{ $basecamp->latitude && $basecamp->longitude ? '' : 'display:none' }}">
                            <a id="openMapLinkHref" href="https://www.google.com/maps?q={{ $basecamp->latitude }},{{ $basecamp->longitude }}" target="_blank"
                                class="text-gede-600 hover:text-gede-500 font-bold flex items-center gap-1.5">
                                <i class="fa-solid fa-map-location-dot"></i> Buka di Google Maps
                            </a>
                        </p>

                        <div>
                            <label for="google_maps_url" class="block text-sm font-bold text-slate-700 mb-2">Google Maps URL</label>
                            <input type="url" name="google_maps_url" id="google_maps_url" value="{{ old('google_maps_url', $basecamp->google_maps_url) }}" placeholder="https://maps.app.goo.gl/..."
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <h4 class="font-bold text-gede-600 mb-3">Kontak & Media Sosial</h4>
                              
                              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                   <div>
                                       <div class="flex justify-between items-center mb-2">
                                           <label for="whatsapp" class="block text-xs font-bold text-slate-700">No. WhatsApp</label>
                                          <label class="flex items-center text-[10px] text-slate-500 cursor-pointer">
                                              <input type="checkbox" name="is_whatsapp_active" value="1" {{ $basecamp->is_whatsapp_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                              <span>Tampilkan</span>
                                          </label>
                                      </div>
                                      <input type="text" name="whatsapp" id="whatsapp" value="{{ old('whatsapp', $basecamp->whatsapp) }}"
                                          placeholder="08xxxxxxxx atau 628xxxxxxxx"
                                          class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                      <p class="text-[10px] text-gede-600 mt-1.5 flex items-center gap-1">
                                          <i class="fa-brands fa-whatsapp"></i>
                                          Nomor ini digunakan untuk notifikasi WA otomatis ke admin basecamp (booking, pembayaran, dll). Tanpa nominal harga.
                                      </p>
                                  </div>

                                  <div>
                                      <div class="flex justify-between items-center mb-2">
                                          <label for="email" class="block text-xs font-bold text-slate-700">Email Basecamp</label>
                                          <label class="flex items-center text-[10px] text-slate-500 cursor-pointer">
                                              <input type="checkbox" name="is_email_active" value="1" {{ $basecamp->is_email_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                              <span>Tampilkan</span>
                                          </label>
                                      </div>
                                      <input type="email" name="email" id="email" value="{{ old('email', $basecamp->email) }}"
                                          class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                  </div>

                                  <div>
                                      <div class="flex justify-between items-center mb-2">
                                          <label for="website" class="block text-xs font-bold text-slate-700">Website</label>
                                          <label class="flex items-center text-[10px] text-slate-500 cursor-pointer">
                                              <input type="checkbox" name="is_website_active" value="1" {{ $basecamp->is_website_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5 h-3.5 w-3.5">
                                              <span>Tampilkan</span>
                                          </label>
                                      </div>
                                      <input type="text" name="website" id="website" value="{{ old('website', $basecamp->website) }}"
                                          class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                  </div>

                                    <div>
                                        <label for="phone_owner" class="block text-xs font-bold text-slate-700 mb-2">No. Telepon Pemilik <span class="text-[10px] text-slate-400 font-normal">(internal admin)</span></label>
                                        <input type="text" name="phone_owner" id="phone_owner" value="{{ old('phone_owner', $basecamp->phone_owner) }}"
                                            class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                    </div>
                                    <div>
                                        <label class="flex items-center text-xs text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="is_phone_active" value="1" {{ $basecamp->is_phone_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500 mr-1.5">
                                            <span class="font-semibold text-slate-700">Tampilkan Telepon</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="border-t border-slate-100 pt-4 mt-4">
                                    <h4 class="font-bold text-gede-600 mb-3">Rekening Bank (Untuk Informasi Transfer)</h4>
                                   <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                       <div>
                                           <label for="bank_name" class="block text-xs font-bold text-slate-700 mb-2">Nama Bank</label>
                                           <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $basecamp->bank_name) }}" placeholder="Contoh: Bank Mandiri"
                                               class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                       </div>
                                       <div>
                                           <label for="account_number" class="block text-xs font-bold text-slate-700 mb-2">No. Rekening</label>
                                           <input type="text" name="account_number" id="account_number" value="{{ old('account_number', $basecamp->account_number) }}" placeholder="Contoh: 123-00-1234567-8"
                                               class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                       </div>
                                       <div>
                                           <label for="account_holder" class="block text-xs font-bold text-slate-700 mb-2">Atas Nama</label>
                                           <input type="text" name="account_holder" id="account_holder" value="{{ old('account_holder', $basecamp->account_holder) }}" placeholder="Contoh: PT. Gede Marketplace"
                                               class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                                       </div>
                                   </div>
                               </div>
                           </div>

                          <div>
                              <label for="cover_image" class="block text-sm font-bold text-slate-700 mb-2">Foto Cover Basecamp</label>
                              @if($basecamp->cover_image)
                                  <div class="mb-2">
                                      <img src="{{ asset('storage/' . $basecamp->cover_image) }}" alt="Cover" class="h-28 w-48 object-cover  border" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                  </div>
                              @endif
                              <input type="file" name="cover_image" id="cover_image" accept="image/*" onchange="previewImage(this, 'preview_cover')"
                                   class="w-full text-sm  border-slate-200 py-2.5 px-4 text-slate-700 bg-white border">
                              @error('cover_image')
                                  <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                              @enderror
                              <img id="preview_cover" class="mt-2 h-28 w-48 object-cover  border hidden" src="">
                          </div>

                          <div class="border-t border-slate-100 pt-4">
                              <h4 class="font-bold text-gede-600 mb-3">Galeri Foto</h4>
                              
                              <div class="space-y-4">
                                 <div>
                                     <label class="flex items-center space-x-2 text-xs text-slate-500 cursor-pointer">
                                         <input type="checkbox" name="is_gallery_active" value="1" {{ $basecamp->is_gallery_active ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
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
                                         <input type="checkbox" name="facilities[]" value="{{ $fac->id }}" {{ in_array($fac->id, $selectedFacilities) ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                         <span class="flex items-center"><i class="{{ $fac->icon }} mr-1.5 text-gede-500"></i>{{ $fac->name }}</span>
                                     </label>
                                 @endforeach
                             </div>
                         </div>

                          <div class="border-t border-slate-100 pt-4">
                              <h4 class="font-bold text-gede-600 mb-3">Tambah Foto Galeri</h4>
                              <input type="file" name="gallery_photos[]" multiple accept="image/*" onchange="previewMultipleImages(this, 'preview_gallery')"
                                   class="w-full text-sm  border-slate-200 py-2.5 px-4 text-slate-700 bg-white border mb-2">
                              @error('gallery_photos.*')
                                  <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                              @enderror
                              <div id="preview_gallery" class="grid grid-cols-3 gap-3 mb-4"></div>
                              <span class="text-xs text-slate-500 block mb-4">Anda bisa memilih beberapa foto sekaligus untuk diunggah.</span>

                             @if($basecamp->photos->isNotEmpty())
                                 <label class="block text-xs font-bold text-slate-500 mb-2">Daftar Foto Galeri Saat Ini</label>
                                 <div class="grid grid-cols-3 gap-3">
                                     @foreach($basecamp->photos as $photo)
                                         <div class="relative group  overflow-hidden border border-slate-100">
                                             <img src="{{ asset('storage/' . $photo->path) }}" alt="Gallery Item" class="w-full h-24 object-cover" onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22300%22 height=%22200%22 viewBox=%220 0 300 200%22%3E%3Crect fill=%22%23e2e8f0%22 width=%22300%22 height=%22200%22/%3E%3Ctext fill=%22%2394a3b8%22 font-family=%22sans-serif%22 font-size=%2214%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3EGambar Tidak Tersedia%3C/text%3E%3C/svg%3E';">
                                             <button type="submit" form="deletePhotoForm{{ $photo->id }}" class="absolute top-1 right-1 bg-rose-600 hover:bg-rose-500 text-white  p-1.5 shadow transition opacity-90">
                                                 <i class="fa-solid fa-trash text-xs"></i>
                                             </button>
                                         </div>
                                     @endforeach
                                 </div>
                             @endif
                         </div>
 
                         <div>
                             <label for="status" class="block text-sm font-bold text-slate-700 mb-2">Status Mitra</label>
                             <select name="status" id="status" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                 <option value="pending" {{ $basecamp->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                 <option value="active" {{ $basecamp->status == 'active' ? 'selected' : '' }}>Active</option>
                                 <option value="suspended" {{ $basecamp->status == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                 <option value="rejected" {{ $basecamp->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                             </select>
                         </div>
                     </div>
 
                     <!-- Floating Submit Button -->
                    <div class="fixed bottom-6 right-6 z-50 md:bottom-8 md:right-8">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6 rounded-full shadow-2xl transition duration-300 hover:scale-105 active:scale-95 flex items-center justify-center gap-2 border border-white/20 group">
                            <i class="fa-solid fa-floppy-disk text-base text-white group-hover:animate-pulse"></i>
                            <span class="text-xs sm:text-sm text-white font-black tracking-wider uppercase">Simpan Basecamp</span>
                        </button>
                    </div>
                 </form>

                 <!-- Hidden Forms for Deleting Photos -->
                 @foreach($basecamp->photos as $photo)
                     <form id="deletePhotoForm{{ $photo->id }}" action="{{ route('admin.basecamps.photos.delete', $photo->id) }}" method="POST" class="hidden">
                         @csrf
                     </form>
                 @endforeach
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
