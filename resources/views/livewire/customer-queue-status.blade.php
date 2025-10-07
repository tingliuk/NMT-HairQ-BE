<div class="max-w-xl mx-auto p-6 bg-white rounded-2xl shadow-xl mt-12 text-center">
    <h2 class="text-3xl font-bold mb-4">Your Queue Status</h2>

    <p class="text-gray-700 mb-2">Current position in queue:</p>
    <div class="text-5xl font-extrabold text-lemon mb-4"
         id="personal-position">
        {{ $position }}
    </div>

    <p class="text-gray-700 mb-2">Estimated waiting time:</p>
    <div class="text-3xl font-semibold text-gray-900"
         id="personal-wait-time">
        {{ $estimatedWait }} min
    </div>

    <div class="mt-6">
        <a href="{{ route('customers-booking.dashboard') }}"
           class="px-6 py-3 rounded-xl bg-lemon text-black font-bold hover:bg-yellow-500 transition">
            Back to Home
        </a>
    </div>
</div>

@push('scripts')
    <script>
        console.log('hi');

        document.addEventListener('livewire:load', function () {

            // Wait for window.mqttClient to be initialized and connected
            const waitForMqttReady = () => {
                if (window.mqttClient && window.mqttClient.isConnected) {
                    console.log('MQTT client is ready:', window.mqttClient);

                    // Initialize MqttManager
                    new MqttManager({
                        locationId: {{ $location->id ?? 1 }},
                        customerId: {{ auth()->id() ?? 'null' }},
                        onQueueUpdate: () => {
                            console.log("Queue update detected, emitting Livewire event");
                            Livewire.emit('queueUpdated');
                        }
                    });
                } else {
                    // Retry in 100ms
                    setTimeout(waitForMqttReady, 100);
                }
            };

            waitForMqttReady();
        });

        // ✅ Listen for simulated events
        window.addEventListener('mqtt_message', function(e) {
            console.log("MQTT simulated event received:", e.detail);
            Livewire.emit('queueUpdated');
        });
    </script>
@endpush
