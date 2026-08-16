<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;

class ImageController extends Controller
{
    public function thumbnail($w, $h, $path)
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return redirect($path);
        }

        // Path in storage disk
        if (!Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $fullPath = Storage::disk('public')->path($path);
        
        // Cache path
        $cacheKey = "thumb_" . md5($path . "_" . $w . "_" . $h);
        $cacheDir = 'cache_thumbs';
        $cacheFile = $cacheDir . '/' . $cacheKey . '.webp';

        if (!Storage::disk('public')->exists($cacheFile)) {
            try {
                // Ensure cache dir exists
                if (!Storage::disk('public')->exists($cacheDir)) {
                    Storage::disk('public')->makeDirectory($cacheDir);
                }
                
                $manager = ImageManager::gd();
                $image = $manager->read($fullPath);
                
                // Crop and resize to cover the bounds
                $image->cover((int)$w, (int)$h);
                
                $encoded = $image->toWebp(75);
                Storage::disk('public')->put($cacheFile, $encoded);
            } catch (\Exception $e) {
                // Fallback to original if processing fails
                return response()->file($fullPath);
            }
        }

        return response()->file(Storage::disk('public')->path($cacheFile), [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
