<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BasecampResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'code' => $this->code,
            'description' => $this->description,
            'logo' => $this->logo ? $this->formatUrl($this->logo) : null,
            'cover_image' => $this->cover_image ? $this->formatUrl($this->cover_image) : null,
            'banner_image' => $this->banner_image ? $this->formatUrl($this->banner_image) : null,
            'address' => $this->address,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'website' => $this->website,
            'operating_hours' => $this->operating_hours,
            'check_in_instructions' => $this->check_in_instructions,
            'rules' => $this->rules,
            'rating_average' => $this->rating_average,
            'rating_count' => $this->rating_count,
            'total_bookings' => $this->total_bookings,
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'is_active' => $this->is_active,
            'status' => $this->status,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'google_maps_url' => $this->google_maps_url,
        ];

        if ($this->relationLoaded('trail')) {
            $data['trail'] = $this->trail ? [
                'id' => $this->trail->id,
                'name' => $this->trail->name,
                'slug' => $this->trail->slug,
            ] : null;
        }

        if ($this->relationLoaded('packages')) {
            $data['packages'] = $this->packages->toArray();
        }

        if (!empty($this->quotaForDate)) {
            $data['quota'] = $this->quotaForDate;
        }

        if ($this->relationLoaded('facilities')) {
            $data['facilities'] = $this->facilities->toArray();
        }

        if ($this->relationLoaded('photos')) {
            $data['photos'] = $this->photos->map(function ($photo) {
                $path = $photo->path;
                if ($path && !str_starts_with($path, 'http')) {
                    $path = asset('storage/' . ltrim($path, '/'));
                }
                return [
                    'id' => $photo->id,
                    'path' => $path,
                    'photo_url' => $path,
                    'caption' => $photo->caption,
                ];
            })->values();
        }

        if ($this->relationLoaded('reviews')) {
            $data['reviews'] = $this->reviews->toArray();
        }

        if ($this->relationLoaded('rentalItems')) {
            $data['rental_items'] = $this->rentalItems->toArray();
        }

        return $data;
    }

    private function formatUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (str_starts_with($path, 'http')) return $path;
        return asset('storage/' . ltrim($path, '/'));
    }
}
