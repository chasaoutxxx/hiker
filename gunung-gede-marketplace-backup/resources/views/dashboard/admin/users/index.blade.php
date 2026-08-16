@extends('layouts.app')

@section('title', 'Kelola Pengguna - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Pengguna</h2>
                    <a href="{{ route('admin.users.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> Tambah Pengguna
                    </a>
                </div>

                @if(session('success'))
                    <div class="bg-gede-50 border border-gede-200 text-gede-800 text-sm p-4  mb-6">
                        {{ session('success') }}
                    </div>
                @endif

                <!-- Filter -->
                <form method="GET" action="{{ route('admin.users') }}" data-live-filter="#users-table" class="flex flex-wrap items-end gap-3 mb-6 p-4 bg-gede-50 ">
                    <div class="min-w-[130px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Role</label>
                        <select name="role" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                            <option value="">Semua Role</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}" {{ request('role') == $role->name ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $role->name)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[120px] flex-1">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status</label>
                        <select name="status" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                            <option value="">Semua Status</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <div class="min-w-[150px] flex-[2]">
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau email..." class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-search"></i> Filter
                    </button>
                    @if(request()->anyFilled(['role', 'status', 'search']))
                        <a href="{{ route('admin.users') }}" class="text-xs text-rose-500 hover:underline font-bold py-2">Reset</a>
                    @endif
                </form>

                <div id="users-table">
                    @include('dashboard.admin.users._table')
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
