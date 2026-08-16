<?php

namespace App\Helpers;

class ValidationHelper
{
    /**
     * Sanitize input string - remove dangerous characters
     */
    public static function sanitizeString(string $input): string
    {
        // Remove HTML tags
        $input = strip_tags($input);
        
        // Remove null bytes
        $input = str_replace("\0", '', $input);
        
        // Trim whitespace
        $input = trim($input);
        
        return $input;
    }

    /**
     * Sanitize phone number - allow only numbers, +, -, spaces, and parentheses
     */
    public static function sanitizePhone(string $phone): string
    {
        return preg_replace('/[^0-9+\-\s()]/', '', $phone);
    }

    /**
     * Validate Indonesian phone number format
     */
    public static function validateIndonesianPhone(string $phone): bool
    {
        // Remove non-numeric characters except +
        $cleaned = preg_replace('/[^0-9+]/', '', $phone);
        
        // Check various Indonesian formats
        // 08xx-xxxx-xxxx (10-13 digits starting with 0)
        // +628xx-xxxx-xxxx (11-14 digits starting with +62)
        // 628xx-xxxx-xxxx (11-13 digits starting with 62)
        
        if (preg_match('/^0[0-9]{9,12}$/', $cleaned)) {
            return true;
        }
        
        if (preg_match('/^\+62[0-9]{9,12}$/', $cleaned)) {
            return true;
        }
        
        if (preg_match('/^62[0-9]{9,12}$/', $cleaned)) {
            return true;
        }
        
        return false;
    }

    /**
     * Normalize Indonesian phone number to +62 format
     */
    public static function normalizeIndonesianPhone(string $phone): string
    {
        // Remove all non-numeric except +
        $cleaned = preg_replace('/[^0-9+]/', '', $phone);
        
        // If starts with 0, replace with +62
        if (str_starts_with($cleaned, '0')) {
            return '+62' . substr($cleaned, 1);
        }
        
        // If starts with 62 but not +62, add +
        if (str_starts_with($cleaned, '62') && !str_starts_with($cleaned, '+62')) {
            return '+' . $cleaned;
        }
        
        // If already starts with +62, return as is
        if (str_starts_with($cleaned, '+62')) {
            return $cleaned;
        }
        
        // If doesn't match any pattern, add +62
        return '+62' . $cleaned;
    }

    /**
     * Validate Indonesian NIK (Nomor Induk Kependudukan)
     * NIK consists of 16 digits
     */
    public static function validateNIK(string $nik): bool
    {
        // Remove any non-numeric characters
        $cleaned = preg_replace('/[^0-9]/', '', $nik);
        
        // Must be exactly 16 digits
        if (strlen($cleaned) !== 16) {
            return false;
        }
        
        // First 6 digits: province and district code (must not be all zeros)
        $regionCode = substr($cleaned, 0, 6);
        if ($regionCode === '000000') {
            return false;
        }
        
        // Digits 7-12: birth date in DDMMYY format
        $birthDate = substr($cleaned, 6, 6);
        $day = (int)substr($birthDate, 0, 2);
        $month = (int)substr($birthDate, 2, 2);
        $year = (int)substr($birthDate, 4, 2);
        
        // For females, day is added with 40
        if ($day > 40) {
            $day -= 40;
        }
        
        // Validate day (1-31)
        if ($day < 1 || $day > 31) {
            return false;
        }
        
        // Validate month (1-12)
        if ($month < 1 || $month > 12) {
            return false;
        }
        
        return true;
    }

    /**
     * Validate date range - end date must be after start date
     */
    public static function validateDateRange(string $startDate, string $endDate, bool $allowSameDay = true): bool
    {
        try {
            $start = new \DateTime($startDate);
            $end = new \DateTime($endDate);
            
            if ($allowSameDay) {
                return $end >= $start;
            }
            
            return $end > $start;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Check if date is in the future
     */
    public static function isFutureDate(string $date, int $minDaysAhead = 0): bool
    {
        try {
            $checkDate = new \DateTime($date);
            $checkDate->setTime(0, 0, 0); // Reset time to start of day
            
            $today = new \DateTime('today');
            $minDate = $today->modify("+{$minDaysAhead} days");
            
            return $checkDate >= $minDate;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate booking date - must be at least X days in the future
     */
    public static function validateBookingDate(string $date, int $minDaysAhead = 2): bool
    {
        return self::isFutureDate($date, $minDaysAhead);
    }

    /**
     * Sanitize filename for safe storage
     */
    public static function sanitizeFilename(string $filename): string
    {
        // Remove path traversal attempts
        $filename = basename($filename);
        
        // Get file extension
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $name = pathinfo($filename, PATHINFO_FILENAME);
        
        // Remove dangerous characters from name
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
        
        // Limit length
        $name = substr($name, 0, 100);
        
        // Reconstruct filename
        return $name . ($extension ? '.' . $extension : '');
    }

    /**
     * Check if file extension is allowed
     */
    public static function isAllowedFileExtension(string $filename, array $allowedExtensions): bool
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, array_map('strtolower', $allowedExtensions));
    }

    /**
     * Validate Indonesian postal code (5 digits)
     */
    public static function validatePostalCode(string $postalCode): bool
    {
        $cleaned = preg_replace('/[^0-9]/', '', $postalCode);
        return strlen($cleaned) === 5;
    }

    /**
     * Validate password strength
     */
    public static function validatePasswordStrength(string $password): array
    {
        $errors = [];
        
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter';
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 huruf besar';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 huruf kecil';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 angka';
        }
        
        if (!preg_match('/[@$!%*?&#]/', $password)) {
            $errors[] = 'Password harus mengandung minimal 1 karakter khusus (@$!%*?&#)';
        }
        
        return $errors;
    }

    /**
     * Check if password is strong enough
     */
    public static function isStrongPassword(string $password): bool
    {
        return empty(self::validatePasswordStrength($password));
    }

    /**
     * Generate safe random token
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Validate Indonesian KTP/Passport number format
     */
    public static function validateIdentityNumber(string $number, string $type = 'ktp'): bool
    {
        $cleaned = preg_replace('/[^a-zA-Z0-9]/', '', $number);
        
        if ($type === 'ktp') {
            // KTP is 16 digits
            return self::validateNIK($cleaned);
        } elseif ($type === 'passport') {
            // Indonesian passport: 2 letters + 7 digits
            return preg_match('/^[A-Z]{2}[0-9]{7}$/', strtoupper($cleaned));
        }
        
        return false;
    }

    /**
     * Mask sensitive information for logging
     */
    public static function maskSensitiveData(string $data, int $visibleChars = 4): string
    {
        $length = strlen($data);
        
        if ($length <= $visibleChars) {
            return str_repeat('*', $length);
        }
        
        $visible = substr($data, 0, $visibleChars);
        $masked = str_repeat('*', $length - $visibleChars);
        
        return $visible . $masked;
    }

    /**
     * Validate discount/coupon code format
     */
    public static function validateCouponCode(string $code): bool
    {
        // Alphanumeric only, 4-20 characters
        return preg_match('/^[A-Z0-9]{4,20}$/', strtoupper($code));
    }

    /**
     * Clean HTML input - allow only safe tags
     */
    public static function cleanHtmlInput(string $html, array $allowedTags = []): string
    {
        if (empty($allowedTags)) {
            $allowedTags = ['p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li', 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
        }
        
        $allowedTagsString = '<' . implode('><', $allowedTags) . '>';
        
        // Strip all tags except allowed ones
        $cleaned = strip_tags($html, $allowedTagsString);
        
        // Remove any remaining script or style tags
        $cleaned = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $cleaned);
        $cleaned = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $cleaned);
        
        return $cleaned;
    }

    /**
     * Validate and sanitize URL
     */
    public static function sanitizeUrl(string $url): ?string
    {
        $url = filter_var($url, FILTER_SANITIZE_URL);
        
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            // Check if protocol is http or https
            if (preg_match('/^https?:\/\//i', $url)) {
                return $url;
            }
        }
        
        return null;
    }

    /**
     * Format Indonesian currency
     */
    public static function formatRupiah(int $amount, bool $includeSymbol = true): string
    {
        $formatted = number_format($amount, 0, ',', '.');
        return $includeSymbol ? 'Rp ' . $formatted : $formatted;
    }

    /**
     * Parse rupiah string to integer
     */
    public static function parseRupiah(string $rupiah): int
    {
        // Remove all non-numeric characters except minus
        $cleaned = preg_replace('/[^0-9-]/', '', $rupiah);
        return (int)$cleaned;
    }

    /**
     * Validate age - must be at least minimum age
     */
    public static function validateAge(string $birthDate, int $minAge = 17): bool
    {
        try {
            $birth = new \DateTime($birthDate);
            $today = new \DateTime('today');
            $age = $today->diff($birth)->y;
            
            return $age >= $minAge;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate emergency contact format
     */
    public static function validateEmergencyContact(array $contact): array
    {
        $errors = [];
        
        if (empty($contact['name']) || strlen($contact['name']) < 3) {
            $errors['name'] = 'Nama kontak darurat minimal 3 karakter';
        }
        
        if (empty($contact['phone']) || !self::validateIndonesianPhone($contact['phone'])) {
            $errors['phone'] = 'Nomor telepon kontak darurat tidak valid';
        }
        
        if (empty($contact['relation']) || strlen($contact['relation']) < 2) {
            $errors['relation'] = 'Hubungan dengan kontak darurat harus diisi';
        }
        
        return $errors;
    }
}
