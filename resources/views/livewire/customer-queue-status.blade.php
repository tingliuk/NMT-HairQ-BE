<div class="max-w-2xl mx-auto p-6 bg-white rounded-2xl shadow-xl mt-12 text-center">
    <h2 class="text-3xl font-bold mb-4">Queue Status for {{ $barberName }}</h2>

    <div class="mb-6">
        <p class="text-gray-700 mb-1">Your current position:</p>
        <div class="text-5xl font-extrabold text-lemon" id="personal-position">
            {{ $position }}
        </div>
    </div>

    <div class="mb-6">
        <p class="text-gray-700 mb-1">Estimated waiting time:</p>
        <div class="text-3xl font-semibold text-gray-900" id="personal-wait-time">
            {{ $estimatedWait }} min
        </div>
    </div>

    @if(count($barberQueue) > 0)
        <div class="text-left mt-8">
            <h3 class="text-xl font-semibold mb-2">Upcoming Queue:</h3>
            <ul class="divide-y divide-gray-200 border rounded-lg">
                @foreach($barberQueue as $entry)
                    <li class="px-4 py-2 flex justify-between items-center
                        {{ $entry['id'] == $queueEntry->id ? 'bg-lemon/30 font-bold' : '' }}">
                        <span>{{ $entry['customer_name'] ?? 'Customer #' . $entry['id'] }}</span>
                        <span>Position: {{ $loop->index + 1 }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-8">
        <a href="{{ route('customers-booking.dashboard') }}"
           class="px-6 py-3 rounded-xl bg-lemon text-black font-bold hover:bg-yellow-500 transition">
            Back to Dashboard
        </a>
    </div>
</div>

@push('scripts')
    <script>
        console.log('hi');
        // Minimal js per Blade view
        document.addEventListener('DOMContentLoaded', function() {
            new MqttManager({
                locationId: {{ $location->id }},
                customerId: {{ auth()->id() ?? 'null' }},
                onMessage: function(topic, data) {
                    console.log('MQTT message:', topic, data);
                    if (topic.endsWith('/queue/leave') && data.event_type === 'customer.left') {
                        Livewire.emit('queueUpdated');
                    }
                }
            });
        });
    </script>
@endpush
