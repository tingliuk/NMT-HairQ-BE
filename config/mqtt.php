<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MQTT Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for MQTT broker connection and topics
    | Used for real-time queue updates in the barbershop system
    |
    */

    'host' => env('MQTT_HOST', 'localhost'),
    'port' => env('MQTT_PORT', 1883),
    'username' => env('MQTT_USERNAME', null),
    'password' => env('MQTT_PASSWORD', null),
    'client_id' => env('MQTT_CLIENT_ID', 'hairq_' . uniqid()),
    'keep_alive' => env('MQTT_KEEP_ALIVE', 60),
    'clean_session' => env('MQTT_CLEAN_SESSION', true),
    'connect_timeout' => env('MQTT_CONNECT_TIMEOUT', 10),
    'tls' => env('MQTT_TLS', false),
    'tls_cert' => env('MQTT_TLS_CERT', null),
    'tls_key' => env('MQTT_TLS_KEY', null),
    'tls_ca' => env('MQTT_TLS_CA', null),

    /*
    |--------------------------------------------------------------------------
    | MQTT Topics
    |--------------------------------------------------------------------------
    |
    | Topic structure for different types of messages
    | Format: barbershop/{location_id}/{action}/{type}
    |
    */

    'topics' => [
        'prefix' => 'hairq',
        
        // Queue Management
        'queue' => [
            'join' => '{location_id}/queue/join',
            'leave' => '{location_id}/queue/leave',
            'update' => '{location_id}/queue/update',
            'position' => '{location_id}/queue/position',
            'status' => '{location_id}/queue/status',
        ],
        
        // Service Management
        'service' => [
            'start' => '{location_id}/service/start',
            'complete' => '{location_id}/service/complete',
            'cancel' => '{location_id}/service/cancel',
        ],
        
        // Notifications
        'notifications' => [
            'approaching' => '{location_id}/notifications/approaching',
            'reminder' => '{location_id}/notifications/reminder',
            'delay' => '{location_id}/notifications/delay',
            'ready' => '{location_id}/notifications/ready',
        ],
        
        // Admin Updates
        'admin' => [
            'status' => '{location_id}/admin/status',
            'availability' => '{location_id}/admin/availability',
        ],
        
        // System Events
        'system' => [
            'location_open' => '{location_id}/system/open',
            'location_close' => '{location_id}/system/close',
            'maintenance' => '{location_id}/system/maintenance',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | MQTT QoS Levels
    |--------------------------------------------------------------------------
    |
    | Quality of Service levels for different message types
    | 0: At most once (fire and forget)
    | 1: At least once (acknowledged delivery)
    | 2: Exactly once (guaranteed delivery)
    |
    */

    'qos' => [
        'queue_updates' => 1,      // Important but can handle duplicates
        'notifications' => 2,      // Critical - must be delivered exactly once
        'admin_updates' => 1,      // Important but can handle duplicates
        'system_events' => 2,      // Critical system status changes
    ],

    /*
    |--------------------------------------------------------------------------
    | Retry Settings
    |--------------------------------------------------------------------------
    |
    | Retry configuration for failed connections and message delivery
    |
    */

    'retry' => [
        'max_attempts' => 3,
        'delay' => 1000, // milliseconds
        'backoff_multiplier' => 2,
    ],
];
