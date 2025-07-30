<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col">
            <h1 class="text-3xl font-bold text-charcoal mb-2">Dashboard</h1>
            <p class="text-gray-600">Overview of barbershop activity across all locations</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Filters Section -->
        <div class="flex flex-wrap gap-4 items-center">
            <div class="flex items-center space-x-2">
                <label class="text-sm font-medium text-charcoal">Location:</label>
                <select style="width: 160px;" class="w-40 border border-gray-300 rounded-lg px-3 py-2 bg-white text-charcoal focus:ring-2 focus:ring-lemon focus:border-transparent">
                    <option>All Locations</option>
                    <option>Leederville</option>
                    <option>Mt Hawthorn</option>
                    <option>Victoria Park</option>
                    <option>Claremont</option>
                    <option>Burswood</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <label class="text-sm font-medium text-charcoal">Period:</label>
                <div class="flex space-x-1">
                    <button class="px-4 py-2 bg-lemon text-white rounded-lg text-sm font-medium">Today</button>
                    <button class="px-4 py-2 bg-white text-charcoal border border-gray-300 rounded-lg text-sm font-medium hover:bg-gray-50">This Week</button>
                    <button class="px-4 py-2 bg-white text-charcoal border border-gray-300 rounded-lg text-sm font-medium hover:bg-gray-50">This Month</button>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Customers</p>
                        <p class="text-3xl font-bold text-charcoal">42</p>
                        <p class="text-sm text-green-600 mt-1">+12% from yesterday</p>
                    </div>
                    <div class="w-12 h-12 bg-blueberry rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-people-line text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Active Barbers</p>
                        <p class="text-3xl font-bold text-charcoal">6</p>
                        <p class="text-sm text-gray-600 mt-1">of 8 total</p>
                    </div>
                    <div class="w-12 h-12 bg-citrus rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-scissors text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">No-shows</p>
                        <p class="text-3xl font-bold text-charcoal">3</p>
                        <p class="text-sm text-gray-600 mt-1">7% of bookings</p>
                    </div>
                    <div class="w-12 h-12 bg-apricot rounded-lg flex items-center justify-center">
                        <i class="fa-regular fa-circle-xmark text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Avg Wait Time</p>
                        <p class="text-3xl font-bold text-charcoal">15m</p>
                        <p class="text-sm text-green-600 mt-1">5min improvement</p>
                    </div>
                    <div class="w-12 h-12 bg-lemon rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-clock-rotate-left text-white"></i>
                    </div>
                </div>
            </div>
        </div>

       
        <!-- Customer Trends Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-charcoal mb-4">Customer Trends</h3>
            <div class="h-64 bg-gray-50 rounded-lg flex items-center justify-center">
                <div class="text-center">
                    <p class="text-gray-600">Chart visualization will go here</p>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
