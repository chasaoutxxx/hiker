<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\ApiController;
use App\Domain\Rental\Models\RentalOrder;
use App\Domain\Rental\Models\RentalOrderItem;
use App\Domain\Admin\Models\AdminRentalAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RentalApiController extends ApiController
{
    public function index()
    {
        $assets = AdminRentalAsset::where('is_active', true)->get();
        return $this->successResponse($assets, 'Rental assets retrieved');
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'asset_id' => 'required|exists:admin_rental_assets,id',
            'quantity' => 'required|integer|min:1',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $asset = AdminRentalAsset::lockForUpdate()->findOrFail($request->asset_id);

        if ($asset->stock < $request->quantity) {
            return $this->errorResponse('Stok tidak mencukupi', 400);
        }

        $days = now()->parse($request->start_date)->diffInDays(now()->parse($request->end_date)) + 1;
        $subtotal = $asset->price_per_day * $request->quantity * $days;

        $ppnActive = \App\Domain\Settings\Models\Setting::getValue('rental_ppn_active', '0');
        $ppnPercent = (int) \App\Domain\Settings\Models\Setting::getValue('rental_ppn_percent', '11');
        $ppnAmount = $ppnActive === '1' ? ($subtotal * $ppnPercent / 100) : 0;
        $grandTotal = $subtotal + $ppnAmount;

        DB::beginTransaction();
        try {
            $asset->decrement('stock', $request->quantity);

            $order = RentalOrder::create([
                'user_id' => $user->id,
                'total_amount' => $subtotal,
                'ppn_amount' => $ppnAmount,
                'grand_total' => $grandTotal,
                'status' => 'pending',
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'notes' => $request->notes,
            ]);

            RentalOrderItem::create([
                'rental_order_id' => $order->id,
                'admin_rental_asset_id' => $asset->id,
                'quantity' => $request->quantity,
                'price_per_day' => $asset->price_per_day,
                'duration_days' => $days,
                'subtotal' => $subtotal,
            ]);

            DB::commit();
            return $this->successResponse($order->load('items.asset'), 'Rental order created', 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->errorResponse('Gagal membuat pesanan rental: ' . $e->getMessage(), 500);
        }
    }

    public function uploadProof($uuid, Request $request)
    {
        $request->validate([
            'payment_proof' => 'required|image|max:5120',
        ]);

        $order = RentalOrder::where('uuid', $uuid)->where('user_id', $request->user()->id)->firstOrFail();
        $path = $request->file('payment_proof')->store('rental-proofs', 'public');
        $order->update(['proof_of_transfer' => $path, 'status' => 'paid', 'paid_at' => now()]);

        return $this->successResponse($order, 'Bukti pembayaran rental berhasil diupload');
    }
}
