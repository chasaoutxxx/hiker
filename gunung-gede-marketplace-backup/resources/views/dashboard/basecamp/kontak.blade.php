@extends('layouts.app')

@section('title', 'Kontak Basecamp - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />
        <div class="admin-main-col">
            <div class="card">
                <h2 class="text-xl font-black font-outfit text-gede-600 mb-5">Kontak Basecamp</h2>

                @if(session('success'))
                    <div class="bg-gede-50 border border-gede-200 text-gede-800 text-sm p-4  mb-6">
                        {{ session('success') }}
                    </div>
                @endif

                @if($basecamps->isEmpty())
                    <p class="text-slate-500 text-sm text-center py-12">Belum ada basecamp terdaftar.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs text-slate-500 font-extrabold uppercase">
                                    <th class="py-3 px-4">Basecamp</th>
                                    <th class="py-3 px-4">Telepon / WhatsApp</th>
                                    <th class="py-3 px-4">No. Pemilik</th>
                                    <th class="py-3 px-4">Email Basecamp</th>
                                    <th class="py-3 px-4">Info Bank</th>
                                    <th class="py-3 px-4">Email Login</th>
                                    <th class="py-3 px-4">Password</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-sm text-slate-500">
                                @foreach($basecamps as $bc)
                                    @php
                                        $user = $users[$bc->id] ?? null;
                                        $phoneWA = $bc->whatsapp ?: $bc->phone;
                                        $cleanWA = preg_replace('/[^0-9]/', '', $phoneWA);
                                        $phoneAndWADiff = $bc->phone && $bc->whatsapp && $bc->phone !== $bc->whatsapp;
                                    @endphp
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="py-3.5 px-4">
                                            <strong class="text-gede-700 font-bold">{{ $bc->name }}</strong>
                                            <span class="text-[10px] text-slate-400 block">{{ $bc->code }}</span>
                                            @if($bc->status !== 'active')
                                                <span class="text-[9px] bg-gede-100 text-amber-700 font-bold px-1.5 py-0.5  uppercase">{{ $bc->status }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($bc->whatsapp)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $bc->whatsapp) }}" target="_blank"
                                                   class="text-gede-600 hover:underline font-semibold flex items-center gap-1.5 text-xs">
                                                    <i class="fa-brands fa-whatsapp"></i> {{ $bc->whatsapp }}
                                                </a>
                                            @else
                                                <span class="text-slate-400 italic text-xs">-</span>
                                            @endif
                                            @if($bc->phone && $bc->phone !== $bc->whatsapp)
                                                <a href="tel:{{ $bc->phone }}"
                                                   class="text-slate-500 hover:underline text-[10px] block mt-0.5">
                                                    <i class="fa-solid fa-phone text-[9px]"></i> {{ $bc->phone }}
                                                </a>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($bc->phone_owner)
                                                <span class="font-semibold text-slate-700">{{ $bc->phone_owner }}</span>
                                            @else
                                                <span class="text-slate-400 italic">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($bc->email && $bc->is_email_active)
                                                <a href="mailto:{{ $bc->email }}" class="text-blue-600 hover:underline font-semibold">{{ $bc->email }}</a>
                                            @else
                                                <span class="text-slate-400 italic">{{ $bc->email ?: '-' }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($bc->bank_name && $bc->account_number)
                                                <div class="font-bold text-slate-700">{{ $bc->bank_name }}</div>
                                                <div class="font-mono text-xs">{{ $bc->account_number }}</div>
                                                @if($bc->account_holder)
                                                    <div class="text-[10px] text-slate-400">a.n. {{ $bc->account_holder }}</div>
                                                @endif
                                            @else
                                                <span class="text-slate-400 italic">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($user)
                                                <span class="font-mono text-xs">{{ $user->email }}</span>
                                            @else
                                                <span class="text-slate-400 italic">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4">
                                            @if($user)
                                                <form action="{{ route('basecamp.kontak.reset-password', $bc->id) }}" method="POST" class="inline" onsubmit="return confirm('Reset password untuk {{ $user->name }}? Password baru akan ditampilkan sekali.')">
                                                    @csrf
                                                    <button type="submit" class="text-amber-600 hover:text-amber-700 font-bold text-xs bg-amber-50 hover:bg-gede-100 px-3 py-1.5  transition flex items-center gap-1">
                                                        <i class="fa-solid fa-key"></i> Reset
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-slate-400 italic">-</span>
                                            @endif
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
