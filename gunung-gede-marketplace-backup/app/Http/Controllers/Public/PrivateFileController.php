<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PrivateFileController extends Controller
{
    public function show(Request $request, string $path): Response
    {
        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        $user = $request->user();
        if (!$user) {
            abort(401, 'Unauthorized');
        }

        // Defense in depth: never allow directory traversal through this endpoint.
        if (str_contains($cleanPath, '..')) {
            abort(404);
        }

        // Determine file type and check ownership
        $isKtp = str_contains($cleanPath, 'ktp/');
        $isPaymentProof = str_contains($cleanPath, 'payment-proofs/') || str_contains($cleanPath, 'proofs/');
        $isHealthCert = str_contains($cleanPath, 'health_certs/');

        // Deny by default: this endpoint only serves the three known private
        // document types (KTP/KK, bukti transfer, surat sehat). Anything else
        // is rejected outright — never fall through to serving arbitrary files
        // from storage to any authenticated user.
        if (!$isKtp && !$isPaymentProof && !$isHealthCert) {
            abort(404, 'File tidak ditemukan.');
        }

        if ($isKtp || $isPaymentProof || $isHealthCert) {
            $hasAccess = false;

            // Check if user owns a booking member with this KTP
            if ($isKtp) {
                $hasAccess = \App\Domain\Booking\Models\BookingMember::where('ktp_path', $cleanPath)
                    ->whereHas('booking', fn($q) => $q->where('user_id', $user->id))
                    ->exists();
            }

            // Check if user owns a payment with this proof
            if ($isPaymentProof) {
                $hasAccess = \App\Domain\Payment\Models\Payment::where('proof_of_transfer', $cleanPath)
                    ->whereHas('booking', fn($q) => $q->where('user_id', $user->id))
                    ->exists();

                if (!$hasAccess) {
                    $hasAccess = \App\Domain\Payment\Models\Payment::where('proof_of_transfer', $cleanPath)
                        ->whereHas('booking', fn($q) => $q->where('basecamp_id', $user->basecamp_id ?? 0))
                        ->exists();
                }
            }

            if ($isHealthCert) {
                $hasAccess = \App\Domain\Booking\Models\BookingMember::where('health_certificate_path', $cleanPath)
                    ->whereHas('booking', fn($q) => $q->where('user_id', $user->id))
                    ->exists();
            }

            // Super admins and regular admins can access all files
            if (!$hasAccess && ($user->hasRole('super_admin') || $user->hasRole('admin') || $user->hasRole('admin_basecamp'))) {
                $hasAccess = true;
            }

            // Basecamp admin can access if the booking belongs to their basecamp
            if (!$hasAccess && $user->hasRole('admin_basecamp') && $user->basecamp_id) {
                if ($isKtp) {
                    $hasAccess = \App\Domain\Booking\Models\BookingMember::where('ktp_path', $cleanPath)
                        ->whereHas('booking', fn($q) => $q->where('basecamp_id', $user->basecamp_id))
                        ->exists();
                }
                if ($isPaymentProof) {
                    $hasAccess = \App\Domain\Payment\Models\Payment::where('proof_of_transfer', $cleanPath)
                        ->whereHas('booking', fn($q) => $q->where('basecamp_id', $user->basecamp_id))
                        ->exists();
                }
                if ($isHealthCert) {
                    $hasAccess = \App\Domain\Booking\Models\BookingMember::where('health_certificate_path', $cleanPath)
                        ->whereHas('booking', fn($q) => $q->where('basecamp_id', $user->basecamp_id))
                        ->exists();
                }
            }

            if (!$hasAccess) {
                abort(403, 'Anda tidak memiliki akses ke file ini.');
            }
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            $file = Storage::disk('public')->get($cleanPath);
            $mime = Storage::disk('public')->mimeType($cleanPath);
        } elseif (Storage::disk('local')->exists($cleanPath)) {
            $file = Storage::disk('local')->get($cleanPath);
            $mime = Storage::disk('local')->mimeType($cleanPath);
        } else {
            abort(404);
        }

        // Confirmed private documents are the only thing ever served here; the
        // content-type is pinned to safe types so a malicious upload cannot be
        // rendered as active content in the user's browser.
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];
        if ($mime && !in_array($mime, $allowedMimes, true)) {
            abort(403, 'Tipe file tidak diizinkan.');
        }

        return response($file, 200, [
            'Content-Type' => $mime ?: 'image/jpeg',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
