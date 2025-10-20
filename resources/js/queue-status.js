/**
 * Queue Status Real-time Updates
 * 
 * Displays customer's current position, estimated wait time, and barber queue.
 * Updates automatically via MQTT when queue changes occur at the location.
 * 
 * Features:
 * - Real-time position updates via MQTT WebSocket
 * - Leave queue button with confirmation modal
 * - Visual indication of current user in queue list
 */
const QueueStatus = {
    // Queue entry ID for this customer
    queueEntryId: null,
    
    // Location and customer IDs for MQTT subscriptions
    locationId: null,
    customerId: null,
    
    // Periodic update interval (fallback if MQTT fails)
    updateInterval: null,
    
    // MQTT manager instance for real-time updates
    mqttManager: null,

    /**
     * Initialize the queue status component
     * Loads initial data and sets up MQTT subscriptions
     */
    init() {
        // Get data passed from Laravel
        if (window.queueStatusData) {
            this.queueEntryId = window.queueStatusData.queueEntryId;
            this.locationId = window.queueStatusData.locationId;
            this.customerId = window.queueStatusData.customerId;
        }

        if (!this.queueEntryId) {
            console.error('Queue entry ID not provided');
            return;
        }

        this.loadQueueStatus();
        this.initMqtt();
        this.setupLeaveButton();
    },

    /**
     * Set up leave queue button with custom modal
     * Handles confirmation flow and redirect after leaving
     */
    setupLeaveButton() {
        const leaveBtn = document.getElementById('leave-queue-btn');
        const modal = document.getElementById('leave-queue-modal');
        const confirmBtn = document.getElementById('confirm-leave-btn');
        const cancelBtn = document.getElementById('cancel-leave-btn');
        const successModal = document.getElementById('success-modal');
        
        if (!leaveBtn || !modal || !confirmBtn || !cancelBtn) return;

        // Show confirmation modal
        leaveBtn.addEventListener('click', (e) => {
            e.preventDefault();
            modal.classList.remove('hidden');
        });

        // Cancel button closes modal
        cancelBtn.addEventListener('click', () => {
            modal.classList.add('hidden');
        });

        // Click outside modal to close
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
            }
        });

        // Confirm leaving queue
        confirmBtn.addEventListener('click', async () => {
            try {
                // Disable button during request
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Leaving...';
                confirmBtn.classList.add('opacity-50', 'cursor-not-allowed');
                
                const response = await fetch(`/customer-booking/leave-queue/${this.queueEntryId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    }
                });

                const data = await response.json();

                if (data.success) {
                    modal.classList.add('hidden');
                    
                    // Show success modal
                    if (successModal) {
                        successModal.classList.remove('hidden');
                    }
                    
                    // Redirect to home after 2 seconds
                    setTimeout(() => {
                        window.location.href = '/';
                    }, 2000);
                } else {
                    modal.classList.add('hidden');
                    alert(data.message || 'Failed to leave the queue. Please try again.');
                    
                    // Re-enable button
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Yes, Leave';
                    confirmBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            } catch (error) {
                console.error('Error leaving queue:', error);
                modal.classList.add('hidden');
                alert('An error occurred. Please try again.');
                
                // Re-enable button
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Yes, Leave';
                confirmBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        });
    },

    /**
     * Fetch current queue status from backend
     * Called on init and when MQTT events are received
     */
    async loadQueueStatus() {
        try {
            const response = await fetch(`/customer-booking/queue-status/${this.queueEntryId}`);
            const data = await response.json();

            if (data.success) {
                this.updateDisplay(data);
            } else {
                console.error('Failed to load queue status:', data.message);
            }
        } catch (error) {
            console.error('Error loading queue status:', error);
        }
    },

    /**
     * Update the UI with queue status data
     */
    updateDisplay(data) {
        // Update barber name in header
        const barberNameEl = document.getElementById('barber-name');
        if (barberNameEl) {
            barberNameEl.textContent = data.barber_name || 'Unknown Barber';
        }
        
        // Update barber name in queue list header
        const barberNameQueueEl = document.getElementById('barber-name-queue');
        if (barberNameQueueEl) {
            barberNameQueueEl.textContent = data.barber_name || 'Barber';
        }

        // Update position number
        const positionEl = document.getElementById('personal-position');
        if (positionEl) {
            positionEl.textContent = data.position || '-';
        }
        
        // Update total in queue
        const totalQueueEl = document.getElementById('total-queue');
        if (totalQueueEl) {
            totalQueueEl.textContent = data.total_in_barber_queue || '-';
        }

        // Update estimated wait time
        const waitTimeEl = document.getElementById('personal-wait-time');
        if (waitTimeEl) {
            waitTimeEl.textContent = `${data.estimated_wait_time || 0} min`;
        }

        // Render full queue list if available
        if (data.barber_queue && data.barber_queue.length > 0) {
            this.renderQueueList(data.barber_queue);
        }

        // Set location ID if not already set (needed for MQTT)
        if (data.location_id && !this.locationId) {
            this.locationId = data.location_id;
            this.initMqtt();
        }
    },

    /**
     * Render the barber's queue list
     * Highlights the current user's position
     */
    renderQueueList(queue) {
        const container = document.getElementById('queue-list-container');
        const list = document.getElementById('queue-list');

        if (!container || !list) return;

        if (queue.length === 0) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        
        list.innerHTML = queue.map((entry, index) => {
            const isCurrentUser = entry.is_current_user || entry.id === this.queueEntryId;
            const bgClass = isCurrentUser ? 'bg-lemon/50 font-bold border-l-4 border-lemon' : 'hover:bg-gray-100';
            const icon = isCurrentUser ? '👤 ' : '';
            const duration = entry.service_duration ? ` • ${entry.service_duration} min` : '';
            const position = index + 1;
            
            return `
                <li class="px-4 py-3 flex justify-between items-center ${bgClass} transition">
                    <div>
                        <span class="text-gray-900">${icon}${entry.customer_name || 'Customer #' + entry.id}</span>
                        <span class="text-gray-500 text-sm ml-2">${duration}</span>
                    </div>
                    <span class="text-gray-600 font-semibold">#${position}</span>
                </li>
            `;
        }).join('');
    },

    /**
     * Initialize MQTT connection for real-time updates
     * Subscribes to location-wide and customer-specific topics
     */
    initMqtt() {
        if (typeof MqttManager === 'undefined') {
            console.log('MqttManager not available, using polling only');
            return;
        }

        if (!this.locationId) {
            console.log('Location ID not available yet for MQTT');
            return;
        }

        try {
            this.mqttManager = new MqttManager({
                locationId: this.locationId,
                customerId: this.customerId,
                // Reload queue status when any queue event occurs
                onCustomerAdded: (data) => {
                    console.log('Customer added to queue:', data);
                    this.loadQueueStatus();
                },
                onCustomerLeft: (data) => {
                    console.log('Customer left queue:', data);
                    this.loadQueueStatus();
                },
                onCustomerStatusChanged: (data) => {
                    console.log('Customer status changed:', data);
                    this.loadQueueStatus();
                },
                onQueueStatusUpdate: (data) => {
                    console.log('Queue status updated:', data);
                    this.loadQueueStatus();
                }
            });

            console.log('MQTT initialized for location:', this.locationId);
        } catch (error) {
            console.error('Failed to initialize MQTT:', error);
        }
    },

    /**
     * Clean up resources when leaving page
     */
    destroy() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }

        if (this.mqttManager && typeof this.mqttManager.disconnect === 'function') {
            this.mqttManager.disconnect();
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    QueueStatus.init();
});

// Clean up when page is being unloaded
window.addEventListener('beforeunload', () => {
    QueueStatus.destroy();
});
