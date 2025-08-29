<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('locations.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Edit Location: {{ $location->name }}</h1>
                <p class="text-gray-600">Update location information</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('locations.update', $location) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div>
                            <x-input-label for="name" :value="__('Name')" class="text-charcoal font-medium" />
                            <x-text-input id="name" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent" type="text" name="name" :value="old('name', $location->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Phone -->
                        <div>
                            <x-input-label for="phone" :value="__('Phone')" class="text-charcoal font-medium" />
                            <x-text-input id="phone" minlength="10" maxlength="10" placeholder="0423456789" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent" type="tel" name="phone" :value="old('phone', $location->phone)" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>

                        <!-- Email -->
                        <div>
                            <x-input-label for="email" :value="__('Email')" class="text-charcoal font-medium" />
                            <x-text-input id="email" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent" type="email" name="email" :value="old('email', $location->email)" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <!-- Business Status -->
                        <div>
                            <x-input-label for="status" :value="__('Business Status')" class="text-charcoal font-medium" />
                            <select id="status" name="status" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm">
                                <option value="active" {{ old('status', $location->status) === 'active' ? 'selected' : '' }}>Active (Operational)</option>
                                <option value="inactive" {{ old('status', $location->status) === 'inactive' ? 'selected' : '' }}>Inactive (Temporarily Closed)</option>
                                <option value="maintenance" {{ old('status', $location->status) === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-2" />
                        </div>

                        <!-- Address (Full Width) -->
                        <div class="md:col-span-2">
                            <x-input-label for="address" :value="__('Address')" class="text-charcoal font-medium" />
                            <textarea id="address" name="address" rows="3" class="block mt-1 w-full border-gray-300 focus:ring-2 focus:ring-lemon focus:border-transparent rounded-md shadow-sm">{{ old('address', $location->address) }}</textarea>
                            <x-input-error :messages="$errors->get('address')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Opening Hours -->
                    <div class="mt-8 pt-6 border-t border-gray-200">
                        <x-opening-hours-input :value="$location" />
                        
                        <!-- Validation errors for opening hours -->
                        @php
                            $openingHoursErrors = collect(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'])
                                ->flatMap(fn($day) => array_merge(
                                            $errors->get($day . '_open') ?? [],
                                            $errors->get($day . '_close') ?? []
                                    ))
                                ->toArray();
                        @endphp
                        
                        @if(!empty($openingHoursErrors))
                            <div class="mt-2">
                                @foreach($openingHoursErrors as $error)
                                    <p class="text-sm text-red-600">{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end mt-8 pt-6 border-t border-gray-200">
                        <a href="{{ route('locations.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 mr-3">
                            Cancel
                        </a>
                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                            Update Location
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
