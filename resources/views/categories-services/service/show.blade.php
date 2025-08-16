<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('categories-services.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Services Information</h1>
                <p class="text-gray-600">View service details</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-charcoal">Service Details</h3>
                <div class="flex items-center space-x-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $service->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ ucfirst($service->status) }}
                    </span>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Service Name -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Service Name:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900 font-medium">{{ $service->name }}</p>
                        </div>
                    </div>

                    <!-- Duration -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Duration:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900">{{ $service->duration_minutes }} mins</p>
                        </div>
                    </div>

                    <!-- Category -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Category:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <div class="flex items-center space-x-2">
                                @if($service->category)
                                    <div class="w-4 h-4 rounded" style="background-color: {{ $service->category->color ?? '#F59E0B' }}";></div>
                                    <p class="text-gray-900">{{ $service->category->name }}</p>
                                @else
                                    <p class="text-gray-500">No category assigned</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Price -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Price:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900 font-semibold text-lg">${{ number_format($service->price, 2) }}</p>
                        </div>
                    </div>

                    <!-- Location -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Location:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900">
                                @if($service->locations->count())
                                    {{ $service->locations->pluck('name')->join(', ') }}
                                @else
                                    Not specified
                                @endif
                            </p>
                        </div>
                    </div>

                    <!-- Barber -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Barber:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <p class="text-gray-900">
                                @if($service->barbers->count())
                                    {{ $service->barbers->pluck('name')->join(', ') }}
                                @else
                                    Any available barber
                                @endif
                            </p>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-charcoal mb-2">Status:</label>
                        <div class="p-3 bg-gray-50 rounded-md border">
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 rounded-full {{ $service->status === 'active' ? 'bg-green-500' : 'bg-red-500' }}"></div>
                                <p class="text-gray-900">{{ ucfirst($service->status) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-charcoal mb-2">Description:</label>
                        <div class="p-3 bg-gray-50 rounded-md border min-h-[80px]">
                            <p class="text-gray-900">{{ $service->description ?: 'No description provided' }}</p>
                        </div>
                    </div>

                    <!-- Created/Updated Info -->
                    <div class="md:col-span-2">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-500">
                            <div>
                                <span class="font-medium">Created:</span> {{ $service->created_at->format('M d, Y \a\t g:i A') }}
                            </div>
                            <div>
                                <span class="font-medium">Last Updated:</span> {{ $service->updated_at->format('M d, Y \a\t g:i A') }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200 space-x-3">
                    <a href="{{ route('categories-services.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        Back to service overview
                    </a>
                    <a href="{{ route('services.edit', $service) }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                        Edit
                    </a>
                    <form action="{{ route('services.destroy', $service) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this service? This action cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>