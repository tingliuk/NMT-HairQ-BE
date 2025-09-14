<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-charcoal">New Booking</h1>
                <p class="text-gray-600">Create an appointment</p>
            </div>
        </div>
    </x-slot>

    <div class="bg-white rounded-lg p-6 shadow border max-w-3xl">
        <form method="POST" action="{{ route('bookings.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Location</label>
                    <select name="location_id" class="w-full border rounded px-3 py-2" required>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Barber</label>
                    <select name="barber_id" class="w-full border rounded px-3 py-2" required>
                        @foreach($barbers as $b)
                            <option value="{{ $b->id }}">{{ $b->user->name ?? ('Barber #'.$b->id) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Service</label>
                    <select name="service_id" class="w-full border rounded px-3 py-2" required>
                        @foreach($services as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Status</label>
                    <select name="status" class="w-full border rounded px-3 py-2">
                        <option value="pending" selected>Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="in_progress">In progress</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="no_show">No show</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Start</label>
                    <input type="datetime-local" name="scheduled_start_time" value="{{ $start->format('Y-m-d\TH:i') }}" class="w-full border rounded px-3 py-2" required />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">End</label>
                    <input type="datetime-local" name="scheduled_end_time" value="{{ $end->format('Y-m-d\TH:i') }}" class="w-full border rounded px-3 py-2" required />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Customer name</label>
                    <input type="text" name="customer_name" class="w-full border rounded px-3 py-2" required />
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Customer email</label>
                    <input type="email" name="customer_email" class="w-full border rounded px-3 py-2" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Customer phone</label>
                    <input type="text" name="customer_phone" class="w-full border rounded px-3 py-2" />
                </div>
                <div></div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Notes</label>
                <textarea name="customer_notes" class="w-full border rounded px-3 py-2" rows="3"></textarea>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-4 py-2 bg-lemon text-white rounded">Create</button>
                <a href="{{ url()->previous() }}" class="px-4 py-2 border rounded">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>


