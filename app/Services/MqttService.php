<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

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

        // Configure TLS if enabled
        if (config('mqtt.tls.enabled', false)) {
            $this->connectionSettings->setUseTls(true);
            $this->connectionSettings->setTlsVerifyPeer(config('mqtt.tls.verify_peer', true));
            $this->connectionSettings->setTlsVerifyPeerName(config('mqtt.tls.verify_peer_name', true));
            $this->connectionSettings->setTlsSelfSignedAllowed(config('mqtt.tls.allow_self_signed', true));
            
            // Set certificate files if they exist
            if (config('mqtt.tls.ca_file') && file_exists(config('mqtt.tls.ca_file'))) {
                $this->connectionSettings->setTlsCertificateAuthorityFile(config('mqtt.tls.ca_file'));
            }
            if (config('mqtt.tls.cert_file') && file_exists(config('mqtt.tls.cert_file'))) {
                $this->connectionSettings->setTlsClientCertificateFile(config('mqtt.tls.cert_file'));
            }
            if (config('mqtt.tls.key_file') && file_exists(config('mqtt.tls.key_file'))) {
                $this->connectionSettings->setTlsClientCertificateKeyFile(config('mqtt.tls.key_file'));
            }
        }

        $this->client = new MqttClient(
            config('mqtt.host'),
            config('mqtt.port'),
            config('mqtt.client_id') ?: 'hairq-backend-php-' . uniqid()
        );
    }

    /**
     * Connect to MQTT broker
     */
    public function connect(): bool
    {
        try {
            if (! $this->isConnected) {
                $host = config('mqtt.host');
                $port = config('mqtt.port');
                
                Log::info("Connecting to MQTT broker", [
                    'host' => $host,
                    'port' => $port,
                ]);
                
                $this->client->connect($this->connectionSettings);
                $this->isConnected = true;
                
                Log::info("MQTT connected successfully", [
                    'host' => $host,
                    'port' => $port,
                ]);
            }

            return true;
        } catch (Exception $e) {
            $this->isConnected = false;
            Log::error('MQTT connection error', [
                'error' => $e->getMessage(),
                'host' => config('mqtt.host'),
                'port' => config('mqtt.port'),
                'trace' => $e->getTraceAsString(),
            ]);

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
            }
        } catch (Exception $e) {
            Log::error('MQTT disconnection error: ' . $e->getMessage());
        }
    }

    /**
     * Publish a message to a topic.
     *
     * Note: The PhpMqtt library queues messages but doesn't transmit them automatically.
     * We call loop() with a very short timeout to send messages without blocking.
     */
    public function publish(string $topic, array $payload, int $qos = 0): bool
    {
        try {
            if (! $this->connect()) {
                Log::warning("MQTT publish failed - not connected", [
                    'topic' => $topic,
                ]);

                return false;
            }

            $message = json_encode($payload);
            
            $this->client->publish($topic, $message, $qos);
            
            // Send immediately with 100ms timeout (non-blocking)
            $this->client->loop(false, true, 0.1);
            
            Log::info("MQTT message published", [
                'topic' => $topic,
                'qos' => $qos,
                'message_size' => strlen($message),
                'event_type' => $payload['event_type'] ?? 'unknown',
            ]);
            
            return true;
        } catch (Exception $e) {
            Log::error("MQTT publish exception", [
                'topic' => $topic,
                'error' => $e->getMessage(),
                'connected' => $this->isConnected,
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * Subscribe to a topic
     */
    public function subscribe(string $topic, callable $callback, int $qos = 1): bool
    {
        try {
            if (! $this->connect()) {
                return false;
            }

            $this->client->subscribe($topic, $callback, $qos);

            return true;
        } catch (Exception $e) {
            Log::error("MQTT subscription failed for topic {$topic}: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Get general queue topic
     */
    public function getGeneralQueueTopic(string $topicKey, int $locationId): string
    {
        $topic = config("mqtt.topics.{$topicKey}");

        return str_replace('{location_id}', $locationId, $topic);
    }

    /**
     * Get customer-specific topic
     */
    public function getCustomerTopic(string $topicKey, int $customerId): string
    {
        $topic = config("mqtt.topics.customer.{$topicKey}");

        return str_replace('{customer_id}', $customerId, $topic);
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
            'client_id' => config('mqtt.client_id'),
        ];
    }
}
