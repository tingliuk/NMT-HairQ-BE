<?php

return [
    'project_id' => env('FIREBASE_PROJECT_ID'),
    'private_key_id' => env('FIREBASE_PRIVATE_KEY_ID'),
    'private_key' => env('FIREBASE_PRIVATE_KEY'),
    'client_email' => env('FIREBASE_CLIENT_EMAIL'),
    'client_id' => env('FIREBASE_CLIENT_ID'),
    'auth_uri' => env('FIREBASE_AUTH_URI', 'https://accounts.google.com/o/oauth2/auth'),
    'token_uri' => env('FIREBASE_TOKEN_URI', 'https://oauth2.googleapis.com/token'),
    'auth_provider_x509_cert_url' => env('FIREBASE_AUTH_PROVIDER_X509_CERT_URL', 'https://www.googleapis.com/oauth2/v1/certs'),
    'client_x509_cert_url' => env('FIREBASE_CLIENT_X509_CERT_URL'),

    // Web Push Configuration
    'web' => [
        'notification' => [
            'title' => 'Queue Update',
            'body' => 'Your queue status has been updated',
            'icon' => '/favicon.ico',
            'badge' => '/favicon.ico',
            'click_action' => '/queue/status',
        ],
    ],

    // FCM Configuration
    'fcm' => [
        'server_key' => env('FIREBASE_SERVER_KEY'),
        'vapid_key' => env('FIREBASE_VAPID_KEY'),
    ],
];
