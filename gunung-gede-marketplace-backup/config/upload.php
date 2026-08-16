<?php

return [
    /*
    |--------------------------------------------------------------------------
    | File Upload Configuration
    |--------------------------------------------------------------------------
    |
    | Secure file upload settings for the application.
    |
    */

    'defaults' => [
        'disk' => env('UPLOAD_DISK', 'public'),
        'max_size' => env('UPLOAD_MAX_SIZE', 2048), // KB
    ],

    'images' => [
        'allowed_mimes' => [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/gif',
            'image/webp',
        ],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'max_size' => 5120, // 5MB
        'max_width' => 2400,
        'max_height' => 2400,
        'optimize' => true,
        'strip_metadata' => true,
    ],

    'documents' => [
        'allowed_mimes' => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ],
        'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
        'max_size' => 10240, // 10MB
    ],

    'logos' => [
        'allowed_mimes' => [
            'image/png',
            'image/svg+xml',
        ],
        'allowed_extensions' => ['png', 'svg'],
        'max_size' => 1024, // 1MB
        'max_width' => 500,
        'max_height' => 500,
    ],

    'banners' => [
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_size' => 3072, // 3MB
        'min_width' => 1200,
        'min_height' => 400,
        'max_width' => 2400,
        'max_height' => 1000,
    ],

    'receipts' => [
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'application/pdf',
        ],
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'pdf'],
        'max_size' => 5120, // 5MB
    ],

    'security' => [
        'check_magic_bytes' => true,
        'scan_for_malware' => env('UPLOAD_SCAN_MALWARE', false),
        'allowed_domains' => [
            // Whitelist for external file URLs (if applicable)
        ],
        'blacklisted_extensions' => [
            'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'phar',
            'exe', 'bat', 'cmd', 'com', 'sh', 'bash',
            'htaccess', 'htpasswd',
            'sql', 'sqlite', 'db',
        ],
    ],

    'paths' => [
        'basecamps' => 'basecamps',
        'articles' => 'articles',
        'banners' => 'banners',
        'receipts' => 'receipts',
        'profiles' => 'profiles',
        'temp' => 'temp',
    ],
];
