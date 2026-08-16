@extends('layouts.app')

@section('title', 'Kelola FAQ - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- FAQs Content -->
        <div class="admin-main-col">
            <div class="card">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-black font-outfit text-gede-600">Kelola FAQ (Pertanyaan Umum)</h2>
                    <a href="{{ route('admin.faqs.create') }}" class="bg-gede-600 hover:bg-gede-500 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Tambah FAQ
                    </a>
                </div>

                <div class="space-y-4">
                    @foreach($faqs as $faq)
                        <div class="border border-gray-150 p-6  bg-gede-50/10 flex justify-between items-start gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center space-x-2">
                                    <span class="bg-gede-100 text-gede-600 text-[10px] font-extrabold px-2.5 py-0.5  uppercase">
                                        {{ $faq->category }}
                                    </span>
                                    @if($faq->is_active)
                                        <span class="bg-gede-100 text-gede-800 text-[9px] font-bold px-2 py-0.5 ">AKTIF</span>
                                    @else
                                        <span class="bg-slate-100 text-slate-500 text-[9px] font-bold px-2 py-0.5 ">NONAKTIF</span>
                                    @endif
                                </div>
                                <h3 class="font-bold text-gede-700 text-base">Q: {{ $faq->question }}</h3>
                                <p class="text-slate-500 text-xs leading-relaxed">
                                    A: {{ $faq->answer }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2 min-w-[120px] justify-end">
                                <a href="{{ route('admin.faqs.edit', $faq->id) }}" class="bg-blue-100 hover:bg-blue-200 text-blue-700 font-bold text-xs px-2.5 py-1.5  transition">
                                    Edit
                                </a>
                                <form action="{{ route('admin.faqs.delete', $faq->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus FAQ ini?')">
                                    @csrf
                                    <button type="submit" class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-2.5 py-1.5  transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
