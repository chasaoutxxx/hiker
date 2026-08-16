@extends('layouts.app')
@section('title', 'Kelola Alat Sewa - Basecamp Dashboard')
@section('content')
<div class="max-w-5xl mx-auto px-4 py-6">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-black font-outfit text-slate-800">Alat Sewa</h2>
            <p class="text-xs text-slate-400">Kelola peralatan sewa basecamp</p>
        </div>
        <a href="{{ route('basecamp.rental-items.create') }}" class="inline-flex items-center px-4 py-2 bg-gede-700 text-white text-xs font-bold uppercase tracking-wider hover:bg-gede-800 transition">Tambah Alat</a>
    </div>
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-xs font-bold mb-4">{{ session('success') }}</div>
    @endif
    <div class="bg-white border border-slate-200 overflow-hidden">
        <table class="w-full text-xs">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="text-left py-3 px-4 font-bold text-slate-600">Nama Alat</th>
                    <th class="text-left py-3 px-4 font-bold text-slate-600">Harga/Hari</th>
                    <th class="text-center py-3 px-4 font-bold text-slate-600">Stok</th>
                    <th class="text-center py-3 px-4 font-bold text-slate-600">Status</th>
                    <th class="text-center py-3 px-4 font-bold text-slate-600">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rentalItems as $item)
                <tr class="hover:bg-slate-50/50">
                    <td class="py-3 px-4 font-bold text-slate-700">{{ $item->name }}</td>
                    <td class="py-3 px-4 text-slate-600">Rp {{ number_format($item->price_per_day, 0, ',', '.') }}</td>
                    <td class="py-3 px-4 text-center {{ $item->stock <= 5 ? 'text-red-600 font-bold' : 'text-slate-600' }}">{{ $item->stock }}</td>
                    <td class="py-3 px-4 text-center">
                        @if($item->is_active)
                            <span class="inline-block px-2 py-0.5 bg-green-50 text-green-700 text-[10px] font-bold uppercase">Aktif</span>
                        @else
                            <span class="inline-block px-2 py-0.5 bg-red-50 text-red-600 text-[10px] font-bold uppercase">Nonaktif</span>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-center">
                        <a href="{{ route('basecamp.rental-items.edit', $item->id) }}" class="inline-block px-3 py-1 bg-gede-50 text-gede-700 text-[10px] font-bold uppercase hover:bg-gede-100 transition mr-1">Edit</a>
                        <form action="{{ route('basecamp.rental-items.delete', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus alat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1 bg-red-50 text-red-600 text-[10px] font-bold uppercase hover:bg-red-100 transition">Hapus</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
