<?php

namespace App\Http\Controllers\Api;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Illuminate\Support\Facades\URL;
use Barryvdh\DomPDF\Facade\Pdf;

class TicketController extends ApiController
{
    #[OA\Get(
        path: '/api/v1/tickets/{uuid}',
        summary: 'Get ticket details',
        security: [['bearerAuth' => []]],
        tags: ['Tickets'],
        responses: [
            new OA\Response(response: 200, description: 'Ticket details'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Ticket not found'),
        ],
    )]
    public function show(string $uuid, Request $request): JsonResponse
    {
        $ticket = Ticket::where('uuid', $uuid)
            ->whereHas('booking', fn($q) => $q->where('user_id', $request->user()->id))
            ->with(['booking.basecamp', 'member'])
            ->first();

        if (!$ticket) {
            $ticket = Ticket::whereHas('booking', fn($q) => $q->where('uuid', $uuid)->where('user_id', $request->user()->id))
                ->with(['booking.basecamp', 'member'])
                ->first();
        }

        if (!$ticket) {
            return $this->successResponse([
                'exists' => false,
                'message' => 'Tiket belum tersedia. Booking harus dikonfirmasi admin terlebih dahulu.',
            ], 'Ticket not found');
        }

        $data = $ticket->toArray();
        $data['exists'] = true;

        return $this->successResponse($data, 'Ticket retrieved');
    }

    #[OA\Get(
        path: '/api/v1/tickets/{uuid}/pdf',
        summary: 'Download ticket PDF',
        security: [['bearerAuth' => []]],
        tags: ['Tickets'],
        responses: [
            new OA\Response(response: 200, description: 'PDF file'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Ticket not found'),
        ],
    )]
    public function pdf(string $uuid, Request $request): JsonResponse
    {
        $ticket = Ticket::where('uuid', $uuid)
            ->whereHas('booking', fn($q) => $q->where('user_id', $request->user()->id))
            ->first();

        if (!$ticket) {
            $ticket = Ticket::whereHas('booking', fn($q) => $q->where('uuid', $uuid)->where('user_id', $request->user()->id))
                ->first();
        }

        if (!$ticket) {
            return $this->successResponse([
                'exists' => false,
                'message' => 'Tiket belum tersedia. Booking harus dikonfirmasi admin terlebih dahulu.',
            ], 'Ticket not found');
        }

        $signedUrl = URL::temporarySignedRoute(
            'api.tickets.download-pdf',
            now()->addMinutes(15),
            ['uuid' => $ticket->uuid]
        );

        return $this->successResponse([
            'ticket' => $ticket,
            'pdf_url' => $signedUrl,
        ], 'PDF download URL');
    }

    public function downloadPdf(string $uuid, Request $request)
    {
        $isValid = $request->hasValidSignature();

        if (!$isValid) {
            // Fallback normalization check: if the request host/scheme doesn't match APP_URL,
            // normalize the request URL to APP_URL scheme/host/port and re-check signature.
            $appUrl = config('app.url');
            if ($appUrl) {
                $parsedApp = parse_url($appUrl);
                $appScheme = $parsedApp['scheme'] ?? 'http';
                $appHost = $parsedApp['host'] ?? 'localhost';
                $appPort = isset($parsedApp['port']) ? ':' . $parsedApp['port'] : '';
                
                $requestHostAndPort = $request->getHttpHost();
                $normalizedUrl = str_replace(
                    $request->getScheme() . '://' . $requestHostAndPort,
                    $appScheme . '://' . $appHost . $appPort,
                    $request->fullUrl()
                );

                $tempRequest = \Illuminate\Http\Request::create(
                    $normalizedUrl,
                    $request->getMethod(),
                    $request->query->all(),
                    $request->cookies->all(),
                    $request->files->all(),
                    $request->server->all()
                );

                if ($tempRequest->hasValidSignature()) {
                    $isValid = true;
                }
            }
        }

        if (!$isValid) {
            abort(401, 'Link download expired or invalid.');
        }

        $ticket = Ticket::where('uuid', $uuid)->firstOrFail();
        $booking = $ticket->booking()->with(['basecamp.trail', 'package', 'members.ticket', 'tickets', 'payments'])->firstOrFail();

        $pdf = Pdf::loadView('dashboard.user.ticket-pdf', compact('booking'));
        return $pdf->download('e-tiket-' . $booking->booking_code . '.pdf');
    }
}
