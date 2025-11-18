/**
 * Schedules Calendar bootstrapper.
 *
 * Renders a FullCalendar instance for HairQ scheduling with:
 *  - Resource views (barbers as resources) when admin/manager is viewing
 *  - Regular time grid views when a barber is viewing their own schedule
 *  - Location & barber filters injected into the toolbar
 *  - Quick-Add modal for creating new shifts
 *  - Click-to-open modal for viewing/editing a shift (wired via registerShiftClickHandler)
 *
 * Expects #calendar element with data-* attributes:
 *  - data-is-self         : "1"|"0" (stringy bool); barber self-view if truthy
 *  - data-events-url      : endpoint for fetching events (GET)
 *  - data-create-url      : endpoint for creating events (POST) used by Quick Add
 *  - data-resources-url   : endpoint for fetching resources (GET)
 *  - data-locale          : (optional) FC locale, default "en-au"
 *  - data-timezone        : (optional) IANA TZ, default "Australia/Perth"
 *  - data-locations       : JSON array of { id, name } used by injected filters
 *
 * DOM prerequisites elsewhere on the page:
 *  - #quickAddModal dialog with inputs:
 *      #qa_barber_id, #qa_location_id, #qa_start, #qa_end, #qa_note, and #qa_save button
 *  - #newShiftBtn button (optional) to open Quick Add with prefilled 8h slot
 *
 * External helpers (from ./calendar-helpers.js):
 *  - esc, injectCalendarFilters, isBarberFilterView, prepareQuickAddModal,
 *    roundToNext10, toLocalInput, toggleBarberFilterByView
 *
 * @typedef {import('@fullcalendar/core').Calendar} FullCalendar
 * @typedef {import('@fullcalendar/core').EventInput} EventInput
 * @typedef {import('@fullcalendar/core').EventApi} EventApi
 * @typedef {import('@fullcalendar/core').EventSourceInput} EventSourceInput
 */
import { Calendar } from '@fullcalendar/core';
import enAu from '@fullcalendar/core/locales/en-au';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import resourcePlugin from '@fullcalendar/resource';
import resourceTimeGridPlugin from '@fullcalendar/resource-timegrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import {
    esc,
    injectCalendarFilters,
    isBarberFilterView,
    prepareQuickAddModal,
    roundToNext10,
    toLocalInput,
    toggleBarberFilterByView,
} from './calendar-helpers.js';
import { registerShiftClickHandler } from './schedules-modal.js';

/**
 * Initialize and render the schedules calendar.
 * - Chooses initial view based on "isSelf" (barber vs admin).
 * - Wires resource + event feeds with current filters.
 * - Enables select-to-QuickAdd and event click → shift modal.
 */
function initSchedulesCalendar() {
    const el = document.getElementById('calendar');
    if (!el) return;

    const {
        isSelf,
        eventsUrl,
        createUrl,
        resourcesUrl,
        locale = 'en-au',
        timezone = 'Australia/Perth',
        locations: locationsJson,
    } = el.dataset;

    const initialUrl = new URL(window.location.href);
    let currentBarberId = initialUrl.searchParams.get('barber_id') || null;
    let currentLocationId = initialUrl.searchParams.get('location_id') || null;

    const allLocations = locationsJson ? JSON.parse(locationsJson) : [];

    if (!eventsUrl) {
        console.error('[calendar] Missing data-events-url on #calendar');
        return;
    }

    const calendar = new Calendar(el, {
        schedulerLicenseKey: 'GPL-My-Project-Is-Open-Source',
        plugins: [
            resourcePlugin,
            dayGridPlugin,
            timeGridPlugin,
            listPlugin,
            interactionPlugin,
            resourceTimeGridPlugin,
        ],
        locales: [enAu],
        locale,
        timeZone: timezone,

        initialView: isSelf ? 'timeGridDay' : 'resourceTimeGridDay',
        height: 'auto',
        expandRows: true,
        nowIndicator: true,
        allDaySlot: false,
        editable: !isSelf,
        selectable: !isSelf,
        slotMinTime: '07:00:00',
        slotMaxTime: '18:00:00',

        headerToolbar: isSelf
            ? {
                  left: 'prev,next today',
                  center: 'title',
                  right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
              }
            : {
                  left: 'prev,next today',
                  center: 'title',
                  right: 'dayGridMonth,timeGridWeek,resourceTimeGridDay,listWeek',
              },

        resourceAreaWidth: '220px',
        resourceAreaHeaderContent: 'Barbers',
        resources: {
            url: resourcesUrl,
            method: 'GET',
            extraParams() {
                const params = {};
                if (currentLocationId) params.location_id = currentLocationId;
                if (currentBarberId) params.barber_id = currentBarberId;
                return params;
            },
        },

        events: {
            url: eventsUrl,
            method: 'GET',
            extraParams() {
                const params = {};
                if (currentLocationId) params.location_id = currentLocationId;
                if (currentBarberId) params.barber_id = currentBarberId;
                return params;
            },
            failure() {
                console.error('[calendar] Failed to load events');
            },
        },

        select(info) {
            const dlg = document.getElementById('quickAddModal');
            if (dlg?.showModal) {
                document.getElementById('qa_start').value = toLocalInput(info.startStr);
                document.getElementById('qa_end').value = toLocalInput(info.endStr);

                const preferredBarberId = info.resource?.id ? String(info.resource.id) : null;

                prepareQuickAddModal(preferredBarberId, currentLocationId);
                dlg.showModal();
            } else {
                const params = new URLSearchParams({
                    starts_at: info.startStr,
                    ends_at: info.endStr,
                });
                window.location.href = '/schedules/create?' + params.toString();
            }
        },

        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },

        eventContent: (arg) => {
            const p = arg.event.extendedProps || {};
            const barber = p.barber_name || '';
            const location = p.location_name || '';
            const status = (p.status || '').toString();
            const noteRaw = (p.note || '').toString().trim();

            const fmt = (d) =>
                d
                    ? calendar.formatDate(d, { hour: '2-digit', minute: '2-digit', hour12: false })
                    : '';

            const from = fmt(arg.event.start);
            const to = fmt(arg.event.end);

            const lines = [
                `<div><strong>Barber:</strong> ${esc(barber)}</div>`,
                `<div><strong>Location:</strong> ${esc(location)}</div>`,
                `<div><strong>Starts:</strong> ${esc(from)}</div>`,
                `<div><strong>Ends:</strong> ${esc(to)}</div>`,
                `<div><strong>Status:</strong> ${esc(status)}</div>`,
            ];

            if (noteRaw) {
                lines.push(
                    `<div style="margin-top:2px;"><strong>Note:</strong> ${esc(noteRaw)}</div>`
                );
            }

            return { html: `<div class="hq-event-lines">${lines.join('')}</div>` };
        },

        eventClassNames(arg) {
            const status = (arg.event.extendedProps?.status || '').toLowerCase();
            const norm =
                status === 'cancelled'
                    ? 'cancelled'
                    : ['scheduled', 'completed', 'cancelled'].includes(status)
                      ? status
                      : 'scheduled';

            return ['hq-stripe', `hq-status-${norm}`];
        },
    });

    calendar.render();
    calendar.on('datesSet', () => {
        if (isBarberFilterView(calendar.view?.type)) {
            calendar.refetchEvents();
        } else if (currentBarberId) {
            currentBarberId = null;
            const url = new URL(window.location.href);
            url.searchParams.delete('barber_id');
            history.replaceState({}, '', url);
            calendar.refetchEvents();
        }
    });

    if (!isSelf) {
        injectCalendarFilters({
            root: el,
            locations: allLocations,
            currentLocationId,
            currentBarberId,
            resourcesUrl,
            onChange: (newLocId) => {
                currentLocationId = newLocId;
                currentBarberId = null;
                const url = new URL(window.location.href);
                if (currentLocationId) url.searchParams.set('location_id', currentLocationId);
                else url.searchParams.delete('location_id');
                url.searchParams.delete('barber_id');
                history.replaceState({}, '', url);

                calendar.refetchResources();
                calendar.refetchEvents();
                syncBarberFilterVisibility();
            },
            onBarberChange: (newBarberId) => {
                currentBarberId = newBarberId || null;

                const url = new URL(window.location.href);
                currentBarberId
                    ? url.searchParams.set('barber_id', currentBarberId)
                    : url.searchParams.delete('barber_id');
                history.replaceState({}, '', url);

                calendar.refetchEvents();
            },
        });

        const barEl = el.querySelector('#barberFilter');
        const locEl = el.querySelector('#locationFilter');
        const syncBarberFilterVisibility = () => {
            toggleBarberFilterByView({
                barberEl: barEl,
                viewType: calendar.view?.type,
                hasLocation: !!(locEl && locEl.value),
            });

            if (barEl && barEl.style.display !== 'none' && currentBarberId) {
                barEl.value = String(currentBarberId);
            }

            const url = new URL(window.location.href);
            if (currentBarberId) {
                url.searchParams.set('barber_id', currentBarberId);
            } else {
                url.searchParams.delete('barber_id');
                barEl.selectedIndex = 0;
            }
            history.replaceState({}, '', url);
        };

        syncBarberFilterVisibility();
        calendar.on('datesSet', syncBarberFilterVisibility);
        locEl?.addEventListener('change', syncBarberFilterVisibility);

        registerShiftClickHandler(calendar);

        const newBtn = document.getElementById('newShiftBtn');
        if (newBtn) {
            newBtn.addEventListener('click', (e) => {
                const dlg = document.getElementById('quickAddModal');
                if (dlg?.showModal) {
                    e.preventDefault();
                    const start = roundToNext10(new Date());
                    const end = new Date(start.getTime() + 8 * 60 * 60 * 1000);

                    document.getElementById('qa_start').value = toLocalInput(start);
                    document.getElementById('qa_end').value = toLocalInput(end);

                    prepareQuickAddModal(currentBarberId);

                    const modalBarber = document.getElementById('qa_barber_id');
                    if (modalBarber && currentBarberId) modalBarber.value = String(currentBarberId);
                    dlg.showModal();
                } else {
                    const href = newBtn.getAttribute('href') || '/schedules/create';
                    const start = roundToNext10(new Date());
                    const end = new Date(start.getTime() + 8 * 60 * 60 * 1000);
                    const params = new URLSearchParams({
                        starts_at: start.toISOString(),
                        ends_at: end.toISOString(),
                    });
                    newBtn.setAttribute('href', `${href}?${params.toString()}`);
                }
            });
        }

        const saveBtn = document.getElementById('qa_save');
        if (saveBtn && createUrl) {
            saveBtn.addEventListener('click', async () => {
                const payload = {
                    barber_id: document.getElementById('qa_barber_id')?.value,
                    location_id: document.getElementById('qa_location_id')?.value,
                    starts_at: document.getElementById('qa_start')?.value,
                    ends_at: document.getElementById('qa_end')?.value,
                    note: document.getElementById('qa_note')?.value,
                    status: 'scheduled',
                };

                try {
                    const res = await fetch(createUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN':
                                document.querySelector('meta[name="csrf-token"]').content,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok)
                        throw new Error(await res.text().catch(() => 'HTTP ' + res.status));

                    document.getElementById('quickAddModal')?.close();
                    calendar.refetchEvents();
                } catch (e) {
                    alert('Failed to create shift');
                    console.error(e);
                }
            });
        }
    }
}

document.addEventListener('DOMContentLoaded', initSchedulesCalendar);
