<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class SecureFileUpload implements ValidationRule
{
    protected array $allowedMimeTypes;
    protected array $allowedExtensions;
    protected int $maxSize; // in KB
    protected bool $checkMagicBytes;

    /**
     * Create a new rule instance.
     *
     * @param array $allowedMimeTypes MIME types allowed
     * @param array $allowedExtensions File extensions allowed
     * @param int $maxSize Maximum file size in KB
     * @param bool $checkMagicBytes Verify file signature (magic bytes)
     */
    public function __construct(
        array $allowedMimeTypes = [],
        array $allowedExtensions = [],
        int $maxSize = 2048,
        bool $checkMagicBytes = true
    ) {
        $this->allowedMimeTypes = $allowedMimeTypes;
        $this->allowedExtensions = $allowedExtensions;
        $this->maxSize = $maxSize;
        $this->checkMagicBytes = $checkMagicBytes;
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile) {
            $fail('File tidak valid.');
            return;
        }

        // Check if file was uploaded successfully
        if (!$value->isValid()) {
            $fail('File gagal diupload. Silakan coba lagi.');
            Log::warning("File upload failed: {$value->getErrorMessage()}");
            return;
        }

        // Check file size
        if ($value->getSize() > ($this->maxSize * 1024)) {
            $fail("Ukuran file maksimal {$this->maxSize}KB.");
            return;
        }

        // Check MIME type
        if (!empty($this->allowedMimeTypes)) {
            $mimeType = $value->getMimeType();
            if (!in_array($mimeType, $this->allowedMimeTypes)) {
                $fail('Tipe file tidak diizinkan.');
                Log::warning("Invalid MIME type uploaded: {$mimeType}");
                return;
            }
        }

        // Check file extension
        if (!empty($this->allowedExtensions)) {
            $extension = strtolower($value->getClientOriginalExtension());
            if (!in_array($extension, $this->allowedExtensions)) {
                $fail('Ekstensi file tidak diizinkan.');
                Log::warning("Invalid file extension uploaded: {$extension}");
                return;
            }
        }

        // Check magic bytes (file signature) for additional security
        if ($this->checkMagicBytes && !$this->verifyMagicBytes($value)) {
            $fail('File tidak valid atau telah dimodifikasi.');
            Log::warning("Magic bytes verification failed for: {$value->getClientOriginalName()}");
            return;
        }

        // Check for executable code in images
        if ($this->isImage($value) && $this->containsPhpCode($value)) {
            $fail('File mengandung kode berbahaya.');
            Log::error("PHP code detected in uploaded image: {$value->getClientOriginalName()}");
            return;
        }
    }

    /**
     * Verify file magic bytes (file signature).
     */
    protected function verifyMagicBytes(UploadedFile $file): bool
    {
        $path = $file->getRealPath();
        
        if (!file_exists($path)) {
            return false;
        }

        $handle = fopen($path, 'rb');
        if (!$handle) {
            return false;
        }

        $bytes = fread($handle, 8);
        fclose($handle);

        $mimeType = $file->getMimeType();

        // Define magic bytes for common file types
        $signatures = [
            'image/jpeg' => [
                'FFD8FF', // JPEG
            ],
            'image/png' => [
                '89504E47', // PNG
            ],
            'image/gif' => [
                '474946', // GIF
            ],
            'image/webp' => [
                '52494646', // RIFF (WebP starts with RIFF)
            ],
            'application/pdf' => [
                '25504446', // PDF
            ],
            'application/zip' => [
                '504B0304', // ZIP
                '504B0506', // Empty ZIP
            ],
        ];

        if (!isset($signatures[$mimeType])) {
            // No signature check for this MIME type
            return true;
        }

        $hexBytes = strtoupper(bin2hex($bytes));

        foreach ($signatures[$mimeType] as $signature) {
            if (strpos($hexBytes, $signature) === 0) {
                return true;
            }
        }

        return false;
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
     * Check if image contains PHP code.
     */
    protected function containsPhpCode(UploadedFile $file): bool
    {
        $content = file_get_contents($file->getRealPath());
        
        // Check for PHP tags
        $patterns = [
            '/<\?php/i',
            '/<\?=/i',
            '/<\?/i',
            '/<script.*?language.*?=.*?php.*?>/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }

        return false;
    }
}
