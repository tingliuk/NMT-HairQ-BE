import { Calendar } from '@fullcalendar/core';
import enAu from '@fullcalendar/core/locales/en-au';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import resourceTimeGridPlugin from '@fullcalendar/resource-timegrid';
import timeGridPlugin from '@fullcalendar/timegrid';

function qs(el, sel) {
    return el.querySelector(sel);
}

function option(el, value, label, selected = false) {
    const o = document.createElement('option');
    o.value = value ?? '';
    o.textContent = label;
    if (selected) o.selected = true;
    return o;
}

function toLocalInput(dateLike) {
    const d = dateLike instanceof Date ? dateLike : new Date(dateLike);
    const pad = (n) => String(n).padStart(2, '0');
    const yyyy = d.getFullYear();
    const mm = pad(d.getMonth() + 1);
    const dd = pad(d.getDate());
    const hh = pad(d.getHours());
    const mi = pad(d.getMinutes());
    return `${yyyy}-${mm}-${dd}T${hh}:${mi}`;
}

function roundToNext15(d = new Date()) {
    const ms = 15 * 60 * 1000;
    return new Date(Math.ceil(d.getTime() / ms) * ms);
}

function resetBarberSelect() {
    const wrap = document.getElementById('qa_barber_block');
    const sel = document.getElementById('qa_barber_id');
    if (!wrap || !sel) return;
    sel.innerHTML = '<option value="" selected disabled>Choose a barber…</option>';
    sel.disabled = true;
    wrap.classList.add('hidden');
}

async function loadBarbersForLocation(locationId, preferredBarberId = null) {
    const dlg = document.getElementById('quickAddModal');
    const wrap = document.getElementById('qa_barber_block');
    const sel = document.getElementById('qa_barber_id');
    if (!dlg || !wrap || !sel) return;

    const tmpl = dlg.dataset.barbersUrlTemplate;
    const url = tmpl.replace('___ID___', encodeURIComponent(locationId));

    try {
        const res = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('Failed to fetch barbers');
        const items = await res.json();

        sel.innerHTML = '<option value="" selected disabled>Choose a barber…</option>';
        for (const b of items) {
            const opt = document.createElement('option');
            opt.value = String(b.id);
            opt.textContent = b.name;
            sel.appendChild(opt);
        }

        if (preferredBarberId) {
            const found = Array.from(sel.options).find(
                (o) => o.value === String(preferredBarberId)
            );
            if (found) sel.value = String(preferredBarberId);
        }

        sel.disabled = false;
        wrap.classList.remove('hidden');
    } catch (e) {
        console.error(e);
        resetBarberSelect();
        alert('Could not load barbers for the selected location.');
    }
}

function prepareQuickAddModal(currentBarberId) {
    resetBarberSelect();
    const locSel = document.getElementById('qa_location_id');
    if (!locSel) return;

    if (locSel.value) {
        loadBarbersForLocation(locSel.value, currentBarberId);
    }

    if (!locSel.dataset.boundChange) {
        locSel.addEventListener('change', () => {
            if (locSel.value) loadBarbersForLocation(locSel.value, currentBarberId);
            else resetBarberSelect();
        });
        locSel.dataset.boundChange = '1';
    }
}

function initSchedulesCalendar() {
    const el = document.getElementById('calendar');
    if (!el) return;

    // Read config passed from Blade via data-* attributes on #calendar
    const {
        eventsUrl,
        createUrl,
        resourcesUrl,
        locale = 'en-au',
        timezone = 'Australia/Perth',
        selectedBarberId = null,
        barbers: barbersJson,
        locations: locationsJson,
        barbersUrlTemplate,
    } = el.dataset;

    const initialUrl = new URL(window.location.href);
    let currentBarberId = initialUrl.searchParams.get('barber_id') || selectedBarberId || null;
    let currentLocationId = initialUrl.searchParams.get('location_id') || null;

    const allBarbers = barbersJson ? JSON.parse(barbersJson) : [];
    const allLocations = locationsJson ? JSON.parse(locationsJson) : [];

    if (!eventsUrl) {
        console.error('[calendar] Missing data-events-url on #calendar');
        return;
    }

    // const barberSel = document.getElementById('barberFilter');
    // let currentBarberId = barberSel ? barberSel.value : selectedBarberId;

    const calendar = new Calendar(el, {
        schedulerLicenseKey: 'GPL-My-Project-Is-Open-Source',

        plugins: [
            dayGridPlugin,
            timeGridPlugin,
            listPlugin,
            interactionPlugin,
            resourceTimeGridPlugin,
        ],
        locales: [enAu],
        locale, // 'en-au'
        timeZone: timezone, // e.g. 'Australia/Perth'

        initialView: 'resourceTimeGridDay',
        height: 'auto',
        expandRows: true,
        nowIndicator: true,
        allDaySlot: false,
        // Set to true only if you want drag-select to create shifts
        selectable: true,
        slotMinTime: '07:00:00',
        slotMaxTime: '18:00:00',

        headerToolbar: {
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
                return currentLocationId ? { location_id: currentLocationId } : {};
            },
        },

        events: {
            url: eventsUrl,
            method: 'GET',
            extraParams() {
                const p = {};
                if (currentBarberId) p.barber_id = currentBarberId;
                if (currentLocationId) p.location_id = currentLocationId;
                return p;
            },
            failure() {
                console.error('[calendar] Failed to load events');
            },
        },

        select(info) {
            const dlg = document.getElementById('quickAddModal');
            if (dlg?.showModal) {
                document.getElementById('qa_start').value = toLocalInput(info.start);
                document.getElementById('qa_end').value = toLocalInput(info.end);

                const locSel = document.getElementById('qa_location_id');
                if (locSel && currentLocationId) locSel.value = String(currentLocationId);

                prepareQuickAddModal(currentBarberId);

                const modalBarber = document.getElementById('qa_barber_id');
                if (modalBarber && currentBarberId) modalBarber.value = String(currentBarberId);
                dlg.showModal();
            } else {
                // Fallback to server form with prefilled params
                const params = new URLSearchParams({
                    starts_at: info.startStr,
                    ends_at: info.endStr,
                });
                window.location.href = '/schedules/create?' + params.toString();
            }
        },

        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    });

    calendar.render();

    injectCalendarFilters();

    function injectCalendarFilters() {
        const toolbar = qs(el, '.fc-header-toolbar');
        const leftChunk = toolbar ? toolbar.querySelector('.fc-toolbar-chunk') : null;
        if (!leftChunk) return;

        const wrap = document.createElement('div');
        wrap.className = 'hq-filters';
        wrap.style.display = 'inline-flex';
        wrap.style.gap = '0.5rem';
        wrap.style.marginLeft = '0.5rem'; // space after "today" button

        // Location filter
        const loc = document.createElement('select');
        loc.id = 'locationFilter';
        loc.className = 'border rounded-md px-2 py-1 text-sm min-w-[10rem]';
        loc.style.minWidth = '10rem';
        loc.appendChild(option(loc, '', 'All locations', !currentLocationId));
        for (const L of allLocations) {
            loc.appendChild(
                option(loc, String(L.id), L.name, String(L.id) === String(currentLocationId))
            );
        }

        // Barber filter
        const bar = document.createElement('select');
        bar.id = 'barberFilter';
        bar.className = 'border rounded-md px-2 py-1 text-sm min-w-[10rem]';
        bar.style.minWidth = '10rem';
        bar.appendChild(option(bar, '', 'All barbers', !currentBarberId));
        for (const B of allBarbers) {
            bar.appendChild(
                option(bar, String(B.id), B.name, String(B.id) === String(currentBarberId))
            );
        }

        // Wire up changes
        loc.addEventListener('change', async () => {
            currentLocationId = loc.value || null;

            currentBarberId = null;
            bar.innerHTML = '';
            bar.appendChild(option(bar, '', 'All barbers', true));

            // Persist in URL
            const url = new URL(window.location.href);
            if (currentLocationId) url.searchParams.set('location_id', currentLocationId);
            else url.searchParams.delete('location_id');
            url.searchParams.delete('barber_id');
            history.replaceState({}, '', url);

            // Optional: update barber list to only those at that location
            if (currentLocationId && barbersUrlTemplate) {
                bar.disabled = true;
                try {
                    const res = await fetch(
                        barbersUrlTemplate.replace(
                            '___ID___',
                            encodeURIComponent(currentLocationId)
                        ),
                        { headers: { Accept: 'application/json' }, credentials: 'same-origin' }
                    );
                    const items = res.ok ? await res.json() : [];
                    for (const b of items)
                        bar.appendChild(option(bar, String(b.id), b.name, false));
                } catch (_) {
                    // fallback: all barbers
                    for (const B of allBarbers)
                        bar.appendChild(option(bar, String(B.id), B.name, false));
                } finally {
                    bar.disabled = false;
                }
            } else {
                // no location selected → show all barbers
                for (const B of allBarbers)
                    bar.appendChild(option(bar, String(B.id), B.name, false));
            }

            calendar.refetchResources();
            calendar.refetchEvents();
        });

        bar.addEventListener('change', () => {
            currentBarberId = bar.value || null;

            const url = new URL(window.location.href);
            if (currentBarberId) url.searchParams.set('barber_id', currentBarberId);
            else url.searchParams.delete('barber_id');
            history.replaceState({}, '', url);

            calendar.refetchEvents();
        });

        // Mount after the "today" button group
        leftChunk.appendChild(wrap);
        wrap.appendChild(loc);
        wrap.appendChild(bar);
    }

    const newBtn = document.getElementById('newShiftBtn');
    if (newBtn) {
        newBtn.addEventListener('click', (e) => {
            const dlg = document.getElementById('quickAddModal');
            if (dlg?.showModal) {
                e.preventDefault();
                const start = roundToNext15(new Date());
                const end = new Date(start.getTime() + 8 * 60 * 60 * 1000);

                document.getElementById('qa_start').value = toLocalInput(start);
                document.getElementById('qa_end').value = toLocalInput(end);

                prepareQuickAddModal(currentBarberId);

                const modalBarber = document.getElementById('qa_barber_id');
                if (modalBarber && currentBarberId) modalBarber.value = String(currentBarberId);
                dlg.showModal();
            } else {
                const href = newBtn.getAttribute('href') || '/schedules/create';
                const start = roundToNext15(new Date());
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
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                if (!res.ok) throw new Error(await res.text().catch(() => 'HTTP ' + res.status));

                if (payload.location_id) currentLocationId = String(payload.location_id);
                if (payload.barber_id) currentBarberId = String(payload.barber_id);

                const url = new URL(window.location.href);
                currentLocationId
                    ? url.searchParams.set('location_id', currentLocationId)
                    : url.searchParams.delete('location_id');
                currentBarberId
                    ? url.searchParams.set('barber_id', currentBarberId)
                    : url.searchParams.delete('barber_id');
                history.replaceState({}, '', url);

                document.getElementById('quickAddModal')?.close();
                calendar.refetchEvents();
            } catch (e) {
                alert('Failed to create shift');
                console.error(e);
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', initSchedulesCalendar);
