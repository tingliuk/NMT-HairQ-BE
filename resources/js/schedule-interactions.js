/**
 * Schedule Interactions for queue-and-schedule page
 * Handles date navigation, booking interactions, drag-and-drop, and status changes
 */

class ScheduleInteractions {
    constructor() {
        this.baseUrl = window.location.origin;
        this.currentDate = null;
        this.locationId = null;
        this.dragCard = null;
        this.dragOverSlot = null;
        this.init();
    }

    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setupEventListeners());
        } else {
            this.setupEventListeners();
        }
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

        this.setupDateNavigation();
        this.setupDoubleClickHandlers();
        this.setupStatusMenu();
        this.setupDeleteHandlers();
        this.setupDragAndDrop();
        this.setupCancelledModal();
        this.setupPolling();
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
        // Double click on booking cards - navigate to customer's page
        document.querySelectorAll('.qs-booking').forEach((el) => {
            el.ondblclick = () => {
                const customerId = el.getAttribute('data-customer-id');
                if (customerId) {
                    window.location.href = `${this.baseUrl}/customers/${customerId}`;
                } else {
                    // Fallback to booking page if no customer ID
                    const bookingId = el.getAttribute('data-booking-id');
                    window.location.href = `${this.baseUrl}/bookings/${bookingId}`;
                }
            };
        });

        // Double click on empty slots - create new booking
        document.querySelectorAll('.qs-slot').forEach((el) => {
            el.ondblclick = () => {
                const time = el.getAttribute('data-time');
                const barberId = el.getAttribute('data-barber-id');
                const currentDate = this.currentDate.toISOString().split('T')[0];
                const locationParam = this.locationId ? `&location_id=${this.locationId}` : '';
                window.location.href = `${this.baseUrl}/bookings/create?date=${currentDate}&time=${time}&barber_id=${barberId}${locationParam}`;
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
            item.onclick = (e) => {
                const status = e.currentTarget.getAttribute('data-status');
                const card = e.currentTarget.closest('.qs-booking');
                const id = card.getAttribute('data-booking-id');

                console.log('Change status', { id, status });

                // Update the card's background color based on status
                const colorClasses = {
                    pending: 'bg-yellow-200',
                    confirmed: 'bg-blue-500',
                    in_progress: 'bg-yellow-500',
                    completed: 'bg-green-600',
                    cancelled: 'bg-gray-400',
                    no_show: 'bg-red-500',
                };

                const newColor = colorClasses[status] || 'bg-yellow-200';

                // Remove all existing background color classes and add the new one
                card.className = card.className.replace(/bg-[^\s]+/g, '');
                card.classList.add(newColor);

                const menu = card.querySelector('.qs-status-menu');
                if (menu) {
                    menu.classList.add('hidden');
                }
            };
        });
    }

    setupDeleteHandlers() {
        // Delete/cancel booking handlers
        document.querySelectorAll('.qs-delete').forEach((btn) => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const card = btn.closest('.qs-booking');
                const id = card.getAttribute('data-booking-id');

                if (!confirm('Cancel this booking?')) return;

                fetch(`${this.baseUrl}/bookings/${id}/cancel`, {
                    method: 'PATCH',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        Accept: 'application/json',
                    },
                })
                    .then(() => {
                        card.parentElement.removeChild(card);
                    })
                    .catch(() => {
                        alert('Failed to cancel booking');
                    });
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

            slot.addEventListener('drop', (e) => {
                e.preventDefault();
                if (!this.dragCard) return;

                const time = slot.getAttribute('data-time');
                const barberId = slot.getAttribute('data-barber-id');

                // Remove visual feedback
                slot.classList.remove('drag-over');

                // Move the booking to the target slot
                this.dragCard.style.position = 'absolute';
                this.dragCard.style.top = '2px';
                this.dragCard.style.left = '2px';
                this.dragCard.style.right = '2px';
                this.dragCard.style.bottom = '2px';
                this.dragCard.style.zIndex = '10';

                // Append to the target slot
                slot.appendChild(this.dragCard);

                // Update the booking's data attributes
                this.dragCard.setAttribute('data-start', time);
                this.dragCard.setAttribute('data-barber-id', barberId);

                // Restore full opacity
                this.dragCard.style.opacity = '1';

                console.log(`Moved booking to ${time} for barber ${barberId}`);
                // TODO: send PATCH to backend for persistence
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

    // Filter functions (if needed)
    applyFilters() {
        // TODO: implement filter by querying with AJAX or by submitting params
        const st = document.getElementById('filterStatus')?.value;
        const tp = document.getElementById('filterType')?.value;
        const params = new URLSearchParams(window.location.search);
        if (st) params.set('status', st);
        else params.delete('status');
        if (tp) params.set('type', tp);
        else params.delete('type');
        window.location.search = params.toString();
    }

    resetFilters() {
        const params = new URLSearchParams(window.location.search);
        params.delete('status');
        params.delete('type');
        window.location.search = params.toString();
    }
}

// Initialize schedule interactions when script loads
const scheduleInteractions = new ScheduleInteractions();
