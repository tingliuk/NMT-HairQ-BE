import { Calendar } from '@fullcalendar/core';
import enAu from '@fullcalendar/core/locales/en-au';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';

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

        select(info) {
            const dlg = document.getElementById('quickAddModal');
            if (dlg?.showModal) {
                document.getElementById('qa_start').value = toLocalInput(info.start);
                document.getElementById('qa_end').value = toLocalInput(info.end);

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

    // When the user changes the barber, update URL & re-fetch
    barberSel?.addEventListener('change', () => {
        currentBarberId = barberSel.value;
        const url = new URL(window.location.href);
        url.searchParams.set('barber_id', currentBarberId);
        history.replaceState({}, '', url);
        calendar.refetchEvents();
    });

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
