<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ValidateFileUpload
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if request has files
        if (!$request->hasFile(array_keys($request->allFiles()))) {
            return $next($request);
        }

        // Validate each uploaded file
        foreach ($request->allFiles() as $key => $file) {
            if (is_array($file)) {
                // Handle array of files
                foreach ($file as $singleFile) {
                    if ($this->hasSecurityIssues($singleFile)) {
                        Log::warning("Security issue detected in uploaded file", [
                            'filename' => $singleFile->getClientOriginalName(),
                            'ip' => $request->ip(),
                            'user_id' => auth()->id(),
                        ]);
                        
                        return response()->json([
                            'message' => 'File upload ditolak karena masalah keamanan.',
                        ], 422);
                    }
                }
            } else {
                if ($this->hasSecurityIssues($file)) {
                    Log::warning("Security issue detected in uploaded file", [
                        'filename' => $file->getClientOriginalName(),
                        'ip' => $request->ip(),
                        'user_id' => auth()->id(),
                    ]);
                    
                    return response()->json([
                        'message' => 'File upload ditolak karena masalah keamanan.',
                    ], 422);
                }
            }
        }

        return $next($request);
    }

    /**
     * Check if file has security issues.
     */
    protected function hasSecurityIssues($file): bool
    {
        if (!$file || !$file->isValid()) {
            return true;
        }

        $filename = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        // Check for blacklisted extensions
        $blacklist = config('upload.security.blacklisted_extensions', []);
        if (in_array($extension, $blacklist)) {
            return true;
        }

        // Check for dangerous double extensions (e.g. shell.php.png or file.exe.jpg)
        $dangerousExts = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'phps', 'cgi', 'pl', 'py', 'exe', 'sh', 'bash', 'bat', 'cmd', 'js', 'html', 'htm', 'htaccess'];
        $parts = explode('.', strtolower($filename));
        if (count($parts) > 2) {
            for ($i = 0; $i < count($parts) - 1; $i++) {
                if (in_array($parts[$i], $dangerousExts)) {
                    return true;
                }
            }
        }

        // Check for null bytes
        if (strpos($filename, "\0") !== false) {
            return true;
        }

        // Check for path traversal
        if (strpos($filename, '..') !== false) {
            return true;
        }

        return false;
    }
}
