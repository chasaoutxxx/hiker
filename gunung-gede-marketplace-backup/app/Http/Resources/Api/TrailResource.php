<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrailResource extends JsonResource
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
            'cover_image' => $this->cover_image ? $this->formatImageUrl($this->cover_image) : null,
            'distance_km' => $this->distance_km,
            'estimated_hours' => $this->estimated_hours,
            'difficulty' => $this->difficulty,
            'elevation_m' => $this->elevation_m,
            'temperature_min' => $this->temperature_min,
            'temperature_max' => $this->temperature_max,
            'route_description' => $this->route_description,
            'highlights' => $this->highlights,
            'precautions' => $this->precautions,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'google_maps_url' => $this->google_maps_url,
            'starting_point' => $this->starting_point,
            'ending_point' => $this->ending_point,
            'gallery_images' => $this->gallery_images
                ? array_map(fn($img) => str_starts_with($img, 'http') ? $img : asset('storage/' . ltrim($img, '/')), $this->gallery_images)
                : [],
            'is_active' => $this->is_active,
        ];

        if ($this->relationLoaded('basecamps')) {
            $data['basecamps'] = BasecampResource::collection($this->basecamps);
        }

        if ($this->relationLoaded('packages') || isset($this->packages)) {
            $data['packages'] = $this->packages ?? [];
        }

        return $data;
    }

    private function formatImageUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (str_starts_with($path, 'http')) return $path;
        return asset('storage/' . ltrim($path, '/'));
    }
}
