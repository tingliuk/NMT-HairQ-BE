<x-customer-layout>
    <x-slot name="header">
        <h1 class="text-4xl font-bold text-charcoal text-center mt-6">Welcome to Our Barbershops</h1>
        <p class="text-gray-600 text-center mt-2">Join the Queue quickly and easily</p>
    </x-slot>

    @include('customers-booking.customer-booking-flow')

    @push('scripts')
    <script>
        window.bookingData = {
            locations: @json($locations),
            categories: @json($categories)
        };
    </script>
    @endpush
</x-customer-layout>
