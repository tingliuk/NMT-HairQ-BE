<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Categories and Services</h1>
                <p class="text-gray-600">Manage Categories and Services</p>
            </div>
            @can('manage_services')
                <a href="{{ route('services.create') }}"
                   class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                    <i class="fa-solid fa-plus mr-2"></i>
                    Add Service
                </a>
            @endcan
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

    <div x-data="{ showAllCategories: false, openLoc:false, openStatus:false }" class="grid grid-cols-1 md:grid-cols-4 gap-6">
        {{-- Categories Sidebar --}}
        <div class="space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-semibold">Categories</h2>
                @can('manage_services')
                    <a href="{{ route('categories.create') }}"
                       class="bg-lemon hover:bg-citrus text-white px-4 py-2 rounded-lg text-sm flex items-center space-x-1">
                        <i class="fa-solid fa-plus mr-1"></i>
                        Add Category
                    </a>
                @endcan
            </div>

            <div class="space-y-3">
                @foreach($categories as $i => $category)
                    <div
                        x-show="showAllCategories || {{ $i }} < 8"
                        class="p-4 bg-white rounded-xl shadow hover:shadow-md transition relative border
                            {{ (string)$selectedCategoryId === (string)$category->id ? 'ring-2 ring-lemon' : '' }}">
                        <div class="flex justify-between items-center">
                            <a
                                href="{{ route('categories-services.index', [
                                        'category_id' => $category->id,
                                        // clear location when picking a category (per your requirement)
                                        'status'      => $selectedStatus,
                                        'q'           => $q,
                                    ]) }}"
                                class="font-bold text-gray-800 hover:text-citrus">
                                {{ $category->name }}
                            </a>

                            <span class="px-2 py-1 text-xs rounded-full
                                {{ $category->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ ucfirst($category->status) }}
                            </span>
                        </div>

                        <p class="text-xs text-gray-500">
                            {{ $category->services_count ?? $category->services()->count() }} services in this category
                        </p>

                        {{-- Category Actions --}}
                        <div class="flex justify-end space-x-2 mt-2">
                            <a href="{{ route('categories.show', $category) }}" class="text-blue-500 hover:text-blue-700">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            <a href="{{ route('categories.edit', $category) }}" class="text-yellow-500 hover:text-yellow-700">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                  onsubmit="return confirm('Delete this category?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-500 hover:text-red-700">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($categories->count() > 6)
                <button type="button"
                        @click="showAllCategories = !showAllCategories"
                        class="w-full mt-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg py-2 text-sm">
                    <span x-show="!showAllCategories">More</span>
                    <span x-show="showAllCategories">Show Less</span>
                </button>
            @endif
        </div>

        {{-- Services Table --}}
        <div class="md:col-span-3">
            {{-- Services Header - Aligned with Categories Header --}}
            <div class="flex justify-between items-center mb-4">
                {{-- Context heading - aligned with Categories --}}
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

                {{-- Reset Button --}}
                <a href="{{ route('categories-services.index') }}"
                   class="bg-gray-100 hover:bg-gray-200 px-3 py-2 rounded-lg text-sm">
                    Reset
                </a>
            </div>

            {{-- Search and Filters - All on same line --}}
            <div class="flex items-center gap-2 mb-4 flex-wrap">
                {{-- Search --}}
                <form method="GET" action="{{ route('categories-services.index') }}" class="flex items-center gap-2">
                    {{-- Keep current selections --}}
                    @if($selectedCategoryId)
                        <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}">
                    @endif
                    @if($selectedLocationId)
                        <input type="hidden" name="location_id" value="{{ $selectedLocationId }}">
                    @endif
                    @if($selectedStatus)
                        <input type="hidden" name="status" value="{{ $selectedStatus }}">
                    @endif

                    <input type="text" name="q" value="{{ $q }}" placeholder="Search name or description"
                           class="border rounded-lg px-3 py-2 text-sm w-72"
                           autocomplete="off">
                    <button class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm transition-colors">
                        Search
                    </button>
                </form>

                {{-- Filter by Location (button + dropdown) --}}
                <div class="relative">
                    <button type="button" @click="openLoc=!openLoc; openStatus=false"
                            class="bg-gray-200 hover:bg-gray-300 px-3 py-2 rounded-lg text-sm flex items-center transition-colors">
                        Filter by Location
                        <i class="fa-solid fa-chevron-down ml-2 text-xs"></i>
                    </button>
                    <div x-show="openLoc" @click.outside="openLoc=false"
                         class="absolute z-10 mt-2 w-56 bg-white border rounded-lg shadow-lg p-2 max-h-80 overflow-auto">
                        <a href="{{ route('categories-services.index', [
                                // clear category when filtering by location (per your requirement)
                                'location_id' => null,
                                'status'      => $selectedStatus,
                                'q'           => $q,
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm">
                            All locations
                        </a>
                        @foreach($locations as $loc)
                            <a href="{{ route('categories-services.index', [
                                    'location_id' => $loc->id,
                                    // requirement: no category should be selected when filtering by location
                                    'status'      => $selectedStatus,
                                    'q'           => $q,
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
                        Filter by Status
                        <i class="fa-solid fa-chevron-down ml-2 text-xs"></i>
                    </button>
                    <div x-show="openStatus" @click.outside="openStatus=false"
                         class="absolute z-10 mt-2 w-56 bg-white border rounded-lg shadow-lg p-2">
                        <a href="{{ route('categories-services.index', [
                                'category_id' => $selectedCategoryId,
                                'location_id' => $selectedLocationId,
                                'q'           => $q,
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm">
                            All statuses
                        </a>
                        <a href="{{ route('categories-services.index', [
                                'category_id' => $selectedCategoryId,
                                'location_id' => $selectedLocationId,
                                'status'      => 'active',
                                'q'           => $q,
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm {{ $selectedStatus==='active' ? 'bg-lemon text-white hover:bg-lemon' : '' }}">
                            Active
                        </a>
                        <a href="{{ route('categories-services.index', [
                                'category_id' => $selectedCategoryId,
                                'location_id' => $selectedLocationId,
                                'status'      => 'inactive',
                                'q'           => $q,
                            ]) }}"
                           class="block px-3 py-2 rounded hover:bg-gray-100 text-sm {{ $selectedStatus==='inactive' ? 'bg-lemon text-white hover:bg-lemon' : '' }}">
                            Inactive
                        </a>
                    </div>
                </div>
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
                                    <a href="{{ route('services.show', $service) }}" class="text-blue-500 hover:text-blue-700">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <a href="{{ route('services.edit', $service) }}" class="text-yellow-500 hover:text-yellow-700">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <form action="{{ route('services.destroy', $service) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this service?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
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