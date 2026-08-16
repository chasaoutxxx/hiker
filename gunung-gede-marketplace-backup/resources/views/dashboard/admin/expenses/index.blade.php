@extends('layouts.app')

@section('title', 'Pengeluaran Operasional - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-black font-outfit text-gede-600">Pengeluaran Operasional</h2>
                        <p class="text-xs text-slate-500 font-semibold mt-1">Catat biaya operasional untuk menghitung laba bersih.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.expenses.report') }}" target="_blank" class="border border-gray-300 hover:border-gede-400 text-slate-500 hover:text-gede-600 font-bold text-xs px-4 py-2.5  transition flex items-center gap-1.5 bg-white shadow-sm">
                            <i class="fa-solid fa-print"></i> Cetak Laporan
                        </a>
                        <a href="{{ route('admin.expenses.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition flex items-center gap-2 shrink-0">
                            <i class="fa-solid fa-plus"></i> Tambah Pengeluaran
                        </a>
                    </div>
                </div>

                @if(session('success'))
                    <div class="bg-gede-50 border border-gede-200 text-gede-800 text-sm p-4  mb-6">
                        {{ session('success') }}
                    </div>
                @endif
                @if($expenses->isEmpty())
                    <div class="text-center py-16">
                        <i class="fa-solid fa-receipt text-5xl text-gray-300 mb-4"></i>
                        <p class="text-slate-500 text-sm font-semibold">Belum ada pengeluaran</p>
                        <p class="text-xs text-slate-400 mt-1">Catat pengeluaran operasional untuk melihat laba bersih.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Deskripsi</th>
                                    <th class="py-3 px-4">Kategori</th>
                                    <th class="py-3 px-4">Basecamp</th>
                                    <th class="py-3 px-4 text-right">Jumlah</th>
                                    <th class="py-3 px-4">Keterangan</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-slate-500">
                                @foreach($expenses as $e)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-3 px-4 font-semibold text-slate-700">{{ $e->expense_date->format('d M Y') }}</td>
                                    <td class="py-3 px-4 font-medium text-slate-800">{{ $e->description }}</td>
                                    <td class="py-3 px-4">
                                        <span class="text-[10px] font-bold px-2 py-0.5 
                                            @switch($e->category)
                                                @case('gaji') bg-rose-100 text-rose-700 @break
                                                @case('listrik_air') bg-gede-100 text-gede-700 @break
                                                @case('sewa') bg-violet-100 text-violet-700 @break
                                                @case('marketing') bg-blue-100 text-blue-700 @break
                                                @case('transport') bg-cyan-100 text-cyan-700 @break
                                                @case('pembayaran_basecamp') bg-gede-100 text-gede-700 @break
                                                @default bg-slate-100 text-slate-600
                                            @endswitch
                                        ">{{ str_replace('_', ' ', ucfirst($e->category)) }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-xs">
                                        {{ $e->basecamp ? $e->basecamp->name : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-rose-600">Rp {{ number_format($e->amount, 0, ',', '.') }}</td>
                                    <td class="py-3 px-4 text-xs max-w-[200px] truncate">{{ $e->notes ?? '-' }}</td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('admin.expenses.edit', $e->id) }}" class="text-slate-400 hover:text-gede-600 p-1.5  hover:bg-slate-100 transition text-xs" title="Edit">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form action="{{ route('admin.expenses.delete', $e->id) }}" method="POST" class="inline m-0 p-0" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                                @csrf
                                                <button type="submit" class="text-slate-400 hover:text-red-600 p-1.5  hover:bg-red-50 transition text-xs" title="Hapus">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
