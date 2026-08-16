@extends('layouts.app')

@section('title', 'Edit Pengguna - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-6">Edit Pengguna: {{ $user->name }}</h2>

                <form action="{{ route('admin.users.update', $user->id) }}" method="POST" class="space-y-6 max-w-xl">
                    @csrf

                    <div class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-bold text-slate-700 mb-2">Nama Lengkap</label>
                            <input type="text" name="name" id="name" required value="{{ old('name', $user->name) }}" placeholder="Masukkan nama"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('name')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-bold text-slate-700 mb-2">Email</label>
                            <input type="email" name="email" id="email" required value="{{ old('email', $user->email) }}" placeholder="email@example.com"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('email')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-bold text-slate-700 mb-2">
                                Password <span class="text-slate-400 font-normal">(kosongkan jika tidak diubah)</span>
                            </label>
                            <input type="text" name="password" id="password" value="{{ old('password') }}" placeholder="Minimal 8 karakter"
                                class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                            @error('password')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="role_id" class="block text-sm font-bold text-slate-700 mb-2">Role</label>
                            <select name="role_id" id="role_id" required class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white"
                                onchange="toggleBasecampField(this.value)">
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" {{ old('role_id', $user->role_id) == $role->id ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $role->name)) }}</option>
                                @endforeach
                            </select>
                            @error('role_id')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div id="basecamp_field" class="{{ $user->role?->name === 'admin_basecamp' ? '' : 'hidden' }}">
                            <label for="basecamp_id" class="block text-sm font-bold text-slate-700 mb-2">Basecamp</label>
                            <select name="basecamp_id" id="basecamp_id" class="w-full text-sm  border-slate-200 focus:border-gede-500 focus:ring-gede-500 py-3 px-4 text-slate-700 bg-white">
                                <option value="">Pilih Basecamp</option>
                                @foreach($basecamps as $bc)
                                    <option value="{{ $bc->id }}" {{ old('basecamp_id', $user->basecamp_id) == $bc->id ? 'selected' : '' }}>{{ $bc->name }} ({{ $bc->code }})</option>
                                @endforeach
                            </select>
                            @error('basecamp_id')
                                <p class="text-rose-600 text-xs mt-1 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="flex items-center space-x-2 text-xs text-slate-500 cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class=" text-gede-600 border-gray-300 focus:ring-gede-500">
                                <span class="font-semibold text-slate-700">Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="fixed bottom-6 right-6 z-50 md:bottom-8 md:right-8">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-3.5 px-6  shadow-2xl transition duration-300 hover:scale-105 active:scale-95 flex items-center justify-center gap-2 border border-white/20 group">
                            <i class="fa-solid fa-floppy-disk text-base group-hover:animate-pulse"></i>
                            <span class="text-xs sm:text-sm font-black tracking-wider uppercase">Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleBasecampfield(roleId) {
    const field = document.getElementById('basecamp_field');
    @foreach($roles as $role)
        if (roleId == '{{ $role->id }}' && '{{ $role->name }}' === 'admin_basecamp') {
            field.classList.remove('hidden');
            return;
        }
    @endforeach
    field.classList.add('hidden');
    document.getElementById('basecamp_id').value = '';
}
</script>
@endsection
