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
    'tls' => [
        'enabled' => env('MQTT_TLS_ENABLED', false),
        'ca_file' => env('MQTT_TLS_CA_FILE', base_path('mqtt/certs/ca-cert.pem')),
        'cert_file' => env('MQTT_TLS_CERT_FILE', base_path('mqtt/certs/client-cert.pem')),
        'key_file' => env('MQTT_TLS_KEY_FILE', base_path('mqtt/certs/client-key.pem')),
        'verify_peer' => env('MQTT_TLS_VERIFY_PEER', true),
        'verify_peer_name' => env('MQTT_TLS_VERIFY_PEER_NAME', true),
        'allow_self_signed' => env('MQTT_TLS_ALLOW_SELF_SIGNED', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | MQTT Topics
    |--------------------------------------------------------------------------
    |
    | Topic structure for different types of messages
    |
    */

    'topics' => [
        // Location-specific queue topics
        'queue' => [
            'add' => '{location_id}/queue/add',
            'leave' => '{location_id}/queue/leave',
            'status' => '{location_id}/queue/status',
        ],

        // Customer-specific queue topics
        'customer' => [
            'queue_join' => 'customer/{customer_id}/queue/join',
            'queue_leave' => 'customer/{customer_id}/queue/leave',
            'status' => 'customer/{customer_id}/queue/status',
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
