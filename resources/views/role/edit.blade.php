<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('role.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Edit Role</h1>
                <p class="text-gray-600">Update role name and permissions</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-2xl">
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="p-6">
                <form method="POST" action="{{ route('role.update', $role) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Role Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-charcoal mb-2">Role Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $role->name) }}" required autofocus 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                        @error('name')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Permissions -->
                    <div>
                        <label class="block text-sm font-medium text-charcoal mb-2">Permissions</label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-64 overflow-y-auto border border-gray-300 rounded-lg p-4">
                            @foreach($permissions as $permission)
                                <label class="flex items-center space-x-3">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" 
                                           {{ in_array($permission->id, old('permissions', $role->permissions->pluck('id')->toArray())) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-lemon focus:ring-lemon">
                                    <div>
                                        <span class="text-sm font-medium text-charcoal">{{ str_replace('_', ' ', ucfirst($permission->name)) }}</span>
                                        <div class="text-xs text-gray-500">{{ $permission->guard_name }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('permissions')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('role.index') }}" class="text-gray-500 hover:text-gray-900 transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-arrow-left mr-2"></i>
                            Back to Roles
                        </a>

                        <button type="submit" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                            <i class="fa-solid fa-save mr-2"></i>
                            Update Role
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout> 