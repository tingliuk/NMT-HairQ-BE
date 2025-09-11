/**
 * Queue Notifications - Real time WebSocket and FCM Integration
 * 
 * This file handles all queue notifications automatically. You just need to:
 * 1. Add data attributes to your HTML
 * 2. The system will automatically show notifications and update UI
 * 
 * WHAT IT DOES:
 * - Pusher WebSocket events for real time updates
 * - Browser notifications for important events 
 * - FCM notifications for important events(Not implemented yet fully)
 * - UI updates based on queue changes
 * 
 * CUSTOM EVENTS (window.dispatchEvent):
 * These custom events are broadcasted to allow multiple dashboard pages and 
 * components to react to queue changes in real-time. Each event includes 
 * detailed data about what happened.
 * 
 * Available Custom Events:
 * - queue:customer-added        - New customer joined the queue
 * - queue:customer-notified     - Customer was called/notified
 * - queue:customer-confirmed    - Customer confirmed they're ready
 * - queue:customer-in-progress  - Customer's service started
 * - queue:customer-completed    - Customer's service finished
 * - queue:customer-cancelled    - Customer was removed from queue
 * - queue:customer-no-show      - Customer didn't show up
 * - queue:position-changed      - Queue positions were updated
 * - queue:barber-availability-changed 
 * - queue:status-updated        - General queue status updated
 * 
 * // Show custom notification
 * window.queueNotifications.showNotification('Title', 'Message');
 */

class QueueNotifications {
    constructor() {
        this.echo = Echo;
        this.notificationPermission = null;
        this.currentLocationId = this.getCurrentLocationId();
        this.currentCustomerId = this.getCurrentCustomerId();
        
        this.init();
    }

    init() {
        this.requestNotificationPermission();
        this.setupPusherListeners();
        this.setupFCMListeners();
    }

    /**
     * Request browser notification permission
     */
    async requestNotificationPermission() {
        if ('Notification' in window) {
            this.notificationPermission = await Notification.requestPermission();
        }
    }

    /**
     * Get current location ID using data attribute
     * Team: Add data-location-id="{{ $location->id }}" to your HTML
     */
    getCurrentLocationId() {
        const locationElement = document.querySelector('[data-location-id]');
        if (locationElement) {
            return locationElement.getAttribute('data-location-id');
        }
        
        return null;
    }

    /**
     * Get current customer ID using data attribute
     * Team: Add data-customer-id="{{ }}" to your HTML
     */
    getCurrentCustomerId() {
        const customerElement = document.querySelector('[data-customer-id]');
        if (customerElement) {
            return customerElement.getAttribute('data-customer-id');
        }
            
        return null;
    }

    /**
     * Setup Pusher WebSocket listeners
     */
    setupPusherListeners() {
        if (!this.echo) {
            console.warn('Echo not available, skipping Pusher setup');
            return;
        }

        // Listen to location-wide events (Updates for staff/admin and general queue)
        if (this.currentLocationId) {
            this.echo.channel(`location.${this.currentLocationId}`)
                .listen('.customer.added', (e) => this.handleCustomerAdded(e))
                .listen('.customer.notified', (e) => this.handleCustomerNotified(e))
                .listen('.customer.confirmed', (e) => this.handleCustomerConfirmed(e))
                .listen('.customer.in_progress', (e) => this.handleCustomerInProgress(e))
                .listen('.customer.completed', (e) => this.handleCustomerCompleted(e))
                .listen('.customer.cancelled', (e) => this.handleCustomerCancelled(e))
                .listen('.customer.no_show', (e) => this.handleCustomerNoShow(e))
                .listen('.position.changed', (e) => this.handlePositionChanged(e))
                .listen('.barber.availability_changed', (e) => this.handleBarberAvailabilityChanged(e))
                .listen('.queue.status_updated', (e) => this.handleQueueStatusUpdated(e));
        }

        // Listen to customer-specific events (Updates for customer)
        if (this.currentCustomerId) {
            this.echo.channel(`customer.${this.currentCustomerId}`)
                .listen('.customer.added', (e) => this.handleCustomerAdded(e))
                .listen('.customer.notified', (e) => this.handleCustomerNotified(e))
                .listen('.customer.confirmed', (e) => this.handleCustomerConfirmed(e))
                .listen('.customer.cancelled', (e) => this.handleCustomerCancelled(e))
                .listen('.position.changed', (e) => this.handlePositionChanged(e));
        }
    }

    /**
     * Setup FCM listeners (for when FCM is implemented)
     */
    setupFCMListeners() {
        // Listen for FCM messages from service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.addEventListener('message', (event) => {
                if (event.data && event.data.type === 'FCM_MESSAGE') {
                    this.handleFCMNotification(event.data);
                }
            });
        }
    }

    /**
     * Handle customer added event
     */
    handleCustomerAdded(data) {
        console.log('Customer added:', data);
        
        if (!data || !data.customer_name) {
            console.warn('Invalid customer added data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-added', { detail: data }));
    }

    /**
     * Handle customer notified event
     */
    handleCustomerNotified(data) {
        console.log('Customer notified:', data);
        
        if (!data || !data.customer_name) {
            console.warn('Invalid customer notification data:', data);
            return;
        }
        
        this.showNotification(
            'Your Turn is Ready!',
            `${data.customer_name}, ${data.barber_name || 'Available Barber'} is ready for you.`,
            {
                tag: 'customer-notified',
                data: data
            }
        );

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-notified', { detail: data }));
    }

    /**
     * Handle customer confirmed event
     */
    handleCustomerConfirmed(data) {
        console.log('Customer confirmed:', data);

        if (!data || !data.customer_name) {
            console.warn('Invalid customer confirmed data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-confirmed', { detail: data }));
    }

    /**
     * Handle customer in progress event
     */
    handleCustomerInProgress(data) {
        console.log('Customer in progress:', data);
 
        if (!data || !data.customer_name) {
            console.warn('Invalid customer in progress data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-in-progress', { detail: data }));
    }

    /**
     * Handle customer completed event
     */
    handleCustomerCompleted(data) {
        console.log('Customer completed:', data);
        
        // Validate data
        if (!data || !data.customer_name) {
            console.warn('Invalid customer completed data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-completed', { detail: data }));
    }

    /**
     * Handle customer cancelled event
     */
    handleCustomerCancelled(data) {
        console.log('Customer cancelled:', data);

        this.showNotification(
            'Queue Update',
            `${data.customer_name} has been removed from the queue.`,
            {
                tag: 'customer-cancelled',
                data: data
            }
        );

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-cancelled', { detail: data }));
    }

    /**
     * Handle position changed event
     */
    handlePositionChanged(data) {
        console.log('Position changed:', data);
        
        // Only show notification when customer is next in line
        if (data.new_position === 1) {
            this.showNotification(
                'Queue Position Update',
                `You are now next in line.`,
                {
                    tag: 'position-changed',
                    data: data
                }
            );
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:position-changed', { detail: data }));
    }

    /**
     * Handle customer no-show event
     */
    handleCustomerNoShow(data) {
        console.log('Customer no-show:', data);

        if (!data || !data.customer_name) {
            console.warn('Invalid customer no-show data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:customer-no-show', { detail: data }));
    }

    /**
     * Handle barber availability changed event
     */
    handleBarberAvailabilityChanged(data) {
        console.log('Barber availability changed:', data);
        
        if (!data || !data.barber_name) {
            console.warn('Invalid barber availability data:', data);
            return;
        }

        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:barber-availability-changed', { detail: data }));
    }

    /**
     * Handle queue status updated event
     */
    handleQueueStatusUpdated(data) {
        console.log('Queue status updated:', data);

        if (!data || !data.location_id) {
            console.warn('Invalid queue status data:', data);
            return;
        }
        
        this.updateQueueUI(data);
        
        // Dispatch custom event
        window.dispatchEvent(new CustomEvent('queue:status-updated', { detail: data }));
    }


    /**
     * Handle FCM notification
     */
    handleFCMNotification(data) {
        console.log('FCM notification received:', data);
        
        // Show browser notification
        this.showNotification(
            data.notification.title,
            data.notification.body,
            {
                tag: 'fcm-notification',
                data: data
            }
        );

        // Update UI based on FCM data
        if (data.data) {
            this.updateQueueUI(data.data);
        }
    }

    /**
     * Show browser notification
     * Team: Call this to show notifications 
     */
    showNotification(title, body, options = {}) {
        if (this.notificationPermission !== 'granted') {
            console.log('Notification permission not granted');
            return;
        }

        const notification = new Notification(title, {
            body: body,
            tag: options.tag,
            data: options.data,
            requireInteraction: true,
            actions: [
                {
                    action: 'view',
                    title: 'View Queue'
                },
                {
                    action: 'dismiss',
                    title: 'Dismiss'
                }
            ]
        });

        // Handle notification click
        notification.onclick = () => {
            window.focus();
            notification.close();
            
            // Navigate to queue page if not already there 
            if (!window.location.pathname.includes('/queue')) {
                window.location.href = '/queue/status';
            }
        };

        // Auto-close after 10 seconds
        setTimeout(() => {
            notification.close();   
        }, 10000);
    }

    /**
     * Update queue UI based on event data
     */
    updateQueueUI(data) {
        // Update queue position if available
        if (data.position !== undefined) {
            this.updatePositionDisplay(data.position);
        };

        // Update queue length if available
        if (data.current_length !== undefined) {
            this.updateQueueLength(data.current_length);
        }

        // Update estimated wait time if available
        if (data.estimated_wait_time !== undefined) {
            this.updateWaitTime(data.estimated_wait_time);
        }

        // Update queue status if available
        if (data.is_operating !== undefined) {
            this.updateQueueStatus(data.is_operating);
        }

        // Update estimated start time if available
        if (data.estimated_start_time !== undefined) {
            this.updateEstimatedStartTime(data.estimated_start_time);
        }

        // Update barber availability if available
        if (data.is_available !== undefined) {
            this.updateBarberAvailability(data.barber_name, data.is_available);
        }

        // Update queue type if available
        if (data.type !== undefined) {
            this.updateQueueType(data.queue_entry_id, data.type);
        }
    }

    /**
     * Update position display
     */
    updatePositionDisplay(position) {
        const positionElement = document.querySelector('[data-queue-position]');
        if (positionElement) {
            positionElement.textContent = position;
            positionElement.classList.add('animate-pulse');
            setTimeout(() => positionElement.classList.remove('animate-pulse'), 2000);
        }
    }

    /**
     * Update queue length display
     */
    updateQueueLength(length) {
        const lengthElement = document.querySelector('[data-queue-length]');
        if (lengthElement) {
            lengthElement.textContent = length;
        }
    }

    /**
     * Update wait time display
     */
    updateWaitTime(waitTime) {
        const waitTimeElement = document.querySelector('[data-wait-time]');
        if (waitTimeElement) {
            waitTimeElement.textContent = waitTime;
        }
    }

    /**
     * Update queue status
     */
    updateQueueStatus(isOperating) {
        const statusElement = document.querySelector('[data-queue-status]');
        if (statusElement) {
            statusElement.textContent = isOperating ? 'Open' : 'Closed';
            statusElement.className = isOperating ? 'text-green-500' : 'text-red-500';
        }
    }

    /**
     * Update estimated start time display
     */
    updateEstimatedStartTime(startTime) {
        const startTimeElement = document.querySelector('[data-estimated-start-time]');
        if (startTimeElement) {
            const date = new Date(startTime);
            startTimeElement.textContent = date.toLocaleTimeString();
        }
    }

    /**
     * Update barber availability display
     */
    updateBarberAvailability(barberName, isAvailable) {
        const barberElement = document.querySelector(`[data-barber-name="${barberName}"]`);
        if (barberElement) {
            const statusElement = barberElement.querySelector('[data-barber-status]');
            if (statusElement) {
                statusElement.textContent = isAvailable ? 'Available' : 'Busy';
                statusElement.className = isAvailable ? 'text-green-500' : 'text-red-500';
            }
        }
    }

    /**
     * Update queue type status display
     */
    updateQueueType(queueEntryId, type) {
        const queueEntryElement = document.querySelector(`[data-queue-entry-id="${queueEntryId}"]`);
        if (queueEntryElement) {
            const typeElement = queueEntryElement.querySelector('[data-queue-type]');
            if (typeElement) {
                typeElement.textContent = type;
                typeElement.className = this.getTypeClass(type);
            }
        }
    }

    /**
     * Get CSS class for type
     */
    getTypeClass(type) {
        const typeClasses = {
            'waiting': 'text-yellow-500',
            'notified': 'text-blue-500',
            'confirmed': 'text-green-500',
            'in_progress': 'text-purple-500',
            'completed': 'text-gray-500',
            'cancelled': 'text-red-500',
            'no_show': 'text-red-500'
        };
        return typeClasses[type] || 'text-gray-500';
    }

}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.queueNotifications = new QueueNotifications();
});

// Export for use in other modules
export default QueueNotifications;
