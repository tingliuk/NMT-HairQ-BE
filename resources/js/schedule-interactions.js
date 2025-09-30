/**
 * Schedule Interactions for queue-and-schedule page
 * Handles date navigation, booking interactions, drag-and-drop, and status changes
 */

class ScheduleInteractions {
    constructor() {
        this.baseUrl = window.location.origin;
        // API base detection with multiple fallbacks
        this.apiBase = this.detectApiBase();
        this.currentDate = null;
        this.locationId = null;
        this.dragCard = null;
        this.dragOverSlot = null;
        this.csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // Initialize MQTT
        this.mqttClient = null;
        this.mqttManager = null;

        this.init();
    }

    /**
     * Detect API base URL with environment-based configuration and fallbacks
     */
    detectApiBase() {
        const pathname = window.location.pathname;

        // Debug logging
        console.log('=== API Base Detection ===');
        console.log('Current URL:', window.location.href);
        console.log('Pathname:', pathname);

        // For queue-and-schedule page, use root base (routes are not prefixed with admin-panel)
        if (pathname.includes('queue-and-schedule')) {
            const apiBase = this.baseUrl; // Use root URL (e.g., http://127.0.0.1:8000)
            console.log('Detected queue-and-schedule page, using root API base:', apiBase);
            return apiBase;
        }

        // Check if we're in admin panel (for other admin pages)
        if (pathname.includes('/admin-panel/')) {
            const apiBase = `${this.baseUrl}/admin-panel`;
            console.log('Detected admin panel route, API base:', apiBase);
            return apiBase;
        }

        // Check if we're in a nested route structure
        const segments = pathname.split('/').filter(Boolean);
        console.log('URL segments:', segments);

        if (segments.length >= 2) {
            // Use the first segment as API base
            const apiBase = `${this.baseUrl}/${segments[0]}`;
            console.log('Using first segment as API base:', apiBase);
            return apiBase;
        }

        // Fallback to root
        console.log('Using root as API base:', this.baseUrl);
        return this.baseUrl;
    }

    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
        } else {
            this.setupEventListeners();
        }

        // Initialize MQTT after DOM is ready
        this.initializeMqtt();

        // Initialize queue statistics on page load
        this.initializeQueueStatistics();
    }

    setupEventListeners() {
        // Get configuration from data attributes or global variables
        const currentDateElement = document.querySelector('[data-current-date]');
        const locationIdElement = document.querySelector('[data-location-id]');
        this.currentDate = new Date(
            currentDateElement?.dataset.currentDate ||
                new Date().toISOString().split('T')[0] + 'T00:00:00'
        );
        this.locationId = locationIdElement?.dataset.locationId || null;
        if (!this.locationId) {
            const locSel = document.getElementById('qsLocation');
            if (locSel && locSel.value) this.locationId = locSel.value;
        }

        this.setupDateNavigation();
        this.setupDoubleClickHandlers();
        this.setupStatusMenu();
        this.setupDeleteHandlers();
        this.setupDragAndDrop();
        this.setupCancelledModal();
        this.setupPolling();
        this.setupServiceBarberFiltering();
        this.setupJoinQueueForm();
    }

    setupDateNavigation() {
        // Date navigation buttons
        const todayBtn = document.getElementById('qsToday');
        const plusWeekBtn = document.getElementById('qsPlusWeek');
        const plusMonthBtn = document.getElementById('qsPlusMonth');
        const prevDayBtn = document.getElementById('qsPrevDay');
        const nextDayBtn = document.getElementById('qsNextDay');

        if (todayBtn) todayBtn.onclick = () => this.navigateWithDate(new Date());
        if (plusWeekBtn)
            plusWeekBtn.onclick = () => {
                const d = new Date(this.currentDate);
                d.setDate(d.getDate() + 7);
                this.navigateWithDate(d);
            };
        if (plusMonthBtn)
            plusMonthBtn.onclick = () => {
                const d = new Date(this.currentDate);
                d.setMonth(d.getMonth() + 1);
                this.navigateWithDate(d);
            };
        if (prevDayBtn)
            prevDayBtn.onclick = () => {
                const d = new Date(this.currentDate);
                d.setDate(d.getDate() - 1);
                this.navigateWithDate(d);
            };
        if (nextDayBtn)
            nextDayBtn.onclick = () => {
                const d = new Date(this.currentDate);
                d.setDate(d.getDate() + 1);
                this.navigateWithDate(d);
            };
    }

    /**
     * Navigate to the specified date
     * @param {Date} date - The date to navigate to
     */
    navigateWithDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const locationParam = this.locationId ? `&location_id=${this.locationId}` : '';
        window.location.href = `${this.baseUrl}/queue-and-schedule?date=${year}-${month}-${day}${locationParam}`;
    }

    setupDoubleClickHandlers() {
        // Double click on queue cards - navigate to customer's page if present
        document.querySelectorAll('.qs-booking').forEach((el) => {
            el.ondblclick = () => {
                const customerId = el.getAttribute('data-customer-id');
                if (customerId) {
                    window.location.href = `${this.baseUrl}/customers/${customerId}`;
                }
            };
        });

        // Double click on empty slots - quick add queue entry (prompt-based)
        document.querySelectorAll('.qs-slot').forEach((el) => {
            el.ondblclick = async () => {
                const time = el.getAttribute('data-time');
                const barberId = el.getAttribute('data-barber-id');
                const customerName = prompt('Customer name?');
                if (!customerName) return;
                const customerPhone = prompt('Phone (optional)') || '';

                // Optimistic UI: create a temporary card
                const tempCard = this.createQueueCard({
                    queue_entry_id: `temp_${Date.now()}`,
                    customer_name: customerName,
                    customer_phone: customerPhone,
                    status: 'waiting',
                    start: time,
                    barber_id: barberId,
                });
                el.appendChild(tempCard);

                try {
                    const payload = {
                        location_id: this.locationId,
                        customer_name: customerName,
                        customer_phone: customerPhone,
                        barber_id: barberId ? parseInt(barberId, 10) : null,
                        estimated_start_time: this.combineDateTime(this.currentDate, time),
                        status: 'waiting',
                    };
                    const res = await fetch(`${this.baseUrl}/queue/entries`, {
                        method: 'POST',
                        headers: this.jsonHeaders(),
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok) throw new Error('Failed to create');
                    const data = await res.json();
                    // Reconcile temp card with real ID
                    tempCard.setAttribute('data-queue-entry-id', data.entry.id);
                    tempCard.removeAttribute('data-temp');
                } catch (err) {
                    alert('Failed to add to queue');
                    tempCard.remove();
                }
            };
        });
    }

    setupStatusMenu() {
        // Status menu toggle
        document.querySelectorAll('.qs-status-trigger').forEach((btn) => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const card = btn.closest('.qs-booking');
                const menu = card.querySelector('.qs-status-menu');
                if (menu) {
                    menu.classList.toggle('hidden');
                }
            };
        });

        // Close status menus when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.qs-status-menu').forEach((m) => m.classList.add('hidden'));
        });

        // Status selection
        document.querySelectorAll('.qs-status-menu button').forEach((item) => {
            item.onclick = async (e) => {
                const status = e.currentTarget.getAttribute('data-status');
                const card = e.currentTarget.closest('.qs-booking');
                const id = this.getQueueEntryId(card);
                if (!id) return;

                // Optimistic color update
                this.applyStatusColor(card, status);
                card.querySelector('.qs-status-menu')?.classList.add('hidden');

                try {
                    await fetch(`${this.baseUrl}/queue/entries/${id}/status`, {
                        method: 'PATCH',
                        headers: this.jsonHeaders(),
                        body: JSON.stringify({ status }),
                    });
                } catch (err) {
                    alert('Failed to update status');
                }
            };
        });
    }

    setupDeleteHandlers() {
        // Delete/remove queue handlers
        document.querySelectorAll('.qs-delete').forEach((btn) => {
            btn.onclick = async (e) => {
                e.stopPropagation();
                const card = btn.closest('.qs-booking');
                const id = this.getQueueEntryId(card);
                if (!id) return;

                if (!confirm('Remove this queue entry?')) return;

                // Optimistic remove
                const parent = card.parentElement;
                card.remove();

                try {
                    await fetch(`${this.baseUrl}/queue/entries/${id}`, {
                        method: 'DELETE',
                        headers: this.jsonHeaders(),
                    });
                } catch (err) {
                    alert('Failed to remove queue entry');
                    // Best-effort restore
                    if (parent) parent.appendChild(card);
                }
            };
        });
    }

    setupDragAndDrop() {
        // Drag and drop functionality
        document.querySelectorAll('.qs-booking').forEach((card) => {
            card.draggable = true;

            card.addEventListener('dragstart', (e) => {
                this.dragCard = card;

                // Make original semi-transparent during drag
                card.style.opacity = '0.5';

                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', '');
            });

            card.addEventListener('dragend', () => {
                // Restore original appearance
                if (this.dragCard) {
                    this.dragCard.style.opacity = '1';
                }
                this.dragCard = null;
                this.dragOverSlot = null;

                // Remove any drag-over visual effects
                document.querySelectorAll('.qs-slot').forEach((slot) => {
                    slot.classList.remove('drag-over');
                });
            });
        });

        // Drop zones
        document.querySelectorAll('.qs-slot').forEach((slot) => {
            slot.addEventListener('dragover', (e) => {
                if (this.dragCard) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';

                    // Remove highlight from previous slot
                    if (this.dragOverSlot && this.dragOverSlot !== slot) {
                        this.dragOverSlot.classList.remove('drag-over');
                    }

                    // Add highlight to current slot
                    slot.classList.add('drag-over');
                    this.dragOverSlot = slot;
                }
            });

            slot.addEventListener('dragleave', (e) => {
                // Only remove visual feedback if we're actually leaving the slot
                if (!slot.contains(e.relatedTarget)) {
                    slot.classList.remove('drag-over');
                    if (this.dragOverSlot === slot) {
                        this.dragOverSlot = null;
                    }
                }
            });

            slot.addEventListener('drop', async (e) => {
                e.preventDefault();
                if (!this.dragCard) return;

                const time = slot.getAttribute('data-time');
                const barberId = slot.getAttribute('data-barber-id');
                const id = this.getQueueEntryId(this.dragCard);

                // Remove visual feedback
                slot.classList.remove('drag-over');

                // Optimistic move in DOM
                this.dragCard.style.position = 'absolute';
                this.dragCard.style.top = '2px';
                this.dragCard.style.left = '2px';
                this.dragCard.style.right = '2px';
                this.dragCard.style.bottom = '2px';
                this.dragCard.style.zIndex = '10';
                slot.appendChild(this.dragCard);
                this.dragCard.setAttribute('data-start', time);
                this.dragCard.setAttribute('data-barber-id', barberId);
                this.dragCard.style.opacity = '1';

                // Persist via API
                try {
                    await fetch(`${this.baseUrl}/queue/entries/${id}/reschedule`, {
                        method: 'PATCH',
                        headers: this.jsonHeaders(),
                        body: JSON.stringify({
                            barber_id: barberId ? parseInt(barberId, 10) : null,
                            estimated_start_time: this.combineDateTime(this.currentDate, time),
                        }),
                    });
                } catch (err) {
                    alert('Failed to reschedule');
                }
            });
        });
    }

    setupCancelledModal() {
        // View cancelled modal
        const toggleBtn = document.getElementById('qsToggleCancelled');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const dlg = document.getElementById('cancelledModal');
                if (dlg?.showModal) dlg.showModal();
            });
        }
    }

    setupPolling() {
        // Polling to refresh queues (placeholder)
        setInterval(() => {
            // implement fetch('/schedules/sidebar?location_id=${this.locationId}&date=${this.currentDate}') and update DOM
            // left as TODO — QueueController / orchestrator can broadcast events for real-time updates
        }, 10000);
    }

    // Helpers
    jsonHeaders() {
        return {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': this.csrf,
        };
    }

    getQueueEntryId(card) {
        return (
            card.getAttribute('data-queue-entry-id') ||
            card.getAttribute('data-queue_id') ||
            card.getAttribute('data-booking-id') // fallback if DOM not updated yet
        );
    }

    applyStatusColor(card, status) {
        const colorClasses = {
            waiting: 'bg-yellow-200',
            notified: 'bg-blue-100',
            in_progress: 'bg-purple-200',
            completed: 'bg-green-600',
            cancelled: 'bg-gray-400',
            no_show: 'bg-red-500',
        };
        const newColor = colorClasses[status] || 'bg-yellow-200';
        card.className = card.className.replace(/bg-[^\s]+/g, '');
        card.classList.add(newColor);
    }

    createQueueCard(data) {
        const card = document.createElement('div');
        card.className = 'qs-booking bg-pink-400 rounded px-2 py-1 text-xs overflow-hidden';
        card.setAttribute('data-queue-entry-id', data.queue_entry_id);
        if (String(data.queue_entry_id).startsWith('temp_')) card.setAttribute('data-temp', '1');
        if (data.customer_id) card.setAttribute('data-customer-id', data.customer_id);
        if (data.barber_id) card.setAttribute('data-barber-id', data.barber_id);
        if (data.start) card.setAttribute('data-start', data.start);
        card.draggable = true;
        card.innerHTML = `
			<div class="flex justify-between items-center">
				<span class="truncate">${data.customer_name || 'Customer'}${data.service_names_string ? ' — ' + data.service_names_string : ''}</span>
				<button class="qs-status-trigger text-gray-700">⋮</button>
			</div>
			<div class="qs-status-menu hidden mt-1 bg-white border rounded shadow text-gray-700">
				<button data-status="waiting" class="block w-full text-left px-2 py-1 hover:bg-gray-100">Waiting</button>
				<button data-status="notified" class="block w-full text-left px-2 py-1 hover:bg-gray-100">Notified</button>
				<button data-status="in_progress" class="block w-full text-left px-2 py-1 hover:bg-gray-100">In Progress</button>
				<button data-status="completed" class="block w-full text-left px-2 py-1 hover:bg-gray-100">Completed</button>
				<button data-status="cancelled" class="block w-full text-left px-2 py-1 hover:bg-gray-100">Cancelled</button>
				<button data-status="no_show" class="block w-full text-left px-2 py-1 hover:bg-gray-100">No Show</button>
			</div>
			<button class="qs-delete absolute top-1 right-1 text-red-600">×</button>
		`;
        return card;
    }

    /**
     * Initialize MQTT connection and manager
     */
    async initializeMqtt() {
        try {
            // Get location ID from DOM
            const locationElement = document.getElementById('qsSidebar');
            const locationId = locationElement?.getAttribute('data-location-id');

            if (!locationId) {
                console.warn('No location ID found for MQTT initialization');
                return;
            }

            console.log('Initializing MQTT for location:', locationId);

            // Check if MQTT modules are available
            if (typeof MqttClient === 'undefined' || typeof MqttManager === 'undefined') {
                console.warn('MQTT modules not available, skipping MQTT initialization');
                return;
            }

            // Initialize MQTT client
            this.mqttClient = new MqttClient({
                host: 'localhost',
                port: 9002,
                protocol: 'ws',
            });

            // Initialize MQTT manager with UI update handlers
            this.mqttManager = new MqttManager({
                locationId: parseInt(locationId, 10),
                autoUpdateUI: true,
                onCustomerAdded: (data) => this.handleCustomerAdded(data),
                onCustomerLeft: (data) => this.handleCustomerLeft(data),
                onQueueStatusUpdated: (data) => this.handleQueueStatusUpdated(data),
            });

            // Connect to MQTT broker
            await this.mqttClient.connect();
            console.log('MQTT connected successfully');
        } catch (error) {
            console.error('Failed to initialize MQTT:', error);
        }
    }

    /**
     * Handle customer added event
     */
    handleCustomerAdded(data) {
        console.log('Customer added:', data);
        // Update queue length and wait time
        this.updateQueueDisplay(data);
    }

    /**
     * Handle customer left event
     */
    handleCustomerLeft(data) {
        console.log('Customer left:', data);
        // Update queue length and wait time
        this.updateQueueDisplay(data);
    }

    /**
     * Handle queue status updated event
     */
    handleQueueStatusUpdated(data) {
        console.log('Queue status updated:', data);
        // Update all queue displays
        this.updateQueueDisplay(data);
    }

    /**
     * Update queue display elements
     */
    updateQueueDisplay(data) {
        // Update global queue length (only if not already set or if explicitly provided)
        if (typeof data.current_queue_length === 'number') {
            const globalQueueElement = document.querySelector(
                '[data-queue-length]:not([data-barber-id])'
            );
            if (
                globalQueueElement &&
                (globalQueueElement.textContent === '0' || data.current_queue_length > 0)
            ) {
                globalQueueElement.textContent = data.current_queue_length;
            }
        }

        // Update global wait time (only if not already set or if explicitly provided)
        if (typeof data.estimated_wait_time === 'number') {
            const globalWaitElement = document.querySelector(
                '[data-wait-time]:not([data-barber-id])'
            );
            if (
                globalWaitElement &&
                (globalWaitElement.textContent === '0' || data.estimated_wait_time > 0)
            ) {
                globalWaitElement.textContent = `${data.estimated_wait_time} mins`;
            }
        }

        // Update per-barber queue length and wait times
        if (data.barber_snapshots && typeof data.barber_snapshots === 'object') {
            Object.entries(data.barber_snapshots).forEach(([barberId, stats]) => {
                // Update queue length
                const barberQueueElement = document.querySelector(
                    `[data-queue-length][data-barber-id="${barberId}"]`
                );
                if (barberQueueElement && typeof stats.queue_length === 'number') {
                    barberQueueElement.textContent = stats.queue_length;
                }

                // Update wait time using actual calculated wait time
                const barberWaitElement = document.querySelector(
                    `[data-wait-time][data-barber-id="${barberId}"]`
                );
                if (barberWaitElement && typeof stats.estimated_wait_time === 'number') {
                    barberWaitElement.textContent = `${stats.estimated_wait_time} mins`;
                }
            });
        }

        // Handle legacy single barber updates (for backward compatibility)
        if (data.barber_id && typeof data.barber_queue_length === 'number') {
            const barberQueueElement = document.querySelector(
                `[data-queue-length][data-barber-id="${data.barber_id}"]`
            );
            if (barberQueueElement) {
                barberQueueElement.textContent = data.barber_queue_length;
            }

            const barberWaitElement = document.querySelector(
                `[data-wait-time][data-barber-id="${data.barber_id}"]`
            );
            if (barberWaitElement && typeof data.barber_wait_time === 'number') {
                barberWaitElement.textContent = `${data.barber_wait_time} mins`;
            }
        }

        // Update "any barber" display if shortest queue info is available
        if (data.shortest_queue_barber) {
            this.updateAnyBarberDisplay(data.shortest_queue_barber);
        }
    }

    /**
     * Update display for "any barber" selection.
     */
    updateAnyBarberDisplay(shortestQueueBarber) {
        const anyBarberElement = document.querySelector(
            '[data-queue-length][data-barber-id="any"]'
        );
        if (anyBarberElement) {
            anyBarberElement.textContent = shortestQueueBarber.queue_length || 0;
        }

        const anyBarberWaitElement = document.querySelector(
            '[data-wait-time][data-barber-id="any"]'
        );
        if (anyBarberWaitElement) {
            anyBarberWaitElement.textContent = `${shortestQueueBarber.estimated_wait_time || 0} mins`;
        }
    }

    /**
     * Initialize queue statistics on page load
     */
    initializeQueueStatistics() {
        // Get initial statistics from server-side data
        const sidebar = document.getElementById('qsSidebar');
        const locationId = sidebar?.getAttribute('data-location-id');

        if (!locationId) return;

        // Fetch current queue statistics
        this.fetchCurrentQueueStats(locationId);
    }

    /**
     * Fetch current queue statistics from server
     */
    async fetchCurrentQueueStats(locationId) {
        try {
            const response = await fetch(
                `${this.apiBase}/queue/available-barbers?location_id=${locationId}`
            );
            if (response.ok) {
                const data = await response.json();
                // Update display with current statistics
                this.updateQueueDisplay(data);
            }
        } catch (error) {
            console.error('Failed to fetch queue statistics:', error);
        }
    }

    /**
     * Setup Join Queue form functionality
     */
    setupJoinQueueForm() {
        const joinBtn = document.getElementById('jqJoinBtn');
        const nameInput = document.getElementById('jqName');
        const phoneInput = document.getElementById('jqPhone');
        const serviceSelect = document.getElementById('jqService');
        const barberSelect = document.getElementById('jqBarber');
        const msgElement = document.getElementById('jqMsg');
        const etaElement = document.getElementById('jqEta');

        if (!joinBtn) return;

        // Setup service/barber filtering and ETA updates
        if (serviceSelect)
            serviceSelect.addEventListener('change', () => this.updateEstimatedWaitTime());
        if (barberSelect)
            barberSelect.addEventListener('change', () => this.updateEstimatedWaitTime());
        this.updateEstimatedWaitTime();

        // Join Queue button click handler
        joinBtn.addEventListener('click', async () => {
            const customerName = nameInput?.value?.trim();
            const customerPhone = phoneInput?.value?.trim();
            const serviceId = serviceSelect?.value;
            const barberId = barberSelect?.value;

            // Validation
            if (!customerName) {
                msgElement.textContent = 'Please enter a name';
                msgElement.className = 'text-xs text-red-600';
                return;
            }

            if (!this.locationId) {
                msgElement.textContent = 'No location selected';
                msgElement.className = 'text-xs text-red-600';
                return;
            }

            // Disable button and show loading state
            joinBtn.disabled = true;
            const originalText = joinBtn.textContent;
            joinBtn.textContent = 'Joining...';
            msgElement.textContent = '';

            try {
                // Prepare payload
                const payload = {
                    location_id: parseInt(this.locationId, 10),
                    customer_name: customerName,
                    customer_phone: customerPhone || null,
                    services: serviceId ? [parseInt(serviceId, 10)] : [],
                    barber_id: barberId ? parseInt(barberId, 10) : null,
                    type: 'walk_in',
                    status: 'waiting',
                };

                // Make API call
                const response = await fetch(`${this.apiBase}/queue/entries`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json();

                if (response.ok && result.success) {
                    // Success - show message with assignment info
                    const assignedBarber = result.entry?.barber_name || 'Available Barber';
                    const position = result.entry?.position || 'Unknown';

                    msgElement.textContent = `Joined! Position: ${position} (${assignedBarber})`;
                    msgElement.className = 'text-xs text-green-600';

                    // Clear form
                    nameInput.value = '';
                    phoneInput.value = '';
                    serviceSelect.value = '';
                    barberSelect.innerHTML = '<option value="">Any barber</option>';

                    // Let MQTT handle real-time updates
                    setTimeout(() => window.location.reload(), 5000);
                } else {
                    // ✅ FIX: Better error handling with specific messages
                    let errorMsg = result.error || result.message || 'Failed to join queue';

                    // Check for specific error types and provide user-friendly messages
                    if (errorMsg.includes('not currently accepting walk-ins')) {
                        errorMsg =
                            'Queue is currently full. Please try again in a few minutes or contact the location for assistance.';
                    } else if (errorMsg.includes('inactive location')) {
                        errorMsg =
                            'This location is currently closed. Please select a different location.';
                    } else if (errorMsg.includes('validation')) {
                        errorMsg = 'Please check your information and try again.';
                    } else if (errorMsg.includes('network') || errorMsg.includes('timeout')) {
                        errorMsg =
                            'Connection error. Please check your internet connection and try again.';
                    }

                    msgElement.textContent = errorMsg;
                    msgElement.className = 'text-xs text-red-600';
                }
            } catch (error) {
                // Network error
                msgElement.textContent = `Network error: ${error.message}`;
                msgElement.className = 'text-xs text-red-600';
            } finally {
                // Restore button state
                joinBtn.disabled = false;
                joinBtn.textContent = originalText;
            }
        });
    }

    /**
     * Update estimated wait time based on selected service and barber
     */
    updateEstimatedWaitTime() {
        const serviceSelect = document.getElementById('jqService');
        const barberSelect = document.getElementById('jqBarber');
        const etaElement = document.getElementById('jqEta');

        if (!etaElement) return;

        if (!serviceSelect || !serviceSelect.value) {
            etaElement.textContent = 'Estimated wait: --';
            return;
        }

        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        const serviceDuration = parseInt(selectedOption?.dataset?.duration || '30', 10);
        const barberId = barberSelect && barberSelect.value ? barberSelect.value : null;

        // Get queue length for selected barber or shortest queue
        const queueLen = this.getQueueLengthForEta(barberId);
        const estimated = Math.max(queueLen, 1) * serviceDuration;

        etaElement.innerHTML = `Estimated wait: <span data-wait-time>${estimated}</span> minutes`;
    }

    /**
     * Get queue length for ETA calculation
     */
    getQueueLengthForEta(barberId) {
        try {
            if (barberId) {
                // Get queue length for specific barber
                const barberBlock = document.querySelector(
                    `[data-barber-id="${barberId}"] [data-queue-list="1"]`
                );
                if (barberBlock) {
                    return barberBlock.querySelectorAll('li[data-queue-entry-id]').length;
                }
                return 0;
            } else {
                // Get shortest queue across all barbers
                let minLen = Infinity;
                document
                    .querySelectorAll('[data-barber-id] [data-queue-list="1"]')
                    .forEach((ul) => {
                        const len = ul.querySelectorAll('li[data-queue-entry-id]').length;
                        if (len < minLen) minLen = len;
                    });
                return Number.isFinite(minLen) ? minLen : 0;
            }
        } catch (error) {
            return 0;
        }
    }

    /**
     * Setup service/barber filtering
     */
    setupServiceBarberFiltering() {
        const serviceSelect = document.getElementById('jqService');
        const barberSelect = document.getElementById('jqBarber');
        if (!serviceSelect || !barberSelect) return;

        // Store original barber options
        const originalBarberOptions = Array.from(barberSelect.options).slice(1);

        serviceSelect.addEventListener('change', async (e) => {
            const serviceId = e.target.value;
            barberSelect.innerHTML = '<option value="">Any barber</option>';

            if (!serviceId) {
                // Restore all barbers
                originalBarberOptions.forEach((opt) =>
                    barberSelect.appendChild(opt.cloneNode(true))
                );
                this.updateEstimatedWaitTime();
                return;
            }

            try {
                // Fetch available barbers for this service
                const response = await fetch(
                    `${this.apiBase}/queue/available-barbers?location_id=${this.locationId}&service_id=${serviceId}`,
                    {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': this.csrf,
                        },
                    }
                );

                if (response.ok) {
                    const data = await response.json();
                    (data.barbers || []).forEach((barber) => {
                        const option = document.createElement('option');
                        option.value = barber.id;
                        option.textContent = barber.name;
                        barberSelect.appendChild(option);
                    });
                } else {
                    // Fallback to all barbers
                    originalBarberOptions.forEach((opt) =>
                        barberSelect.appendChild(opt.cloneNode(true))
                    );
                }
            } catch (error) {
                // Fallback to all barbers on error
                originalBarberOptions.forEach((opt) =>
                    barberSelect.appendChild(opt.cloneNode(true))
                );
            }

            this.updateEstimatedWaitTime();
        });

        barberSelect.addEventListener('change', () => this.updateEstimatedWaitTime());
    }

    combineDateTime(dateObj, timeHHmm) {
        const d = new Date(dateObj);
        const [h, m] = String(timeHHmm)
            .split(':')
            .map((x) => parseInt(x, 10));
        d.setHours(h, m, 0, 0);
        // Format as ISO string without timezone shift for backend expectations
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        const hh = String(h).padStart(2, '0');
        const mi = String(m).padStart(2, '0');
        return `${yyyy}-${mm}-${dd} ${hh}:${mi}:00`;
    }
}

// Initialize schedule interactions when script loads
const scheduleInteractions = new ScheduleInteractions();
