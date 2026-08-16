@extends('layouts.app')

@section('title', 'Referral Saya - Gede Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="dash-layout-grid">
                <x-dashboard-sidebar sidebar="dashboard.user.sidebar" col-class="dash-sidebar-col" />
        <div class="dash-main-col space-y-6">
            <h1 class="text-2xl font-black font-outfit text-gede-700">Program Referral</h1>

            <!-- Referral Code Card -->
            <div class="bg-gradient-to-r from-gede-600 to-teal-700 rounded-2xl p-6 text-white shadow-lg">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-gede-200 text-xs font-bold uppercase tracking-wider">Kode Referral Kamu</p>
                        <p class="text-3xl font-black font-mono tracking-widest mt-1">{{ $user->referral_code ?? 'BELUM ADA' }}</p>
                        <p class="text-gede-200 text-xs mt-2">Bagikan kode ini ke teman untuk dapatkan bonus!</p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="copyReferralCode()" class="px-5 py-2.5 bg-white/20 hover:bg-white/30 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                            <i class="fa-regular fa-copy"></i> Salin Kode
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Kode Referral</span>
                    <strong class="text-lg font-black text-slate-800 block mt-1">{{ $user->referral_code ?? '-' }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Teman Diajak</span>
                    <strong class="text-lg font-black text-slate-800 block mt-1">{{ $downlines->total() }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Bonus Diterima</span>
                    <strong class="text-lg font-black text-emerald-600 block mt-1">Rp {{ number_format($totalEarned, 0, ',', '.') }}</strong>
                </div>
                <div class="bg-white rounded-xl border border-slate-100 p-4 shadow-sm">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Link Referral</span>
                    <strong class="text-xs font-mono text-gede-600 block mt-1 truncate">{{ $referralUrl }}</strong>
                </div>
            </div>

            <!-- Share Buttons -->
            <div class="bg-white rounded-xl border border-slate-100 p-5 shadow-sm">
                <h3 class="text-sm font-bold text-slate-700 mb-4">Bagikan Kode Referral</h3>
                <div class="flex flex-wrap gap-3">
                    <a href="https://wa.me/?text={{ urlencode('Dapatkan diskon pendakian! Gunakan kode referral saya: ' . $user->referral_code . ' di ' . $referralUrl) }}" target="_blank" class="px-4 py-2.5 bg-green-500 hover:bg-green-600 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($referralUrl) }}" target="_blank" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-2">
                        <i class="fa-brands fa-facebook"></i> Facebook
                    </a>
                    <button onclick="navigator.clipboard.writeText('{{ $referralUrl }}'); showToast('Link referral disalin! Silakan bagikan ke Story atau Bio Instagram kamu.');" class="px-4 py-2.5 bg-gradient-to-tr from-[#f9ce34] via-[#ee2a7b] to-[#6228d7] hover:opacity-90 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer border-0">
                        <i class="fa-brands fa-instagram text-sm"></i> Instagram
                    </button>
                </div>
            </div>

            <!-- Referred Friends -->
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-700">Teman yang Diajak</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] text-slate-500 uppercase font-bold">
                                <th class="text-left py-3 px-4">Nama</th>
                                <th class="text-left py-3 px-4">Email</th>
                                <th class="text-left py-3 px-4">Tanggal Daftar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($downlines as $dl)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 font-medium text-slate-700">{{ $dl->name }}</td>
                                <td class="py-3 px-4 text-slate-500">{{ $dl->email ?? $dl->phone ?? '-' }}</td>
                                <td class="py-3 px-4 text-slate-500">{{ $dl->created_at->format('d M Y') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="py-8 text-center text-slate-400">Belum ada teman yang diajak. Bagikan kode referral kamu!</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($downlines->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $downlines->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function showToast(message) {
    const existing = document.getElementById('referral-toast');
    if (existing) { existing.remove(); }

    const toast = document.createElement('div');
    toast.id = 'referral-toast';
    toast.className = 'fixed bottom-10 left-1/2 transform -translate-x-1/2 bg-slate-900/95 text-white text-xs px-4 py-3 rounded-xl shadow-lg z-[99] transition-all duration-300 opacity-0 flex items-center gap-2 font-sans';
    toast.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-400"></i> ' + message;
    document.body.appendChild(toast);
    
    setTimeout(() => { toast.style.opacity = '1'; }, 10);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

function copyReferralCode() {
    const code = '{{ $user->referral_code }}';
    navigator.clipboard.writeText(code).then(() => {
        showToast('Kode referral berhasil disalin!');
    });
}
</script>
@endsection
