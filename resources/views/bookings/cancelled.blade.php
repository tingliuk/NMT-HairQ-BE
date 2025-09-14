<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Cancelled bookings — {{ $date->format('Y-m-d') }}</h1>
        </div>
    </x-slot>

    <div class="bg-white rounded-lg p-6 shadow border">
        @if($items->isEmpty())
            <div class="text-gray-600">No cancelled bookings for this day.</div>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-600">
                        <th class="py-2">Time</th>
                        <th class="py-2">Customer</th>
                        <th class="py-2">Service</th>
                        <th class="py-2">Barber</th>
                        <th class="py-2">Cancelled by</th>
                        <th class="py-2">Reason</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($items as $b)
                    <tr class="border-t">
                        <td class="py-2">{{ optional($b->scheduled_start_time)->format('H:i') }}–{{ optional($b->scheduled_end_time)->format('H:i') }}</td>
                        <td class="py-2">{{ $b->customer_name }}</td>
                        <td class="py-2">{{ $serviceMap[$b->service_id] ?? '' }}</td>
                        <td class="py-2">{{ $b->barber?->user?->name }}</td>
                        <td class="py-2">{{ $b->cancelled_by ?? '-' }}</td>
                        <td class="py-2">{{ $b->cancellation_reason ?? '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        
    </div>
    <div class="mt-6 text-right">
        <a href="{{ route('queue-and-schedule', ['date' => $date->format('Y-m-d'), 'location_id' => request('location_id')]) }}" class="px-4 py-2 border rounded bg-white text-sm">Return</a>
    </div>
</x-app-layout>


