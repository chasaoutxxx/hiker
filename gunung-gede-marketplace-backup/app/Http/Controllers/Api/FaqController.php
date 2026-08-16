<?php

namespace App\Http\Controllers\Api;

use App\Domain\FAQ\Models\FAQ;
use Illuminate\Http\JsonResponse;

class FaqController extends ApiController
{
    public function index(): JsonResponse
    {
        $faqs = FAQ::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return $this->successResponse($faqs, 'FAQs retrieved');
    }
}
