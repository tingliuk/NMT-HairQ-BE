/**
 * MQTT Client - Frontend Implementation
 *
 * This class provides a MQTT client for the frontend. It includes connection management, error handling,
 * reconnection logic, business logic, notifications and a hook system for monitoring and debugging.
 */

import mqtt from 'mqtt';
import { MQTT_CONFIG, getCustomerTopics, getLocationTopics } from './mqtt-config.js';

class MqttClient {
    constructor(config = {}) {
        // MQTT Configuration - use MQTT_CONFIG as base, then override with passed config
        this.config = {
            ...MQTT_CONFIG.connection,
            ...config,
            clientId:
                config.clientId ||
                `mqttjs_${Date.now()}_${Math.random().toString(36).slice(2, 11)}_${Math.floor(Math.random() * 10000)}_${Math.random().toString(36).slice(2, 7)}`, // Unique client ID
        };

        // Connection state
        this.client = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = config.maxReconnectAttempts || 5;
        this.reconnectDelay = config.reconnectDelay || 1000;
        this.subscribedTopics = new Set();
        this.messageQueue = [];
        this.isReconnecting = false;

        // Business logic properties
        // Use locationId from config if provided, otherwise get from DOM/URL
        this.currentLocationId = config.locationId || this.getCurrentLocationId();
        this.currentCustomerId = this.getCurrentCustomerId();
        this.notificationPermission = null;
        this.hasSubscribedToTopics = false; // Track if topics have been subscribed

        // Hook system
        this.hooks = {
            connect: [],
            disconnect: [],
            reconnect: [],
            error: [],
            message: [],
            publish: [],
        };

        // Initialize the system
        this.init();
    }

    // ===== INITIALIZATION =====

    /**
     * Initialize the MQTT system
     */
    async init() {
        try {
            await this.requestNotificationPermission();
            await this.connect();
        } catch (error) {
            console.error('Failed to initialize MQTT client:', error);
        }
    }

    /**
     * Request browser notification permission
     */
    async requestNotificationPermission() {
        if ('Notification' in window) {
            try {
                // Check current permission first
                if (Notification.permission === 'default') {
                    this.notificationPermission = await Notification.requestPermission();
                } else {
                    this.notificationPermission = Notification.permission;
                }
            } catch (error) {
                // Permission request failed (user blocked, etc.) - don't block connection
                console.warn('Notification permission request failed:', error);
                this.notificationPermission = Notification.permission || 'denied';
            }
        }
    }

    // ===== CONNECTION MANAGEMENT =====

    /**
     * Connect to MQTT broker
     */
    async connect() {
        try {
            // Connecting to MQTT broker
            this.client = mqtt.connect(this.config);
            this.setupEventHandlers();

            return new Promise((resolve, reject) => {
                const timeout = setTimeout(() => {
                    reject(new Error('Connection timeout'));
                }, this.config.connectTimeout);

                this.client.on('connect', () => {
                    clearTimeout(timeout);
                    this.isConnected = true;
                    this.reconnectAttempts = 0;
                    this.isReconnecting = false;
                    this.triggerHooks('connect', [this, false]);
                    this.processMessageQueue();
                    this.subscribeToTopics();
                    resolve(true);
                });

                this.client.on('error', (error) => {
                    clearTimeout(timeout);
                    console.error('MqttClient: Connection error', error, {
                        host: this.config.host,
                        port: this.config.port,
                        protocol: this.config.protocol,
                        clientId: this.config.clientId,
                        errorMessage: error?.message,
                        errorCode: error?.code,
                    });
                    this.triggerHooks('error', [this, error]);
                    reject(error);
                });

                this.client.on('close', () => {
                    this.isConnected = false;
                });

                this.client.on('offline', () => {
                    this.isConnected = false;
                });
            });
        } catch (error) {
            this.triggerHooks('error', [this, error]);
            throw error;
        }
    }

    /**
     * Setup MQTT event handlers
     */
    setupEventHandlers() {
        this.client.on('reconnect', () => {
            this.isReconnecting = true;
            this.triggerHooks('reconnect', [this]);
        });

        this.client.on('close', () => {
            this.isConnected = false;
            this.triggerHooks('disconnect', [this]);
        });

        this.client.on('error', (error) => {
            this.triggerHooks('error', [this, error]);
        });

        this.client.on('message', (topic, message, packet) => {
            this.handleMessage(topic, message, packet);
        });
    }

    /**
     * Disconnect from MQTT broker
     */
    disconnect() {
        if (this.client) {
            this.client.end();
            this.isConnected = false;
        }
    }

    // ===== MESSAGE HANDLING =====

    /**
     * Handle incoming MQTT messages
     */
    handleMessage(topic, message, packet) {
        try {
            const data = JSON.parse(message.toString());

            // Extract event type from data or topic
            const eventType = data.event_type || this.extractEventTypeFromTopic(topic);

            // Handle notifications for important events
            this.handleNotifications(eventType, data);

            // Trigger hooks for other components
            this.triggerHooks('message', [this, topic, data, packet.qos, packet.retain]);
        } catch (error) {
            console.error('Failed to parse MQTT message:', error);
            this.triggerHooks('error', [this, error]);
        }
    }

    /**
     * Extract event type from topic
     */
    extractEventTypeFromTopic(topic) {
        // Handle customer-specific topics: customer/{customer_id}/queue/{action}
        if (topic.includes('/customer/') && topic.includes('/queue/')) {
            const action = topic.split('/').pop();
            const customerTopicMapping = {
                join: 'customer.added',
                leave: 'customer.left',
                status: 'customer.status_changed',
            };
            return customerTopicMapping[action] || 'customer.status_changed';
        }

        // Handle location-specific topics: {location_id}/queue/{action}
        const topicParts = topic.split('/');
        const action = topicParts[topicParts.length - 1];

        const topicMapping = {
            add: 'customer.added',
            leave: 'customer.left',
            status: 'queue.updated',
        };

        return topicMapping[action] || 'queue.updated';
    }

    // ===== SUBSCRIPTION MANAGEMENT =====

    /**
     * Subscribe to all relevant topics for current location and customer
     */
    subscribeToTopics() {
        // Check if we've already subscribed to avoid duplicates
        if (this.hasSubscribedToTopics) {
            return;
        }

        const topics = [];
        const qos = MQTT_CONFIG.qos.queue_updates;

        // Add location-specific topics
        const locationTopics = getLocationTopics(this.currentLocationId);
        Object.values(locationTopics).forEach((topic) => {
            topics.push({ topic, qos });
        });

        // Add customer-specific topics if customer is logged in
        if (this.currentCustomerId) {
            const customerTopics = getCustomerTopics(this.currentCustomerId);
            Object.values(customerTopics).forEach((topic) => {
                topics.push({ topic, qos });
            });
        }

        // Subscribe to all topics at once
        if (topics.length > 0) {
            this.subscribeMultiple(topics);
            this.hasSubscribedToTopics = true; // Mark as subscribed to prevent duplicates
        } else {
            console.warn(
                'MqttClient: No topics to subscribe to for location',
                this.currentLocationId
            );
        }
    }

    /**
     * Subscribe to multiple topics at once
     */
    subscribeMultiple(topics) {
        if (!this.client || !this.isConnected) {
            console.warn('MQTT client not connected, queuing subscriptions');
            this.messageQueue.push({ type: 'subscribeMultiple', topics });
            return false;
        }

        // Convert topics array to MQTT format
        const mqttTopics = {};
        topics.forEach(({ topic, qos }) => {
            mqttTopics[topic] = { qos };
        });

        this.client.subscribe(mqttTopics, (error) => {
            if (error) {
                console.error('Failed to subscribe to topics:', error);
                this.triggerHooks('error', [this, error]);
            } else {
                topics.forEach(({ topic }) => {
                    this.subscribedTopics.add(topic);
                });
            }
        });

        return true;
    }

    /**
     * Subscribe to a topic with QoS level
     */
    subscribe(topic, options = {}) {
        if (!this.client || !this.isConnected) {
            this.messageQueue.push({ type: 'subscribe', topic, options });
            return false;
        }

        const qos = options.qos || 1;

        this.client.subscribe(topic, { qos }, (error) => {
            if (error) {
                console.error(`Failed to subscribe to ${topic}:`, error);
                this.triggerHooks('error', [this, error]);
            } else {
                // Successfully subscribed to topic
                this.subscribedTopics.add(topic);
            }
        });

        return true;
    }

    /**
     * Unsubscribe from a topic
     */
    unsubscribe(topic) {
        if (!this.client || !this.isConnected) {
            this.messageQueue.push({ type: 'unsubscribe', topic });
            return false;
        }

        this.client.unsubscribe(topic, (error) => {
            if (error) {
                this.triggerHooks('error', [this, error]);
            } else {
                this.subscribedTopics.delete(topic);
            }
        });

        return true;
    }

    // ===== PUBLISHING =====

    /**
     * Publish a message to a topic
     */
    publish(topic, message, qos = 1, retain = false) {
        if (!this.client || !this.isConnected) {
            this.messageQueue.push({ type: 'publish', topic, message, qos, retain });
            return false;
        }

        const messageString = typeof message === 'string' ? message : JSON.stringify(message);

        this.client.publish(topic, messageString, { qos, retain }, (error) => {
            if (error) {
                this.triggerHooks('error', [this, error]);
            } else {
                this.triggerHooks('publish', [this, topic, message, null, qos, retain]);
            }
        });

        return true;
    }

    // ===== NOTIFICATIONS =====

    /**
     * Handle notifications for important events
     */
    handleNotifications(eventType, data) {
        if (!data || !data.customer_name) return;

        switch (eventType) {
            case 'customer.status_changed':
                if (data.status === 'notified') {
                    this.showNotification(
                        'Your Turn is Ready!',
                        `${data.customer_name}, ${data.barber_name || 'Available Barber'} is ready for you.`,
                        { tag: 'customer-notified', data: data }
                    );
                }
                break;
            case 'customer.left':
                if (data.reason === 'cancelled') {
                    this.showNotification(
                        'Queue Update',
                        `${data.customer_name} has been removed from the queue.`
                    );
                }
                break;
            case 'customer.added':
                if (data.customer_name && data.position) {
                    this.showNotification(
                        'Queue Update',
                        `${data.customer_name} joined the queue at position ${data.position}.`
                    );
                }
                break;
        }
    }

    /**
     * Show browser notification
     */
    showNotification(title, body, options = {}) {
        if (this.notificationPermission === 'granted') {
            const notification = new Notification(title, {
                body: body,
                ...options,
            });

            // Auto-close after 10 seconds
            setTimeout(() => {
                notification.close();
            }, 10000);

            return notification;
        }
    }

    // ===== UTILITY METHODS =====

    /**
     * Get current location ID from URL or data attributes
     */
    getCurrentLocationId() {
        // Try to get from URL parameter
        const urlParams = new URLSearchParams(window.location.search);
        const locationId = urlParams.get('location_id');
        if (locationId) return parseInt(locationId);

        // Try to get from data attribute
        const locationElement = document.querySelector('[data-location-id]');
        if (locationElement) {
            return parseInt(locationElement.getAttribute('data-location-id'));
        }

        // Default fallback
        return 1;
    }

    /**
     * Get current customer ID from authentication or data attributes
     */
    getCurrentCustomerId() {
        // Try to get from data attribute
        const customerElement = document.querySelector('[data-customer-id]');
        if (customerElement) {
            const customerId = customerElement.getAttribute('data-customer-id');
            return customerId !== 'null' ? parseInt(customerId) : null;
        }

        return null;
    }

    /**
     * Get QoS level for a topic
     */
    getQosForTopic(topic) {
        if (topic.includes('/notifications/')) {
            return MQTT_CONFIG.qos.notifications;
        } else if (topic.includes('/admin/')) {
            return MQTT_CONFIG.qos.admin_commands;
        } else if (topic.includes('/queue/')) {
            return MQTT_CONFIG.qos.queue_updates;
        }
        return MQTT_CONFIG.qos.status_updates;
    }

    /**
     * Get topic for event type
     */
    getTopicForEvent(eventType) {
        const topicMapping = {
            'customer.added': `${this.currentLocationId}/queue/add`,
            'customer.left': `${this.currentLocationId}/queue/leave`,
            'customer.status_changed': `customer/${this.currentCustomerId}/queue/status`,
            'queue.updated': `${this.currentLocationId}/queue/status`,
        };
        return topicMapping[eventType] || `${this.currentLocationId}/queue/status`;
    }

    /**
     * Get connection status with additional info
     */
    getConnectionStatus() {
        return {
            connected: this.isConnected,
            clientId: this.config.clientId,
            host: this.config.host,
            port: this.config.port,
            subscribedTopics: Array.from(this.subscribedTopics),
            currentLocationId: this.currentLocationId,
            currentCustomerId: this.currentCustomerId,
        };
    }

    // ===== HOOK SYSTEM =====

    /**
     * Register a hook for monitoring
     */
    registerHook(event, callback) {
        if (this.hooks[event]) {
            this.hooks[event].push(callback);
        }
    }

    /**
     * Unregister a hook
     */
    unregisterHook(event, callback) {
        if (this.hooks[event]) {
            const index = this.hooks[event].indexOf(callback);
            if (index > -1) {
                this.hooks[event].splice(index, 1);
            }
        }
    }

    /**
     * Trigger hooks for an event
     */
    triggerHooks(event, args) {
        if (this.hooks && this.hooks[event] && Array.isArray(this.hooks[event])) {
            this.hooks[event].forEach((callback) => {
                try {
                    callback(...args);
                } catch (error) {
                    console.error(`Hook error for ${event}:`, error);
                }
            });
        }
    }

    // ===== MESSAGE QUEUE =====

    /**
     * Process queued messages when connected
     */
    processMessageQueue() {
        while (this.messageQueue.length > 0) {
            const message = this.messageQueue.shift();

            switch (message.type) {
                case 'subscribe':
                    this.subscribe(message.topic, message.options);
                    break;
                case 'subscribeMultiple':
                    this.subscribeMultiple(message.topics);
                    break;
                case 'unsubscribe':
                    this.unsubscribe(message.topic);
                    break;
                case 'publish':
                    this.publish(message.topic, message.message, message.qos, message.retain);
                    break;
            }
        }
    }

    // ===== UTILITY METHODS =====

    /**
     * Check if subscribed to a topic
     */
    isSubscribed(topic) {
        return this.subscribedTopics.has(topic);
    }

    /**
     * Clear all subscriptions
     */
    clearSubscriptions() {
        this.subscribedTopics.forEach((topic) => {
            this.unsubscribe(topic);
        });
    }
}

// Export to global scope for use in other scripts
window.MqttClient = MqttClient;

export default MqttClient;
