@extends('layouts.app')

@section('title', 'Kelola Kupon Promo - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">

                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola Kupon Promo</h2>
                    <a href="{{ route('admin.coupons.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah Kupon
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-slate-500 text-xs font-bold uppercase tracking-wider">
                                <th class="py-3 px-4">Kode</th>
                                <th class="py-3 px-4">Nama</th>
                                <th class="py-3 px-4">Cakupan</th>
                                <th class="py-3 px-4">Tipe</th>
                                <th class="py-3 px-4">Nilai</th>
                                <th class="py-3 px-4">Batas Pakai</th>
                                <th class="py-3 px-4">Terpakai</th>
                                <th class="py-3 px-4">Berakhir</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($coupons as $coupon)
                                <tr class="hover:bg-gede-50/20 transition">
                                    <td class="py-3 px-4 font-bold text-gede-700">{{ $coupon->code }}</td>
                                    <td class="py-3 px-4 text-slate-700">{{ $coupon->name }}</td>
                                    <td class="py-3 px-4">
                                        @if($coupon->basecamp_id)
                                            <span class="bg-teal-100 text-teal-700 text-[10px] font-extrabold px-2 py-0.5 rounded">BC: {{ $coupon->basecamp->name ?? 'Terhapus' }}</span>
                                        @elseif($coupon->trail_id)
                                            <span class="bg-amber-100 text-amber-700 text-[10px] font-extrabold px-2 py-0.5 rounded">Jalur: {{ $coupon->trail->name ?? 'Terhapus' }}</span>
                                        @else
                                            <span class="bg-blue-100 text-blue-700 text-[10px] font-extrabold px-2 py-0.5 rounded">Global</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($coupon->type === 'percentage')
                                            <span class="bg-blue-100 text-blue-700 text-[10px] font-extrabold px-2 py-0.5 ">Persen</span>
                                        @else
                                            <span class="bg-purple-100 text-purple-700 text-[10px] font-extrabold px-2 py-0.5 ">Nominal</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-slate-700">
                                        @if($coupon->type === 'percentage')
                                            {{ $coupon->value }}%
                                        @else
                                            Rp {{ number_format($coupon->value, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-slate-700">{{ $coupon->usage_limit ?? '-' }}</td>
                                    <td class="py-3 px-4 text-slate-700">{{ $coupon->used_count ?? 0 }}</td>
                                    <td class="py-3 px-4 text-xs text-slate-700">
                                        @if($coupon->expires_at)
                                            {{ \Carbon\Carbon::parse($coupon->expires_at)->format('d/m/Y') }}
                                            @if(now()->gt($coupon->expires_at))
                                                <span class="text-rose-500 font-bold ml-1">(Kadaluarsa)</span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($coupon->is_active)
                                            <span class="bg-gede-100 text-gede-800 text-[9px] font-bold px-2 py-0.5 ">AKTIF</span>
                                        @else
                                            <span class="bg-slate-100 text-slate-500 text-[9px] font-bold px-2 py-0.5 ">NONAKTIF</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center gap-2 justify-end">
                                            <a href="{{ route('admin.coupons.edit', $coupon->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-2.5 py-1.5  transition">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.coupons.delete', $coupon->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kupon ini?')">
                                                @csrf
                                                <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-2.5 py-1.5  transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="py-12 text-center text-slate-400 text-sm">
                                        <i class="fa-solid fa-tags text-3xl block mb-3 text-gray-300"></i>
                                        Belum ada kupon promo. <a href="{{ route('admin.coupons.create') }}" class="text-gede-600 font-bold underline">Tambah sekarang</a>.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
