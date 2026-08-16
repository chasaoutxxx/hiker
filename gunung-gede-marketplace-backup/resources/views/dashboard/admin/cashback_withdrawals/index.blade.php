@extends('layouts.app')

@section('title', 'Kelola Pencairan Cashback - Admin Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="admin-layout-grid">

                <x-dashboard-sidebar sidebar="dashboard.admin.sidebar" col-class="admin-sidebar-col" />

        <div class="admin-main-col space-y-6">
            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-bold rounded-xl flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i> {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-bold rounded-xl flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i> {{ session('error') }}
                </div>
            @endif

            <div class="card bg-white p-6 border border-slate-200 shadow-sm rounded-2xl">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-black font-outfit text-gede-700">Pengajuan Pencairan Cashback</h2>
                        <p class="text-xs text-slate-500 mt-1">Kelola dan proses pengajuan pencairan saldo cashback dari pendaki ke rekening bank.</p>
                    </div>

                    <div class="flex gap-2 text-xs font-bold">
                        <a href="{{ route('admin.cashback-withdrawals.index', ['status' => 'all']) }}" 
                           class="px-3 py-2 rounded-lg border {{ $status === 'all' ? 'bg-gede-600 text-white border-gede-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                            Semua
                        </a>
                        <a href="{{ route('admin.cashback-withdrawals.index', ['status' => 'pending']) }}" 
                           class="px-3 py-2 rounded-lg border {{ $status === 'pending' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                            Pending
                        </a>
                        <a href="{{ route('admin.cashback-withdrawals.index', ['status' => 'approved']) }}" 
                           class="px-3 py-2 rounded-lg border {{ $status === 'approved' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                            Disetujui
                        </a>
                        <a href="{{ route('admin.cashback-withdrawals.index', ['status' => 'rejected']) }}" 
                           class="px-3 py-2 rounded-lg border {{ $status === 'rejected' ? 'bg-rose-600 text-white border-rose-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                            Ditolak
                        </a>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-slate-500 text-xs font-bold uppercase tracking-wider">
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Pendaki</th>
                                <th class="py-3 px-4">Bank / E-Wallet</th>
                                <th class="py-3 px-4">Nominal</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi / Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($withdrawals as $w)
                                <tr class="hover:bg-gede-50/20 transition">
                                    <td class="py-3 px-4 text-xs font-semibold text-slate-600">
                                        {{ $w->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-gede-800">{{ $w->user->name ?? 'User Hapus' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $w->user->email ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-700">{{ $w->bank_name }}</div>
                                        <div class="text-xs text-slate-600 font-mono">{{ $w->account_number }}</div>
                                        <div class="text-[11px] text-slate-400">a.n. {{ $w->account_name }}</div>
                                        @if($w->user && $w->user->bank_account)
                                            @if($w->user->bank_account === $w->account_number)
                                                <span class="inline-block mt-1 px-2 py-0.5 text-[9px] font-black uppercase bg-emerald-50 text-emerald-700 rounded border border-emerald-200">
                                                    <i class="fa-solid fa-shield-check"></i> Sesuai Rekening Profil
                                                </span>
                                            @else
                                                <span class="inline-block mt-1 px-2 py-0.5 text-[9px] font-black uppercase bg-amber-50 text-amber-700 rounded border border-amber-200">
                                                    <i class="fa-solid fa-triangle-exclamation"></i> Rekening Berbeda dari Profil
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 font-black text-emerald-700 text-base">
                                        Rp {{ number_format($w->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($w->status === 'pending')
                                            <span class="bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">
                                                PENDING
                                            </span>
                                        @elseif($w->status === 'approved')
                                            <span class="bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">
                                                DISETUJUI
                                            </span>
                                        @else
                                            <span class="bg-rose-100 text-rose-800 border border-rose-300 text-[10px] font-black px-2.5 py-1 rounded-full uppercase tracking-wider">
                                                DITOLAK
                                            </span>
                                            @if($w->rejection_reason)
                                                <div class="text-[10px] text-rose-600 mt-1 italic">{{ $w->rejection_reason }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        @if($w->status === 'pending')
                                            <div class="flex items-center gap-2 justify-end">
                                                <button type="button" onclick="openApproveModal({{ $w->id }}, '{{ $w->user->name ?? '' }}', '{{ $w->bank_name }} - {{ $w->account_number }} ({{ $w->account_name }})', 'Rp {{ number_format($w->amount, 0, ',', '.') }}')" 
                                                        class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs px-3 py-1.5 rounded-lg shadow-sm transition">
                                                    Setujui
                                                </button>
                                                <button type="button" onclick="openRejectModal({{ $w->id }}, '{{ $w->user->name ?? '' }}', 'Rp {{ number_format($w->amount, 0, ',', '.') }}')" 
                                                        class="bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-xs px-3 py-1.5 rounded-lg transition">
                                                    Tolak
                                                </button>
                                            </div>
                                        @else
                                            @if($w->proof_of_transfer)
                                                <a href="{{ asset('storage/' . $w->proof_of_transfer) }}" target="_blank" 
                                                   class="inline-flex items-center gap-1 bg-blue-50 text-blue-600 hover:bg-blue-100 font-bold text-xs px-2.5 py-1.5 rounded-lg border border-blue-200 transition">
                                                    <i class="fa-solid fa-file-invoice-dollar"></i> Bukti Transfer
                                                </a>
                                            @else
                                                <span class="text-xs text-slate-400 italic">Selesai ({{ $w->processor->name ?? 'Admin' }})</span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-400 text-sm">
                                        <i class="fa-solid fa-wallet text-3xl block mb-3 text-gray-300"></i>
                                        Belum ada data pengajuan pencairan cashback.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $withdrawals->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approve -->
<div id="approveModal" class="fixed inset-0 z-[80] hidden overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-black text-gede-800 mb-2">Setujui Pencairan Cashback</h3>
        <p class="text-xs text-slate-500 mb-4">Pastikan Anda telah mentransfer dana ke rekening pendaki sebelum menyetujui.</p>
        
        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1 text-xs mb-4">
            <div class="flex justify-between"><span class="text-slate-500 font-semibold">Pendaki:</span> <span id="approveName" class="font-bold text-slate-800"></span></div>
            <div class="flex justify-between"><span class="text-slate-500 font-semibold">Rekening:</span> <span id="approveAccount" class="font-bold text-slate-800"></span></div>
            <div class="flex justify-between"><span class="text-slate-500 font-semibold">Nominal:</span> <span id="approveAmount" class="font-black text-emerald-600"></span></div>
        </div>

        <form id="approveForm" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Unggah Bukti Transfer (Opsional)</label>
                <input type="file" name="proof_of_transfer" accept="image/*" 
                       class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-gede-50 file:text-gede-700 hover:file:bg-gede-100 border border-slate-200 rounded-lg p-1">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeApproveModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs rounded-xl shadow-sm transition">
                    Konfirmasi Transfer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reject -->
<div id="rejectModal" class="fixed inset-0 z-[80] hidden overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 border border-slate-200 shadow-xl">
        <h3 class="text-lg font-black text-rose-600 mb-2">Tolak Pencairan Cashback</h3>
        <p class="text-xs text-slate-500 mb-4">Saldo cashback yang diajukan akan otomatis dikembalikan (refund) ke akun pendaki.</p>
        
        <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-1 text-xs mb-4">
            <div class="flex justify-between"><span class="text-slate-500 font-semibold">Pendaki:</span> <span id="rejectName" class="font-bold text-slate-800"></span></div>
            <div class="flex justify-between"><span class="text-slate-500 font-semibold">Nominal:</span> <span id="rejectAmount" class="font-black text-rose-600"></span></div>
        </div>

        <form id="rejectForm" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                <textarea name="rejection_reason" required rows="3" placeholder="Contoh: Nomor rekening tidak ditemukan atau salah nama pemilik." 
                          class="w-full text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500 p-3 bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl shadow-sm transition">
                    Tolak Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openApproveModal(id, name, account, amount) {
    document.getElementById('approveName').innerText = name;
    document.getElementById('approveAccount').innerText = account;
    document.getElementById('approveAmount').innerText = amount;
    document.getElementById('approveForm').action = "/admin/cashback-withdrawals/" + id + "/approve";
    document.getElementById('approveModal').classList.remove('hidden');
}

function closeApproveModal() {
    document.getElementById('approveModal').classList.add('hidden');
}

function openRejectModal(id, name, amount) {
    document.getElementById('rejectName').innerText = name;
    document.getElementById('rejectAmount').innerText = amount;
    document.getElementById('rejectForm').action = "/admin/cashback-withdrawals/" + id + "/reject";
    document.getElementById('rejectModal').classList.remove('hidden');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.add('hidden');
}
</script>
@endsection
