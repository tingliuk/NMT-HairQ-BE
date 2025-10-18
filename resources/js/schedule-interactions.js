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


        // For queue-and-schedule page, use root base (routes are not prefixed with admin-panel)
        if (pathname.includes('queue-and-schedule')) {
            const apiBase = this.baseUrl; // Use root URL (e.g., http://127.0.0.1:8000)
            return apiBase;
        }

        // Check if we're in admin panel (for other admin pages)
        if (pathname.includes('/admin-panel/')) {
            const apiBase = `${this.baseUrl}/admin-panel`;
            return apiBase;
        }

        // Check if we're in a nested route structure
        const segments = pathname.split('/').filter(Boolean);

        if (segments.length >= 2) {
            // Use the first segment as API base
            const apiBase = `${this.baseUrl}/${segments[0]}`;
            return apiBase;
        }

        // Fallback to root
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
        this.setupNoShowsModal();
        this.setupDropdownHandlers();
        this.setupServiceBarberFiltering();
        this.setupJoinQueueForm();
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
                    const response = await fetch(`${this.baseUrl}/queue/entries/${id}/status`, {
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
                console.log('View cancelled button clicked');
                const dlg = document.getElementById('cancelledModal');
                if (dlg?.showModal) {
                    dlg.showModal();
                    console.log('Cancelled modal opened');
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
                console.log('View no shows button clicked');
                this.loadNoShows();
                const dlg = document.getElementById('noShowsModal');
                if (dlg?.showModal) {
                    dlg.showModal();
                    console.log('No shows modal opened');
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
            const base = this.apiBase.includes('/admin-panel') ? this.apiBase : `${this.baseUrl}/admin-panel`;
            const url = `${base}/queue/no-shows?date=${this.currentDate.toISOString().split('T')[0]}&location_id=${this.locationId}`;
            console.log('Loading no shows from:', url);
            
            const response = await fetch(url, {
                method: 'GET',
                headers: this.jsonHeaders()
            });

            console.log('No shows API response status:', response.status);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('No shows API error:', errorText);
                throw new Error(`Failed to load no shows: ${response.status}`);
            }

            const data = await response.json();
            console.log('No shows data received:', data);
            this.renderNoShows(data.no_shows);
        } catch (error) {
            console.error('Error loading no shows:', error);
            document.getElementById('noShowsContent').innerHTML = `<div class="text-sm text-red-600">Error loading no shows: ${error.message}</div>`;
        }
    }

    renderNoShows(noShows) {
        const content = document.getElementById('noShowsContent');
        
        if (!noShows || noShows.length === 0) {
            content.innerHTML = '<div class="text-sm text-gray-600">No no-shows for this day.</div>';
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
                    ${noShows.map(entry => `
                        <tr class="border-t">
                            <td class="py-2">${entry.customer_name}</td>
                            <td class="py-2">${entry.customer_phone || 'N/A'}</td>
                            <td class="py-2">${entry.service_names_string || 'N/A'}</td>
                            <td class="py-2">${entry.barber_name}</td>
                            <td class="py-2">${entry.scheduled_start_time ? new Date(entry.scheduled_start_time).toLocaleTimeString() : 'N/A'}</td>
                            <td class="py-2">${new Date(entry.created_at).toLocaleString()}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
        
        content.innerHTML = table;
    }

    setupDropdownHandlers() {
        let hoverTimeout;
        
        // Handle dropdown visibility with hover delays
        document.addEventListener('mouseenter', (e) => {
            if (e.target && e.target.closest && e.target.closest('.dropdown-trigger')) {
                clearTimeout(hoverTimeout);
                const trigger = e.target.closest('.dropdown-trigger');
                const menu = trigger ? trigger.querySelector('.dropdown-menu') : null;
                if (menu) {
                    // Close all other dropdowns
                    document.querySelectorAll('.dropdown-menu').forEach(m => {
                        m.classList.add('hidden');
                        m.classList.remove('show');
                    });
                    // Show current dropdown
                    menu.classList.remove('hidden');
                    menu.classList.add('show');
                }
            }
        }, true);
        
        document.addEventListener('mouseleave', (e) => {
            if (e.target && e.target.closest && e.target.closest('.dropdown-trigger')) {
                hoverTimeout = setTimeout(() => {
                    const trigger = e.target.closest('.dropdown-trigger');
                    const menu = trigger ? trigger.querySelector('.dropdown-menu') : null;
                    if (menu) {
                        menu.classList.add('hidden');
                    }
                }, 300); // Increased delay to 300ms
            }
        }, true);
        
        // Keep dropdown open when hovering over the menu itself
        document.addEventListener('mouseenter', (e) => {
            if (e.target && e.target.closest && e.target.closest('.dropdown-menu')) {
                clearTimeout(hoverTimeout);
            }
        }, true);
        
        document.addEventListener('mouseleave', (e) => {
            if (e.target && e.target.closest && e.target.closest('.dropdown-menu')) {
                hoverTimeout = setTimeout(() => {
                    const menu = e.target.closest('.dropdown-menu');
                    if (menu) {
                        menu.classList.add('hidden');
                    }
                }, 300); // Increased delay to 300ms
            }
        }, true);

        // Handle dropdown toggle using event delegation (for click behavior)
        document.addEventListener('click', (e) => {
            if (e.target.matches('.dropdown-trigger button')) {
                console.log('Dropdown toggle button clicked:', e.target);
                e.stopPropagation();
                const menu = e.target.parentElement.querySelector('.dropdown-menu');
                if (!menu) {
                    console.log('Dropdown menu not found');
                    return;
                }
                
                const isHidden = menu.classList.contains('hidden');
                
                // Close all other dropdowns
                document.querySelectorAll('.dropdown-menu').forEach(m => {
                    m.classList.add('hidden');
                    m.classList.remove('show');
                });
                
                // Toggle current dropdown
                if (isHidden) {
                    menu.classList.remove('hidden');
                    menu.classList.add('show');
                }
            } else if (!e.target.closest('.dropdown-trigger') && !e.target.closest('.dropdown-menu')) {
                // Close all dropdowns when clicking outside
                document.querySelectorAll('.dropdown-menu').forEach(m => m.classList.add('hidden'));
            }
        });

        // Handle status change buttons
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('status-change-btn')) {
                console.log('Status change button clicked:', e.target);
                const entryId = e.target.dataset.entryId;
                const newStatus = e.target.dataset.status;
                console.log('Entry ID:', entryId, 'New Status:', newStatus);
                
                try {
                    console.log('Making API call to:', `${this.apiBase}/queue/entries/${entryId}/status`);
                    const response = await fetch(`${this.apiBase}/queue/entries/${entryId}/status`, {
                        method: 'PATCH',
                        headers: this.jsonHeaders(),
                        body: JSON.stringify({ status: newStatus })
                    });

                    console.log('API response status:', response.status);
                    
                    if (!response.ok) {
                        const errorText = await response.text();
                        console.error('API error response:', errorText);
                        throw new Error(`Failed to update status: ${response.status}`);
                    }

                    const result = await response.json();
                    console.log('API success response:', result);

                    // Close dropdown
                    const dropdownMenu = e.target.closest('.dropdown-menu');
                    if (dropdownMenu) {
                        dropdownMenu.classList.add('hidden');
                    }
                    
                    // Handle different status changes differently
                    const queueEntry = document.querySelector(`[data-queue-entry-id="${entryId}"]`);
                    if (queueEntry) {
                        // For cancelled and no_show, move to right panel (don't remove completely)
                        if (newStatus === 'cancelled' || newStatus === 'no_show') {
                            // Update the status badge to show the new status
                            const statusBadge = queueEntry.querySelector('.status-badge');
                            if (statusBadge) {
                                statusBadge.textContent = newStatus.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());
                                statusBadge.setAttribute('data-status', newStatus);
                                statusBadge.className = `status-badge px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-800`;
                            }
                            
                            // Remove action buttons but keep the entry visible
                            const actionButtons = queueEntry.querySelectorAll('.dropdown-trigger, .start-service-btn, .no-show-btn');
                            actionButtons.forEach(btn => btn.remove());
                            
                            // Move to right panel by adding a class or moving to a different container
                            queueEntry.classList.add('moved-to-right-panel');
                            
                            console.log(`Customer moved to right panel with status: ${newStatus}`);
                        } else {
                            // For other statuses (like completed), remove from active queue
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
                            const globalCountEl = document.querySelector('[data-queue-length]:not([data-barber-id])');
                            if (globalCountEl) {
                                const globalCurrent = parseInt(globalCountEl.textContent || '0', 10);
                                if (!Number.isNaN(globalCurrent) && globalCurrent > 0) {
                                    globalCountEl.textContent = String(globalCurrent - 1);
                                }
                            }
                            
                            console.log('Removed customer from queue display and decremented barber count');
                        }
                    }
                    
                    // Do not pass undefined; UI has been locally adjusted. Realtime will sync later.
                    
                    // Show success message
                    this.showMessage(`Customer marked as ${newStatus.replace('_', ' ')}`, 'success');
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
			</div>
			<button class="qs-delete absolute top-1 right-1 text-red-600">×</button>
		`;
        return card;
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
                'Accept': 'application/json',
            }
        })
        .then(response => response.text())
        .then(html => {
            // Find the schedule grid container and replace its content
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = html;
            
            // Extract the schedule grid content - try multiple selectors
            const newScheduleGrid = tempDiv.querySelector('.qs-schedule-grid') || tempDiv.querySelector('#schedule-grid') || tempDiv.querySelector('.schedule-grid');
            const currentScheduleGrid = document.querySelector('.qs-schedule-grid') || document.querySelector('#schedule-grid') || document.querySelector('.schedule-grid');
            
            if (newScheduleGrid && currentScheduleGrid) {
                currentScheduleGrid.innerHTML = newScheduleGrid.innerHTML;
                
                // Re-initialize event handlers for the new content
                this.setupScheduleInteractions();
            } else {
                console.error('Could not find schedule grid elements');
            }
        })
        .catch(error => {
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
            if (typeof window.MqttClient === 'undefined' || typeof window.MqttManager === 'undefined') {
                if (retryCount < 5) {
                    setTimeout(() => this.initializeMqtt(retryCount + 1), 1000);
                } else {
                    console.error('MQTT modules failed to load after 5 attempts. Please refresh the page.');
                }
                return;
            }

            // Create the global MQTT client with proper location ID (only if not exists and not connected)
            if (!window.mqttClient || !window.mqttClient.isConnected) {
                if (window.mqttClient && !window.mqttClient.isConnected) {
                    window.mqttClient.disconnect();
                }
                window.mqttClient = new window.MqttClient(parseInt(locationId, 10));
            }
            
            this.mqttClient = window.mqttClient;

            // Initialize MQTT manager with UI update handlers (only if not already created)
            if (!window.mqttManager) {
                this.mqttManager = new window.MqttManager({
                    locationId: parseInt(locationId, 10),
                    autoUpdateUI: true,
                    onCustomerAdded: (data) => this.handleCustomerAdded(data),
                    onCustomerLeft: (data) => this.handleCustomerLeft(data),
                    onCustomerStatusChanged: (data) => this.handleCustomerStatusChanged(data),
                    onQueueStatusUpdated: (data) => this.handleQueueStatusUpdated(data),
                });
                window.mqttManager = this.mqttManager; // Store globally
            } else {
                this.mqttManager = window.mqttManager;
            }

            // Connect to MQTT broker if not already connected
            if (!this.mqttClient.isConnected) {
                await this.mqttClient.connect();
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
        // Find the barber's customer list container
        const barberContainer = document.querySelector(`[data-barber-id="${barberId}"] .qs-customers`);
        if (!barberContainer) return;

        // Clear existing customers
        barberContainer.innerHTML = '';

        // Add customers from the list
        if (Array.isArray(customerList)) {
            customerList.forEach(customer => {
                const customerElement = document.createElement('div');
                customerElement.className = 'qs-customer-item flex items-center justify-between p-2 bg-white border rounded mb-1';
                const statusDisplay = ['waiting', 'notified', 'confirmed'].includes(customer.status) 
                    ? `<span class="text-xs text-blue-600 status-badge" data-status="${customer.status}">${customer.status}</span>`
                    : `<span class="status-badge text-xs px-2 py-1 rounded bg-white border text-gray-700" data-status="${customer.status}">${customer.status}</span>`;

                customerElement.innerHTML = `
                    <div class="flex items-center space-x-2">
                        <span class="font-medium text-sm">${customer.customer_name}</span>
                        ${statusDisplay}
                        <span class="text-xs text-gray-500">${customer.service_names_string || ''}</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        ${['waiting', 'notified', 'confirmed'].includes(customer.status) ? 
                            `<button class="start-service-btn bg-green-500 text-white text-xs px-2 py-1 rounded hover:bg-green-600" 
                                     data-entry-id="${customer.id}" 
                                     data-customer-name="${customer.customer_name}" 
                                     data-service="${customer.service_names_string || ''}">Start</button>` : ''}
                        ${['waiting', 'notified', 'confirmed'].includes(customer.status) ? 
                            `<button class="no-show-btn bg-red-500 text-white text-xs px-2 py-1 rounded hover:bg-red-600" 
                                     data-entry-id="${customer.id}" 
                                     data-customer-name="${customer.customer_name}">No Show</button>` : ''}
                    </div>
                `;
                barberContainer.appendChild(customerElement);
            });
        }
    }

    /**
     * Update queue display elements
     */
    updateQueueDisplay(data) {
        // Return early if no data provided
        if (!data) {
            return;
        }
        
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
                this.updateQueueCustomerList(parseInt(barberId), customerList);
            });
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
                    const response = await fetch(`${this.apiBase}/queue/entries/${entryId}/status`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrf
                        },
                        body: JSON.stringify({
                            status: 'in_progress'
                        })
                    });
                    
                    if (response.ok) {
                        const result = await response.json();
                        if (result.success) {
                            // Update the UI immediately
                            e.target.textContent = 'Started';
                            e.target.classList.remove('bg-green-500', 'hover:bg-green-600');
                            e.target.classList.add('bg-gray-400');
                            
                            // Update status badge
                            const statusBadge = e.target.parentElement.querySelector('.status-badge');
                            if (statusBadge) {
                                statusBadge.textContent = 'In Progress';
                                statusBadge.setAttribute('data-status', 'in_progress');
                            }
                            
                            // Remove the start button after a delay
                            setTimeout(() => {
                                e.target.remove();
                            }, 2000);
                            
                            // Move customer to right panel immediately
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
                    const response = await fetch(`${this.apiBase}/queue/entries/${entryId}/status`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrf
                        },
                        body: JSON.stringify({
                            status: 'no_show'
                        })
                    });
                    
                    if (response.ok) {
                        const result = await response.json();
                        if (result.success) {
                            // Update the UI immediately
                            e.target.textContent = 'No Show';
                            e.target.classList.remove('bg-red-500', 'hover:bg-red-600');
                            e.target.classList.add('bg-gray-400');
                            
                            // Update status badge
                            const statusBadge = e.target.parentElement.querySelector('.status-badge');
                            if (statusBadge) {
                                statusBadge.textContent = 'No Show';
                                statusBadge.setAttribute('data-status', 'no_show');
                            }
                            
                            // Remove the buttons after a delay
                            setTimeout(() => {
                                e.target.remove();
                                const startBtn = e.target.parentElement.querySelector('.start-service-btn');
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
            if (!confirm('Are you sure you want to clean up old queue entries? This will mark old waiting customers as no-show.')) {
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
                        'X-CSRF-TOKEN': this.csrf
                    },
                    body: JSON.stringify({ location_id: this.locationId })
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

            if (!customerPhone) {
                msgElement.textContent = 'Phone number is required';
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

        const barberId = barberSelect && barberSelect.value ? parseInt(barberSelect.value, 10) : null;

        // Prefer server-calculated ETA from last snapshots
        if (this._lastBarberSnapshots) {
            if (barberId) {
                const stats = this._lastBarberSnapshots[barberId];
                if (stats && typeof stats.estimated_wait_time === 'number') {
                    etaElement.innerHTML = `Estimated wait: <span data-wait-time>${stats.estimated_wait_time}</span> mins`;
            return;
                }
            } else {
                // Any barber: choose minimum ETA across available barbers
                const values = Object.values(this._lastBarberSnapshots).map(s => s.estimated_wait_time ?? 0);
                if (values.length) {
                    const minEta = Math.min(...values);
                    etaElement.innerHTML = `Estimated wait: <span data-wait-time>${minEta}</span> mins`;
                    return;
                }
            }
        }

        // Fallback: compute from DOM counts if snapshots missing
        const queueLen = this.getQueueLengthForEta(barberId);
        // Assume 30 mins per customer fallback
        const estimated = Math.max(queueLen, 0) * 30;
        etaElement.innerHTML = `Estimated wait: <span data-wait-time>${estimated}</span> mins`;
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
                    // Cache snapshots for ETA use
                    this._lastBarberSnapshots = data.barber_snapshots || {};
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

    /**
     * Show a message to the user
     */
    showMessage(message, type = 'info') {
        // Create a temporary message element
        const messageDiv = document.createElement('div');
        messageDiv.className = `fixed top-4 right-4 px-4 py-2 rounded shadow-lg z-50 ${
            type === 'success' ? 'bg-green-500 text-white' : 
            type === 'error' ? 'bg-red-500 text-white' : 
            'bg-blue-500 text-white'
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
const scheduleInteractions = new ScheduleInteractions();
