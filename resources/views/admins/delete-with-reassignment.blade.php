<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admins.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Delete Admin with Location Reassignment</h1>
                <p class="text-gray-600">Reassign locations before deleting admin: {{ $admin->name }}</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-4xl">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Location Reassignment Required</h3>
            </div>
            <div class="p-6">

                <!-- Error Messages -->
                @if($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fa-solid fa-exclamation-circle text-red-600 mr-3"></i>
                            <div>
                                <p class="text-sm text-red-700 mt-1">
                                  {{ $errors->first() }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Warning Messages -->
                @if(session('warning'))
                    <div class="mb-6 p-4 bg-orange-50 border border-orange-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fa-solid fa-exclamation-triangle text-orange-600 mr-3"></i>
                            <div>
                                <h4 class="text-sm font-medium text-orange-800">Warning</h4>
                                <p class="text-sm text-orange-700 mt-1">{{ session('warning') }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                <form action="{{ route('admins.destroy', $admin) }}" method="POST" class="space-y-6" id="reassignmentForm">
                    @csrf
                    @method('DELETE')

                    <!-- Location Reassignments -->
                    <div class="space-y-4">                 
                        @foreach($adminLocations as $location)
                            <div class="border border-gray-200 rounded-lg p-4">
                                <div class="flex flex-col items-start mb-3">
                                    <div>
                                        <h5 class="font-medium text-gray-900">{{ $location->name }}</h5>
                                        <p class="text-sm text-gray-500">{{ $location->address ?? 'No address' }}</p>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="py-1 text-xs font-medium rounded-full 
                                            {{ $location->barbers_count > 3 ? 'bg-red-100 text-red-800' : 
                                                ($location->barbers_count > 1 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') }}">
                                            {{ $location->barbers_count }} Barber{{ $location->barbers_count !== 1 ? 's' : '' }}
                                        </span>
                                        <span class="text-xs text-gray-500">{{ $location->status }}</span>
                                    </div>
                                </div>
                                
                                <div class="space-y-2">
                                    <label for="reassignment_{{ $location->id }}" class="block text-sm font-medium text-gray-700">
                                        Reassign to Admin *
                                    </label>
                                    <select name="reassignments[{{ $location->id }}]" 
                                            id="reassignment_{{ $location->id }}" 
                                            required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-lemon focus:border-transparent @error('reassignments.' . $location->id) border-red-500 @enderror">
                                        <option value="">Select Admin to Reassign</option>
                                        @foreach($availableAdmins as $availableAdmin)
                                            <option value="{{ $availableAdmin->id }}" 
                                                    {{ old('reassignments.' . $location->id) == $availableAdmin->id ? 'selected' : '' }}>
                                                {{ $availableAdmin->name }} 
                                                ({{ ucfirst($availableAdmin->roles->first()?->name ?? 'No Role') }})
                                                - {{ $availableAdmin->locations->count() }} location(s)
                                            </option>
                                        @endforeach
                                    </select>
                                    
                                    @error('reassignments.' . $location->id)
                                        <p class="text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                    
                                    @if($availableAdmins->count() === 0)
                                        <p class="text-sm text-red-600">
                                            No other admins available for reassignment. 
                                            You must create another admin first.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
            
                    <!-- Action Buttons -->
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('admins.index') }}" 
                           class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition-colors duration-200">
                            Cancel
                        </a>
                        
                        @if($availableAdmins->count() > 0)
                            <div class="flex items-center space-x-3">
                                <div class="text-sm text-gray-600">
                                    <input type="checkbox" name="confirm_deletion" required class="mr-2">
                                    <label for="confirmDeletion">I understand this action cannot be undone</label>
                                </div>
                                <button type="submit" 
                                        class="px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors duration-200">
                                    Delete Admin & Reassign Locations
                                </button>
                            </div>
                        @else
                            <button type="button" 
                                    disabled
                                    class="px-6 py-2 bg-gray-400 text-gray-600 rounded-md cursor-not-allowed">
                                No Admins Available for Reassignment
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>