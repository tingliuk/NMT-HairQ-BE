/**
 * Schedule Interactions for queue-and-schedule page
 * Handles barber queue processing, status changes, and real-time updates
 */

class ScheduleInteractions {
    constructor() {
        this.baseUrl = window.location.origin;
        // API base detection with multiple fallbacks
        this.apiBase = this.detectApiBase();
        this.currentDate = null;
        this.locationId = null;
        this.csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // Initialize MQTT
        this.mqttClient = null;
        this.mqttManager = null;
        this.mqttInitialized = false;

        this.init();
    }

    /**
     * Detect API base URL with environment-based configuration and fallbacks
     */
    detectApiBase() {
        return this.baseUrl;
    }

    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                this.setupEventListeners();
                this.initializeMqtt();
                this.initializeQueueStatistics();
            });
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
        this.setupCancelledModal();
        this.setupNoShowsModal();
        this.setupDropdownHandlers();
        this.setupStartServiceButtons();
        this.setupCleanupButton();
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

        // Complete button handler
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('complete-btn')) {
                const status = e.target.getAttribute('data-status');
                const card = e.target.closest('.qs-booking');
                const id = this.getQueueEntryId(card);
                if (!id) return;

                // Optimistic color update
                this.applyStatusColor(card, status);

                try {
                    const response = await fetch(`${this.apiBase}/queue/entries/${id}/status`, {
                        method: 'PATCH',
                        headers: this.jsonHeaders(),
                        body: JSON.stringify({ status }),
                    });

                    if (response.ok) {
                        // Update button appearance
                        e.target.classList.remove('bg-green-500');
                        e.target.classList.add('bg-gray-400');
                        e.target.textContent = '✓';
                        e.target.disabled = true;

                        // Remove from active queue display (same as status change handler)
                        const queueEntry = document.querySelector(`[data-queue-entry-id="${id}"]`);
                        if (queueEntry) {
                            const barberContainer = queueEntry.closest('[data-barber-id]');
                            queueEntry.remove();

                            if (barberContainer) {
                                const countEl =
                                    barberContainer.querySelector('[data-queue-length]');
                                if (countEl) {
                                    const current = parseInt(countEl.textContent || '0', 10);
                                    if (!Number.isNaN(current) && current > 0) {
                                        countEl.textContent = String(current - 1);
                                    }
                                }
                            }

                            // Decrement global queue length display
                            const globalCountEl = document.querySelector(
                                '[data-queue-length]:not([data-barber-id])'
                            );
                            if (globalCountEl) {
                                const globalCurrent = parseInt(
                                    globalCountEl.textContent || '0',
                                    10
                                );
                                if (!Number.isNaN(globalCurrent) && globalCurrent > 0) {
                                    globalCountEl.textContent = String(globalCurrent - 1);
                                }
                            }
                        }

                        // Refresh the schedule grid to show updated status
                        setTimeout(() => {
                            this.refreshScheduleGrid();
                        }, 300);
                    } else {
                        alert('Failed to update status');
                    }
                } catch (err) {
                    console.error('Error updating status:', err);
                    alert('Failed to update status');
                }
            }
        });
    }

    setupCancelledModal() {
        // View cancelled modal
        const toggleBtn = document.getElementById('qsToggleCancelled');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const dlg = document.getElementById('cancelledModal');
                if (dlg?.showModal) {
                    dlg.showModal();
                } else {
                    console.error('Cancelled modal not found');
                }
            });
        } else {
            console.error('View cancelled button not found');
        }
    }

    setupNoShowsModal() {
        // View no shows modal
        const toggleBtn = document.getElementById('qsToggleNoShows');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                this.loadNoShows();
                const dlg = document.getElementById('noShowsModal');
                if (dlg?.showModal) {
                    dlg.showModal();
                } else {
                    console.error('No shows modal not found');
                }
            });
        } else {
            console.error('View no shows button not found');
        }
    }

    async loadNoShows() {
        try {
            // Ensure we hit the admin-panel route where it's defined
            const base = this.apiBase.includes('/admin-panel')
                ? this.apiBase
                : `${this.baseUrl}/admin-panel`;
            const url = `${base}/queue/no-shows?date=${this.currentDate.toISOString().split('T')[0]}&location_id=${this.locationId}`;

            const response = await fetch(url, {
                method: 'GET',
                headers: this.jsonHeaders(),
            });

            if (!response.ok) {
                const errorText = await response.text();
                console.error('No shows API error:', errorText);
                throw new Error(`Failed to load no shows: ${response.status}`);
            }

            const data = await response.json();
            this.renderNoShows(data.no_shows);
        } catch (error) {
            console.error('Error loading no shows:', error);
            document.getElementById('noShowsContent').innerHTML =
                `<div class="text-sm text-red-600">Error loading no shows: ${error.message}</div>`;
        }
    }

    renderNoShows(noShows) {
        const content = document.getElementById('noShowsContent');

        if (!noShows || noShows.length === 0) {
            content.innerHTML =
                '<div class="text-sm text-gray-600">No no-shows for this day.</div>';
            return;
        }

        const table = `
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-600">
                        <th class="py-2">Customer</th>
                        <th class="py-2">Phone</th>
                        <th class="py-2">Service</th>
                        <th class="py-2">Barber</th>
                        <th class="py-2">Scheduled Time</th>
                        <th class="py-2">Created</th>
                    </tr>
                </thead>
                <tbody>
                    ${noShows
                        .map(
                            (entry) => `
                        <tr class="border-t">
                            <td class="py-2">${entry.customer_name}</td>
                            <td class="py-2">${entry.customer_phone || 'N/A'}</td>
                            <td class="py-2">${entry.service_names_string || 'N/A'}</td>
                            <td class="py-2">${entry.barber_name}</td>
                            <td class="py-2">${entry.scheduled_start_time ? new Date(entry.scheduled_start_time).toLocaleTimeString() : 'N/A'}</td>
                            <td class="py-2">${new Date(entry.created_at).toLocaleString()}</td>
                        </tr>
                    `
                        )
                        .join('')}
                </tbody>
            </table>
        `;

        content.innerHTML = table;
    }

    setupDropdownHandlers() {
        let hoverTimeout;

        // Handle dropdown visibility with hover delays
        document.addEventListener(
            'mouseenter',
            (e) => {
                if (e.target && e.target.closest && e.target.closest('.dropdown-trigger')) {
                    clearTimeout(hoverTimeout);
                    const trigger = e.target.closest('.dropdown-trigger');
                    const menu = trigger ? trigger.querySelector('.dropdown-menu') : null;
                    if (menu) {
                        // Close all other dropdowns
                        document.querySelectorAll('.dropdown-menu').forEach((m) => {
                            m.classList.add('hidden');
                            m.classList.remove('show');
                        });
                        // Show current dropdown
                        menu.classList.remove('hidden');
                        menu.classList.add('show');
                    }
                }
            },
            true
        );

        document.addEventListener(
            'mouseleave',
            (e) => {
                if (e.target && e.target.closest && e.target.closest('.dropdown-trigger')) {
                    hoverTimeout = setTimeout(() => {
                        const trigger = e.target.closest('.dropdown-trigger');
                        const menu = trigger ? trigger.querySelector('.dropdown-menu') : null;
                        if (menu) {
                            menu.classList.add('hidden');
                        }
                    }, 300); // Increased delay to 300ms
                }
            },
            true
        );

        // Keep dropdown open when hovering over the menu itself
        document.addEventListener(
            'mouseenter',
            (e) => {
                if (e.target && e.target.closest && e.target.closest('.dropdown-menu')) {
                    clearTimeout(hoverTimeout);
                }
            },
            true
        );

        document.addEventListener(
            'mouseleave',
            (e) => {
                if (e.target && e.target.closest && e.target.closest('.dropdown-menu')) {
                    hoverTimeout = setTimeout(() => {
                        const menu = e.target.closest('.dropdown-menu');
                        if (menu) {
                            menu.classList.add('hidden');
                        }
                    }, 300); // Increased delay to 300ms
                }
            },
            true
        );

        // Handle dropdown toggle using event delegation (for click behavior)
        document.addEventListener('click', (e) => {
            if (e.target.matches('.dropdown-trigger button')) {
                e.stopPropagation();
                const menu = e.target.parentElement.querySelector('.dropdown-menu');
                if (!menu) {
                    return;
                }

                const isHidden = menu.classList.contains('hidden');

                // Close all other dropdowns
                document.querySelectorAll('.dropdown-menu').forEach((m) => {
                    m.classList.add('hidden');
                    m.classList.remove('show');
                });

                // Toggle current dropdown
                if (isHidden) {
                    menu.classList.remove('hidden');
                    menu.classList.add('show');
                }
            } else if (
                !e.target.closest('.dropdown-trigger') &&
                !e.target.closest('.dropdown-menu')
            ) {
                // Close all dropdowns when clicking outside
                document
                    .querySelectorAll('.dropdown-menu')
                    .forEach((m) => m.classList.add('hidden'));
            }
        });

        // Handle status change buttons
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('status-change-btn')) {
                const entryId = e.target.dataset.entryId;
                const newStatus = e.target.dataset.status;

                try {
                    const response = await fetch(
                        `${this.apiBase}/queue/entries/${entryId}/status`,
                        {
                            method: 'PATCH',
                            headers: this.jsonHeaders(),
                            body: JSON.stringify({ status: newStatus }),
                        }
                    );

                    if (!response.ok) {
                        const errorText = await response.text();
                        console.error('API error response:', errorText);
                        throw new Error(`Failed to update status: ${response.status}`);
                    }

                    await response.json();

                    // Close dropdown
                    const dropdownMenu = e.target.closest('.dropdown-menu');
                    if (dropdownMenu) {
                        dropdownMenu.classList.add('hidden');
                    }

                    // Handle different status changes differently
                    const queueEntry = document.querySelector(`[data-queue-entry-id="${entryId}"]`);
                    if (queueEntry) {
                        // For all status changes (cancelled, no_show, completed), remove from active queue
                        const barberContainer = queueEntry.closest('[data-barber-id]');
                        queueEntry.remove();

                        if (barberContainer) {
                            const countEl = barberContainer.querySelector('[data-queue-length]');
                            if (countEl) {
                                const current = parseInt(countEl.textContent || '0', 10);
                                if (!Number.isNaN(current) && current > 0) {
                                    countEl.textContent = String(current - 1);
                                }
                            }
                        }

                        // Decrement global queue length display as well
                        const globalCountEl = document.querySelector(
                            '[data-queue-length]:not([data-barber-id])'
                        );
                        if (globalCountEl) {
                            const globalCurrent = parseInt(globalCountEl.textContent || '0', 10);
                            if (!Number.isNaN(globalCurrent) && globalCurrent > 0) {
                                globalCountEl.textContent = String(globalCurrent - 1);
                            }
                        }
                    }

                    // Do not pass undefined; UI has been locally adjusted. Realtime will sync later.

                    // Show success message
                    this.showMessage(
                        `Customer marked as ${newStatus.replace('_', ' ')}`,
                        'success'
                    );
                } catch (error) {
                    console.error('Error updating status:', error);
                    this.showMessage(`Failed to update customer status: ${error.message}`, 'error');
                }
            }
        });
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
            waiting: '', // No background for waiting
            notified: '', // No background for notified
            confirmed: '', // No background for confirmed
            in_progress: 'bg-yellow-500',
            completed: 'bg-green-500',
            cancelled: 'bg-gray-400',
            no_show: 'bg-red-500',
        };
        const newColor = colorClasses[status] || '';
        card.className = card.className.replace(/bg-[^\s]+/g, '');
        if (newColor) {
            card.classList.add(newColor);
        }
    }

    /**
     * Refresh the schedule grid without page reload
     */
    refreshScheduleGrid() {
        // Get current URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const locationId = urlParams.get('location_id');
        const date = urlParams.get('date') || new Date().toISOString().split('T')[0];

        // Fetch updated schedule data
        fetch(`/queue-and-schedule?location_id=${locationId}&date=${date}&ajax=1`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json',
            },
        })
            .then((response) => response.text())
            .then((html) => {
                // Find the schedule grid container and replace its content
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = html;

                // Extract the schedule grid content - try multiple selectors
                const newScheduleGrid =
                    tempDiv.querySelector('.qs-schedule-grid') ||
                    tempDiv.querySelector('#schedule-grid') ||
                    tempDiv.querySelector('.schedule-grid');
                const currentScheduleGrid =
                    document.querySelector('.qs-schedule-grid') ||
                    document.querySelector('#schedule-grid') ||
                    document.querySelector('.schedule-grid');

                if (newScheduleGrid && currentScheduleGrid) {
                    currentScheduleGrid.innerHTML = newScheduleGrid.innerHTML;

                    // Re-initialize event handlers for the new content
                    this.setupEventListeners();
                } else {
                    console.error('Could not find schedule grid elements');
                }
            })
            .catch((error) => {
                console.error('Error refreshing schedule grid:', error);
                // Fallback: reload the page
                window.location.reload();
            });
    }

    /**
     * Initialize MQTT connection and manager
     */
    async initializeMqtt(retryCount = 0) {
        // Prevent multiple initialization
        if (this.mqttInitialized) {
            return;
        }
        try {
            // Prevent multiple initializations
            if (this.mqttManager) {
                return;
            }

            // Get location ID from DOM
            const locationElement = document.getElementById('qsSidebar');
            const locationId = locationElement?.getAttribute('data-location-id');

            if (!locationId) {
                console.error('Location ID not found');
                return;
            }

            // Check if MQTT modules are available
            if (
                typeof window.MqttClient === 'undefined' ||
                typeof window.MqttManager === 'undefined'
            ) {
                if (retryCount < 5) {
                    setTimeout(() => this.initializeMqtt(retryCount + 1), 1000);
                } else {
                    console.error(
                        'MQTT modules failed to load after 5 attempts. Please refresh the page.'
                    );
                }
                return;
            }

            // Create the global MQTT client with proper location ID (only if not exists and not connected)
            if (!window.mqttClient || !window.mqttClient.isConnected) {
                if (window.mqttClient && !window.mqttClient.isConnected) {
                    window.mqttClient.disconnect();
                }
                // Create unique client ID for this window instance
                const uniqueClientId = `schedule_${locationId}_${Date.now()}_${Math.random().toString(36).slice(2, 11)}`;
                window.mqttClient = new window.MqttClient({
                    locationId: parseInt(locationId, 10),
                    clientId: uniqueClientId,
                });
            }

            this.mqttClient = window.mqttClient;

            // Connect to MQTT broker if not already connected
            if (!this.mqttClient.isConnected) {
                await this.mqttClient.connect();
            }

            // Create a new MQTT manager for this window instance AFTER client is connected
            // Each window needs its own manager to handle UI updates independently
            this.mqttManager = new window.MqttManager({
                locationId: parseInt(locationId, 10),
                autoUpdateUI: true,
                onCustomerAdded: (data) => this.handleCustomerAdded(data),
                onCustomerLeft: (data) => this.handleCustomerLeft(data),
                onCustomerStatusChanged: (data) => this.handleCustomerStatusChanged(data),
                onQueueStatusUpdated: (data) => this.handleQueueStatusUpdated(data),
            });

            // Ensure the manager sets up its hooks after client is connected
            if (this.mqttClient.isConnected && this.mqttManager && this.mqttManager.setupMQTT) {
                // Reset the flag to allow setup for this instance
                this.mqttManager.messageHandlerRegistered = false;
                this.mqttManager.setupMQTT();
            }

            // Mark as initialized
            this.mqttInitialized = true;
        } catch (error) {
            console.error('Failed to initialize MQTT:', error);
        }
    }

    /**
     * Handle customer added event
     */
    handleCustomerAdded(data) {
        // Note: customer.added doesn't include queues_for_sidebar
        // The backend will send queue.updated separately with the full list
        // So we just update queue length here, and wait for queue.updated for the list

        // Update queue length and wait time
        this.updateQueueDisplay(data);

        // Also refresh the schedule grid to show updated queue numbers
        setTimeout(() => {
            this.refreshScheduleGrid();
        }, 300);
    }

    /**
     * Handle customer left event
     */
    handleCustomerLeft(data) {
        // Update queue length and wait time
        this.updateQueueDisplay(data);

        // Also refresh the schedule grid to show updated queue numbers
        setTimeout(() => {
            this.refreshScheduleGrid();
        }, 300);
    }

    /**
     * Handle customer status changed event
     */
    handleCustomerStatusChanged(data) {
        // If customer status changed to in_progress or completed, refresh the schedule grid
        if (data.status === 'in_progress' || data.status === 'completed') {
            // Small delay to ensure the backend has processed the change
            setTimeout(() => {
                this.refreshScheduleGrid();
            }, 500);
        }

        // Update all queue displays
        this.updateQueueDisplay(data);
    }

    /**
     * Handle queue status updated event
     */
    handleQueueStatusUpdated(data) {
        // Update all queue displays
        this.updateQueueDisplay(data);
    }

    /**
     * Update queue customer list for a specific barber
     */
    updateQueueCustomerList(barberId, customerList) {
        // Find the barber's container
        const barberContainer = document.querySelector(`[data-barber-id="${barberId}"]`);
        if (!barberContainer) {
            console.warn('Barber container not found for barber ID:', barberId, {
                availableBarbers: Array.from(document.querySelectorAll('[data-barber-id]')).map(
                    (el) => el.getAttribute('data-barber-id')
                ),
            });
            return;
        }

        // Find or create the list container (ul with data-queue-list)
        let listContainer = barberContainer.querySelector('[data-queue-list="1"]');
        const emptyMessage = barberContainer.querySelector('[data-empty="1"]');

        // Filter out completed, cancelled, and no_show entries
        const activeCustomers = Array.isArray(customerList)
            ? customerList.filter(
                  (customer) => !['completed', 'cancelled', 'no_show'].includes(customer.status)
              )
            : [];

        if (activeCustomers.length === 0) {
            // No active customers - show empty message, hide list
            if (listContainer) {
                listContainer.remove();
            }
            if (!emptyMessage) {
                const emptyDiv = document.createElement('div');
                emptyDiv.className = 'text-xs text-gray-500';
                emptyDiv.setAttribute('data-empty', '1');
                emptyDiv.textContent = 'No one waiting';
                barberContainer.appendChild(emptyDiv);
            }
            return;
        }

        // Has customers - hide empty message, show/create list
        if (emptyMessage) {
            emptyMessage.remove();
        }

        // Create list if it doesn't exist
        if (!listContainer) {
            listContainer = document.createElement('ul');
            listContainer.className = 'text-sm mt-1 space-y-2';
            listContainer.setAttribute('data-queue-list', '1');
            barberContainer.appendChild(listContainer);
        }

        // Clear existing list items
        listContainer.innerHTML = '';

        // Add customers as list items (matching blade template structure)
        activeCustomers.forEach((customer) => {
            const listItem = document.createElement('li');
            listItem.className = 'flex items-center justify-between';
            listItem.setAttribute('data-queue-entry-id', customer.id);

            const statusDisplay = ['waiting', 'notified', 'confirmed'].includes(customer.status)
                ? `<span class="text-xs text-blue-600 status-badge" data-status="${customer.status}">${this.formatStatus(customer.status)}</span>`
                : `<span class="text-xs px-2 py-1 rounded bg-white border text-gray-700 status-badge" data-status="${customer.status}">${this.formatStatus(customer.status)}</span>`;

            const serviceText = customer.service_names_string || customer.service_name || '';
            const waitTime = customer.estimated_wait_time || customer.wait_time || 0;

            listItem.innerHTML = `
                <div class="flex-1 text-sm">
                    <span class="font-medium">${this.escapeHtml(customer.customer_name)}</span>
                    <span class="text-gray-500"> - ${this.escapeHtml(serviceText)}</span>
                    <span class="text-gray-400" data-customer-wait-time="${waitTime}"> - ${waitTime} mins wait</span>
                    </div>
                <div class="ml-2 flex items-center gap-1">
                    ${
                        ['waiting', 'notified', 'confirmed'].includes(customer.status)
                            ? `
                        ${statusDisplay}
                        <button class="text-xs px-2 py-1 bg-green-500 text-white rounded hover:bg-green-600 transition-colors start-service-btn" 
                                     data-entry-id="${customer.id}" 
                                data-customer-name="${this.escapeHtml(customer.customer_name)}"
                                data-service="${this.escapeHtml(serviceText)}">
                            Start
                        </button>
                        <div class="relative dropdown-trigger">
                            <button class="text-xs px-2 py-1 bg-gray-500 text-white rounded hover:bg-gray-600 transition-colors" 
                                    data-entry-id="${customer.id}">
                                ⋮
                            </button>
                            <div class="dropdown-menu absolute right-0 top-full mt-1 w-44 bg-white border rounded shadow-lg z-50 whitespace-nowrap hidden">
                                <button class="w-full text-left px-3 py-2 text-xs hover:bg-gray-100 status-change-btn" 
                                     data-entry-id="${customer.id}" 
                                        data-status="cancelled">
                                    Mark as Cancelled
                                </button>
                                <button class="w-full text-left px-3 py-2 text-xs hover:bg-gray-100 status-change-btn" 
                                        data-entry-id="${customer.id}" 
                                        data-status="no_show">
                                    Mark as No Show
                                </button>
                            </div>
                        </div>
                    `
                            : statusDisplay
                    }
                    </div>
                `;
            listContainer.appendChild(listItem);
        });
    }

    /**
     * Format status text (capitalize and replace underscores)
     */
    formatStatus(status) {
        return status
            ? status
                  .split('_')
                  .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
                  .join(' ')
            : '';
    }

    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Update queue display elements
     */
    updateQueueDisplay(data) {
        // Return early if no data provided
        if (!data) {
            console.warn('ScheduleInteractions: updateQueueDisplay called with no data');
            return;
        }

        // Update global queue length (always update if provided)
        if (typeof data.current_queue_length === 'number') {
            const globalQueueElement = document.querySelector(
                '[data-queue-length]:not([data-barber-id])'
            );
            if (globalQueueElement) {
                globalQueueElement.textContent = data.current_queue_length;
            } else {
                console.warn('ScheduleInteractions: Global queue length element not found');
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
        }

        // Update sidebar customer list if provided
        if (data.queues_for_sidebar && typeof data.queues_for_sidebar === 'object') {
            Object.entries(data.queues_for_sidebar).forEach(([barberId, customerList]) => {
                // Handle null barber_id (customers without assigned barber)
                // Backend uses 'null' as string key for customers without barber
                let barberIdNum;
                if (barberId === 'null' || barberId === null || barberId === '') {
                    // Customers without barber - we need to find a way to display these
                    // For now, skip them or assign to first available barber
                    console.warn(
                        'ScheduleInteractions: Customer without barber_id found, skipping',
                        customerList
                    );
                    return;
                }

                barberIdNum = parseInt(barberId, 10);
                if (!isNaN(barberIdNum) && Array.isArray(customerList)) {
                    this.updateQueueCustomerList(barberIdNum, customerList);
                } else {
                    console.warn(`ScheduleInteractions: Invalid barber ID or customer list`, {
                        barberId,
                        customerList,
                        parsed: barberIdNum,
                    });
                }
            });
        } else {
            console.warn('ScheduleInteractions: No queues_for_sidebar in data', {
                hasQueuesForSidebar: !!data.queues_for_sidebar,
                type: typeof data.queues_for_sidebar,
                dataKeys: Object.keys(data || {}),
                fullData: data,
            });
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
                // Cache snapshots for ETA calculations
                this._lastBarberSnapshots = data.barber_snapshots || {};
                // Update display with current statistics
                this.updateQueueDisplay(data);
            }
        } catch (error) {
            console.error('Failed to fetch queue statistics:', error);
        }
    }

    /**
     * Setup Start Service buttons functionality
     */
    setupStartServiceButtons() {
        // Use event delegation to handle dynamically added buttons
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('start-service-btn')) {
                const entryId = e.target.getAttribute('data-entry-id');
                const customerName = e.target.getAttribute('data-customer-name');
                const service = e.target.getAttribute('data-service');

                if (!entryId) return;

                // Confirm action
                if (!confirm(`Start service for ${customerName} - ${service}?`)) {
                    return;
                }

                // Disable button and show loading
                e.target.disabled = true;
                e.target.textContent = 'Starting...';

                try {
                    const response = await fetch(
                        `${this.apiBase}/queue/entries/${entryId}/status`,
                        {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrf,
                            },
                            body: JSON.stringify({
                                status: 'in_progress',
                            }),
                        }
                    );

                    if (response.ok) {
                        const result = await response.json();
                        if (result.success) {
                            // Update the UI immediately
                            e.target.textContent = 'Started';
                            e.target.classList.remove('bg-green-500', 'hover:bg-green-600');
                            e.target.classList.add('bg-gray-400');

                            // Update status badge
                            const statusBadge =
                                e.target.parentElement.querySelector('.status-badge');
                            if (statusBadge) {
                                statusBadge.textContent = 'In Progress';
                                statusBadge.setAttribute('data-status', 'in_progress');
                            }

                            // Remove the start button after a delay
                            setTimeout(() => {
                                e.target.remove();
                            }, 2000);

                            // Refresh schedule grid
                            setTimeout(() => {
                                this.refreshScheduleGrid();
                            }, 500);
                        }
                    } else {
                        throw new Error('Failed to start service');
                    }
                } catch (error) {
                    console.error('Error starting service:', error);
                    e.target.disabled = false;
                    e.target.textContent = 'Start';
                    alert('Failed to start service. Please try again.');
                }
            } else if (e.target.classList.contains('no-show-btn')) {
                // Handle No Show button click
                const entryId = e.target.getAttribute('data-entry-id');
                const customerName = e.target.getAttribute('data-customer-name');

                if (!entryId) return;

                // Confirm action
                if (!confirm(`Mark ${customerName} as No Show?`)) {
                    return;
                }

                // Disable button and show loading
                e.target.disabled = true;
                e.target.textContent = 'Processing...';

                try {
                    const response = await fetch(
                        `${this.apiBase}/queue/entries/${entryId}/status`,
                        {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrf,
                            },
                            body: JSON.stringify({
                                status: 'no_show',
                            }),
                        }
                    );

                    if (response.ok) {
                        const result = await response.json();
                        if (result.success) {
                            // Update the UI immediately
                            e.target.textContent = 'No Show';
                            e.target.classList.remove('bg-red-500', 'hover:bg-red-600');
                            e.target.classList.add('bg-gray-400');

                            // Update status badge
                            const statusBadge =
                                e.target.parentElement.querySelector('.status-badge');
                            if (statusBadge) {
                                statusBadge.textContent = 'No Show';
                                statusBadge.setAttribute('data-status', 'no_show');
                            }

                            // Remove the buttons after a delay
                            setTimeout(() => {
                                e.target.remove();
                                const startBtn =
                                    e.target.parentElement.querySelector('.start-service-btn');
                                if (startBtn) startBtn.remove();
                            }, 2000);

                            // Refresh the schedule grid
                            setTimeout(() => {
                                this.refreshScheduleGrid();
                            }, 500);
                        }
                    } else {
                        throw new Error('Failed to mark as no show');
                    }
                } catch (error) {
                    console.error('Error marking as no show:', error);
                    e.target.disabled = false;
                    e.target.textContent = 'No Show';
                    alert('Failed to mark as no show. Please try again.');
                }
            }
        });
    }

    /**
     * Setup Cleanup Queue button functionality
     */
    setupCleanupButton() {
        const cleanupBtn = document.getElementById('cleanupQueueBtn');
        const cleanupMsg = document.getElementById('cleanupMsg');

        if (!cleanupBtn) return;

        cleanupBtn.addEventListener('click', async () => {
            // Confirm action
            if (
                !confirm(
                    'Are you sure you want to clean up old queue entries? This will mark old waiting customers as no-show.'
                )
            ) {
                return;
            }

            // Disable button and show loading
            cleanupBtn.disabled = true;
            cleanupBtn.textContent = '🧹 Cleaning...';
            cleanupMsg.textContent = 'Cleaning up old queue entries...';

            try {
                // Use the same base used elsewhere; routes are at /queue/* (no /admin-panel prefix)
                const response = await fetch(`${this.apiBase}/queue/cleanup-end-of-day`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ location_id: this.locationId }),
                });

                if (response.ok) {
                    const result = await response.json();
                    cleanupMsg.textContent = result.message || 'Queue cleaned successfully!';
                    cleanupMsg.className = 'text-xs text-green-600 mt-1';

                    // Refresh the page after a short delay to show updated queue
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    throw new Error('Failed to clean up queue');
                }
            } catch (error) {
                console.error('Error cleaning up queue:', error);
                cleanupMsg.textContent = 'Error cleaning up queue. Please try again.';
                cleanupMsg.className = 'text-xs text-red-600 mt-1';
            } finally {
                // Re-enable button
                cleanupBtn.disabled = false;
                cleanupBtn.textContent = '🧹 Clean Up Queue (Remove Old Entries)';
            }
        });
    }

    /**
     * Show a message to the user
     */
    showMessage(message, type = 'info') {
        // Create a temporary message element
        const messageDiv = document.createElement('div');
        messageDiv.className = `fixed top-4 right-4 px-4 py-2 rounded shadow-lg z-50 ${
            type === 'success'
                ? 'bg-green-500 text-white'
                : type === 'error'
                  ? 'bg-red-500 text-white'
                  : 'bg-blue-500 text-white'
        }`;
        messageDiv.textContent = message;

        document.body.appendChild(messageDiv);

        // Remove after 3 seconds
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 3000);
    }
}

// Initialize schedule interactions when script loads
new ScheduleInteractions();
