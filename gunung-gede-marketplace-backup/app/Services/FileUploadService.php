<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class FileUploadService
{
    /**
     * Upload and secure file.
     *
     * @param UploadedFile $file
     * @param string $directory
     * @param string $disk
     * @param bool $optimizeImage
     * @return string Path to uploaded file
     */
    public function uploadSecure(
        UploadedFile $file,
        string $directory = 'uploads',
        string $disk = 'public',
        bool $optimizeImage = true
    ): string {
        // Generate safe filename
        $filename = $this->generateSafeFilename($file);
        
        // Create full path
        $path = $directory . '/' . date('Y/m') . '/' . $filename;

        // If image, optimize it
        if ($optimizeImage && $this->isImage($file)) {
            $this->optimizeAndStore($file, $path, $disk);
        } else {
            Storage::disk($disk)->putFileAs(
                $directory . '/' . date('Y/m'),
                $file,
                $filename
            );
        }

        return $path;
    }

    /**
     * Generate safe filename.
     */
    protected function generateSafeFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        $basename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        
        // Sanitize basename
        $basename = Str::slug($basename);
        
        // Add unique identifier
        $uniqueId = Str::random(8);
        
        // Generate timestamp
        $timestamp = time();
        
        return "{$basename}_{$timestamp}_{$uniqueId}.{$extension}";
    }

    /**
     * Check if file is an image.
     */
    protected function isImage(UploadedFile $file): bool
    {
        $mimeType = $file->getMimeType();
        return strpos($mimeType, 'image/') === 0;
    }

    /**
     * Optimize image and store.
     */
    protected function optimizeAndStore(UploadedFile $file, string $path, string $disk): void
    {
        // Load image
        $image = Image::make($file->getRealPath());

        // Strip all metadata (EXIF, etc.) for privacy and security
        $image->orientate(); // Auto-orient based on EXIF
        
        // Resize if too large (max 2000px width)
        if ($image->width() > 2000) {
            $image->resize(2000, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        // Optimize quality
        $image->encode($file->getClientOriginalExtension(), 85);

        // Save to storage
        Storage::disk($disk)->put($path, (string) $image->encode());
    }

    /**
     * Delete file from storage.
     */
    public function delete(string $path, string $disk = 'public'): bool
    {
        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->delete($path);
        }

        return false;
    }

    /**
     * Get file URL.
     */
    public function getUrl(string $path, string $disk = 'public'): string
    {
        return Storage::disk($disk)->url($path);
    }

    /**
     * Validate file before upload.
     */
    public function validateFile(
        UploadedFile $file,
        array $allowedMimes,
        int $maxSize = 2048
    ): array {
        $errors = [];

        // Check size
        if ($file->getSize() > ($maxSize * 1024)) {
            $errors[] = "File size exceeds {$maxSize}KB limit.";
        }

        // Check MIME type
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            $errors[] = "File type not allowed.";
        }

        // Check if valid upload
        if (!$file->isValid()) {
            $errors[] = "File upload failed.";
        }

        return $errors;
    }
}
