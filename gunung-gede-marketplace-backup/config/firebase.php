<?php

return [
    'credentials' => [
        'file' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/firebase_credentials.json')),
    ],

    'auth' => [
        'tenant_id' => env('FIREBASE_TENANT_ID', null),
    ],

    'verification' => [
        'enabled' => env('FIREBASE_VERIFICATION_ENABLED', false),
    ],

    'messaging' => [
        'default' => env('FIREBASE_MESSAGING_DEFAULT', 'default'),
    ],

    'project' => [
        'id' => env('FIREBASE_PROJECT_ID', 'gunung-gede-booking'),
    ],
];
