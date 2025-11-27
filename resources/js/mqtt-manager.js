/**
 * MqttManager
 *
 * This class automatically updates the UI based on the data attributes.
 *
 * Covers all backend events:
 * - customer.added
 * - customer.left
 * - customer.status_changed
 * - queue.updated
 */

class MqttManager {
    constructor(options = {}) {
        this.options = {
            locationId: options.locationId || 1,
            customerId: options.customerId || null,
            // Auto-detect UI elements based on standard data attributes
            autoUpdateUI: options.autoUpdateUI !== false, // Default to true
            // Custom callbacks for advanced use cases
            onCustomerAdded: options.onCustomerAdded,
            onCustomerLeft: options.onCustomerLeft,
            onCustomerStatusChanged: options.onCustomerStatusChanged,
            onQueueStatusUpdated: options.onQueueStatusUpdated,
            onConnectionStatus: options.onConnectionStatus,
            onError: options.onError,
            ...options,
        };

        this.mqttClient = null;
        this.isInitialized = false;
        this.messageHandlerRegistered = false; // Track if message handler is registered

        // Initialize MQTT connection
        this.init();
    }

    /**
     * Initialize MQTT connection using MqttClient
     */
    init() {
        if (this.isInitialized) return;

        // Wait for DOM to be ready before loading initial data
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.setupMqttConnection();
            });
        } else {
            this.setupMqttConnection();
        }

        this.isInitialized = true;
    }

    /**
     * Setup MQTT connection
     */
    setupMqttConnection() {
        // Wait for mqttClient to be available
        const checkMqttClient = () => {
            // Try to create mqttClient if MqttClient class is available but client doesn't exist
            if (!window.mqttClient && window.MqttClient && this.options.locationId) {
                try {
                    window.mqttClient = new window.MqttClient(this.options.locationId);
                } catch (error) {
                    console.error('MqttManager: Failed to create mqttClient:', error);
                }
            }

            if (window.mqttClient) {
                // Using MqttClient system
                this.setupMQTT();
            } else {
                // Waiting for MqttClient
                setTimeout(checkMqttClient, 100);
            }
        };

        checkMqttClient();
    }

    /**
     * Setup MQTT hooks
     */
    setupMQTT() {
        const mqttClient = window.mqttClient;

        // Prevent multiple message handlers from being registered globally
        if (window.mqttMessageHandlerRegistered) {
            return;
        }

        if (this.messageHandlerRegistered) {
            return;
        }

        // Update MQTT status if callback provided
        if (this.options.onConnectionStatus) {
            const updateStatus = () => {
                const status = mqttClient.getConnectionStatus();
                this.options.onConnectionStatus(status);
            };

            updateStatus();

            mqttClient.registerHook('connect', updateStatus);
            mqttClient.registerHook('disconnect', updateStatus);
        }

        // Listen for MQTT messages directly from MqttClient
        mqttClient.registerHook('message', (client, topic, data) => {
            // Route messages to appropriate handlers based on event type and topic
            if (
                data.event_type === 'customer.added' ||
                topic.includes('/queue/add') ||
                (topic.includes('/customer/') && topic.includes('/queue/join'))
            ) {
                this.handleCustomerAdded(data);
            } else if (
                data.event_type === 'customer.left' ||
                topic.includes('/queue/leave') ||
                (topic.includes('/customer/') && topic.includes('/queue/leave'))
            ) {
                this.handleCustomerLeft(data);
            } else if (
                data.event_type === 'customer.status_changed' ||
                topic.includes('/queue/status') ||
                (topic.includes('/customer/') && topic.includes('/queue/status'))
            ) {
                this.handleCustomerStatusChanged(data);
            } else if (
                data.event_type === 'queue.updated' ||
                topic.includes('/queue/updated') ||
                topic.includes('/queue/status')
            ) {
                this.handleQueueStatusUpdated(data);
            }
        });

        // Mark message handler as registered to prevent duplicates
        this.messageHandlerRegistered = true;
        window.mqttMessageHandlerRegistered = true; // Global flag

        // Ensure subscriptions reflect current location
        try {
            if (mqttClient.subscribeToTopics) {
                mqttClient.subscribeToTopics();
            }
        } catch (e) {
            // ignore
        }
    }

    /**
     * Handle customer added event with automatic UI updates
     */
    handleCustomerAdded(data) {
        // Automatic UI updates based on detected elements
        if (this.options.autoUpdateUI) {
            if (data.barber_id && typeof data.barber_queue_length === 'number') {
                this.updateQueueLength(data.barber_queue_length, data.barber_id);
            }
            this.updateQueueLength(data.current_queue_length);
            this.updateWaitTime(data.estimated_wait_time, true); // Personal wait time
            this.updatePosition(data.position);
        }

        // Custom callback if provided
        if (this.options.onCustomerAdded) {
            this.options.onCustomerAdded(data);
        }
    }

    /**
     * Handle customer left event with automatic UI updates
     */
    handleCustomerLeft(data) {
        // Automatic UI updates based on detected elements
        if (this.options.autoUpdateUI) {
            if (data.barber_id && typeof data.barber_queue_length === 'number') {
                this.updateQueueLength(data.barber_queue_length, data.barber_id);
            }
            this.updateQueueLength(data.current_queue_length);
            this.updateWaitTime(data.estimated_wait_time, false); // Global wait time
        }

        // Custom callback if provided
        if (this.options.onCustomerLeft) {
            this.options.onCustomerLeft(data);
        }
    }

    /**
     * Handle queue status updated event with automatic UI updates
     */
    handleQueueStatusUpdated(data) {
        // Automatic UI updates based on detected elements
        if (this.options.autoUpdateUI) {
            // Update global queue length and wait time
            if (typeof data.current_queue_length === 'number') {
                this.updateQueueLength(data.current_queue_length);
            }
            if (typeof data.estimated_wait_time === 'number') {
                this.updateWaitTime(data.estimated_wait_time, false); // Global wait time
            }

            // Update individual barber queue lengths if provided
            if (data.barber_snapshots) {
                Object.entries(data.barber_snapshots).forEach(([barberId, snapshot]) => {
                    if (typeof snapshot.queue_length === 'number') {
                        this.updateQueueLength(snapshot.queue_length, barberId);
                    }
                });
            }
        }

        // Custom callback if provided
        if (this.options.onQueueStatusUpdated) {
            this.options.onQueueStatusUpdated(data);
        }
    }

    /**
     * Handle customer status changed event with automatic UI updates
     */
    handleCustomerStatusChanged(data) {
        // Automatic UI updates based on detected elements
        if (this.options.autoUpdateUI) {
            if (data.barber_id && typeof data.barber_queue_length === 'number') {
                this.updateQueueLength(data.barber_queue_length, data.barber_id);
            }
            this.updateQueueLength(data.current_queue_length);
            this.updateWaitTime(data.estimated_wait_time, true); // Personal wait time
            this.updateCustomerStatus(data.status, data.status_change);
        }

        // Custom callback if provided
        if (this.options.onCustomerStatusChanged) {
            this.options.onCustomerStatusChanged(data);
        }
    }

    /**
     * Handle queue status update with automatic UI updates
     */
    handleQueueStatusUpdate(data) {
        // Automatic UI updates based on detected elements
        if (this.options.autoUpdateUI) {
            this.updateQueueLength(data.current_queue_length);
            this.updateWaitTime(data.estimated_wait_time, false); // Global wait time
        }

        // Custom callback if provided
        if (this.options.onQueueStatusUpdate) {
            this.options.onQueueStatusUpdate(data);
        }
    }

    /**
     * Update queue length in UI - updates ALL elements with data-queue-length
     */
    updateQueueLength(length, barberId = null) {
        const elements =
            barberId == null
                ? document.querySelectorAll('[data-queue-length]:not([data-barber-id])')
                : document.querySelectorAll(`[data-queue-length][data-barber-id="${barberId}"]`);
        elements.forEach((element) => {
            element.textContent = length;
        });
    }

    /**
     * Update wait time in UI - handles both global and personal wait times
     */
    updateWaitTime(waitTime, isPersonal = false) {
        // Only update personal/customer wait times, not barber-level wait times
        const elements = document.querySelectorAll('[data-wait-time]:not([data-barber-id])');
        elements.forEach((element) => {
            // Check if this element is for personal wait time
            const isPersonalElement =
                element.hasAttribute('data-personal-wait-time') ||
                element.hasAttribute('data-customer-id');
            // Update based on type
            if (isPersonal && isPersonalElement) {
                // Personal wait time - only update user-specific elements
                element.textContent = waitTime + ' minutes';
            } else if (!isPersonal && !isPersonalElement) {
                // Global wait time - only update global elements
                element.textContent = waitTime + ' minutes';
            }
        });
    }

    /**
     * Update position in UI - updates ALL elements with data-position
     */
    updatePosition(position) {
        const elements = document.querySelectorAll('[data-position]');
        elements.forEach((element) => {
            element.textContent = position || '-';
        });
    }

    /**
     * Update customer status in UI - updates ALL elements with data-customer-status
     */
    updateCustomerStatus(status) {
        const elements = document.querySelectorAll('[data-customer-status]');
        elements.forEach((element) => {
            element.textContent = status;
            element.className = this.getStatusClass(status);
        });
        // Updated customer status
    }

    /**
     * Get CSS class for status
     */
    getStatusClass(status) {
        const statusClasses = {
            waiting: 'text-yellow-600 bg-yellow-100',
            notified: 'text-blue-600 bg-blue-100',
            confirmed: 'text-green-600 bg-green-100',
            in_progress: 'text-purple-600 bg-purple-100',
            completed: 'text-gray-600 bg-gray-100',
            cancelled: 'text-red-600 bg-red-100',
            no_show: 'text-orange-600 bg-orange-100',
        };
        return statusClasses[status] || 'text-gray-600 bg-gray-100';
    }

    /**
     * Publish message to MQTT
     */
    publish(topic, message, qos = 1) {
        if (window.mqttClient) {
            return window.mqttClient.publish(topic, message, qos);
        }
        return false;
    }

    /**
     * Get connection status
     */
    getConnectionStatus() {
        if (window.mqttClient) {
            return window.mqttClient.getConnectionStatus();
        }
        return { connected: false };
    }
}

// Make MqttManager available globally
window.MqttManager = MqttManager;

// Export for use in other modules
export default MqttManager;
