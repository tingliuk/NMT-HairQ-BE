<?php

namespace App\Services;

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use Illuminate\Support\Facades\Log;
use Exception;

class MqttService
{
    private MqttClient $client;
    private ConnectionSettings $connectionSettings;
    private bool $isConnected = false;

    public function __construct()
    {
        $this->initializeConnection();
    }

    /**
     * Initialize MQTT connection settings
     */
    private function initializeConnection(): void
    {
        $this->connectionSettings = (new ConnectionSettings())
            ->setUsername(config('mqtt.username'))
            ->setPassword(config('mqtt.password'))
            ->setKeepAliveInterval(config('mqtt.keep_alive'))
            ->setConnectTimeout(config('mqtt.connect_timeout'));

        $this->client = new MqttClient(
            config('mqtt.host'),
            config('mqtt.port'),
            config('mqtt.client_id')
        );
    }

    /**
     * Connect to MQTT broker
     */
    public function connect(): bool
    {
        try {
            if (!$this->isConnected) {
                $this->client->connect($this->connectionSettings);
                $this->isConnected = true;
                Log::info('MQTT client connected successfully');
            }
            return true;
        } catch (Exception $e) {
            Log::error('MQTT connection failed: ' . $e->getMessage());
            $this->isConnected = false;
            return false;
        }
    }

    /**
     * Disconnect from MQTT broker
     */
    public function disconnect(): void
    {
        try {
            if ($this->isConnected) {
                $this->client->disconnect();
                $this->isConnected = false;
                Log::info('MQTT client disconnected');
            }
        } catch (Exception $e) {
            Log::error('MQTT disconnection error: ' . $e->getMessage());
        }
    }

    /**
     * Publish a message to a topic
     */
    public function publish(string $topic, array $payload, int $qos = 1): bool
    {
        try {
            if (!$this->connect()) {
                return false;
            }

            $message = json_encode($payload);
            $this->client->publish($topic, $message, $qos);
            
            Log::info("MQTT message published to {$topic}", ['payload' => $payload]);
            return true;
        } catch (Exception $e) {
            Log::error("MQTT publish failed for topic {$topic}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Subscribe to a topic
     */
    public function subscribe(string $topic, callable $callback, int $qos = 1): bool
    {
        try {
            if (!$this->connect()) {
                return false;
            }

            $this->client->subscribe($topic, $callback, $qos);
            Log::info("MQTT subscribed to topic: {$topic}");
            return true;
        } catch (Exception $e) {
            Log::error("MQTT subscription failed for topic {$topic}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Loop to process incoming messages
     */
    public function loop(int $timeout = 1): void
    {
        try {
            if ($this->isConnected) {
                $this->client->loop($timeout);
            }
        } catch (Exception $e) {
            Log::error('MQTT loop error: ' . $e->getMessage());
        }
    }

    /**
     * Publish queue update message
     */
    public function publishQueueUpdate(int $locationId, array $queueData): bool
    {
        $topic = $this->buildTopic('queue.update', $locationId);
        $payload = [
            'location_id' => $locationId,
            'timestamp' => now()->toISOString(),
            'queue_data' => $queueData,
            'type' => 'queue_update'
        ];

        return $this->publish($topic, $payload, config('mqtt.qos.queue_updates'));
    }

    /**
     * Publish notification message
     */
    public function publishNotification(int $locationId, string $type, array $notificationData): bool
    {
        $topic = $this->buildTopic("notifications.{$type}", $locationId);
        $payload = [
            'location_id' => $locationId,
            'timestamp' => now()->toISOString(),
            'notification_type' => $type,
            'data' => $notificationData,
            'type' => 'notification'
        ];

        return $this->publish($topic, $payload, config('mqtt.qos.notifications'));
    }

    /**
     * Publish service status update
     */
    public function publishServiceUpdate(int $locationId, string $action, array $serviceData): bool
    {
        $topic = $this->buildTopic("service.{$action}", $locationId);
        $payload = [
            'location_id' => $locationId,
            'timestamp' => now()->toISOString(),
            'service_action' => $action,
            'data' => $serviceData,
            'type' => 'service_update'
        ];

        return $this->publish($topic, $payload, config('mqtt.qos.queue_updates'));
    }

    /**
     * Build topic string with location ID
     */
    private function buildTopic(string $topicKey, int $locationId): string
    {
        $topic = config("mqtt.topics.{$topicKey}");
        return str_replace('{location_id}', $locationId, $topic);
    }

    /**
     * Get full topic with prefix
     */
    public function getFullTopic(string $topicKey, int $locationId): string
    {
        $prefix = config('mqtt.topics.prefix');
        $topic = $this->buildTopic($topicKey, $locationId);
        return "{$prefix}/{$topic}";
    }

    /**
     * Check if client is connected
     */
    public function isConnected(): bool
    {
        return $this->isConnected;
    }

    /**
     * Get connection status
     */
    public function getConnectionStatus(): array
    {
        return [
            'connected' => $this->isConnected,
            'host' => config('mqtt.host'),
            'port' => config('mqtt.port'),
            'client_id' => config('mqtt.client_id')
        ];
    }
}
