<x-app-layout>
    <script src="https://cdn.jsdelivr.net/npm/chart.js/dist/chart.umd.min.js"></script>

    <x-slot name="header">
        <div class="flex flex-col">
            <h1 class="text-3xl font-bold text-charcoal mb-2">Dashboard</h1>
            <p class="text-gray-600">Overview of barbershop activity based on locations</p>
        </div>
    </x-slot>

    <div class="flex flex-col h-full space-y-6">
        <!-- Filters Section -->
        <div class="flex flex-wrap gap-4 items-center">
            <form action="{{ route('dashboard') }}" method="GET" name="dashboard_location_select_form" id="dashboard_location_select_form" class="flex items-center space-x-2">
                <label for="dashboard_location_select" class="text-lg font-medium text-charcoal">Location:</label>
                <select name="dashboard_location_select" id="dashboard_location_select" class="w-40 border border-gray-300 rounded-lg px-3 py-2 bg-white text-charcoal focus:ring-2 focus:ring-lemon focus:border-transparent">
                    @foreach($locations as $location)
                        @if ((int) $location->id === (int) $selected_location)
                            <option selected value="{{ $location->id }}">{{ $location->name }}</option>
                        @else
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                        @endif
                    @endforeach
                </select>

                <button type="submit" form="dashboard_location_select_form"
                        class="rounded-lg text-white bg-lemon p-2 font-bold transition ease-in-out duration-200 hover:bg-citrus">
                    <i class="fa-solid fa-magnifying-glass pr-1 aria-hidden:true"></i>
                    Go
                </button>
            </form>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-4xl font-bold text-charcoal">{{ $bookings_data['total'] ?? '' }}</p>
                        <p class="text-lg font-medium text-gray-600">Bookings today</p>
{{--                        <p class="text-sm text-green-600 mt-1">+12% from yesterday</p>--}}
                    </div>
                    <div class="w-12 h-12 bg-blueberry rounded-lg flex items-center justify-center">
                        <i class="fa-regular fa-envelope text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-4xl font-bold text-charcoal">{{ $peak_times ?? 0 }}</p>
                        <p class="text-lg font-medium text-gray-600">Peak Queue Times</p>
                    </div>
                    <div class="w-12 h-12 bg-citrus rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-clock text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-4xl font-bold text-charcoal">{{ $walk_in_data['no_show'] ?? '' }}</p>
                        <p class="text-lg font-medium text-gray-600">No-shows</p>
{{--                        <p class="text-sm text-gray-600 mt-1">7% of bookings</p>--}}
                    </div>
                    <div class="w-12 h-12 bg-apricot rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-circle-xmark text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-4xl font-bold text-charcoal">{{ $avg_wait_time ?? 0 }}</p>
                        <p class="text-lg font-medium text-gray-600">Avg Wait Time</p>
{{--                        <p class="text-sm text-green-600 mt-1">5min improvement</p>--}}
                    </div>
                    <div class="w-12 h-12 bg-lemon rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-clock-rotate-left text-white"></i>
                    </div>
                </div>
            </div>
        </div>


        <!-- Queue Length Over Time Chart -->
        <div class="h-full grid grid-cols-4 gap-10">
            <div class="flex flex-col col-span-3 bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <h3 class="text-lg font-semibold text-charcoal mb-2">Queue Length Over Time</h3>
                <div class="h-full bg-gray-50 rounded-lg flex items-center justify-center">
                    <div class="text-center">
                        @if(! empty($chart))
                            <x-chartjs-component :chart="$chart" class="w-full"/>
                        @else
                            {{ "No Data" }}
                        @endif
                    </div>
                </div>
            </div>

            <!-- Stat Cards -->
            <div class="flex flex-col gap-2">
                <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-4xl font-bold text-charcoal">{{ $bookings_data['completed'] ?? '' }}</p>
                            <p class="text-lg font-medium text-gray-600">Bookings completed</p>
                        </div>
                        <div class="w-12 h-12 bg-lemon rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-check text-white"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-4xl font-bold text-charcoal">{{ $bookings_data ? $bookings_data['cancelled'] + $bookings_data['no_show'] : '' }}</p>
                            <p class="text-lg font-medium text-gray-600">Bookings cancelled</p>
                        </div>
                        <div class="w-12 h-12 bg-apricot rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-xmark text-white"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-4xl font-bold text-charcoal">{{ $walk_in_data['completed'] ?? '' }}</p>
                            <p class="text-lg font-medium text-gray-600">Walk-ins completed</p>
                        </div>
                        <div class="w-12 h-12 bg-gray-600 rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-person-walking text-white"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-4xl font-bold text-charcoal">5</p>
                            <p class="text-lg font-medium text-gray-600">Staff Rostered</p>
                        </div>
                        <div class="w-12 h-12 bg-citrus rounded-lg flex items-center justify-center">
                            <i class="fa-solid fa-user-group text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
