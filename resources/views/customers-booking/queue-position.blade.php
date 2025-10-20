<x-customer-layout>
    <div class="max-w-2xl mx-auto p-6 bg-white rounded-2xl shadow-xl mt-12 text-center"
         data-location-id="{{ $locationId }}"
         data-customer-id="{{ auth()->id() ?? '' }}">
        <h2 class="text-3xl font-bold mb-4">Queue Status</h2>
        <p class="text-gray-600 mb-6">Your barber: <span id="barber-name" class="font-semibold text-charcoal">Loading...</span></p>

        <div class="grid grid-cols-2 gap-6 mb-8">
            <div class="p-4 bg-gray-50 rounded-xl">
                <p class="text-gray-700 mb-1 text-sm">Your Position</p>
                <div class="text-5xl font-extrabold text-lemon" id="personal-position">
                    -
                </div>
                <p class="text-gray-500 text-xs mt-1">of <span id="total-queue">-</span> in queue</p>
            </div>

            <div class="p-4 bg-gray-50 rounded-xl">
                <p class="text-gray-700 mb-1 text-sm">Estimated Wait</p>
                <div class="text-3xl font-semibold text-gray-900" id="personal-wait-time">
                    - min
                </div>
                <p class="text-gray-500 text-xs mt-1">for your turn</p>
            </div>
        </div>

        <div id="queue-list-container" class="text-left mt-8 hidden">
            <h3 class="text-xl font-semibold mb-4 text-center">
                <span id="barber-name-queue">Barber's</span> Queue
            </h3>
            <ul id="queue-list" class="divide-y divide-gray-200 border rounded-lg bg-gray-50">
                <!-- Queue entries will be inserted here -->
            </ul>
        </div>

        <div class="mt-8 flex gap-4 justify-center">
            <button id="leave-queue-btn"
                    class="px-6 py-3 rounded-xl bg-red-500 text-white font-bold hover:bg-red-600 transition">
                Leave Queue
            </button>
            
            <a href="{{ route('customer-booking.index') }}"
               class="px-6 py-3 rounded-xl bg-lemon text-black font-bold hover:bg-yellow-500 transition">
                Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Custom Confirmation Modal -->
    <div id="leave-queue-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-8 animate-fade-in">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-2">Leave Queue?</h3>
                <p class="text-gray-600">Are you sure you want to leave the queue? You will lose your current position.</p>
            </div>
            
            <div class="flex gap-3">
                <button id="cancel-leave-btn"
                        class="flex-1 px-6 py-3 rounded-xl bg-gray-200 text-gray-700 font-semibold hover:bg-gray-300 transition">
                    Cancel
                </button>
                <button id="confirm-leave-btn"
                        class="flex-1 px-6 py-3 rounded-xl bg-red-500 text-white font-bold hover:bg-red-600 transition">
                    Yes, Leave
                </button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="success-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-8 animate-fade-in">
            <div class="text-center">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-gray-900 mb-2">You've Left the Queue</h3>
                <p class="text-gray-600 mb-6">You have successfully left the queue. Redirecting to dashboard...</p>
            </div>
        </div>
    </div>

    <script>
        // Pass data from Laravel to JavaScript
        window.queueStatusData = {
            queueEntryId: {{ $queueEntryId }},
            locationId: {{ $locationId }},
            customerId: {{ auth()->id() ?? 'null' }}
        };
    </script>

    @push('scripts')
    @vite(['resources/js/queue-status.js'])
    @endpush
</x-customer-layout>
