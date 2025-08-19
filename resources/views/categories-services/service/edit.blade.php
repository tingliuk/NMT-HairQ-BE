<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('categories-services.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Edit Service</h1>
                <p class="text-gray-600">Update details for this service</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Service Information</h3>
            </div>
            <div class="p-6">
                <form action="{{ route('services.update', $service->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Service Name -->
                        <div>
                            <x-input-label for="name" :value="__('Service Name')" />
                            <x-text-input id="name" class="block mt-1 w-full"
                                type="text" name="name"
                                :value="old('name', $service->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Duration -->
                        <div>
                            <x-input-label for="duration_minutes" :value="__('Duration')" />
                            <div class="flex items-center space-x-2 mt-1">
                                <x-text-input id="duration_minutes" class="flex-1"
                                    type="number" name="duration_minutes"
                                    :value="old('duration_minutes', $service->duration_minutes)"
                                    required min="0" step="5" />
                                <span class="text-gray-500 text-sm">mins</span>
                            </div>
                            <x-input-error :messages="$errors->get('duration_minutes')" class="mt-2" />
                        </div>

                        <!-- Category -->
                        <div>
                            <x-input-label for="category_id" :value="__('Category')" />
                            <select id="category_id" name="category_id" class="block mt-1 w-full rounded-md">
                                <option value="">Select a category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ old('category_id', $service->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                        </div>

                        <!-- Price -->
                        <div>
                            <x-input-label for="price" :value="__('Price')" />
                            <div class="flex items-center space-x-2 mt-1">
                                <span class="text-gray-500 text-sm">$</span>
                                <x-text-input id="price" class="flex-1"
                                    type="number" name="price"
                                    :value="old('price', $service->price)"
                                    required min="0" step="0.01" />
                            </div>
                            <x-input-error :messages="$errors->get('price')" class="mt-2" />
                        </div>

                        <!-- Location -->
                        <div>
                            <x-input-label for="locations" :value="__('Locations')" />
                            <select id="locations" name="locations[]" multiple class="block mt-1 w-full h-36 rounded-md">
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}"
                                        {{ in_array($location->id, old('locations', $service->locations->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('locations')" class="mt-2" />
                        </div>

                        <!-- Barber -->
                        <div>
                            <x-input-label for="barbers" :value="__('Barbers')" />
                            <select id="barbers" name="barbers[]" multiple class="block mt-1 w-full h-36 rounded-md">
                                @foreach($barbers as $barber)
                                    <option value="{{ $barber->id }}"
                                        {{ in_array($barber->id, old('barbers', $service->barbers->pluck('id')->toArray())) ? 'selected' : '' }}>
                                        {{ $barber->user->name ?? 'Unknown Barber' }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('barbers')" class="mt-2" />
                        </div>

                        <!-- Status -->
                        <div class="md:col-span-2">
                            <x-input-label for="status" :value="__('Status')" />
                            <select id="status" name="status" class="block mt-1 w-full rounded-md">
                                <option value="active" {{ old('status', $service->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $service->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                        

                        <!-- Description -->
                        <div class="md:col-span-2">
                            <x-input-label for="description" :value="__('Description')" />
                            <textarea id="description" name="description" rows="3" class="block mt-1 w-full rounded-md">{{ old('description', $service->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end mt-8 pt-6 border-t">
                        <a href="{{ route('categories-services.index') }}" class="bg-gray-500 text-white px-6 py-3 rounded-lg mr-3">
                            <i class="fa-solid fa-arrow-left mr-2"></i> Cancel
                        </a>
                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg">
                            <i class="fa-solid fa-save mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
