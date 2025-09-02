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
                            <x-input-label for="name" :value="__('Service Name')" class="text-charcoal font-medium" />
                            <x-text-input id="name" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent"
                                type="text" name="name"
                                :value="old('name', $service->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Duration -->
                        <div>
                            <x-input-label for="duration_minutes" :value="__('Duration')" class="text-charcoal font-medium" />
                            <div class="flex items-center space-x-2 mt-1">
                                <x-text-input id="duration_minutes" class="flex-1 border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent"
                                    type="number" name="duration_minutes"
                                    :value="old('duration_minutes', $service->duration_minutes)"
                                    required min="0" step="5" />
                                <span class="text-gray-500 text-sm">mins</span>
                            </div>
                            <x-input-error :messages="$errors->get('duration_minutes')" class="mt-2" />
                        </div>

                        <!-- Category -->
                        <div>
                            <x-input-label for="category_id" :value="__('Category')" class="text-charcoal font-medium" />
                            <select id="category_id" name="category_id" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm" required>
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
                            <x-input-label for="price" :value="__('Price')" class="text-charcoal font-medium" />
                            <div class="flex items-center space-x-2 mt-1">
                                <span class="text-gray-500 text-sm">$</span>
                                <x-text-input id="price" class="flex-1 border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent"
                                    type="number" name="price"
                                    :value="old('price', $service->price)"
                                    required min="0" step="0.01" />
                            </div>
                            <x-input-error :messages="$errors->get('price')" class="mt-2" />
                        </div>

                        <!-- Location -->
                        <div class="md:col-span-1">
                            <x-input-label for="locations" :value="__('Locations')" class="text-charcoal font-medium" />
                            
                            <!-- Select All checkbox -->
                            <div class="mt-2 mb-2">
                                <label class="flex items-center">
                                    <input type="checkbox" id="select-all-locations" class="rounded border-gray-300 text-lemon focus:ring-lemon">
                                    <span class="ml-2 text-sm text-gray-700 font-medium">Select All Locations</span>
                                </label>
                            </div>
                            
                            <select id="locations" name="locations[]" multiple
                                    class="block mt-1 w-full h-36 border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm">
                                @foreach($locations as $location)
                                    <option value="{{ $location->id }}"
                                        @if(collect(old('locations', $service->locations->pluck('id')->toArray()))->contains($location->id)) selected @endif>
                                        {{ $location->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Hold Ctrl to select multiple locations</p>
                            <x-input-error :messages="$errors->get('locations')" class="mt-2" />
                        </div>
                        
                        <!-- Description -->
                        <div class="md:col-span-1">
                            <x-input-label for="description" :value="__('Description')" class="text-charcoal font-medium mt-8" />
                            <textarea id="description" name="description" rows="5" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm" placeholder="Brief description of the service (optional)">{{ old('description', $service->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <!-- Status -->
                        <div class="md:col-span-2">
                            <x-input-label for="status" :value="__('Status')" class="text-charcoal font-medium" />
                            <select id="status" name="status" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm">
                                <option value="active" {{ old('status', $service->status) === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $service->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200">
                        <a href="{{ route('categories-services.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 mr-3">
                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Back to service overview
                        </a>
                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select-all-locations');
    const locationsSelect = document.getElementById('locations');
    
    // Check if "Select All" should be checked on page load
    const allOptions = locationsSelect.querySelectorAll('option');
    const selectedOptions = locationsSelect.querySelectorAll('option:checked');
    selectAllCheckbox.checked = allOptions.length === selectedOptions.length && allOptions.length > 0;
    
    selectAllCheckbox.addEventListener('change', function() {
        const options = locationsSelect.querySelectorAll('option');
        options.forEach(option => {
            option.selected = this.checked;
        });
    });
    
    // Update "Select All" checkbox when individual options change
    locationsSelect.addEventListener('change', function() {
        const allOptions = this.querySelectorAll('option');
        const selectedOptions = this.querySelectorAll('option:checked');
        selectAllCheckbox.checked = allOptions.length === selectedOptions.length && allOptions.length > 0;
    });
});
</script>