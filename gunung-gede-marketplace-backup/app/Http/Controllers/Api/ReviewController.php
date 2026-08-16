<?php

namespace App\Http\Controllers\Api;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Review\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ReviewController extends ApiController
{
    #[OA\Post(
        path: '/api/v1/reviews',
        summary: 'Create a review for a booking',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'booking_id', type: 'integer'),
                new OA\Property(property: 'basecamp_id', type: 'integer'),
                new OA\Property(property: 'rating', type: 'integer', minimum: 1, maximum: 5),
                new OA\Property(property: 'comment', type: 'string', nullable: true),
            ]),
        ),
        tags: ['Reviews'],
        responses: [
            new OA\Response(response: 201, description: 'Review created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'basecamp_id' => ['required', 'exists:basecamps,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = \App\Domain\Booking\Models\Booking::find($validated['booking_id']);

        if (!$booking || $booking->user_id !== $request->user()->id) {
            return $this->errorResponse('Anda tidak berhak memberikan review untuk booking ini', 403);
        }

        $existing = Review::where('booking_id', $validated['booking_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existing) {
            return $this->errorResponse('Anda sudah memberikan review untuk booking ini', 409);
        }

        $validated['user_id'] = $request->user()->id;
        $validated['is_published'] = true;

        $review = Review::create($validated);

        return $this->successResponse($review->load('user'), 'Review created', 201);
    }

    #[OA\Get(
        path: '/api/v1/basecamps/{basecampId}/reviews',
        summary: 'Get reviews for a basecamp',
        tags: ['Reviews'],
        responses: [
            new OA\Response(response: 200, description: 'List of reviews'),
        ],
    )]
    public function byBasecamp(int $basecampId): JsonResponse
    {
        $reviews = Review::where('basecamp_id', $basecampId)
            ->where('is_published', true)
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        return $this->successResponse($reviews, 'Reviews retrieved');
    }
}
