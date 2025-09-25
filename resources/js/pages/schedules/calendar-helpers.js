/**
 * Query selector scoped to a specific element.
 * @param {Element|Document} el
 * @param {string} sel
 * @returns {Element|null}
 */
export function qs(el, sel) {
    return el.querySelector(sel);
}

/**
 * Create an <option> element.
 * (Kept signature the same as your original: first param is unused.)
 */
export function option(_el, value, label, selected = false) {
    const o = document.createElement('option');
    o.value = value ?? '';
    o.textContent = label;
    if (selected) o.selected = true;
    return o;
}

/**
 * Convert a Date/ISO string to a value suitable for <input type="datetime-local">
 */
export function toLocalInput(dateLike) {
    const d = dateLike instanceof Date ? dateLike : new Date(dateLike);
    const pad = (n) => String(n).padStart(2, '0');
    const yyyy = d.getFullYear();
    const mm = pad(d.getMonth() + 1);
    const dd = pad(d.getDate());
    const hh = pad(d.getHours());
    const mi = pad(d.getMinutes());
    return `${yyyy}-${mm}-${dd}T${hh}:${mi}`;
}

/**
 * Round a Date up to the next 15 minutes.
 */
export function roundToNext15(d = new Date()) {
    const ms = 15 * 60 * 1000;
    return new Date(Math.ceil(d.getTime() / ms) * ms);
}

/**
 * Reset the barber <select> in the Quick Add modal.
 */
export function resetBarberSelect() {
    const wrap = document.getElementById('qa_barber_block');
    const sel = document.getElementById('qa_barber_id');
    if (!wrap || !sel) return;
    sel.innerHTML = '<option value="" selected disabled>Choose a barber…</option>';
    sel.disabled = true;
    wrap.classList.add('hidden');
}

export function isBarberFilterView(type) {
    return type === 'dayGridMonth' || type === 'timeGridWeek' || (type && type.startsWith('list'));
}

export async function loadBarberFilterOption({
    resourcesUrl,
    locationId,
    barberSelectEl,
    currentBarberId,
}) {
    if (!barberSelectEl) return;

    barberSelectEl.innerHTML = '';
    barberSelectEl.appendChild(new Option('All barbers', '', !currentBarberId, false));

    if (!locationId) {
        barberSelectEl.disabled = true;
        barberSelectEl.style.display = 'none';
        return;
    }

    barberSelectEl.disabled = false;
    barberSelectEl.style.display = '';

    const url = new URL(resourcesUrl || '/api/resources/barbers', window.location.origin);
    url.searchParams.set('location_id', String(locationId));

    const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error('Failed to load barbers');

    const items = await res.json();
    for (const it of items) {
        barberSelectEl.appendChild(new Option(it.title, String(it.id)));
    }

    // Keep selection if valid; else fall back to "All"
    if (currentBarberId && items.some((it) => String(it.id) === String(currentBarberId))) {
        barberSelectEl.value = String(currentBarberId);
    } else {
        barberSelectEl.value = '';
    }
}

export function toggleBarberFilterByView({ barberEl, viewType, hasLocation, onCleared }) {
    const show = isBarberFilterView(viewType) && hasLocation;
    barberEl.style.display = show ? '' : 'none';
    if (!show && typeof onCleared === 'function') onCleared();
}

/**
 * Load barbers for a given location into the Quick Add modal.
 */
export async function loadBarbersForLocation(locationId, preferredBarberId = null) {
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

/**
 * Prepare the Quick Add modal (location + barbers linkage).
 */
export function prepareQuickAddModal(preferredBarberId = null, preferredLocationId = null) {
    resetBarberSelect();
    const locSel = document.getElementById('qa_location_id');
    if (!locSel) return;

    if (preferredLocationId) {
        locSel.value = String(preferredLocationId);
    }

    const apply = () => {
        if (locSel.value) {
            loadBarbersForLocation(locSel.value, preferredBarberId);
        } else {
            resetBarberSelect();
        }
    };

    apply();

    if (!locSel.dataset.boundChange) {
        locSel.addEventListener('change', () => {
            preferredBarberId = null;
            apply();
        });
        locSel.dataset.boundChange = '1';
    }
}

/**
 * Injects the Location filter into FullCalendar's header toolbar.
 * Calls onChange(newLocationId|null) when user changes the selection.
 *
 * @param {Object} opts
 * @param {HTMLElement} opts.root                        // the #calendar element
 * @param {Array<{id:number|string,name:string}>} opts.locations
 * @param {string|number|null} opts.currentLocationId
 * @param {(locId:string|null)=>void} opts.onChange
 */
export function injectCalendarFilters({
    root,
    locations,
    currentLocationId,
    currentBarberId,
    onChange,
    onBarberChange,
    resourcesUrl,
}) {
    const toolbar = qs(root, '.fc-header-toolbar');
    const leftChunk = toolbar ? toolbar.querySelector('.fc-toolbar-chunk') : null;
    if (!leftChunk) return;

    // Remove any previous instance to avoid duplicates on re-render
    const existing = root.querySelector('.hq-filters');
    if (existing) existing.remove();

    const wrap = document.createElement('div');
    wrap.className = 'hq-filters';
    wrap.style.display = 'inline-flex';
    wrap.style.gap = '0.5rem';
    wrap.style.marginLeft = '0.5rem'; // space after "today" button

    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Location';
    defaultOption.disabled = true;
    defaultOption.selected = !currentLocationId;

    const defaultBarber = document.createElement('option');
    defaultBarber.value = '';
    defaultBarber.textContent = 'All barbers';
    defaultBarber.selected = !currentBarberId;

    const loc = document.createElement('select');
    loc.id = 'locationFilter';
    loc.className = 'border rounded-md px-2 py-1 text-sm min-w-[10rem]';
    loc.style.minWidth = '10rem';
    loc.appendChild(defaultOption);

    const bar = document.createElement('select');
    bar.id = 'barberFilter';
    bar.className = 'border rounded-md px-2 py-1 text-sm min-w-[10rem]';
    bar.style.minWidth = '10rem';
    bar.appendChild(defaultBarber);
    bar.disabled = true;
    bar.style.display = 'none';

    for (const L of locations) {
        loc.appendChild(
            option(loc, String(L.id), L.name, String(L.id) === String(currentLocationId))
        );
    }

    loc.addEventListener('change', () => {
        const newId = loc.value || null;
        if (typeof onChange === 'function') onChange(newId);
    });

    leftChunk.appendChild(wrap);
    wrap.appendChild(loc);
    wrap.appendChild(bar);

    loadBarberFilterOption({
        resourcesUrl,
        locationId: currentLocationId,
        barberSelectEl: bar,
        currentBarberId,
    }).catch(console.error);

    loc.addEventListener('change', async () => {
        const newId = loc.value || null;
        bar.style.display = newId ? '' : 'none';
        bar.disabled = !newId;

        await loadBarberFilterOption({
            resourcesUrl,
            locationId: newId,
            barberSelectEl: bar,
            currentBarberId: null,
        }).catch(console.error);

        if (typeof onChange === 'function') onChange(newId);
    });

    bar.addEventListener('change', () => {
        const barberId = bar.value || null;
        if (typeof onBarberChange === 'function') onBarberChange(barberId);
    });
}

export function esc(s) {
    return String(s ?? '').replace(
        /[&<>"']/g,
        (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]
    );
}
