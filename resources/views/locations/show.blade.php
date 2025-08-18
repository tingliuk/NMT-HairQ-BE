<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('locations.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">{{ $location->name }}</h1>
                <p class="text-gray-600">Location details and information</p>
            </div>
        </div>
    </x-slot>

    <div>
        <!-- Location Details -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="p-6">
                <div class="flex flex-col gap-4">
                    <!-- Location Header -->
                    <div class="flex items-center space-x-4">
                        <h4 class="text-xl font-semibold text-charcoal">{{ $location->name }}</h4>
                        <div class="flex items-center space-x-2 mt-1">
                            <!-- Business Status -->
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                {{ $location->status === 'active' ? 'bg-green-100 text-green-800' : 
                                    ($location->status === 'maintenance' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                {{ $location->getStatusDescription() }}
                            </span>
                            
                            <!-- Current Opening Status -->
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                {{ $location->isCurrentlyOpen() ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                                {{ $location->isCurrentlyOpen() ? 'Currently Open' : 'Currently Closed' }}
                            </span>
                        </div>
                    </div>
                    
                    <!-- Location Details -->
                    <dl class="flex flex-col gap-4 border-b border-t border-gray-200 py-4">
                        @if($location->address)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Address</dt>
                                <dd class="mt-1 text-sm text-charcoal bg-gray-100 p-2 rounded">{{ $location->address }}</dd>
                            </div>
                        @endif

                        @if($location->phone)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Phone</dt>
                                <dd class="mt-1 text-sm text-charcoal bg-gray-100 p-2 rounded">{{ $location->phone }}</dd>
                            </div>
                        @endif

                        @if($location->email)
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Email</dt>
                                <dd class="mt-1 text-sm text-charcoal bg-gray-100 p-2 rounded">{{ $location->email }}</dd>
                            </div>
                        @endif

                        <!-- Staff Information -->
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Staff</dt>
                            <dd class="mt-1 bg-gray-100 p-2 rounded">
                                <div class="space-y-3">
                                    <!-- Barbers -->
                                    @if($location->barbers()->count() > 0)
                                        <div>
                                            <div class="text-sm font-medium text-gray-600 mb-2">
                                                <i class="fa-solid fa-scissors w-4 text-lemon mr-2"></i>
                                                Barbers ({{ $location->barbers()->count() }})
                                            </div>
                                            <div class="space-y-1 ml-6">
                                                @foreach($location->barbers as $barber)
                                                    <div class="flex items-center space-x-2">
                                                        <a href="#" class="text-sm text-blueberry hover:text-citrus transition-colors duration-200">
                                                            {{ $barber->name }}
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Managers -->
                                    @if($location->admins()->count() > 0)
                                        <div>
                                            <div class="text-sm font-medium text-gray-600 mb-2">
                                                <i class="fa-solid fa-user-tie w-4 text-lemon mr-2"></i>
                                                Managers ({{ $location->admins()->count() }})
                                            </div>
                                            <div class="space-y-1 ml-6">
                                                @foreach($location->admins as $admin)
                                                    <div class="flex items-center justify-between">
                                                        <a href="#" class="text-sm text-blueberry hover:text-citrus transition-colors duration-200">
                                                            {{ $admin->name }}
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if($location->barbers()->count() === 0 && $location->admins()->count() === 0)
                                        <div class="text-sm text-gray-500 italic">No staff assigned to this location</div>
                                    @endif
                                </div>
                            </dd>
                        </div>

                        <!-- Opening Hours -->
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Opening Hours</dt>
                            <dd class="mt-1 bg-gray-100 p-2 rounded">
                                <div class="space-y-0.5">
                                    @foreach($location->getAllOpeningHours() as $day => $hours)
                                        <div class="flex space-x-2 text-sm text-charcoal">
                                            <span>{{ $day }}:</span>
                                            <span>{{ $hours }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </dd>
                        </div>

                        <!-- Real-time Stats -->
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Today's Activity</dt>
                            <dd class="mt-1 bg-gray-100 p-2 rounded">
                                <div class="text-sm text-charcoal">Today's Customers: {{ $location->getTodayCustomerCount() }}</div>
                                <div class="text-sm text-charcoal">Current Wait Time: {{ $location->getCurrentWaitTime() }}min</div>
                            </dd>   
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Created</dt>
                            <dd class="mt-1 text-sm text-charcoal bg-gray-100 p-2 rounded">{{ $location->created_at->format('F j, Y') }}</dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Last Updated</dt>
                            <dd class="mt-1 text-sm text-charcoal bg-gray-100 p-2 rounded">{{ $location->updated_at->format('F j, Y') }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('locations.index') }}" class="text-gray-500 hover:text-gray-900 transition-colors duration-200 flex items-center space-x-2">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        Back to Locations
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
