<?php

namespace App\Http\Controllers\Api;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payment\Models\Payment;
use App\Domain\Settings\Models\Setting;
use App\Services\IpaymuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;

class PaymentController extends ApiController
{
    protected IpaymuService $ipaymuService;

    public function __construct(IpaymuService $ipaymuService)
    {
        $this->ipaymuService = $ipaymuService;
    }

    #[OA\Get(
        path: '/api/v1/payment-settings',
        summary: 'Get payment method settings (public)',
        tags: ['Payments'],
        responses: [
            new OA\Response(response: 200, description: 'Payment settings'),
        ],
    )]
    public function settings(): JsonResponse
    {
        $keys = [
            'payment_bca_active', 'payment_bca_number', 'payment_bca_name', 'payment_bca_logo',
            'payment_dana_active', 'payment_dana_number', 'payment_dana_name', 'payment_dana_logo',
            'payment_gopay_active', 'payment_gopay_number', 'payment_gopay_name', 'payment_gopay_logo',
            'payment_qris_active', 'payment_qris_image', 'payment_qris_name', 'payment_qris_number',
            'payment_deadline_hours',
            'ipaymu_active', 'ipaymu_is_production', 'ipaymu_sandbox_va', 'ipaymu_production_va',
        ];
        $settings = Setting::whereIn('key', $keys)->get()->keyBy('key')->map(fn($s) => $s->value);
        $methods = [];

        // BCA
        if (($settings['payment_bca_active'] ?? '1') == '1') {
            $methods[] = [
                'type' => 'bca',
                'label' => 'BCA Virtual Account',
                'network' => 'BCA Mobile / KlikBCA / ATM BCA',
                'number' => $settings['payment_bca_number'] ?? '',
                'name' => $settings['payment_bca_name'] ?? '',
                'logo_url' => $settings['payment_bca_logo'] ?? null,
            ];
        }

        // DANA
        if (($settings['payment_dana_active'] ?? '1') == '1') {
            $methods[] = [
                'type' => 'dana',
                'label' => 'DANA E-Wallet',
                'network' => 'Transfer via Aplikasi DANA',
                'number' => $settings['payment_dana_number'] ?? '',
                'name' => $settings['payment_dana_name'] ?? '',
                'logo_url' => $settings['payment_dana_logo'] ?? null,
            ];
        }

        // GoPay / QRIS
        if (($settings['payment_gopay_active'] ?? '1') == '1') {
            $methods[] = [
                'type' => 'gopay',
                'label' => 'GoPay / QRIS',
                'network' => 'GoPay, OVO, DANA, LinkAja',
                'number' => $settings['payment_gopay_number'] ?? '',
                'name' => $settings['payment_gopay_name'] ?? '',
                'logo_url' => $settings['payment_gopay_logo'] ?? null,
            ];
        }

        // QRIS Statis (manual scan + upload bukti)
        if (($settings['payment_qris_active'] ?? '0') == '1') {
            $methods[] = [
                'type' => 'qris',
                'label' => 'QRIS (Statis)',
                'network' => 'Scan QRIS via GoPay, OVO, DANA, LinkAja, ShopeePay, dst.',
                'number' => $settings['payment_qris_number'] ?? '',
                'name' => $settings['payment_qris_name'] ?? '',
                'qris_image_url' => $this->qrisImageUrl($settings['payment_qris_image'] ?? ''),
            ];
        }

        // iPaymu Payment Gateway
        $ipaymuActive = Setting::getValue('ipaymu_active', '0') === '1';
        $ipaymuService = app(\App\Services\IpaymuService::class);
        $ipaymuConfigured = $ipaymuService->isConfigured();
        $ipaymuIsProduction = $ipaymuService->isProduction();

        if ($ipaymuActive && $ipaymuConfigured) {
            $methods[] = [
                'type' => 'ipaymu',
                'label' => 'iPaymu Payment Gateway',
                'network' => 'QRIS, Virtual Account, Credit Card, Direct Debit',
                'number' => '',
                'name' => '',
            ];
        }

        return $this->successResponse([
            'methods' => $methods,
            'payment_deadline_hours' => (int) ($settings['payment_deadline_hours'] ?? 1),
            'ipaymu' => [
                'active' => $ipaymuActive && $ipaymuConfigured,
                'va' => $ipaymuService->getVa(),
                'is_production' => $ipaymuIsProduction,
            ],
        ], 'Payment settings retrieved');
    }

    #[OA\Get(
        path: '/api/v1/payments/{uuid}',
        summary: 'Get payment details',
        security: [['bearerAuth' => []]],
        tags: ['Payments'],
        responses: [
            new OA\Response(response: 200, description: 'Payment details'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Payment not found'),
        ],
    )]
    public function show(string $uuid, Request $request): JsonResponse
    {
        $payment = Payment::with('booking')->where('uuid', $uuid);
        if (!$request->user()->isSuperAdmin()) {
            $payment->whereHas('booking', fn($q) => $q->where('user_id', $request->user()->id));
        }
        $payment = $payment->first();

        if (!$payment) {
            return $this->errorResponse('Payment not found', 404);
        }

        $data = $payment->toArray();
        $data['sync'] = null;

        return $this->successResponse($data, 'Payment retrieved');
    }

    #[OA\Post(
        path: '/api/v1/payments/{uuid}/upload-proof',
        summary: 'Upload payment proof (transfer receipt)',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(properties: [
                    new OA\Property(property: 'proof_of_transfer', type: 'string', format: 'binary'),
                ])
            )
        ),
        tags: ['Payments'],
        responses: [
            new OA\Response(response: 200, description: 'Proof uploaded'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Payment not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function uploadProof(string $uuid, Request $request): JsonResponse
    {
        $request->validate([
            'proof_of_transfer' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'payment_method' => ['nullable', 'string', 'in:bca,dana,gopay,qris,bank_transfer,manual'],
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($uuid, $request) {
            // Lock the payment row to prevent concurrent uploads / status races.
            $payment = Payment::where('uuid', $uuid)
                ->whereHas('booking', fn($q) => $q->where('user_id', $request->user()->id))
                ->lockForUpdate()
                ->first();

            if (!$payment) {
                return $this->errorResponse('Payment not found', 404);
            }

            $booking = $payment->booking()->lockForUpdate()->first();

            if (!$booking || !in_array($booking->status, ['pending', 'menunggu_konfirmasi'])) {
                return $this->errorResponse('Booking status tidak valid untuk upload bukti bayar', 400);
            }

            if ($payment->status === 'paid' || $payment->status === 'success') {
                return $this->errorResponse('Pembayaran sudah dikonfirmasi', 400);
            }

            if ($payment->proof_of_transfer) {
                return $this->errorResponse('Bukti pembayaran sudah pernah diupload. Silakan tunggu konfirmasi admin.', 400);
            }

            if (in_array($payment->payment_gateway, ['ipaymu'])) {
                return $this->errorResponse('Gunakan tautan pembayaran online untuk metode ini.', 400);
            }

            try {
                $path = \App\Helpers\ImageHelper::uploadWebp($request->file('proof_of_transfer'), 'payment-proofs', disk: 'public');
            } catch (\Exception $e) {
                \Log::error('Payment proof upload failed: ' . $e->getMessage());
                return $this->errorResponse('Gagal memproses gambar bukti bayar. Silakan coba lagi.', 500);
            }

            // Cancel any other online gateway attempts for this booking
            $booking->payments()
                ->where('id', '!=', $payment->id)
                ->whereIn('payment_gateway', ['ipaymu'])
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            $payment->update([
                'proof_of_transfer' => $path,
                'status' => 'pending',
                'payment_method' => $request->input('payment_method', 'manual'),
                'payment_gateway' => 'manual_transfer',
            ]);

            $booking->update(['status' => 'menunggu_konfirmasi']);

            // Trigger notification that proof was uploaded
            \App\Jobs\SendNotificationJob::dispatchAfterResponse('payment_uploaded', $booking);

            return $this->successResponse([
                'payment' => $payment->fresh(),
                'proof_url' => url('storage/' . ltrim($path, '/')),
            ], 'Bukti pembayaran berhasil diupload');
        });
    }

    #[OA\Post(
        path: '/api/v1/payments/{uuid}/simulate',
        summary: 'Simulate payment confirmation (for demo)',
        security: [['bearerAuth' => []]],
        tags: ['Payments'],
        responses: [
            new OA\Response(response: 200, description: 'Payment simulated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Payment not found'),
        ],
    )]
    public function simulate(string $uuid, Request $request): JsonResponse
    {
        if (app()->environment('production')) {
            return $this->errorResponse('Simulasi hanya tersedia di lingkungan development.', 403);
        }

        $payment = Payment::where('uuid', $uuid);
        if (!$request->user()->isSuperAdmin()) {
            $payment->whereHas('booking', fn($q) => $q->where('user_id', $request->user()->id));
        }
        $payment = $payment->first();

        if (!$payment) {
            return $this->errorResponse('Payment not found', 404);
        }

        if ($payment->status === 'paid' || $payment->status === 'success') {
            return $this->errorResponse('Pembayaran sudah dikonfirmasi sebelumnya', 400);
        }

        $booking = $payment->booking;

        \Illuminate\Support\Facades\DB::transaction(function () use ($payment, $booking) {
            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $booking->update(['status' => 'lunas']);

            if (!$booking->tickets()->where('status', 'active')->exists()) {
                foreach ($booking->members as $member) {
                    $booking->tickets()->create([
                        'uuid' => (string) \Illuminate\Support\Str::uuid(),
                        'ticket_code' => \App\Domain\Settings\Models\Setting::getValue('prefix_ticket', 'TKT-') . strtoupper(\Illuminate\Support\Str::random(8)),
                        'status' => 'active',
                        'booking_member_id' => $member->id,
                    ]);
                }
            }

            if (!\App\Domain\Finance\Models\BasecampRevenue::where('booking_id', $booking->id)->exists()) {
                \App\Domain\Finance\Models\BasecampRevenue::create([
                    'basecamp_id' => $booking->basecamp_id,
                    'booking_id' => $booking->id,
                    'amount' => \App\Helpers\BookingHelper::basecampRevenueAmount($booking),
                    'recorded_at' => now(),
                ]);
            }

            // Award cashback + referral bonus (matches web/basecamp confirm)
            \App\Helpers\BookingHelper::awardRewards($booking);
        });

        return $this->successResponse($payment->fresh(), 'Payment confirmed');
    }

    #[OA\Post(
        path: '/api/v1/payments/{uuid}/ipaymu/checkout',
        summary: 'Create iPaymu payment checkout URL for a booking',
        security: [['bearerAuth' => []]],
        tags: ['Payments'],
        responses: [
            new OA\Response(response: 200, description: 'Checkout URL created'),
            new OA\Response(response: 400, description: 'Payment already paid / iPaymu inactive'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Payment not found'),
        ],
    )]
    public function ipaymuCheckout(string $uuid, Request $request): JsonResponse
    {
        $booking = Booking::where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if (!in_array($booking->status, ['pending', 'menunggu_konfirmasi'])) {
            return $this->errorResponse('Booking tidak dapat dibayar karena statusnya sudah berubah.', 400);
        }

        $ipaymuActive = Setting::getValue('ipaymu_active', '0') === '1' &&
            $this->ipaymuService->isConfigured();

        if (!$ipaymuActive) {
            return $this->errorResponse('Metode pembayaran online (iPaymu) sedang tidak aktif.', 400);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($booking, $request) {
            // Lock the booking so concurrent checkouts cannot both create a payment.
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
            if (!$locked) {
                return $this->errorResponse('Booking not found', 404);
            }
            $booking = $locked;

            if (!in_array($booking->status, ['pending', 'menunggu_konfirmasi'])) {
                return $this->errorResponse('Booking tidak dapat dibayar karena statusnya sudah berubah.', 400);
            }

            $successPayment = $booking->payments()
                ->whereIn('status', ['paid', 'success'])
                ->lockForUpdate()
                ->first();

            if ($successPayment) {
                return $this->errorResponse('Pembayaran untuk booking ini sudah berhasil.', 400);
            }

            $manualPayment = $booking->payments()
                ->where('payment_gateway', 'manual_transfer')
                ->where('status', 'pending')
                ->whereNotNull('proof_of_transfer')
                ->where('proof_of_transfer', '!=', '')
                ->lockForUpdate()
                ->first();

            if ($manualPayment) {
                return $this->errorResponse('Sudah ada pembayaran manual yang menunggu konfirmasi. Silakan tunggu atau hubungi admin.', 400);
            }

            $existingPayment = $booking->payments()
                ->where('payment_gateway', 'ipaymu')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($existingPayment && $existingPayment->expired_at && $existingPayment->expired_at->isFuture()) {
                if (!empty($existingPayment->payment_details['payment_url'])) {
                    return $this->successResponse([
                        'payment_uuid' => $existingPayment->uuid,
                        'payment_url' => $existingPayment->payment_details['payment_url'],
                        'ipaymu_invoice' => $existingPayment->transaction_id,
                    ], 'Checkout iPaymu berhasil');
                }
            }

            if ($existingPayment) {
                $existingPayment->update(['status' => 'cancelled']);
            }

            $ipaymuAttempts = $booking->payments()
                ->where('payment_gateway', 'ipaymu')
                ->count();
            $invoiceNumber = $ipaymuAttempts === 0
                ? $booking->booking_code
                : $booking->booking_code . '-IPM-' . ($ipaymuAttempts + 1);

            $result = $this->ipaymuService->createRedirectPayment($booking, $invoiceNumber);

            if (!$result['success'] || empty($result['url'])) {
                return $this->errorResponse($result['message'] ?? 'Gagal mendapatkan tautan pembayaran dari iPaymu. Pastikan pengaturan API valid.', 500);
            }

            $deadlineHours = max(1, (int) Setting::getValue('payment_deadline_hours', 1));

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'payment_method' => 'ipaymu_redirect',
                'payment_gateway' => 'ipaymu',
                'transaction_id' => $invoiceNumber,
                'amount' => $booking->total_amount,
                'status' => 'pending',
                'payment_details' => [
                    'payment_url' => $result['url'],
                    'session_id' => $result['session_id'] ?? null,
                    'reference_id' => $invoiceNumber,
                    'response' => $result,
                ],
                'expired_at' => now()->addHours($deadlineHours),
                'created_by' => $request->user()->id,
            ]);

            $booking->payments()
                ->where('id', '!=', $payment->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            return $this->successResponse([
                'payment_uuid' => $payment->uuid,
                'payment_url' => $result['url'],
                'ipaymu_invoice' => $invoiceNumber,
            ], 'Checkout iPaymu berhasil');
        });
    }

    /**
     * Build a public URL for the static QRIS image setting (public disk path like "settings/qris/x.webp").
     */
    protected function qrisImageUrl(string $path): ?string
    {
        if (empty($path)) return null;
        return \App\Helpers\ImageHelper::getUrl($path);
    }
}