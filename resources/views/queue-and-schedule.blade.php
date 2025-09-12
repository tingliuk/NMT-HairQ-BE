<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-charcoal">Daily Schedules</h1>
                <p class="text-gray-600">Check current bookings and queues</p>
            </div>
            <div class="flex items-center space-x-3 text-sm">
                <div class="text-gray-600">{{ now()->format('l F j, Y') }}</div>
                <div>
                    <select id="qsLocation" class="border rounded px-3 py-2 text-sm"
                            onchange="location.href='{{ route('queue-and-schedule') }}?date={{ $date->format('Y-m-d') }}&location_id=' + this.value">
                        @foreach($barbers->pluck('user.locations')->flatten()->unique('id') as $loc) @endforeach
                        @foreach(\App\Models\Location::orderBy('name')->get() as $loc)
                            <option value="{{ $loc->id }}" {{ $location && $loc->id === $location->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-slot>

<div class="mt-6 grid grid-cols-12 gap-6">
        {{-- LEFT: Queues sidebar --}}
        <aside class="col-span-3">
            <div class="bg-yellow-50 rounded-lg p-4 h-[720px] overflow-auto border">
                <h3 class="font-semibold mb-2">Current Queues</h3>

                @foreach($barbers as $barber)
                    <div class="mb-3">
                        <div class="font-medium">{{ $barber->user->name ?? 'Barber' }}</div>

                        @php $list = $queuesForSidebar->get($barber->id) ?? collect(); @endphp
                        @if($list->isEmpty())
                            <div class="text-xs text-gray-500">No one waiting</div>
                        @else
                            <ul class="text-sm mt-1 space-y-2">
                                @foreach($list as $entry)
                                    <li class="flex items-start justify-between">
                                        <div>
                                            <div class="font-medium">{{ $entry->customer_name }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ $serviceMap[$entry->service_id ?? null] ?? ($entry->service_names_string ?? implode(', ', $entry->service_names ?? [])) }}
                                            </div>
                                            <div class="text-xs text-gray-400">{{ $entry->getEstimatedWaitTimeAttribute() }} mins wait</div>
                                        </div>
                                        <div class="text-xs">
                                            {{-- small state/action icons --}}
                                            <span class="text-xs px-2 py-1 rounded bg-white border text-gray-700">Q</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </aside>

        {{-- RIGHT: schedule grid --}}
        <main class="col-span-9">
            <div class="bg-white rounded-lg p-3 shadow-sm">
                {{-- controls matching design: Today / +1week / +1month / Calendar --}}
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center space-x-2">
                        <button id="qsPrevDay" class="px-2 py-1 bg-gray-100 rounded">◀</button>
                        <button id="qsToday" class="px-3 py-1 bg-gray-100 rounded">Today</button>
                        <button id="qsNextDay" class="px-2 py-1 bg-gray-100 rounded">▶</button>
                        <span class="ml-4 font-medium">{{ $date->translatedFormat('l n/j/Y') }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button id="qsPlusWeek" class="px-3 py-1 bg-gray-100 rounded">+1week</button>
                        <button id="qsPlusMonth" class="px-3 py-1 bg-gray-100 rounded">+1month</button>
                        <label class="px-3 py-1 bg-gray-100 rounded cursor-pointer">
                            Calendar
                            <input type="date" class="hidden" id="qsDatePicker" value="{{ $date->format('Y-m-d') }}">
                        </label>
                    </div>
                </div>

                {{-- grid header: barber names --}}
                <div class="overflow-auto border rounded" style="height: 640px;">
                    <div class="min-w-full flex">
                        {{-- left column: times --}}
                        <div class="w-20 border-r">
                            <div class="h-12"></div> {{-- spacer for header bar --}}
                            @foreach($slots as $slot)
                                <div class="h-8 text-xs text-gray-500 border-b flex items-center justify-center">
                                    {{ $slot->format('H:i') }}
                                </div>
                            @endforeach
                        </div>

                        {{-- barber columns --}}
                        @php $displayBarbers = $barbers->take(5); @endphp
                        <div class="flex-1 grid min-w-[800px]" style="grid-template-columns: repeat({{ max(1, $displayBarbers->count()) }}, minmax(0, 1fr));">
                            {{-- header row: barber names --}}
                            @foreach($displayBarbers as $barber)
                                <div class="border-b p-2 text-center font-semibold bg-gray-50">
                                    {{ $barber->user->name ?? 'Barber' }}
                                </div>
                            @endforeach

                            {{-- body: each column is a vertical list of slots (we render column-by-column) --}}
                            @foreach($displayBarbers as $barber)
                                <div class="relative border-l">
                                    {{-- render slot rows, but we'll inject event blocks at start indices --}}
                                    @php
                                        $mask = $workingMask[$barber->id] ?? array_fill(0, count($slots), false);
                                        $occ = $occupancy[$barber->id] ?? array_fill(0, count($slots), null);
                                    @endphp

                                    @for($i = 0; $i < count($slots); $i++)
                                        @if(isset($occ[$i]) && is_array($occ[$i]) && isset($occ[$i]['continued']) && $occ[$i]['continued'])
                                            {{-- occupied continuation — render nothing (skipped) --}}
                                            @continue
                                        @endif

                                        {{-- if there's an event starting at this slot --}}
                                        @if(isset($occ[$i]) && is_array($occ[$i]) && !isset($occ[$i]['continued']))
                                            @php
                                                $ev = $occ[$i];
                                                $span = $ev['span'] ?? 1;
                                                $height = $span * 2 * 1; // each slot has height 8 (tailwind h-8). We'll use inline style to span.
                                                // but easier: set style height = span * 2rem (h-8 ~ 2rem)
                                                $hPx = $span * 32; // approx (8 * span * 4) adjust if needed
                                                $isQueue = ($ev['type'] ?? '') === 'queue';
                                                $bg = $ev['color'] ?? 'bg-blue-200';
                                            @endphp

                                            <div class="m-1 rounded shadow-sm overflow-visible border qs-booking"
                                                 data-booking-id="{{ $ev['id'] ?? '' }}" data-barber-id="{{ $barber->id }}" data-start="{{ $slots[$i]->format('H:i') }}"
                                                 style="height: {{ $span * 32 }}px; background-color: rgba(255,255,255,0);">
                                                <div class="relative p-1 text-xs leading-tight {{ $bg }} h-full flex flex-col justify-between"
                                                     title="{{ $ev['title'] }} — {{ $serviceMap[$ev['service_id'] ?? null] ?? '' }}">
                                                    <div class="flex items-center justify-between">
                                                        <div class="font-medium truncate whitespace-nowrap">
                                                            {{ $ev['title'] ?? '' }} — {{ $serviceMap[$ev['service_id'] ?? null] ?? '' }}
                                                        </div>
                                                        @if($isQueue)
                                                            <span class="ml-2 text-xs bg-yellow-400 text-white px-1 rounded">Q</span>
                                                        @endif
                                                    </div>

                                                    {{-- status menu trigger (absolute so it's always visible) --}}
                                                    <button class="absolute top-1 right-6 z-20 bg-white text-gray-700 border rounded px-1 leading-none qs-status-trigger" title="Change status">⋮</button>
                                                    {{-- hover delete button --}}
                                                    <button class="absolute top-1 right-1 text-white/80 hover:text-white qs-delete" title="Cancel">✕</button>
                                                </div>
                                                {{-- status dropdown --}}
                                                <div class="hidden absolute z-20 right-2 top-6 bg-white border rounded shadow qs-status-menu">
                                                    <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="confirmed">Confirmed</button>
                                                    <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="in_progress">In progress</button>
                                                    <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="completed">Completed</button>
                                                    <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="cancelled">Cancelled</button>
                                                    <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="no_show">No show</button>
                                                </div>
                                            </div>
                                        @else
                                            {{-- empty slot — show greyed cell if outside shift, otherwise plain slot --}}
                                            @if(! ($mask[$i] ?? false))
                                                <div class="h-8 border-b bg-gray-100 qs-slot" data-time="{{ $slots[$i]->format('H:i') }}" data-barber-id="{{ $barber->id }}"></div>
                                            @else
                                                <div class="h-8 border-b qs-slot" data-time="{{ $slots[$i]->format('H:i') }}" data-barber-id="{{ $barber->id }}"></div>
                                            @endif
                                        @endif
                                    @endfor

                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- bottom: pagination / legend --}}
                <div class="mt-3 flex items-center justify-between text-sm text-gray-600">
                    <div class="space-x-3">
                        <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-blue-200 mr-2"></span> Booking</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-yellow-200 mr-2"></span> Queue</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-gray-300 mr-2"></span> Outside shift</span>
                    </div>

                    <div>
                        <button class="px-3 py-1 bg-white border rounded">View cancelled</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- Page JS: date controls, double-click, status menu, drag move (simplified) --}}
    <script>
        const baseUrl = "{{ url('/') }}";
        const qs = new URLSearchParams(window.location.search);
        const currentDate = new Date("{{ $date->format('Y-m-d') }}T00:00:00");
        const locationId = {{ $location->id ?? 'null' }};

        function navigateWithDate(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth()+1).padStart(2,'0');
            const day = String(d.getDate()).padStart(2,'0');
            window.location.href = `{{ route('queue-and-schedule') }}?date=${y}-${m}-${day}&location_id=${locationId}`;
        }

        document.getElementById('qsToday').onclick = () => navigateWithDate(new Date());
        document.getElementById('qsPlusWeek').onclick = () => { const d = new Date(currentDate); d.setDate(d.getDate()+7); navigateWithDate(d); };
        document.getElementById('qsPlusMonth').onclick = () => { const d = new Date(currentDate); d.setMonth(d.getMonth()+1); navigateWithDate(d); };
        document.getElementById('qsPrevDay').onclick = () => { const d = new Date(currentDate); d.setDate(d.getDate()-1); navigateWithDate(d); };
        document.getElementById('qsNextDay').onclick = () => { const d = new Date(currentDate); d.setDate(d.getDate()+1); navigateWithDate(d); };
        document.getElementById('qsDatePicker').onchange = (e) => navigateWithDate(new Date(e.target.value));

        // Double click behavior
        document.querySelectorAll('.qs-booking').forEach(el => {
            el.ondblclick = () => {
                const id = el.getAttribute('data-booking-id');
                window.location.href = `${baseUrl}/bookings/${id}`; // implement this route later
            };
        });
        document.querySelectorAll('.qs-slot').forEach(el => {
            el.ondblclick = () => {
                const time = el.getAttribute('data-time');
                const barberId = el.getAttribute('data-barber-id');
                window.location.href = `${baseUrl}/bookings/create?date={{ $date->format('Y-m-d') }}&time=${time}&barber_id=${barberId}&location_id=${locationId}`;
            };
        });

        // Status menu toggle and selection
        document.querySelectorAll('.qs-status-trigger').forEach(btn => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const card = btn.closest('.qs-booking');
                card.querySelector('.qs-status-menu').classList.toggle('hidden');
            };
        });
        document.addEventListener('click', () => {
            document.querySelectorAll('.qs-status-menu').forEach(m => m.classList.add('hidden'));
        });
        document.querySelectorAll('.qs-status-menu button').forEach(item => {
            item.onclick = (e) => {
                const status = e.currentTarget.getAttribute('data-status');
                const card = e.currentTarget.closest('.qs-booking');
                const id = card.getAttribute('data-booking-id');
                console.log('Change status', { id, status });
                // TODO: POST to backend; for now apply color locally and close
                const color = {
                    confirmed: 'bg-blue-500',
                    in_progress: 'bg-yellow-500',
                    completed: 'bg-green-600',
                    cancelled: 'bg-gray-400',
                    no_show: 'bg-red-500'
                }[status] || 'bg-sky-500';
                const block = card.querySelector('[class*="bg-"]');
                if (block) {
                    block.className = block.className.replace(/bg-[^\s]+/g, color);
                }
                card.querySelector('.qs-status-menu').classList.add('hidden');
            };
        });

        // Hover delete
        document.querySelectorAll('.qs-delete').forEach(btn => {
            btn.onclick = (e) => {
                e.stopPropagation();
                const id = btn.closest('.qs-booking').getAttribute('data-booking-id');
                if (confirm('Cancel this booking?')) {
                    console.log('Delete booking', id);
                    // TODO: call DELETE /bookings/{id}
                    // For now, optimistically remove the block from the UI
                    const card = btn.closest('.qs-booking');
                    card.parentElement.removeChild(card);
                }
            };
        });

        // Very lightweight drag-move: on drag end, navigate to edit with params
        let dragCard = null;
        document.querySelectorAll('.qs-booking').forEach(card => {
            card.draggable = true;
            card.addEventListener('dragstart', () => { dragCard = card; });
            card.addEventListener('dragend', () => { dragCard = null; });
        });
        document.querySelectorAll('.qs-slot').forEach(slot => {
            slot.addEventListener('dragover', (e) => { if (dragCard) e.preventDefault(); });
            slot.addEventListener('drop', (e) => {
                e.preventDefault();
                if (!dragCard) return;
                const id = dragCard.getAttribute('data-booking-id');
                const time = slot.getAttribute('data-time');
                const barberId = slot.getAttribute('data-barber-id');
                window.location.href = `${baseUrl}/bookings/${id}/edit?date={{ $date->format('Y-m-d') }}&time=${time}&barber_id=${barberId}&location_id=${locationId}`;
            });
        });
        function applyFilters() {
            // TODO: implement filter by querying with AJAX or by submitting params
            // Simple page reload with query for demo:
            const st = document.getElementById('filterStatus').value;
            const tp = document.getElementById('filterType').value;
            const params = new URLSearchParams(window.location.search);
            if (st) params.set('status', st); else params.delete('status');
            if (tp) params.set('type', tp); else params.delete('type');
            window.location.search = params.toString();
        }
        function resetFilters() {
            const params = new URLSearchParams(window.location.search);
            params.delete('status');
            params.delete('type');
            window.location.search = params.toString();
        }

        // polling to refresh queues only (placeholder)
        setInterval(() => {
            // implement fetch('/schedules/sidebar?location_id={{ $location->id }}&date={{ $date->format('Y-m-d') }}') and update DOM
            // left as TODO — your QueueController / orchestrator can broadcast events for real-time updates
        }, 10000);
    </script>
</x-app-layout>