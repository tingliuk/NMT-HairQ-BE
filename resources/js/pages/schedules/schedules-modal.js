/**
 * Shift details modal: view, edit, save & delete workflows for a FullCalendar event.
 *
 * Expects a <dialog id="shiftModal"> element with:
 *   - data-show-tmpl, data-edit-tmpl, data-update-tmpl, data-delete-tmpl:
 *     URL templates containing "___ID___" placeholder.
 *   - descendant elements with the following IDs:
 *       #shiftModalBody, #shiftModalMeta, #shiftModalTitle
 *       #shiftEditBtn, #shiftCancelBtn, #shiftSaveBtn, #shiftDeleteBtn
 *
 * Also expects a <meta name="csrf-token" content="..."> for PUT/DELETE.
 *
 * Usage:
 *   import { registerShiftClickHandler } from './shift-modal.js'
 *   registerShiftClickHandler(calendar)
 *
 * @typedef {Object} Schedule
 * @property {number|string} id
 * @property {number|string|null} barber_id
 * @property {number|string|null} location_id
 * @property {string|null} starts_at  // "YYYY-MM-DD HH:mm:ss" in local time
 * @property {string|null} ends_at    // "YYYY-MM-DD HH:mm:ss" in local time
 * @property {('scheduled'|'completed'|'cancelled'|string)=} status
 * @property {string|null} note
 * @property {string|null} updated_at
 * @property {string=} barber_name
 * @property {string=} location_name
 *
 * @typedef {Object} EditMeta
 * @property {string[]} statuses
 * @property {{id:number|string, name:string}[]} locations
 * @property {{id:number|string, name:string}[]} barbers
 *
 * @param {import('@fullcalendar/core').Calendar} calendar
 *   A rendered FullCalendar instance whose events represent Shift records.
 */
export function registerShiftClickHandler(calendar) {
    const modal = document.getElementById('shiftModal');
    if (!modal) return;

    const bodyEl = document.getElementById('shiftModalBody');
    const metaEl = document.getElementById('shiftModalMeta');
    const titleEl = document.getElementById('shiftModalTitle');
    const editBtn = document.getElementById('shiftEditBtn');
    const cancelBtn = document.getElementById('shiftCancelBtn');
    const saveBtn = document.getElementById('shiftSaveBtn');
    const deleteBtn = document.getElementById('shiftDeleteBtn');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const urls = {
        show: (id) => modal.dataset.showTmpl.replace('___ID___', id),
        edit: (id) => modal.dataset.editTmpl.replace('___ID___', id),
        update: (id) => modal.dataset.updateTmpl.replace('___ID___', id),
        delete: (id) => modal.dataset.deleteTmpl.replace('___ID___', id),
    };

    // ---- utils
    const pad = (n) => String(n).padStart(2, '0');
    const fmtLocal = (dtStr) => {
        if (!dtStr) return '';
        // backend returns "YYYY-MM-DD HH:mm:ss" (local)
        const d = new Date(dtStr.replace(' ', 'T'));
        return isNaN(d) ? dtStr : d.toLocaleString();
    };
    const toLocalInputValue = (dtStr) => {
        if (!dtStr) return '';
        const d = new Date(dtStr.replace(' ', 'T'));
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    };
    const statusBadge = (s) => {
        const map = {
            scheduled: 'bg-indigo-100 text-indigo-700',
            completed: 'bg-emerald-100 text-emerald-700',
            cancelled: 'bg-rose-100 text-rose-700',
        };
        const cls = map[s] ?? 'bg-gray-100 text-gray-700';
        return `<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${cls}">${s ?? '—'}</span>`;
    };

    const viewTemplate = (data) => `
    <dl class="grid grid-cols-3 gap-2 text-sm">
      <dt class="col-span-1 font-medium text-gray-600">Barber</dt>
      <dd class="col-span-2">${data.barber_name ?? '—'}</dd>

      <dt class="col-span-1 font-medium text-gray-600">Location</dt>
      <dd class="col-span-2">${data.location_name ?? '—'}</dd>

      <dt class="col-span-1 font-medium text-gray-600">Starts</dt>
      <dd class="col-span-2">${fmtLocal(data.starts_at)}</dd>

      <dt class="col-span-1 font-medium text-gray-600">Ends</dt>
      <dd class="col-span-2">${fmtLocal(data.ends_at)}</dd>

      <dt class="col-span-1 font-medium text-gray-600">Status</dt>
      <dd class="col-span-2">${statusBadge(data.status)}</dd>

      <dt class="col-span-1 font-medium text-gray-600">Note</dt>
      <dd class="col-span-2 whitespace-pre-wrap">${(data.note ?? '').trim() || '—'}</dd>
    </dl>
  `;

    const editTemplate = (schedule, meta) => `
    <form id="shiftEditForm" class="space-y-3">
      <div class="grid grid-cols-2 gap-3">
        <label class="block">
          <span class="text-sm font-medium text-gray-700">Starts</span>
          <input type="datetime-local" name="starts_at" value="${toLocalInputValue(schedule.starts_at)}"
                 class="mt-1 w-full rounded-md border px-3 py-2"/>
        </label>
        <label class="block">
          <span class="text-sm font-medium text-gray-700">Ends</span>
          <input type="datetime-local" name="ends_at" value="${toLocalInputValue(schedule.ends_at)}"
                 class="mt-1 w-full rounded-md border px-3 py-2"/>
        </label>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <label class="block">
          <span class="text-sm font-medium text-gray-700">Status</span>
          <select name="status" class="mt-1 w-full rounded-md border px-3 py-2">
            ${meta.statuses.map((s) => `<option value="${s}" ${s === schedule.status ? 'selected' : ''}>${s}</option>`).join('')}
          </select>
        </label>

        <label class="block">
          <span class="text-sm font-medium text-gray-700">Location</span>
          <select name="location_id" class="mt-1 w-full rounded-md border px-3 py-2">
            <option value="">—</option>
            ${meta.locations.map((l) => `<option value="${l.id}" ${String(l.id) === String(schedule.location_id) ? 'selected' : ''}>${l.name}</option>`).join('')}
          </select>
        </label>
      </div>

      <label class="block">
        <span class="text-sm font-medium text-gray-700">Barber</span>
        <select name="barber_id" class="mt-1 w-full rounded-md border px-3 py-2">
          <option value="">—</option>
          ${meta.barbers.map((b) => `<option value="${b.id}" ${String(b.id) === String(schedule.barber_id) ? 'selected' : ''}>${b.name}</option>`).join('')}
        </select>
      </label>

      <label class="block">
        <span class="text-sm font-medium text-gray-700">Note</span>
        <textarea name="note" rows="4" class="mt-1 w-full rounded-md border px-3 py-2">${schedule.note ?? ''}</textarea>
      </label>
    </form>
  `;

    let current = { id: null, event: null, data: null, meta: null };

    const openView = (data) => {
        deleteBtn.classList.remove('hidden');
        editBtn.classList.remove('hidden');
        cancelBtn.classList.add('hidden');
        saveBtn.classList.add('hidden');
        bodyEl.innerHTML = viewTemplate(data);
        metaEl.textContent = data.updated_at
            ? `Last updated: ${new Date(data.updated_at).toLocaleString()}`
            : '';
        modal.showModal();
    };

    const openEdit = (schedule, meta) => {
        deleteBtn.classList.add('hidden');
        editBtn.classList.add('hidden');
        cancelBtn.classList.remove('hidden');
        saveBtn.classList.remove('hidden');
        bodyEl.innerHTML = editTemplate(schedule, meta);
        metaEl.textContent = '';
    };

    // Close handlers
    modal
        .querySelectorAll('[data-close]')
        .forEach((el) => el.addEventListener('click', () => modal.close()));
    modal.addEventListener('cancel', (e) => {
        e.preventDefault();
        modal.close();
    });
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.close();
    });

    // Attach eventClick to the calendar
    calendar.setOption('eventClick', async (info) => {
        info.jsEvent?.preventDefault();

        current.event = info.event;
        current.id = info.event.id;

        try {
            const res = await fetch(urls.show(current.id), {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(await res.text());
            const data = await res.json();

            current.data = data;
            titleEl.textContent = `Shift #${data.id}`;
            openView(data);
        } catch (err) {
            console.error(err);
            alert('Failed to load shift.');
        }
    });

    // Edit button → fetch /edit to get meta/options
    editBtn.addEventListener('click', async () => {
        try {
            const res = await fetch(urls.edit(current.id), {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) throw new Error(await res.text());
            const payload = await res.json();
            current.meta = payload.meta;
            current.data = payload.schedule;
            openEdit(payload.schedule, payload.meta);
        } catch (err) {
            console.error(err);
            alert('Failed to load edit form.');
        }
    });

    // Cancel → back to view (no refetch; use current.data)
    cancelBtn.addEventListener('click', () => openView(current.data));

    // Save (PUT)
    saveBtn.addEventListener('click', async () => {
        const form = document.getElementById('shiftEditForm');
        if (!form) return;

        const payload = Object.fromEntries(new FormData(form).entries());
        // empty strings to null
        ['barber_id', 'location_id', 'status', 'note', 'starts_at', 'ends_at'].forEach((k) => {
            if (payload[k] === '') payload[k] = null;
        });

        try {
            const res = await fetch(urls.update(current.id), {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });
            if (!res.ok) throw new Error(await res.text());
            const updated = await res.json();
            current.data = updated;

            // live-update the calendar event
            try {
                if (updated.starts_at) current.event.setStart(updated.starts_at.replace(' ', 'T'));
                if (updated.ends_at) current.event.setEnd(updated.ends_at.replace(' ', 'T'));
                if (updated.status) current.event.setExtendedProp('status', updated.status);
                current.event.setExtendedProp('note', updated.note ?? '');
                current.event.setExtendedProp(
                    'barber_name',
                    updated.barber_name ?? current.event.extendedProps?.barber_name
                );
                current.event.setExtendedProp(
                    'location_name',
                    updated.location_name ?? current.event.extendedProps?.location_name
                );
            } catch (_) {
                /* empty */
            }

            // back to view
            openView(updated);
        } catch (err) {
            console.error(err);
            alert('Failed to save shift.');
        }
    });

    deleteBtn.addEventListener('click', async () => {
        if (!confirm('Delete this shift?')) return;
        const res = await fetch(
            document
                .getElementById('shiftModal')
                .dataset.updateTmpl.replace('___ID___', current.id),
            { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } }
        );
        if (!res.ok) {
            alert('Failed to delete');
            return;
        }
        current.event.remove();
        document.getElementById('shiftModal').close();
    });
}
