<?php

namespace App\Http\Controllers\Api;

use App\Domain\Booking\Models\Booking;
use App\Services\CertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CertificateController extends ApiController
{
    protected $certificateService;

    public function __construct(CertificateService $certificateService)
    {
        $this->certificateService = $certificateService;
    }

    public function show(Request $request, $bookingUuid)
    {
        if (!$this->certificateService->isEnabled()) {
            return $this->errorResponse('Fitur sertifikat pendakian sedang dinonaktifkan oleh admin', 403);
        }

        $user = $request->user();

        $booking = Booking::with(['basecamp.trail', 'package', 'members', 'user'])
            ->where('uuid', $bookingUuid)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Pemesanan tidak ditemukan', 404);
        }

        if ($booking->user_id !== $user->id) {
            return $this->errorResponse('Anda tidak memiliki akses ke sertifikat ini', 403);
        }

        if (!in_array($booking->status, ['checked_in', 'completed'])) {
            return $this->errorResponse('Sertifikat hanya tersedia setelah check-in', 400);
        }

        $cert = $this->certificateService->generateCertData($booking, $user);

        return $this->successResponse($cert, 'Certificate retrieved');
    }

    public function downloadPdf(Request $request, $bookingUuid)
    {
        if (!$this->certificateService->isEnabled()) {
            return $this->errorResponse('Fitur sertifikat pendakian sedang dinonaktifkan oleh admin', 403);
        }

        $user = $request->user();

        $booking = Booking::with(['basecamp.trail', 'package', 'members', 'user'])
            ->where('uuid', $bookingUuid)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Pemesanan tidak ditemukan', 404);
        }

        if ($booking->user_id !== $user->id) {
            return $this->errorResponse('Anda tidak memiliki akses ke sertifikat ini', 403);
        }

        if (!in_array($booking->status, ['checked_in', 'completed'])) {
            return $this->errorResponse('Sertifikat hanya tersedia setelah check-in', 400);
        }

        $cert = $this->certificateService->generateCertData($booking, $user);
        $qrBase64 = $this->certificateService->generateQrBase64($cert['verification_url']);

        $pdf = Pdf::loadView('dashboard.user.certificate-pdf', compact('cert', 'qrBase64'));
        $filename = 'sertifikat-' . str_replace('/', '-', $cert['certificate_number']) . '.pdf';

        return $pdf->download($filename);
    }

    public function verify($hash)
    {
        if (!$this->certificateService->isEnabled()) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur verifikasi sertifikat dinonaktifkan oleh admin',
                'data' => [
                    'is_valid' => false,
                ],
            ], 403);
        }

        $booking = $this->certificateService->findBookingByHash($hash);

        if (!$booking || !in_array($booking->status, ['checked_in', 'completed'])) {
            return response()->json([
                'success' => false,
                'message' => 'Sertifikat tidak ditemukan atau tidak valid',
                'data' => [
                    'is_valid' => false,
                    'verification_hash' => $hash,
                ],
            ], 200);
        }

        $cert = $this->certificateService->generateCertData($booking, $booking->user);

        return response()->json([
            'success' => true,
            'message' => 'Sertifikat Pendakian Digital Asli & Terverifikasi',
            'data' => [
                'is_valid' => true,
                'verification_hash' => $hash,
                'certificate_number' => $cert['certificate_number'],
                'hiker_name' => $cert['hiker_name'],
                'trail_name' => $cert['trail_name'],
                'summit_date' => $cert['summit_date'],
                'group_size' => $cert['group_size'],
                'verifier' => 'Sistem Resmi Gede Booking & Balai Besar TNGGP',
                'verified_at' => now()->toDateTimeString(),
            ],
        ]);
    }
}
