<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Domain\Cashback\Models\CashbackWithdrawal;
use App\Domain\Cashback\Models\UserCashback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminCashbackWithdrawalController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = CashbackWithdrawal::with(['user', 'processor'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $withdrawals = $query->paginate(20);

        return view('dashboard.admin.cashback_withdrawals.index', compact('withdrawals', 'status'));
    }

    public function approve(Request $request, $id)
    {
        $withdrawal = CashbackWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $request->validate([
            'proof_of_transfer' => 'nullable|image|max:3072',
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_of_transfer')) {
            $proofPath = $request->file('proof_of_transfer')->store('withdrawals', 'public');
        }

        $withdrawal->update([
            'status' => 'approved',
            'proof_of_transfer' => $proofPath ?? $withdrawal->proof_of_transfer,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        // Balance was already deducted when withdrawal was requested (pending).
        // No need to deduct it again here.

        \App\Helpers\NotificationHelper::cashbackWithdrawalApproved(
            $withdrawal->user, 
            (int) $withdrawal->amount, 
            $withdrawal->bank_name, 
            $withdrawal->account_number
        );

        return back()->with('success', 'Pengajuan pencairan cashback berhasil disetujui!');
    }

    public function reject(Request $request, $id)
    {
        $withdrawal = CashbackWithdrawal::findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:255',
        ]);

        $withdrawal->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'processed_by' => auth()->id(),
            'processed_at' => now(),
        ]);

        // Since balance was deducted on request (pending), we MUST refund it now.
        UserCashback::create([
            'user_id' => $withdrawal->user_id,
            'amount' => $withdrawal->amount,
            'type' => 'earn',
            'description' => "Pengembalian Dana Pencairan Ditolak: {$request->rejection_reason}",
        ]);

        \App\Helpers\NotificationHelper::cashbackWithdrawalRejected(
            $withdrawal->user, 
            (int) $withdrawal->amount, 
            $request->rejection_reason
        );

        return back()->with('success', 'Pengajuan pencairan cashback ditolak.');
    }
}
