<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('admins.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Edit Admin</h1>
                <p class="text-gray-600">Update admin user information</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-2xl">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Admin Information</h3>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('admins.update', $admin) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-charcoal mb-2">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $admin->name) }}" required autofocus 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email Address -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-charcoal mb-2">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $admin->email) }}" required 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        @error('email')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Role -->
                    <div>
                        <label for="role" class="block text-sm font-medium text-charcoal mb-2">Role</label>
                        <select id="role" name="role" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal bg-white transition-colors duration-200">
                            <option value="">Select Role</option>
                            <option value="admin" {{ old('role', $admin->roles->first()?->name) === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="super admin" {{ old('role', $admin->roles->first()?->name) === 'super admin' ? 'selected' : '' }}>Super Admin</option>
                        </select>
                        @error('role')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-charcoal mb-2">Status</label>
                        <select id="status" name="status" required 
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal bg-white transition-colors duration-200">
                            <option value="1" {{ old('status', $admin->status) == 1 ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('status', $admin->status) == 0 ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('status')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Location Assignment -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal">Manage Locations</label>         
                        <p class="text-xs text-gray-500">* Select one or more locations for this admin to manage</p>
                        <div class="space-y-2 max-h-40 overflow-y-auto border border-gray-200 rounded-lg p-3">
                            @if($locations->count() > 0)
                                @foreach($locations as $location)
                                    <label class="flex items-center space-x-2 cursor-pointer">
                                        <input type="checkbox" name="location_ids[]" value="{{ $location->id }}" 
                                               class="rounded border-gray-300 text-lemon focus:ring-lemon"
                                               {{ in_array($location->id, old('location_ids', $assignedLocationIds)) ? 'checked' : '' }}>
                                        <span class="text-sm text-charcoal">
                                            {{ $location->name }}
                                        </span>
                                    </label>
                                @endforeach
                            @else
                                <p class="text-sm text-gray-500 italic">No active locations available for assignment</p>
                            @endif
                        </div>
                        @error('location_ids')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-sm font-medium text-charcoal mb-2">Password (leave blank to keep current)</label>
                        <input id="password" type="password" name="password" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        @error('password')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-charcoal mb-2">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        @error('password_confirmation')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('admins.index') }}" class="text-gray-500 hover:text-gray-900 transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Back to Admin List
                        </a>

                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-check mr-2"></i>
                            Update Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout> 