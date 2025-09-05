import { Calendar } from '@fullcalendar/core';
import enAu from '@fullcalendar/core/locales/en-au';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';

function initSchedulesCalendar() {
    const el = document.getElementById('calendar');
    if (!el) return;

    // Read config passed from Blade via data-* attributes on #calendar
    const {
        eventsUrl,
        locale = 'en-au',
        timezone = 'Australia/Perth',
        selectedBarberId = null,
    } = el.dataset;

    if (!eventsUrl) {
        console.error('[calendar] Missing data-events-url on #calendar');
        return;
    }

    const barberSel = document.getElementById('barberFilter');
    let currentBarberId = barberSel ? barberSel.value : selectedBarberId;

    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        locales: [enAu],
        locale, // 'en-au'
        timeZone: timezone, // e.g. 'Australia/Perth'

        initialView: 'timeGridWeek',
        height: 'auto',
        expandRows: true,
        nowIndicator: true,
        // Set to true only if you want drag-select to create shifts
        selectable: true,
        slotMinTime: '06:00:00',
        slotMaxTime: '22:00:00',

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },

        events: {
            url: eventsUrl,
            method: 'GET',
            extraParams() {
                return { barber_id: currentBarberId };
            },
            failure() {
                console.error('[calendar] Failed to load events');
            },
        },

        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    });

    calendar.render();

    // When the user changes the barber, update URL & re-fetch
    if (barberSel) {
        barberSel.addEventListener('change', () => {
            currentBarberId = barberSel.value;
            const url = new URL(window.location.href);
            url.searchParams.set('barber_id', currentBarberId);
            history.replaceState({}, '', url);
            calendar.refetchEvents();
        });
    }
}

document.addEventListener('DOMContentLoaded', initSchedulesCalendar);
