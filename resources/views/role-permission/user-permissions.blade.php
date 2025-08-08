<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('role-permission.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Manage User Permissions</h1>
                <p class="text-gray-600">Assign direct permissions to the selected user (overrides role permissions)</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 bg-apricot rounded-full flex items-center justify-center">
                            <span class="text-white font-medium text-lg">{{ strtoupper(substr($selectedUser->name, 0, 2)) }}</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-charcoal">Editing Permissions for: {{ $selectedUser->name }}</h3>
                            <p class="text-sm text-gray-600">{{ $selectedUser->email }}</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ route('role-permission.update-user-permissions', $selectedUser) }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-96 overflow-y-auto">
                        @foreach($permissions as $permission)
                            <label class="flex items-center space-x-3 p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors duration-200">
                                <input type="checkbox" 
                                   name="permissions[]" 
                                   value="{{ $permission->id }}" 
                                   {{ ($directPermissions && $directPermissions->contains($permission->id)) ? 'checked' : '' }}
                                   class="rounded border-gray-300 text-apricot focus:ring-apricot">
                                <div class="flex-1">
                                    <div class="text-sm font-medium text-charcoal">{{ str_replace('_', ' ', ucfirst($permission->name)) }}</div>
                                    <div class="text-xs text-gray-500">{{ $permission->guard_name }}</div>
                                    @if($directPermissions && $directPermissions->contains($permission->id))
                                        <div class="text-xs text-green-600">✓ Currently assigned</div>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                    
                    <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                        <a href="{{ route('role-permission.index') }}" class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                            <i class="fa-solid fa-arrow-left mr-1"></i>Back to Overview
                        </a>
                        <button type="submit" class="bg-apricot hover:bg-citrus text-white px-6 py-2 rounded-lg font-medium transition-colors duration-200">
                            <i class="fa-solid fa-save mr-2"></i>Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout> 