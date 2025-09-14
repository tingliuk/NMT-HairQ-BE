@php 
$displayBarbers = $barbers->take(5);
$barberCount = $displayBarbers->count();
@endphp
<x-app-layout data-current-date="{{ $date->format('Y-m-d') }}" data-location-id="{{ $location->id ?? '' }}">
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-charcoal">Daily Schedules</h1>
                <p class="text-gray-600">Check current bookings and queues</p>
            </div>
            <div class="flex flex-col items-end space-y-1 text-sm">
                <div class="text-2xl font-semibold">{{ $date->translatedFormat('l F j, Y') }}</div>
                <div>
                    <select id="qsLocation" class="border rounded px-3 py-2 text-sm min-w-[200px] max-w-[300px]"
                            onchange="location.href='{{ route('queue-and-schedule') }}?date={{ $date->format('Y-m-d') }}&location_id=' + this.value">
                        @foreach(\App\Models\Location::orderBy('name')->get() as $loc)
                            <option value="{{ $loc->id }}" {{ $location && $loc->id === $location->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </x-slot>

<div class="mt-6 grid grid-cols-12 gap-6 items-end">
        {{-- LEFT: Queues sidebar --}}
        <aside class="col-span-3">
            <div class="bg-white rounded-lg p-4 h-[720px] overflow-auto border">
                <h3 class="text-lg font-semibold mb-2">Current Queues</h3>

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
                        </div>
                    <div class="flex-1 text-center">
                        <span class="font-medium text-lg">{{ $date->translatedFormat('l n/j/Y') }}</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button id="qsPlusWeek" class="px-3 py-1 bg-gray-100 rounded">+1week</button>
                        <button id="qsPlusMonth" class="px-3 py-1 bg-gray-100 rounded">+1month</button>
                        <button id="qsCalendarBtn" class="px-3 py-1 bg-gray-100 rounded cursor-pointer">
                            Calendar
                        </button>
                    </div>
                </div>

                {{-- grid header: barber names --}}
                <div class="overflow-auto border rounded" style="height: 640px;">
                <div class="schedule-grid" style="display: grid; grid-template-columns: 80px repeat({{ $displayBarbers->count() }}, 1fr); min-width: 800px;">
                    
                    {{-- Header row: Time column header --}}
                    <div class="h-12 border-b border-r flex items-center justify-center text-xs font-medium text-gray-700 bg-gray-100">Time</div>
                    
                    {{-- Header row: Barber names --}}
                    @foreach($displayBarbers as $barber)
                        <div class="h-12 border-b border-r p-2 text-center font-semibold bg-gray-50">
                            {{ $barber->user->name ?? 'Barber' }}
                                </div>
                            @endforeach

                    {{-- Body rows: Time slots and bookings --}}
                    @foreach($slots as $slotIndex => $slot)
                        {{-- Time label for this row --}}
                        <div class="h-8 border-b border-r bg-gray-50 flex items-center justify-center text-xs text-gray-500">
                            {{ $slot->format('H:i') }}
                        </div>

                        {{-- Each barber's slot for this time --}}
                        @foreach($displayBarbers as $barber)
                                    @php
                                        $mask = $workingMask[$barber->id] ?? array_fill(0, count($slots), false);
                                        $occ = $occupancy[$barber->id] ?? array_fill(0, count($slots), null);
                                $isWorking = $mask[$slotIndex] ?? false;
                                    @endphp

                            <div class="h-8 border-b border-r relative qs-slot {{ !$isWorking ? 'bg-gray-100' : 'bg-white' }}" 
                                data-time="{{ $slot->format('H:i') }}" 
                                data-barber-id="{{ $barber->id }}"
                                data-slot-index="{{ $slotIndex }}">
                                
                                {{-- Check if there's a booking starting at this slot --}}
                                @if(isset($occ[$slotIndex]) && is_array($occ[$slotIndex]) && !isset($occ[$slotIndex]['continued']))
                                    @php
                                        $ev = $occ[$slotIndex];
                                                $span = $ev['span'] ?? 1;
                                                $isQueue = ($ev['type'] ?? '') === 'queue';
                                                $bg = $ev['color'] ?? 'bg-blue-200';
                                            @endphp

                                     <div class="absolute inset-1 rounded shadow-sm border qs-booking {{ $bg }}"
                                         data-booking-id="{{ $ev['id'] ?? '' }}" 
                                         data-customer-id="{{ $ev['customer_id'] ?? '' }}"
                                         data-barber-id="{{ $barber->id }}" 
                                         data-start="{{ $slot->format('H:i') }}"
                                         data-span="{{ $span }}"
                                         style="height: {{ ($span * 32) - 2 }}px; z-index: 10;"
                                         draggable="true">
                                        
                                        <div class="relative p-1 text-xs leading-tight h-full flex flex-col justify-center"
                                            title="{{ $ev['title'] }} — {{ $serviceMap[$ev['service_id'] ?? null] ?? '' }}">
                                            
                                            <div class="text-center">
                                                <div class="font-medium truncate whitespace-nowrap text-xs">
                                                    {{ $ev['title'] ?? '' }}
                                                        @if($isQueue)
                                                        <span class="ml-1 text-xs bg-yellow-400 text-white px-1 rounded">Q</span>
                                                        @endif
                                                    </div>
                                                @if($serviceMap[$ev['service_id'] ?? null] ?? '')
                                                    <div class="text-xs opacity-75 truncate">
                                                        {{ $serviceMap[$ev['service_id'] ?? null] }}
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Status menu trigger --}}
                                            <button class="absolute top-1 right-6 bg-white text-gray-700 border rounded px-1 text-xs leading-none qs-status-trigger opacity-0 hover:opacity-100" title="Change status">⋮</button>
                                            
                                            {{-- Delete button --}}
                                            <button class="absolute top-1 right-1 bg-red-500 text-white rounded px-1 text-xs leading-none qs-delete opacity-0 hover:opacity-100" title="Cancel">✕</button>
                                </div>
                                        
                                        {{-- Status dropdown --}}
                                        <div class="hidden absolute z-20 right-0 top-6 bg-white border rounded shadow qs-status-menu min-w-max">
                                            <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="confirmed">Confirmed</button>
                                            <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="in_progress">In progress</button>
                                            <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="completed">Completed</button>
                                            <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="cancelled">Cancelled</button>
                                            <button class="block w-full text-left px-3 py-1 text-sm hover:bg-gray-100" data-status="no_show">No show</button>
                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                    </div>
                </div>

                {{-- bottom: pagination / legend --}}
                <div class="mt-3 flex items-center justify-between text-sm text-gray-600">
                                <div class="flex flex-wrap gap-3 items-center">
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-yellow-200 mr-2"></span> Pending</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-blue-500 mr-2"></span> Confirmed</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-yellow-500 mr-2"></span> In progress</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-green-500 mr-2"></span> Completed</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-gray-400 mr-2"></span> Cancelled</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-red-500 mr-2"></span> No show</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-pink-400 mr-2"></span> Queue</span>
                                    <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-gray-300 mr-2"></span> Time block</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 inline-block bg-gray-300 mr-2"></span> Outside shift</span>
                    </div>

                    <div>
                                    <a id="qsViewCancelledLink" href="{{ route('bookings.cancelled', ['date' => $date->format('Y-m-d'), 'location_id' => $location?->id]) }}" class="px-3 py-1 bg-white border rounded">View cancelled</a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    {{-- Include JavaScript files --}}
    @vite('resources/js/calendar-modal.js')
    @vite('resources/js/schedule-interactions.js')
    {{-- Cancelled bookings modal --}}
    <dialog id="cancelledModal" class="p-0 rounded-lg shadow-xl w-full max-w-2xl">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="text-lg font-semibold">Cancelled bookings — {{ $date->format('Y-m-d') }}</h3>
            <form method="dialog"><button class="px-2 py-1 border rounded">Close</button></form>
        </div>
        <div class="p-4 max-h-[60vh] overflow-auto">
            @if(($cancelledBookings ?? collect())->isEmpty())
                <div class="text-sm text-gray-600">No cancelled bookings for this day.</div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-600">
                            <th class="py-2">Time</th>
                            <th class="py-2">Customer</th>
                            <th class="py-2">Service</th>
                            <th class="py-2">Barber</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cancelledBookings as $b)
                            <tr class="border-t">
                                <td class="py-2">{{ optional($b->scheduled_start_time)->format('H:i') }}–{{ optional($b->scheduled_end_time)->format('H:i') }}</td>
                                <td class="py-2">{{ $b->customer_name }}</td>
                                <td class="py-2">{{ $serviceMap[$b->service_id] ?? '' }}</td>
                                <td class="py-2">{{ $b->barber?->user?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </dialog>

    {{-- Calendar Modal --}}
    <dialog id="calendarModal" class="p-0 rounded-lg shadow-xl w-full max-w-md">
        <div class="p-4 border-b flex items-center justify-between">
            <h3 class="text-lg font-semibold">Select Date</h3>
            <form method="dialog"><button class="px-2 py-1 border rounded">Close</button></form>
        </div>
        <div class="p-4">
            <div class="calendar-container">
                <div class="calendar-header flex items-center justify-between mb-4">
                    <button id="prevMonth" class="px-3 py-1 bg-gray-100 rounded hover:bg-gray-200">‹</button>
                    <h4 id="currentMonth" class="text-lg font-semibold"></h4>
                    <button id="nextMonth" class="px-3 py-1 bg-gray-100 rounded hover:bg-gray-200">›</button>
                </div>
                <div class="calendar-grid">
                    <div class="calendar-weekdays grid grid-cols-7 gap-1 text-center text-sm font-medium text-gray-500 mb-2">
                        <div class="p-2">Sun</div>
                        <div class="p-2">Mon</div>
                        <div class="p-2">Tue</div>
                        <div class="p-2">Wed</div>
                        <div class="p-2">Thu</div>
                        <div class="p-2">Fri</div>
                        <div class="p-2">Sat</div>
                    </div>
                    <div id="calendarDays" class="calendar-days grid grid-cols-7 gap-1"></div>
                </div>
            </div>
        </div>
    </dialog>
</x-app-layout>
<style>
/* Add this CSS to ensure proper grid alignment */
.schedule-grid > div {
    border-color: #e5e7eb;
}

 .qs-booking:hover .qs-status-trigger,
 .qs-booking:hover .qs-delete {
     opacity: 1 !important;
 }
 
 .qs-slot.drag-over {
     background-color: #dbeafe !important;
     border: 2px dashed #3b82f6 !important;
 }
 
 .qs-booking {
     cursor: default;
 }
 
 .qs-booking.dragging {
     opacity: 0.6;
     transform: scale(0.95);
     cursor: grabbing;
 }

/* Status colors */
.bg-pending { background-color: #fef3c7; color: #92400e; }
.bg-confirmed { background-color: #3b82f6; color: white; }
.bg-in_progress { background-color: #f59e0b; color: white; }
.bg-completed { background-color: #10b981; color: white; }
.bg-cancelled { background-color: #6b7280; color: white; }
.bg-no_show { background-color: #ef4444; color: white; }
.bg-time_block { background-color: #d1d5db; color: #374151; }

/* Calendar Modal Styles */
#calendarModal {
    max-width: 400px;
}

.calendar-container {
    min-width: 300px;
}

.calendar-grid {
    user-select: none;
    display: block;
}

.calendar-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    margin-bottom: 8px;
}

.calendar-days {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
}

.calendar-days > div {
    min-height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.2s;
}

.calendar-days > div:hover {
    background-color: #dbeafe;
}

.calendar-header button {
    transition: background-color 0.2s;
}

.calendar-header button:hover {
    background-color: #e5e7eb;
}
</style>