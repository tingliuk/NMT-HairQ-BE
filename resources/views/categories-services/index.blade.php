<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Categories and Services</h1>
                <p class="text-gray-600">Manage Categories and Services</p>
            </div>
        </div>
    </x-slot>

    @php
        $selectedCategoryId = request('category_id');
        $selectedStatus     = request('status');
        $selectedLocationId = request('location_id');
        $q                  = request('q');
        // optional fallbacks if controller didn't provide these totals
        $totalLocations     = $totalLocations ?? (\App\Models\Location::count() ?? 0);
        $totalBarbers       = $totalBarbers ?? (\App\Models\Barber::count() ?? 0);
    @endphp

    <div x-data="{ openLoc:false, openStatus:false }" class="grid grid-cols-1 md:grid-cols-4 gap-6">
        {{-- Categories Sidebar --}}
        <div class="bg-gray-50 rounded-xl p-6 border border-gray-200 shadow-sm">
          <div class="space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-semibold">Categories</h2>
                <div class="flex items-center space-x-2">
                    @can('manage_categories')
                        <a href="{{ route('categories.create') }}"
                           class="bg-lemon hover:bg-citrus text-white px-3 py-2 rounded-lg text-sm flex items-center space-x-1">
                            <i class="fa-solid fa-plus mr-1"></i>
                            Add Category
                        </a>
                    @endcan
                    {{-- Reset button for categories --}}
                    <a href="{{ route('categories-services.index', [
                            'status' => $selectedStatus,
                            'location_id' => $selectedLocationId,
                            // Don't keep search term when resetting category
                        ]) }}"
                       class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-2 rounded-lg text-sm">
                        Reset
                    </a>
                </div>
            </div>

            {{-- Instruction text --}}
            <p class="text-sm text-gray-500 italic">Click on one category to show the services</p>

            {{-- Categories with scroll --}}
            <div class="space-y-3 {{ $categories->count() > 5 ? 'max-h-[40rem] overflow-y-auto' : '' }}">
                @foreach($categories as $category)
                    <div
                        class="mt-3 p-4 rounded-xl shadow hover:shadow-md transition relative border cursor-pointer
                            {{ (string)$selectedCategoryId === (string)$category->id ? 'bg-gray-300 ' : 'bg-white' }}"
                        onclick="window.location.href='{{ route('categories-services.index', [
                                'category_id' => $category->id,
                                'status'      => $selectedStatus,
                                'location_id' => $selectedLocationId,
                                // Don't keep search term when selecting category
                            ]) }}'">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-gray-800">
                                {{ $category->name }}
                            </span>

                            <span class="px-2 py-1 text-xs rounded-full
                                {{ $category->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ ucfirst($category->status) }}
                            </span>
                        </div>

                        <p class="text-xs text-gray-500">
                            {{ $category->services_count ?? $category->services()->count() }} services in this category
                        </p>

                        {{-- Category Actions --}}
                        <div class="flex justify-end space-x-2 mt-2" onclick="event.stopPropagation();">
                            <a href="{{ route('categories.show', $category) }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            @can('manage_categories')
                            <a href="{{ route('categories.edit', $category) }}" class="text-lemon hover:text-citrus transition-colors duration-200">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            @endcan
                            @if(auth()->user()->hasRole('super admin'))
                            <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                  onsubmit="return confirm('Delete this category?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
          </div>
        </div>

        {{-- Services Table --}}
        <div class="md:col-span-3">
            {{-- Services Header with Add Service Button --}}
            <div class="flex justify-between items-center mb-4">
                {{-- Context heading --}}
                <div>
                    @if($selectedCategoryId)
                        <h2 class="text-xl font-semibold">
                            {{ optional($categories->firstWhere('id', $selectedCategoryId))->name }} — Services
                        </h2>
                    @elseif($selectedLocationId)
                        <h2 class="text-xl font-semibold">
                            Services at {{ optional($locations->firstWhere('id', $selectedLocationId))->name }}
                        </h2>
                    @elseif($selectedStatus)
                        <h2 class="text-xl font-semibold">Services ({{ ucfirst($selectedStatus) }})</h2>
                    @else
                        <h2 class="text-xl font-semibold">All Services</h2>
                    @endif
                </div>

                {{-- Add Service Button - Same line as heading --}}
                @can('manage_services')
                    <a href="{{ route('services.create') }}"
                       class="bg-lemon hover:bg-citrus text-white px-3 py-2 rounded-lg text-sm transition-colors duration-200 flex items-center space-x-1">
                        <i class="fa-solid fa-plus mr-1"></i>
                        Add Service
                    </a>
                @endcan
            </div>

            {{-- Search and Filters - All on same line with better spacing --}}
            <div class="flex items-center gap-4 mb-4 flex-wrap">
                {{-- Search --}}
                <form method="GET" action="{{ route('categories-services.index') }}" class="flex items-center gap-2">
                    {{-- Don't keep current selections for search - search from all services --}}
                    <input type="text" name="q" value="{{ $q }}" placeholder="Search name or description"
                           class="border rounded-lg px-3 py-2 text-sm w-80"
                           autocomplete="off">
                    <button class="bg-lemon hover:bg-citrus text-white px-3 py-2 rounded-lg text-sm transition-colors">
                        Search
                    </button>
                </form>

                {{-- Filter by Location (button + dropdown) --}}
                <div class="relative">
                    <button type="button" @click="openLoc=!openLoc; openStatus=false"
                            class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm flex items-center transition-colors">
                        @if($selectedLocationId && isset($locations))
                            {{ optional($locations->firstWhere('id', $selectedLocationId))->name }}
                        @else
                            Filter by Location
                        @endif
                        <i class="fa-solid fa-chevron-down ml-2 text-xs"></i>
                    </button>
                    <div x-show="openLoc" @click.outside="openLoc=false"
                         class="absolute z-10 mt-2 w-56 bg-white border rounded-lg shadow-lg p-2 max-h-80 overflow-auto">
                        
                        @foreach($locations as $loc)
                            <a href="{{ route('categories-services.index', [
                                    'category_id' => $selectedCategoryId,
                                    'location_id' => $loc->id,
                                    'status'      => $selectedStatus,
                                    // Don't keep search term when filtering by location
                                ]) }}"
                               class="block px-3 py-2 rounded hover:bg-gray-100 text-sm
                                      {{ (string)$selectedLocationId === (string)$loc->id ? 'bg-lemon text-white hover:bg-lemon' : '' }}">
                                {{ $loc->name }}
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- Filter by Status (button + dropdown) --}}
                <div class="relative">
                    <button type="button" @click="openStatus=!openStatus; openLoc=false"
                            class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm flex items-center transition-colors">
                        @if($selectedStatus)
                            {{ ucfirst($selectedStatus) }}
                        @else
                            Filter by Status
                        @endif
                        <i class="fa-solid fa-chevron-down ml-2 text-xs"></i>
                    </button>
                    <div x-show="openStatus" @click.outside="openStatus=false"
                         class="absolute z-10 mt-2 w-56 bg-white border rounded-lg shadow-lg p-2">
                        
                        <a href="{{ route('categories-services.index', [
                                'category_id' => $selectedCategoryId,
                                'location_id' => $selectedLocationId,
                                'status'      => 'active',
                                // Don't keep search term when filtering by status
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm {{ $selectedStatus==='active' ? 'bg-lemon text-white hover:bg-lemon' : '' }}">
                            Active
                        </a>
                        <a href="{{ route('categories-services.index', [
                                'category_id' => $selectedCategoryId,
                                'location_id' => $selectedLocationId,
                                'status'      => 'inactive',
                                // Don't keep search term when filtering by status
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm {{ $selectedStatus==='inactive' ? 'bg-lemon text-white hover:bg-lemon' : '' }}">
                            Inactive
                        </a>
                    </div>
                </div>

                {{-- Reset Button for filters only --}}
                <a href="{{ route('categories-services.index', [
                        'category_id' => $selectedCategoryId,
                        'q' => $q,
                    ]) }}"
                   class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-2 rounded-lg text-sm">
                    Reset Filters
                </a>
            </div>
            

            {{-- Services Table --}}
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left">Name</th>
                            <th class="px-4 py-2 text-left">Duration</th>
                            <th class="px-4 py-2 text-left">Price</th>
                            <th class="px-4 py-2 text-left">Locations</th>
                            <th class="px-4 py-2 text-left">Barbers</th>
                            <th class="px-4 py-2 text-left">Status</th>
                            <th class="px-4 py-2 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($services as $service)
                            <tr>
                                <td class="px-4 py-2 font-medium">{{ $service->name }}</td>
                                <td class="px-4 py-2">{{ $service->duration_minutes }} mins</td>
                                <td class="px-4 py-2">{{ $service->formatted_price ?? ('$'.number_format($service->price,2)) }}</td>
                                <td class="px-4 py-2">
                                    {{ $service->locations_count ?? $service->locations()->count() }} ({{ $totalLocations }})
                                </td>
                                <td class="px-4 py-2">
                                    {{ $service->barbers_count ?? $service->barbers()->count() }} ({{ $totalBarbers }})
                                </td>
                                <td class="px-4 py-2">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                                        {{ $service->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ ucfirst($service->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 space-x-2">
                                    <a href="{{ route('services.show', $service) }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    @can('manage_services')
                                    <a href="{{ route('services.edit', $service) }}" class="text-lemon hover:text-citrus transition-colors duration-200">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    @endcan
                                    @can('manage_services')
                                    <form action="{{ route('services.destroy', $service) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this service?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                                    No services found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $services->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</x-app-layout>