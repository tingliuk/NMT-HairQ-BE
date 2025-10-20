/**
 * Customer Booking Flow Component
 * 
 * Multi-step booking interface using Alpine.js for reactive state management.
 * Handles location, service, and barber selection with support for both
 * authenticated users and guests.
 * 
 * Steps:
 * 1. Welcome screen
 * 2. Select location
 * 3. Select service
 * 4. Select barber (optional)
 * 5. Confirmation
 */

document.addEventListener('alpine:init', () => {
    Alpine.data('bookingFlow', () => ({
        // Current step in the booking flow (1-5)
        step: 1,
        
        // Data loaded from backend
        locations: [],
        categories: [],
        barbers: [],
        
        // Selected values
        locationId: null,
        serviceId: null,
        barberId: null,
        locationName: null,
        serviceName: null,
        servicePrice: null,
        barberName: null,
        
        // Guest modal state
        showGuestModal: false,
        guestName: '',
        guestPhone: '',
        
        // Loading state for async operations
        loading: false,

        /**
         * Initialize component with data from Laravel
         */
        init() {
            if (window.bookingData) {
                this.locations = window.bookingData.locations || [];
                this.categories = window.bookingData.categories || [];
            }
        },

        /**
         * Start the booking process (move to location selection)
         */
        start() {
            this.resetSelections();
            this.step = 2;
        },

        /**
         * Handle location selection
         */
        selectLocation(location) {
            this.locationId = location.id;
            this.locationName = location.name;
            this.barbers = location.barbers || [];
            
            // Clear downstream selections
            this.serviceId = this.barberId = null;
            this.serviceName = this.barberName = null;
            this.servicePrice = null;
            
            this.step = 3;
        },

        /**
         * Handle service selection
         */
        selectService(service) {
            this.serviceId = service.id;
            this.serviceName = service.name;
            this.servicePrice = service.price;
            
            // Clear barber selection (service change may affect barber availability)
            this.barberId = null;
            this.barberName = null;
            
            this.step = 4;
        },

        /**
         * Get barbers available at selected location
         */
        getBarbersForLocation() {
            if (!this.locationId) return [];
            
            const location = this.locations.find(loc => loc.id === this.locationId);
            return location ? location.barbers : [];
        },

        /**
         * Handle barber selection (optional)
         */
        selectBarber(barber) {
            this.barberId = barber.id;
            this.barberName = barber.name;
            this.step = 5;
        },

        /**
         * Navigate back to previous step
         */
        back() {
            if (this.step > 1) {
                this.step--;
            }
        },

        /**
         * Initiate queue joining process
         * Authenticated users join directly, guests see modal for name/phone
         */
        async joinQueue() {
            if (!this.locationId || !this.serviceId) {
                this.showError('Please choose a location and service first.');
                return;
            }

            if (this.isUserAuthenticated()) {
                await this.handleAuthenticatedQueue();
            } else {
                this.showGuestModal = true;
            }
        },

        /**
         * Check if user is authenticated via meta tag
         */
        isUserAuthenticated() {
            return document.querySelector('meta[name="user-authenticated"]')?.content === 'true';
        },

        /**
         * Handle queue joining for authenticated users
         */
        async handleAuthenticatedQueue() {
            try {
                this.loading = true;
                
                const response = await fetch('/customer-booking/join-queue', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        location_id: this.locationId,
                        service_id: this.serviceId,
                        barber_id: this.barberId,
                    }),
                });

                const data = await response.json();

                if (data.success) {
                    this.showSuccess('You joined the queue successfully!');
                    setTimeout(() => {
                        window.location.href = `/queue-status/${data.queue_entry_id}`;
                    }, 1500);
                } else {
                    const errorMsg = data.errors 
                        ? Object.values(data.errors).flat().join(', ')
                        : (data.message || 'Failed to join queue. Please try again.');
                    this.showError(errorMsg);
                }
            } catch (error) {
                console.error('Error joining queue:', error);
                this.showError('Error joining queue. Please try again.');
            } finally {
                this.loading = false;
            }
        },

        /**
         * Handle queue joining for guest users
         * Requires name and phone number
         */
        async confirmGuestJoin() {
            if (!this.guestName.trim()) {
                this.showError('Guest name is required');
                return;
            }
            if (!this.guestPhone.trim()) {
                this.showError('Guest phone is required');
                return;
            }

            try {
                this.loading = true;
                
                const response = await fetch('/customer-booking/join-queue', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        guest_name: this.guestName,
                        guest_phone: this.guestPhone,
                        location_id: this.locationId,
                        service_id: this.serviceId,
                        barber_id: this.barberId,
                    }),
                });

                const data = await response.json();

                if (data.success) {
                    this.showGuestModal = false;
                    this.showSuccess('You joined the queue successfully!');
                    setTimeout(() => {
                        window.location.href = `/queue-status/${data.queue_entry_id}`;
                    }, 1500);
                } else {
                    const errorMsg = data.errors 
                        ? Object.values(data.errors).flat().join(', ')
                        : (data.message || 'Failed to join queue. Please try again.');
                    this.showError(errorMsg);
                }
            } catch (error) {
                console.error('Error joining queue as guest:', error);
                this.showError('Error joining queue. Please try again.');
            } finally {
                this.loading = false;
            }
        },

        /**
         * Close guest modal and clear input fields
         */
        closeGuestModal() {
            this.showGuestModal = false;
            this.guestName = '';
            this.guestPhone = '';
        },

        /**
         * Reset all selections to initial state
         */
        resetSelections() {
            this.locationId = this.serviceId = this.barberId = null;
            this.locationName = this.serviceName = this.barberName = null;
            this.servicePrice = null;
            this.barbers = [];
        },

        /**
         * Display error message as flash notification
         */
        showError(message) {
            this.createFlashMessage(message, 'error');
        },

        /**
         * Display success message as flash notification
         */
        showSuccess(message) {
            this.createFlashMessage(message, 'success');
        },

        /**
         * Create and display a temporary flash message
         * Auto-dismisses after 5 seconds
         */
        createFlashMessage(message, type) {
            const existing = document.querySelectorAll('.flash-message');
            existing.forEach(el => el.remove());

            const flashDiv = document.createElement('div');
            flashDiv.className = `flash-message fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300 ${
                type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
            }`;
            flashDiv.textContent = message;

            document.body.appendChild(flashDiv);

            setTimeout(() => {
                flashDiv.style.opacity = '0';
                flashDiv.style.transform = 'translateX(100%)';
                setTimeout(() => flashDiv.remove(), 300);
            }, 5000);
        },

        /**
         * Get visual status for a step (active, completed, pending)
         */
        getStepStatus(stepNum) {
            if (stepNum === this.step) return 'active';
            if (stepNum < this.step) return 'completed';
            return 'pending';
        },
    }));
});
