@extends('layouts.app')

@section('title', 'Edit Paket (' . $basecamp->name . ') - Partner Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Edit Form -->
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit Paket Layanan ({{ $basecamp->name }})</h2>

                <form action="{{ route('basecamp.packages.update', $package->id) }}" method="POST" class="space-y-6 max-w-lg">
                    @csrf
                    
                    <div class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Paket</label>
                            <input type="text" name="name" id="name" required value="{{ old('name', $package->name) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="type" class="block text-sm font-bold text-slate-700 mb-2">Tipe Paket</label>
                            <select name="type" id="type" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="reguler" {{ $package->type == 'reguler' ? 'selected' : '' }}>Reguler (Tiket Basecamp Dasar)</option>
                                <option value="lengkap" {{ $package->type == 'lengkap' ? 'selected' : '' }}>Lengkap (Tiket Basecamp + Porter + Alat Kelompok)</option>
                                <option value="open_trip" {{ $package->type == 'open_trip' ? 'selected' : '' }}>Open Trip</option>
                                <option value="private_trip" {{ $package->type == 'private_trip' ? 'selected' : '' }}>Private Trip</option>
                            </select>
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-bold text-slate-700 mb-2">Deskripsi Layanan</label>
                            <textarea name="description" id="description" rows="3"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">{{ old('description', $package->description) }}</textarea>
                        </div>

                        @if(auth()->user()->isSuperAdmin())
                        <div>
                            <label for="price" class="block text-sm font-bold text-slate-700 mb-2">Harga Jual ke Pendaki (Rp)</label>
                            <input type="number" name="price" id="price" required value="{{ old('price', $package->price) }}"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                            @error('price')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="original_price" class="block text-sm font-bold text-slate-700 mb-2">Harga Asli Basecamp / Modal (Rp) (Opsional)</label>
                            <input type="number" name="original_price" id="original_price" value="{{ old('original_price', $package->original_price) }}" placeholder="Contoh: 25000"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                            @error('original_price')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        @else
                        <div>
                            <label for="original_price" class="block text-sm font-bold text-slate-700 mb-2">Harga Asli Basecamp / Modal (Rp)</label>
                            <input type="number" name="original_price" id="original_price" required value="{{ old('original_price', $package->original_price) }}" placeholder="Contoh: 25000"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white border">
                            <p class="text-[10px] text-slate-400 mt-1">Isi dengan harga dasar dari pihak basecamp Anda.</p>
                            @error('original_price')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                        @endif

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="min_participants" class="block text-sm font-bold text-slate-700 mb-2">Minimal Pendaki</label>
                                <input type="number" name="min_participants" id="min_participants" required value="{{ old('min_participants', $package->min_participants) }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                            <div>
                                <label for="max_participants" class="block text-sm font-bold text-slate-700 mb-2">Maksimal Pendaki (Opsional)</label>
                                <input type="number" name="max_participants" id="max_participants" value="{{ old('max_participants', $package->max_participants) }}"
                                    class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-3">Fasilitas Termasuk</label>
                            <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto border border-slate-150 p-4  bg-slate-50/50">
                                @foreach($facilities as $fac)
                                    <label class="flex items-center space-x-2 text-xs text-slate-500 cursor-pointer">
                                        <input type="checkbox" name="facilities[]" value="{{ $fac->id }}"
                                            {{ in_array($fac->id, $selectedFacilities) ? 'checked' : '' }}
                                            class=" text-gede-600 border-slate-300 focus:ring-gede-500">
                                        <span><i class="{{ $fac->icon }} text-[10px] text-gede-500 mr-1"></i>{{ $fac->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center pt-2">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $package->is_active) ? 'checked' : '' }} class="h-4 w-4 text-gede-600 focus:ring-gede-500 border-slate-300  cursor-pointer">
                        <label for="is_active" class="ml-2 block text-xs font-bold text-slate-700 cursor-pointer uppercase tracking-wider">Aktifkan Paket (Bisa Dipesan Pembeli)</label>
                    </div>

                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-md transition duration-200">
                        Perbarui Paket
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection
