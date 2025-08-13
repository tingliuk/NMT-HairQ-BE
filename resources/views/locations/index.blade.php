<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Location Management</h1>
                <p class="text-gray-600">Manage barbershop locations</p>
            </div>
            @can('manage_locations')
                <a href="{{ route('locations.create') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                    <i class="fa-solid fa-plus mr-2"></i>
                    Add New Location
                </a>
            @endcan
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

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @if($locations->count() > 0)
                @foreach($locations as $location)
                    <!-- Location Card -->
                    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-shadow duration-300">
                        <!-- Card Header -->
                        <div class="px-6 py-4 border-b border-gray-200">
                            <div class="flex flex-col items-start space-y-1">
                                <div class="flex justify-between items-center">
                                    <h3 class="text-lg font-bold text-charcoal">{{ $location->name }}</h3>
                                    <!-- Actions -->
                                    <div class="flex justify-evenly items-center space-x-2 border border-gray-200 rounded-lg px-2">
                                        <a href="{{ route('locations.show', $location) }}" class="text-blueberry hover:text-citrus transition-colors duration-200 text-sm font-medium">
                                            <i class="fa-solid fa-eye mr-1"></i>
                                        </a>
                                        @can('manage_locations')
                                            <a href="{{ route('locations.edit', $location) }}" class="text-lemon hover:text-citrus transition-colors duration-200 text-sm font-medium">
                                                <i class="fa-solid fa-edit mr-1"></i>
                                            </a>
                                        @endcan
                                        @if(auth()->user()->hasRole('super admin'))
                                            <form action="{{ route('locations.destroy', $location) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this location? This action cannot be undone and will affect all associated data.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-800 transition-colors duration-200 text-sm font-medium">
                                                    <i class="fa-solid fa-trash mr-1"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>     
                                </div>   
                                <!-- Address -->
                                <p class="text-sm text-gray-500">{{ $location->address ?? 'Address not set' }}</p>
                                <!-- Status Indicator -->
                                <div class="flex space-x-1">
                                    <span class="px-3 py-1 text-xs leading-5 font-semibold rounded-full 
                                        {{ $location->status === 'active' ? 'bg-green-100 text-green-800' : 
                                        ($location->status === 'maintenance' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                        {{ $location->getStatusDescription() }}
                                    </span>
                                    <span class="px-3 py-1 text-xs leading-5 font-semibold rounded-full 
                                        {{ $location->isCurrentlyOpen() ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $location->isCurrentlyOpen() ? 'Open' : 'Closed' }}
                                    </span>
                                </div>           
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="px-6 py-4 space-y-4">
                            <!-- Contact Information -->
                            @if($location->phone)
                                <div class="flex items-center space-x-2 text-sm text-gray-600">
                                    <i class="fa-solid fa-phone w-4 text-lemon"></i>
                                    <span>{{ $location->phone }}</span>
                                </div>
                            @endif
                            @if($location->email)
                                <div class="flex items-center space-x-2 text-sm text-gray-600">
                                    <i class="fa-solid fa-envelope w-4 text-lemon"></i>
                                    <span>{{ $location->email }}</span>
                                </div>
                            @endif

                            <!-- Staff Information -->
                            <div class="flex items-center space-x-2 text-sm text-gray-600">
                                <i class="fa-solid fa-scissors w-4 text-lemon"></i>
                                <span>{{ $location->barbers()->count() }} Barbers</span>
                            </div>
                            @if($location->admins()->count() > 0)
                                <div class="flex items-center space-x-2 text-sm text-gray-600">
                                    <i class="fa-solid fa-user-tie w-4 text-lemon"></i>
                                    <span>{{ $location->admins()->count() }} Manager{{ $location->admins()->count() > 1 ? 's' : '' }}</span>
                                </div>
                            @endif

                            <!-- Today's Opening Hours -->
                            <div class="flex items-center space-x-2 text-sm text-gray-600">
                                <i class="fa-solid fa-clock w-4 text-lemon"></i>
                                <span>Today: {{ $location->getDayHours(now()->format('l')) }}</span>
                            </div>

                            <!-- Placeholder Stats (for future implementation) -->
                            <div class="grid grid-cols-2 gap-4 pt-2">
                                <div class="text-center p-3 bg-gray-100">
                                    <div class="text-xs text-gray-500">Today's Customers</div>                                  
                                    <div class="text-lg font-bold text-charcoal">{{ $location->getTodayCustomerCount() }}</div>
                                </div>
                                <div class="text-center p-3 bg-gray-100">
                                    <div class="text-xs text-gray-500">Current Wait Time</div>
                                    <div class="text-lg font-bold text-charcoal">
                                            {{ $location->getCurrentWaitTime() }} min
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <!-- No Locations State -->
                <div class="col-span-full">
                    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-8 text-center">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-location-dot text-3xl text-gray-400"></i>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-600 mb-2">No locations found</h3>
                        <p class="text-gray-500 mb-6">Get started by creating your first location</p>
                        @can('manage_locations')
                            <a href="{{ route('locations.create') }}" class="inline-flex items-center px-6 py-3 bg-lemon hover:bg-citrus text-white rounded-lg font-medium transition-colors duration-200">
                                <i class="fa-solid fa-plus mr-2"></i>
                                Create Your First Location
                            </a>
                        @endcan
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
