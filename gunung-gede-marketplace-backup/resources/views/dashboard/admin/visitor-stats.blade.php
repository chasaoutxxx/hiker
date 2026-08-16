@extends('layouts.app')

@section('title', 'Statistik Akses & Pengunjung - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">
        
        <!-- Sidebar -->
                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <!-- Main Content -->
        <div class="admin-main-col space-y-6">
            
            <!-- Header Banner -->
            <div class="card p-6 border border-slate-100 bg-white/80 backdrop-blur-sm ">
                <div class="flex items-center gap-4">
                    <span class="w-12 h-12 bg-gede-50 text-gede-600  flex items-center justify-center text-xl shrink-0">
                        <i class="fa-solid fa-chart-line"></i>
                    </span>
                    <div>
                        <h2 class="text-2xl font-black font-outfit text-gede-600 mb-0.5">Statistik Akses & Pengunjung</h2>
                        <p class="text-xs text-slate-500 font-semibold">Pantau siapa saja yang masuk dan beraktivitas di website.</p>
                    </div>
                </div>
            </div>

            <!-- GA Setup Info Card -->
            <div class="card p-5 border border-gede-200 bg-amber-50/50 ">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 bg-gede-100 text-gede-600  flex items-center justify-center shrink-0 mt-0.5">
                        <i class="fa-solid fa-chart-simple text-sm"></i>
                    </span>
                    <div class="text-xs text-gede-800">
                        <strong class="block text-sm font-black mb-1">Google Analytics</strong>
                        <p>Tracking code <strong>gtag.js</strong> sudah aktif di semua halaman. Data otomatis masuk ke akun GA <code class="bg-gede-100 px-1 ">G-J8KM1C068L</code>. Login ke <a href="https://analytics.google.com" target="_blank" class="underline font-bold">analytics.google.com</a> untuk lihat laporan lengkap.</p>
                    </div>
                </div>
            </div>

            <!-- Internal Stats Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="card p-5 border border-slate-100 bg-white/70 hover:shadow-md transition duration-300 ">
                    <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block mb-1">Total Login (Semua)</span>
                    <strong class="text-2xl font-black text-gede-600 block leading-none mb-1">{{ number_format($totalLogins) }}</strong>
                    <span class="text-[10px] text-slate-500 font-semibold block">Dalam database</span>
                </div>
                <div class="card p-5 border border-gray-150 bg-gede-50/20 hover:shadow-md transition duration-300 ">
                    <span class="text-[9px] font-black uppercase tracking-wider text-gede-700/60 block mb-1">Login Hari Ini</span>
                    <strong class="text-2xl font-black text-gede-700 block leading-none mb-1">{{ number_format($loginsToday) }}</strong>
                    <span class="text-[10px] text-gede-600 font-bold block">Aktivitas aktif</span>
                </div>
                <div class="card p-5 border border-slate-100 bg-white/70 hover:shadow-md transition duration-300 ">
                    <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block mb-1">Daftar Baru Hari Ini</span>
                    <strong class="text-2xl font-black text-orange-600 block leading-none mb-1">{{ number_format($registersToday) }}</strong>
                    <span class="text-[10px] text-slate-500 font-semibold block">Pendaki baru</span>
                </div>
                <div class="card p-5 border border-slate-100 bg-white/70 hover:shadow-md transition duration-300 ">
                    <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block mb-1">Total Registrasi</span>
                    <strong class="text-2xl font-black text-gede-600 block leading-none mb-1">{{ number_format($totalRegisters) }}</strong>
                    <span class="text-[10px] text-slate-500 font-semibold block">Akun terdaftar</span>
                </div>
            </div>

            <!-- Detailed Access Section -->
            <div class="page-detail-grid">
                
                <!-- Left: Recent Logins Table (2/3 width) -->
                <div class="page-detail-main space-y-4">
                    <div class="card border border-slate-100 bg-white  overflow-hidden shadow-sm">
                        <div class="p-5 border-b border-slate-100">
                            <h3 class="text-sm font-bold font-outfit text-gede-600 flex items-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left text-orange-500"></i> Log Login Pengguna Terbaru
                            </h3>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-gray-150 text-[10px] text-slate-400 font-bold uppercase bg-slate-50/50">
                                        <th class="py-3 px-4">Waktu</th>
                                        <th class="py-3 px-4">Pengguna</th>
                                        <th class="py-3 px-4">Role</th>
                                        <th class="py-3 px-4">IP & Browser</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-slate-500">
                                    @forelse($recentLogins as $login)
                                        <tr class="hover:bg-slate-50/30 transition">
                                            <td class="py-3 px-4 whitespace-nowrap font-medium">
                                                {{ $login->created_at->format('d M Y H:i:s') }}
                                            </td>
                                            <td class="py-3 px-4 font-semibold text-slate-700">
                                                @if($login->causer)
                                                    <div class="font-bold text-xs text-gede-700">{{ $login->causer->name }}</div>
                                                    <div class="text-[10px] text-slate-400 font-mono">{{ $login->causer->email }}</div>
                                                @else
                                                    <span class="text-slate-400 italic">User Terhapus</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                @if($login->causer && $login->causer->role)
                                                    <span class="px-2 py-0.5  text-[9px] font-bold uppercase tracking-wider
                                                        {{ $login->causer->hasRole('super_admin') ? 'bg-rose-50 text-rose-700 border border-rose-100' : 
                                                           ($login->causer->hasRole('admin_basecamp') ? 'bg-orange-50 text-orange-700 border border-orange-100' : 'bg-gede-50 text-gede-700 border border-gede-100') }}">
                                                        {{ str_replace('_', ' ', $login->causer->role->name) }}
                                                    </span>
                                                @else
                                                    <span class="text-gray-300">-</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-4">
                                                <div class="font-mono text-[10px] text-slate-600 font-semibold">{{ $login->getExtraProperty('ip') ?? '-' }}</div>
                                                <div class="text-[9px] text-slate-400 line-clamp-1 truncate" title="{{ $login->getExtraProperty('user_agent') }}">
                                                    {{ $login->getExtraProperty('user_agent') ?? '-' }}
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-8 text-center text-gray-450 italic">Belum ada riwayat masuk pengguna dalam database log.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="p-4 border-t border-slate-100 bg-slate-50/20">
                            {{ $recentLogins->links() }}
                        </div>
                    </div>
                </div>

                <!-- Right: Most Active Users (1/3 width) -->
                <div class="page-detail-aside space-y-4">
                    <div class="card border border-slate-100 bg-white  overflow-hidden shadow-sm">
                        <div class="p-5 border-b border-slate-100 bg-gede-50/10">
                            <h3 class="text-sm font-bold font-outfit text-gede-600 flex items-center gap-2">
                                <i class="fa-solid fa-crown text-amber-500"></i> Pengguna Paling Aktif
                            </h3>
                        </div>
                        
                        <div class="p-3 divide-y divide-gray-100">
                            @forelse($mostActive as $active)
                                <div class="py-3 px-2 flex items-center justify-between gap-2 hover:bg-slate-50/50  transition">
                                    <div class="min-w-0">
                                        @if($active->causer)
                                            <h4 class="font-bold text-xs text-slate-700 truncate mb-0.5">{{ $active->causer->name }}</h4>
                                            <p class="text-[10px] text-slate-400 truncate">{{ $active->causer->email }}</p>
                                            @if($active->causer->role)
                                                <span class="text-[10px] font-bold text-gede-700 uppercase tracking-wide bg-gede-50 px-1.5 py-0.5  border border-gede-100/50">
                                                    {{ str_replace('_', ' ', $active->causer->role->name) }}
                                                </span>
                                            @endif
                                        @else
                                            <h4 class="font-bold text-xs text-gray-455 italic">User Terhapus</h4>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="bg-gede-50 text-gede-700  px-2.5 py-1 text-center">
                                            <span class="text-xs font-black block leading-none">{{ $active->login_count }}</span>
                                            <span class="text-[10px] font-semibold block uppercase tracking-wider text-gede-500">Login</span>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="py-8 text-center text-gray-455 text-xs italic">Belum ada statistik login pengguna.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>
@endsection