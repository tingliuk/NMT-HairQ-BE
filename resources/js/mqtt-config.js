/**
 * MQTT Configuration
 *
 * Centralized configuration for MQTT client settings, topics, and QoS levels
 * This mirrors the backend configuration structure for consistency
 */

export const MQTT_CONFIG = {
    // Connection settings
    connection: {
        host: 'localhost',
        port: 9002, // WebSocket port for frontend (non-TLS) - maps to internal 9001
        protocol: 'ws', // WebSocket for frontend (non-TLS)
        clean: true,
        reconnectPeriod: 0, // Disable automatic reconnection
        connectTimeout: 30000,
        keepalive: 60,
        maxReconnectAttempts: 5,
        reconnectDelay: 1000,
        // SSL/TLS settings for production
        rejectUnauthorized: false,
    },

    // Topic structure (mirrors backend config)
    topics: {
        // Location-specific queue topics
        queue: {
            add: '{location_id}/queue/add',
            leave: '{location_id}/queue/leave',
            status: '{location_id}/queue/status',
        },

        // Customer-specific queue topics
        customer: {
            queue_join: 'customer/{customer_id}/queue/join',
            queue_leave: 'customer/{customer_id}/queue/leave',
            status: 'customer/{customer_id}/queue/status',
        },
    },

    // QoS levels for different message types
    qos: {
        queue_updates: 1, // Important but can handle duplicates
        notifications: 2, // Critical - must be delivered exactly once
        status_updates: 1, // General status information
    },

    // Event type mappings
    eventTypes: {
        'customer.added': 'queue.add',
        'customer.left': 'queue.leave',
        'customer.status_changed': 'customer.status',
        'queue.updated': 'queue.status',
    },

    // Retry settings
    retry: {
        maxAttempts: 3,
        delay: 1000,
        backoffMultiplier: 2,
    },

    // Notification settings
    notifications: {
        enabled: true,
        requireInteraction: true,
        autoClose: 10000,
        actions: [
            { action: 'view', title: 'View Queue' },
            { action: 'dismiss', title: 'Dismiss' },
        ],
    },
};

/**
 * Get topic with location ID substitution
 */
export function getLocationTopic(topicKey, locationId) {
    const topic = MQTT_CONFIG.topics.queue[topicKey];
    return topic ? topic.replace('{location_id}', locationId) : null;
}

/**
 * Get customer topic with customer ID substitution
 */
export function getCustomerTopic(topicKey, customerId) {
    const topic = MQTT_CONFIG.topics.customer[topicKey];
    return topic ? topic.replace('{customer_id}', customerId) : null;
}

/**
 * Get QoS level for event type
 */
export function getQosForEventType(eventType) {
    const qosMapping = {
        'customer.status_changed': MQTT_CONFIG.qos.notifications,
        'customer.notified': MQTT_CONFIG.qos.notifications,
        'position.changed': MQTT_CONFIG.qos.queue_updates,
        'queue.updated': MQTT_CONFIG.qos.queue_updates,
        'barber.availability_changed': MQTT_CONFIG.qos.status_updates,
    };

    return qosMapping[eventType] || MQTT_CONFIG.qos.queue_updates;
}

/**
 * Get all topics for a location
 */
export function getLocationTopics(locationId) {
    return [
        getLocationTopic('add', locationId),
        getLocationTopic('leave', locationId),
        getLocationTopic('status', locationId),
    ].filter(Boolean);
}

/**
 * Get all topics for a customer
 */
export function getCustomerTopics(customerId) {
    return [
        getCustomerTopic('queue_join', customerId),
        getCustomerTopic('queue_leave', customerId),
        getCustomerTopic('status', customerId),
    ].filter(Boolean);
}

/**
 * Create MQTT client configuration
 */
export function createMqttConfig(overrides = {}) {
    return {
        ...MQTT_CONFIG.connection,
        ...overrides,
    };
}

export default MQTT_CONFIG;
