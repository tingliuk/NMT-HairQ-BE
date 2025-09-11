<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Queue and Schedule</h1>
                <p class="text-gray-600">Manage Queue and Schedule</p>
            </div>
        </div>
    </x-slot>

<div class="p-6">
    <h1 class="text-2xl font-bold mb-4">Queue & Appointment</h1>

    {{-- date --}}
    <div class="flex items-center gap-2 mb-4">
        <form method="GET" action="">
            <input type="date" name="date" value="{{ $date }}" class="border p-2 rounded">
            <select name="location_id" class="border p-2 rounded">
                <option value="">All Locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @if($locationId==$loc->id) selected @endif>
                        {{ $loc->name }}
                    </option>
                @endforeach
            </select>
            <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded">Filter</button>
        </form>
        <a href="?date={{ \Carbon\Carbon::parse($date)->subDay()->toDateString() }}" class="ml-2 text-sm underline">Previous Day</a>
        <a href="?date={{ \Carbon\Carbon::parse($date)->addDay()->toDateString() }}" class="ml-2 text-sm underline">Next Day</a>
    </div>

    {{-- time table --}}
    <div class="overflow-x-auto bg-white shadow rounded-lg">
        <table class="table-auto border-collapse w-full">
            <thead>
                <tr class="bg-gray-100">
                    <th class="border px-2 py-1 w-32">Time</th>
                    <th class="border px-2 py-1">Appointments / Queue</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $start = \Carbon\Carbon::parse($date.' 09:00');
                    $end = \Carbon\Carbon::parse($date.' 18:00');
                @endphp

                @while($start < $end)
                    <tr>
                        <td class="border px-2 py-1">{{ $start->format('H:i') }}</td>
                        <td class="border px-2 py-1">
                            @php
                                $slotEntries = $entries->filter(function($e) use ($start) {
                                    return \Carbon\Carbon::parse($e->scheduled_time)->format('H:i') === $start->format('H:i');
                                });
                            @endphp

                            @forelse($slotEntries as $entry)
                                <div class="p-2 mb-2 rounded border 
                                    @if($entry->status=='pending') bg-yellow-100 border-yellow-400
                                    @elseif($entry->status=='confirmed') bg-green-100 border-green-400
                                    @elseif($entry->status=='completed') bg-blue-100 border-blue-400
                                    @elseif($entry->status=='cancelled') bg-red-100 border-red-400
                                    @endif">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <strong>{{ $entry->customer_name }}</strong> ({{ $entry->customer_phone }})<br>
                                            {{ $entry->service->name }} 
                                            @if($entry->type == 'queue')
                                                <span class="text-xs text-gray-500">(Queue)</span>
                                            @else
                                                <span class="text-xs text-gray-500">(Appointment)</span>
                                            @endif
                                        </div>
                                        <div>
                                            <form method="POST" action="{{ route('booking.updateStatus', $entry->id) }}">
                                                @csrf
                                                @method('PUT')
                                                <select name="status" onchange="this.form.submit()" class="text-sm border rounded">
                                                    <option value="pending" @if($entry->status=='pending') selected @endif>Pending</option>
                                                    <option value="confirmed" @if($entry->status=='confirmed') selected @endif>Confirmed</option>
                                                    <option value="completed" @if($entry->status=='completed') selected @endif>Completed</option>
                                                    <option value="cancelled" @if($entry->status=='cancelled') selected @endif>Cancelled</option>
                                                </select>
                                            </form>
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('booking.cancel', $entry->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <button class="text-xs text-red-600 underline mt-1">Cancel</button>
                                    </form>
                                </div>
                            @empty
                                <form method="POST" action="{{ route('booking.store') }}">
                                    @csrf
                                    <input type="hidden" name="scheduled_time" value="{{ $start }}">
                                    <input type="hidden" name="location_id" value="{{ $locationId ?? $locations->first()->id }}">
                                    <input type="hidden" name="service_id" value="{{ $services->first()->id }}">
                                    <input type="text" name="customer_name" placeholder="Name" class="border p-1 text-sm">
                                    <input type="text" name="customer_phone" placeholder="Phone" class="border p-1 text-sm">
                                    <button type="submit" class="bg-green-500 text-white text-xs px-2 py-1 rounded">+ Add</button>
                                </form>
                            @endforelse
                        </td>
                    </tr>
                    @php $start->addMinutes(15); @endphp
                @endwhile
            </tbody>
        </table>
    </div>
</div>
</x-app-layout>
