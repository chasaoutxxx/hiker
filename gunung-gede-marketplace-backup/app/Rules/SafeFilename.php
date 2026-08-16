<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SafeFilename implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile) {
            return;
        }

        $filename = $value->getClientOriginalName();

        // Check for dangerous patterns in filename
        $dangerousPatterns = [
            '/\.\./i',           // Directory traversal
            '/\0/i',             // Null bytes
            '/[<>:"|?*]/i',      // Invalid filename characters
            '/^(con|prn|aux|nul|com[0-9]|lpt[0-9])(\..*)?$/i', // Windows reserved names
            '/\.php$/i',         // PHP files
            '/\.phtml$/i',       // PHP HTML files
            '/\.php[0-9]$/i',    // PHP version files
            '/\.phar$/i',        // PHP Archive
            '/\.htaccess$/i',    // Apache config
            '/\.sh$/i',          // Shell scripts
            '/\.bash$/i',        // Bash scripts
            '/\.exe$/i',         // Windows executables
            '/\.bat$/i',         // Batch files
            '/\.cmd$/i',         // Command files
            '/\.com$/i',         // Command files
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (preg_match($pattern, $filename)) {
                $fail('Nama file tidak aman atau mengandung karakter yang tidak diizinkan.');
                return;
            }
        }

        // Check filename length
        if (strlen($filename) > 255) {
            $fail('Nama file terlalu panjang (maksimal 255 karakter).');
            return;
        }
    }
}
