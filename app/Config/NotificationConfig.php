<?php

namespace App\Config;

class NotificationConfig
{
    /**
     * Get notification configuration for all queue-related notifications.
     */
    public static function getNotifications(): array
    {
        return [
            'customer_called' => [
                'title' => 'You\'re Called!',
                'body' => 'Please proceed to {barber_name} for your service',
            ],
            'position_changed' => [
                'title' => 'You\'re Next!',
                'body' => 'You\'re next in line! Get ready - you\'ll be called soon',
            ],
            'customer_cancelled' => [
                'title' => 'Queue Cancelled',
                'body' => 'Your queue entry has been cancelled',
            ],
        ];
    }

    /**
     * Get notification title for a specific type.
     */
    public static function getTitle(string $type): string
    {
        $notifications = self::getNotifications();
        return $notifications[$type]['title'] ?? 'Queue Notification';
    }

    /**
     * Get notification body for a specific type with data interpolation.
     */
    public static function getBody(string $type, array $data = []): string
    {
        $notifications = self::getNotifications();
        $body = $notifications[$type]['body'] ?? 'There\'s an update to the queue';
        
        // Replace placeholders with actual data
        foreach ($data as $key => $value) {
            $body = str_replace('{' . $key . '}', $value ?? '', $body);
        }
        
        return $body;
    }

    /**
     * Check if a notification type is supported.
     */
    public static function isSupported(string $type): bool
    {
        return array_key_exists($type, self::getNotifications());
    }
}
