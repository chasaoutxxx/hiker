@extends('layouts.app')

@section('title', 'Edit Profil Saya - Gede Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
    <div class="admin-layout-grid">
        <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">
            <h1 class="text-2xl font-black font-outfit text-gede-700">Edit Profil Saya</h1>

            @if(session('success'))
                <x-alert type="success">{{ session('success') }}</x-alert>
            @endif

            <form method="POST" class="bg-white rounded-xl border border-slate-100 p-6 shadow-sm space-y-5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1.5">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full text-sm rounded-lg border-slate-200 py-2.5 px-3 bg-white">
                        @error('name')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 mb-1.5">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full text-sm rounded-lg border-slate-200 py-2.5 px-3 bg-white">
                        @error('email')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <hr class="border-slate-100">

                <div class="space-y-4">
                    <p class="text-xs font-bold text-slate-500">Ganti Password (opsional)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1.5">Password Saat Ini</label>
                            <input type="password" name="current_password" class="w-full text-sm rounded-lg border-slate-200 py-2.5 px-3 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1.5">Password Baru</label>
                            <input type="password" name="password" class="w-full text-sm rounded-lg border-slate-200 py-2.5 px-3 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1.5">Konfirmasi Password</label>
                            <input type="password" name="password_confirmation" class="w-full text-sm rounded-lg border-slate-200 py-2.5 px-3 bg-white">
                        </div>
                    </div>
                    @error('current_password')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                    @error('password')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-100">
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
