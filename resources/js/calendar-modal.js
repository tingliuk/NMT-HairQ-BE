/**
 * Calendar Modal functionality for queue-and-schedule page
 * Handles calendar popup, month navigation, and date selection
 */

class CalendarModal {
    constructor() {
        this.currentCalendarDate = new Date();
        this.calendarBtn = null;
        this.modal = null;
        this.calendarDays = null;
        this.currentMonthEl = null;
        this.prevMonthBtn = null;
        this.nextMonthBtn = null;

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
        // Get elements
        this.calendarBtn = document.getElementById('qsCalendarBtn');
        this.modal = document.getElementById('calendarModal');
        this.calendarDays = document.getElementById('calendarDays');
        this.currentMonthEl = document.getElementById('currentMonth');
        this.prevMonthBtn = document.getElementById('prevMonth');
        this.nextMonthBtn = document.getElementById('nextMonth');

        // Setup calendar button
        if (this.calendarBtn) {
            this.calendarBtn.addEventListener('click', () => this.openModal());
        } else {
            console.error('Calendar button not found');
        }

        // Setup month navigation
        if (this.prevMonthBtn) {
            this.prevMonthBtn.addEventListener('click', () => this.previousMonth());
        }

        if (this.nextMonthBtn) {
            this.nextMonthBtn.addEventListener('click', () => this.nextMonth());
        }
    }

    openModal() {
        if (this.modal) {
            this.modal.showModal();
            this.renderCalendar();
        } else {
            console.error('Calendar modal not found');
        }
    }

    previousMonth() {
        this.currentCalendarDate.setMonth(this.currentCalendarDate.getMonth() - 1);
        this.renderCalendar();
    }

    nextMonth() {
        this.currentCalendarDate.setMonth(this.currentCalendarDate.getMonth() + 1);
        this.renderCalendar();
    }

    renderCalendar() {
        if (!this.calendarDays || !this.currentMonthEl) {
            console.error('Calendar elements not found');
            return;
        }

        const year = this.currentCalendarDate.getFullYear();
        const month = this.currentCalendarDate.getMonth();

        // Update month display
        const monthNames = [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December',
        ];
        this.currentMonthEl.textContent = `${monthNames[month]} ${year}`;

        // Get first day of month and number of days
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startingDayOfWeek = firstDay.getDay();

        // Clear previous calendar
        this.calendarDays.innerHTML = '';

        // Add empty cells for days before the first day of the month
        for (let i = 0; i < startingDayOfWeek; i++) {
            const emptyDay = document.createElement('div');
            emptyDay.className = 'h-8 flex items-center justify-center text-gray-300';
            this.calendarDays.appendChild(emptyDay);
        }

        // Add days of the month
        for (let day = 1; day <= daysInMonth; day++) {
            const dayElement = document.createElement('div');
            dayElement.className =
                'h-8 flex items-center justify-center text-sm cursor-pointer hover:bg-blue-100 rounded';
            dayElement.textContent = day;
            dayElement.dataset.day = day;
            dayElement.dataset.date = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

            // Highlight current date
            const today = new Date();
            if (
                year === today.getFullYear() &&
                month === today.getMonth() &&
                day === today.getDate()
            ) {
                dayElement.classList.add('bg-blue-500', 'text-white');
            }

            // Highlight selected date (get from current page date)
            const selectedDate = this.getCurrentPageDate();
            if (
                selectedDate &&
                year === selectedDate.getFullYear() &&
                month === selectedDate.getMonth() &&
                day === selectedDate.getDate()
            ) {
                dayElement.classList.add('bg-green-500', 'text-white');
            }

            dayElement.addEventListener('click', () => {
                const selectedDate = dayElement.dataset.date;
                this.navigateToDate(new Date(selectedDate + 'T00:00:00'));
            });

            this.calendarDays.appendChild(dayElement);
        }
    }

    getCurrentPageDate() {
        // Try to get the current date from the page
        // This assumes there's a date element or we can parse it from URL
        try {
            const urlParams = new URLSearchParams(window.location.search);
            const dateParam = urlParams.get('date');
            if (dateParam) {
                return new Date(dateParam + 'T00:00:00');
            }
        } catch (error) {
            console.warn('Could not parse current page date:', error);
        }
        return null;
    }

    /**
     * Navigate to the selected date
     * @param {Date} date - The date to navigate to
     */
    navigateToDate(date) {
        // Navigate to the selected date
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        // Get current location ID from URL
        const urlParams = new URLSearchParams(window.location.search);
        const locationId = urlParams.get('location_id') || '';

        // Navigate to the new date
        const newUrl = `${window.location.pathname}?date=${year}-${month}-${day}&location_id=${locationId}`;
        window.location.href = newUrl;
    }
}

// Initialize calendar modal when script loads
new CalendarModal();
