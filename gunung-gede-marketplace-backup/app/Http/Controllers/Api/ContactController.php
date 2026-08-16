<?php

namespace App\Http\Controllers\Api;

use App\Domain\Settings\Models\AdminContact;
use Illuminate\Http\JsonResponse;

class ContactController extends ApiController
{
    public function index(): JsonResponse
    {
        $contacts = AdminContact::where('is_active', true)
            ->where('is_cs_online', true)
            ->get(['id', 'label', 'type', 'value', 'is_cs_online'])
            ->map(function ($c) {
                $wa = preg_replace('/[^0-9]/', '', $c->value);
                if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
                return [
                    'id' => $c->id,
                    'label' => $c->label,
                    'type' => $c->type,
                    'value' => $c->value,
                    'wa_number' => $wa,
                    'is_online' => (bool) $c->is_cs_online,
                ];
            });

        if ($contacts->isEmpty()) {
            $default = \App\Domain\Settings\Models\Setting::getValue('cs_wa_number', '');
            if ($default) {
                $wa = preg_replace('/[^0-9]/', '', $default);
                if (str_starts_with($wa, '0')) $wa = '62' . substr($wa, 1);
                $contacts = collect([[
                    'id' => null,
                    'label' => 'Customer Service',
                    'type' => 'whatsapp',
                    'value' => $default,
                    'wa_number' => $wa,
                    'is_online' => false,
                ]]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $contacts,
        ]);
    }
}
