<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    protected function refundRequestsStatus(): ?string
    {
        if ($this->relationLoaded('refundRequests')) {
            return $this->refundRequests
                ->whereIn('status', ['pending', 'approved', 'rejected'])
                ->sortByDesc('id')
                ->first()?->status;
        }

        return $this->refundRequests()
            ->whereIn('status', ['pending', 'approved', 'rejected'])
            ->latest('id')
            ->value('status');
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'booking_code' => $this->booking_code,
            'source' => $this->source,
            'status' => $this->status,
            'check_in_date' => $this->check_in_date?->format('Y-m-d'),
            'basecamp_id' => $this->basecamp_id,
            'subtotal' => $this->subtotal,
            'total_amount' => $this->total_amount,
            'package_price' => $this->package_price,
            'unit_cost' => $this->unit_cost,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'ppn_amount' => $this->ppn_amount,
            'cashback_used' => $this->cashback_used,
            'cashback_earned' => $this->cashback_earned,
            'notes' => $this->notes,
            'reschedule_status' => $this->reschedule_status,
            'refund_amount' => $this->refund_amount,
            'refunded_at' => $this->refunded_at,
            'refund_request_allowed' => (bool) $this->refund_request_allowed,
            'refund_request_status' => $this->refundRequestsStatus(),
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by' => $this->cancelled_by,
            'cancellation_reason' => $this->cancellation_reason,
            'confirmed_at' => $this->confirmed_at,
            'created_at' => $this->created_at,
            'can_pick_basecamp' => $this->can_pick_basecamp ?? false,
        ];

        if ($this->relationLoaded('basecamp')) {
            $b = $this->basecamp;
            $data['basecamp'] = $b ? [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'address' => $b->address,
                'phone' => $b->phone,
                'whatsapp' => $b->whatsapp,
                'cover_image' => $b->cover_image
                    ? (str_starts_with($b->cover_image, 'http') ? $b->cover_image : asset('storage/' . ltrim($b->cover_image, '/')))
                    : null,
            ] : null;
        }

        if ($this->relationLoaded('package')) {
            $p = $this->package;
            $data['package'] = $p ? [
                'id' => $p->id,
                'type' => $p->type,
                'name' => $p->name,
                'price' => $p->price,
                'capacity' => $p->capacity,
            ] : null;
        }

        if ($this->relationLoaded('members')) {
            $data['members'] = $this->members->toArray();
        }

        if ($this->relationLoaded('payments')) {
            $data['payments'] = $this->payments->map(function ($p) {
                $arr = $p->toArray();
                $arr['proof_url'] = $p->proof_of_transfer ? url('/api/v1/private-file/' . ltrim($p->proof_of_transfer, '/')) : null;
                return $arr;
            })->values();
        }

        if ($this->relationLoaded('tickets')) {
            $data['tickets'] = $this->tickets->toArray();
        }

        if ($this->relationLoaded('rentals')) {
            $data['rentals'] = $this->rentals->toArray();
        }

        if ($this->relationLoaded('review')) {
            $data['review'] = $this->review ? $this->review->toArray() : null;
        }

        return $data;
    }
}
