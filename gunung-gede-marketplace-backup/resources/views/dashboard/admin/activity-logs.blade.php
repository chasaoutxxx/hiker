@extends('layouts.app')

@section('title', 'Activity Logs - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col space-y-6">

            <div class="card p-6">
                <h2 class="text-2xl font-black font-outfit text-gede-600 mb-1">Activity Logs</h2>
                <p class="text-xs text-slate-500 font-semibold">Riwayat aktivitas sistem.</p>
            </div>

            <div class="card p-6">
                <form method="GET" action="{{ route('admin.activity-logs') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Log Name</label>
                        <select name="log_name" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500 bg-white">
                            <option value="">Semua</option>
                            @foreach($logNames as $name)
                                <option value="{{ $name }}" {{ request('log_name') == $name ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Cari</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau deskripsi..." class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div>
                        <label class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full text-xs border border-slate-200  px-3 py-2 focus:outline-none focus:ring-2 focus:ring-gede-500">
                    </div>
                    <div class="flex gap-2 sm:col-span-4">
                        <button type="submit" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        @if(request('log_name') || request('search') || request('date_from') || request('date_to'))
                            <a href="{{ route('admin.activity-logs') }}" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-500 font-bold text-xs py-3 px-4  transition flex items-center">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                <th class="py-3 px-4">Timestamp</th>
                                <th class="py-3 px-4">User</th>
                                <th class="py-3 px-4">Deskripsi</th>
                                <th class="py-3 px-4">Subject Type</th>
                                <th class="py-3 px-4">Properties</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-slate-500">
                            @forelse($activities as $activity)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-2.5 px-4 text-xs whitespace-nowrap">{{ $activity->created_at->format('d M Y H:i') }}</td>
                                    <td class="py-2.5 px-4 text-xs">{{ $activity->causer?->name ?? 'System' }}</td>
                                    <td class="py-2.5 px-4 text-xs">{{ $activity->description }}</td>
                                    <td class="py-2.5 px-4 text-xs">{{ class_basename($activity->subject_type ?? '-') }}</td>
                                    <td class="py-2.5 px-4 text-xs">
                                        @if($activity->properties->count())
                                            <button type="button" onclick="alert({{ Js::from($activity->properties) }})" class="text-gede-600 hover:text-gede-500 font-bold text-[10px] underline">
                                                Lihat
                                            </button>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-400 italic text-xs">Belum ada activity log.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-100">
                    {{ $activities->links() }}
                </div>
            </div>

        </div>
    </div>
</div>
@endsection