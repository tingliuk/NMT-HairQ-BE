<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Customer Management</h1>
                <p class="text-gray-600">Manage customers</p>
            </div>
            <a href="{{ route('customers.create') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                <i class="fa-solid fa-plus mr-2"></i>
                Add New Customer
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                    <i class="fa-solid fa-circle-check w-5 h-5 mr-2 text-green-500"></i>
                    {{ session('success') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-green-700 hover:text-green-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                    <i class="fa-solid fa-circle-info w-5 h-5 mr-2 text-blue-500"></i>
                    {{ session('error') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-red-700 hover:text-red-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Customers</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $totalCustomers }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blueberry rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-people-line text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Active Customers</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $totalActiveCustomers }}</p>
                    </div>
                    <div class="w-12 h-12 bg-citrus rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">New Customers (Last 30 days)</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $totalNewCustomers }}</p>
                    </div>
                    <div class="w-12 h-12 bg-apricot rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-lock text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6">

            <h2 class="text-lg font-semibold text-gray-700 mb-3">Search & Filters</h2>

            <form method="GET" action="{{ route('customers.index') }}" class="flex items-center space-x-2">
                <!-- Input with icon -->
                <div class="relative w-1/5">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search customers..."
                        class="w-full pl-10 pr-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-lemon"
                    >
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center">
                        <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                    </div>
                </div>

                <!-- Search button -->
                <button
                    type="submit"
                    class="px-4 py-2 bg-lemon text-white rounded-lg hover:bg-citrus transition-colors duration-200">
                    Search
                </button>

                <!-- Status Filter -->
                <div>
                    <select name="status" class="border rounded-lg px-3 py-2 pr-8 focus:outline-none focus:ring-2 focus:ring-lemon">
                        <option value="">All Status</option>
                        <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <!-- Member Years Filter -->
                <div>
                    <select name="member_years" class="border rounded-lg px-3 py-2 pr-8 focus:outline-none focus:ring-2 focus:ring-lemon">
                        <option value="">All Member Years</option>
                        @for($i = 1; $i <= 10; $i++)
                            <option value="{{ $i }}" {{ request('member_years') == $i ? 'selected' : '' }}>
                                {{ $i }} year{{ $i > 1 ? 's' : '' }}
                            </option>
                        @endfor
                    </select>
                </div>

                <!-- Location Filter -->
                <div>
                    <select name="location" class="border rounded-lg px-3 py-2 pr-8 focus:outline-none focus:ring-2 focus:ring-lemon">
                        <option value="">All Locations</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" {{ request('location') == $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Reset Filters button -->
                <a href="{{ route('customers.index') }}"
                   class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg shadow hover:bg-gray-300">
                    Reset Filters
                </a>

            </form>
        </div>

        <!-- Customer Table -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Customers Users</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Contact</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Preferences</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Last Visit</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($customers as $customer)
                        <tr class="hover:bg-gray-50 transition-colors duration-200">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-lemon rounded-full flex items-center justify-center mr-3">
                                        <span class="text-white font-medium text-sm">{{ strtoupper(substr($customer->user?->name, 0, 2)) }}</span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-charcoal">{{ $customer->user?->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-600">{{ $customer->user?->email }}</div>
                                <div class="text-sm text-gray-600">{{ $customer->user?->phone }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                {{-- Locations --}}
                                @if(isset($locations) && $customer->preferredLocationsList()->isNotEmpty())
                                    @php
                                        // Build a map of locations by ID
                                        $locationMap = $locations->keyBy('id');
                                    @endphp
                                    <div class="space-y-1 mt-1">
                                        @foreach($customer->preferredLocationsList() as $locationId)
                                            @php
                                                $locationName = $locationMap[$locationId]->name ?? 'Unknown';
                                            @endphp
                                            <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                                Location: {{ $locationName }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-gray-500">Location: No locations</span>
                                @endif

                                {{-- Barbers --}}
                                @if(isset($barbers) && $customer->preferredBarbersList()->isNotEmpty())
                                    @php
                                        // Build a map of barbers by ID
                                        $barberMap = $barbers->keyBy('id');
                                    @endphp
                                    <div class="space-y-1 mt-1">
                                        @foreach($customer->preferredBarbersList() as $barberId)
                                            @php
                                                $barberName = $barberMap[$barberId]->user->name ?? 'Unknown';
                                            @endphp
                                            <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                                Barber: {{ $barberName }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">Barber: No barbers</span>
                                @endif

                                {{-- Services --}}
                                @if(isset($services) && $customer->preferredServicesList()->isNotEmpty())
                                    @php
                                        // Build a map of services by ID
                                        $locationMap = $services->keyBy('id');
                                    @endphp
                                    <div class="space-y-1 mt-1">
                                        @foreach($customer->preferredServicesList() as $serviceId)
                                            @php
                                                $serviceName = $services[$serviceId]->name ?? 'Unknown';
                                            @endphp
                                            <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                                Service: {{ $serviceName }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">Service: No services</span>
                                @endif

                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                Last Visit (Date)
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                                        {{ $customer->user?->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $customer->user?->status ? 'Active' : 'Inactive' }}
                                    </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-3">
                                    <a href="{{ route("customers.show", $customer) }}">
                                        <i class="fa-solid fa-eye text-gray-400"></i>
                                    </a>
                                    <a href="{{ route('customers.edit', $customer) }}" class="text-lemon hover:text-citrus transition-colors duration-200">
                                        <i class="fa-solid fa-pen-to-square text-lemon"></i>
                                    </a>
                                    @if(auth()->user()->hasAnyRole(['admin', 'super admin']))
                                        <a href="{{ route('customers.destroy', $customer) }}"
                                           class="text-red-600 hover:text-red-800 transition-colors duration-200">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <footer class="px-4 pb-2 pt-4 ">
                    {{ $customers->links() }}
                </footer>
            </div>
        </div>
    </div>
</x-app-layout>
