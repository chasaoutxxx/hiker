<?php

namespace App\Helpers;

use Intervention\Image\ImageManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageHelper
{
    public static function uploadWebp(UploadedFile $file, string $path, int $quality = 80, int $maxWidth = 1200, int $maxHeight = 1200, string $disk = 'public'): string
    {
        if (!$file->isValid()) {
            throw new \RuntimeException('File upload is not valid: ' . $file->getErrorMessage());
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            throw new \RuntimeException('Uploaded file not found at temporary path.');
        }

        if ($file->getClientOriginalExtension() === 'svg' || $file->getMimeType() === 'image/svg+xml') {
            $filename = uniqid() . '_' . time() . '.svg';
            $fullPath = $path . '/' . $filename;
            $file->storeAs($path, $filename, $disk);
            return $fullPath;
        }

        try {
            $manager = ImageManager::gd();
            $image = $manager->read($realPath);
        } catch (\Exception $e) {
            throw new \RuntimeException('Gagal memproses gambar: ' . $e->getMessage());
        }

        if ($image->width() > $maxWidth) {
            $image->scale(width: $maxWidth);
        }
        if ($image->height() > $maxHeight) {
            $image->scale(height: $maxHeight);
        }

        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $filename = str_replace(['#', '?', '&', '=', '/', '\\'], '-', $filename);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename);
        if (empty($filename)) {
            $filename = 'image';
        }
        $filename = substr($filename, 0, 50) . '_' . uniqid() . '_' . time() . '.webp';
        $fullPath = $path . '/' . $filename;

        try {
            $encoded = $image->toWebp($quality);
        } catch (\Exception $e) {
            throw new \RuntimeException('Gagal mengkonversi ke WebP: ' . $e->getMessage());
        }

        $result = Storage::disk($disk)->put($fullPath, (string) $encoded);
        if (!$result) {
            throw new \RuntimeException('Gagal menyimpan file ke penyimpanan.');
        }

        return $fullPath;
    }

    public static function uploadPng(UploadedFile $file, string $path, int $maxWidth = 1200, int $maxHeight = 1200, string $disk = 'public'): string
    {
        if (!$file->isValid()) {
            throw new \RuntimeException('File upload is not valid: ' . $file->getErrorMessage());
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !file_exists($realPath)) {
            throw new \RuntimeException('Uploaded file not found at temporary path.');
        }

        if ($file->getClientOriginalExtension() === 'svg' || $file->getMimeType() === 'image/svg+xml') {
            $filename = uniqid() . '_' . time() . '.svg';
            $fullPath = $path . '/' . $filename;
            $file->storeAs($path, $filename, $disk);
            return $fullPath;
        }

        try {
            $manager = ImageManager::gd();
            $image = $manager->read($realPath);
        } catch (\Exception $e) {
            throw new \RuntimeException('Gagal memproses gambar: ' . $e->getMessage());
        }

        if ($image->width() > $maxWidth) {
            $image->scale(width: $maxWidth);
        }
        if ($image->height() > $maxHeight) {
            $image->scale(height: $maxHeight);
        }

        $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $filename = str_replace(['#', '?', '&', '=', '/', '\\'], '-', $filename);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename);
        if (empty($filename)) {
            $filename = 'image';
        }
        $filename = substr($filename, 0, 50) . '_' . uniqid() . '_' . time() . '.png';
        $fullPath = $path . '/' . $filename;

        try {
            $encoded = $image->toPng(); // Converts/saves as PNG, retaining transparency
        } catch (\Exception $e) {
            throw new \RuntimeException('Gagal memproses PNG: ' . $e->getMessage());
        }

        $result = Storage::disk($disk)->put($fullPath, (string) $encoded);
        if (!$result) {
            throw new \RuntimeException('Gagal menyimpan file ke penyimpanan.');
        }

        return $fullPath;
    }

    public static function deleteOld(?string $path, string $disk = 'public'): void
    {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public static function getUrl(?string $path, ?string $default = null): ?string
    {
        if (!$path) return $default;
        $p = trim($path);
        if (str_contains($p, 'localhost:8000') || str_contains($p, '127.0.0.1:8000') || str_contains($p, '100.113.128.16:8000')) {
            $p = str_replace([
                'http://localhost:8000/storage/', 'http://127.0.0.1:8000/storage/', 'http://100.113.128.16:8000/storage/',
                'http://localhost:8000/', 'http://127.0.0.1:8000/', 'http://100.113.128.16:8000/'
            ], '', $p);
        }
        if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) {
            return $p;
        }
        $cleanPath = ltrim($p, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }
        return asset('storage/' . $cleanPath);
    }
}
