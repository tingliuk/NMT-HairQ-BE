<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('role-permission.index') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Permission Management</h1>
                <p class="text-gray-600">Create, edit, and manage system permissions</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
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
                    <h3 class="text-lg font-semibold text-charcoal">System Permissions</h3>
                    <a href="{{ route('permission.create') }}" class="bg-lemon hover:bg-citrus text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-200">
                        <i class="fa-solid fa-plus mr-2"></i>Add New Permission
                    </a>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($permissions as $permission)
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="font-semibold text-charcoal">{{ str_replace('_', ' ', ucfirst($permission->name)) }}</h4>
                                <div class="flex space-x-2">
                                    <a href="{{ route('permission.edit', $permission) }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    @if(!in_array($permission->name, ['manage_admins', 'manage_barbers', 'manage_customers', 'view_users', 'view_dashboard', 'manage_roles_permissions', 'view_my_schedule', 'view_staff_schedules', 'manage_schedules', 'view_queues', 'manage_queues']))
                                        <form method="POST" action="{{ route('permission.destroy', $permission) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-800 transition-colors duration-200" onclick="return confirm('Are you sure you want to delete this permission?')">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">{{ $permission->roles->count() }}</span> roles using this permission
                                </p>
                                
                                @if($permission->roles->count() > 0)
                                    <div class="max-h-24 overflow-y-auto">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($permission->roles->take(3) as $role)
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    {{ ucfirst($role->name) }}
                                                </span>
                                            @endforeach
                                            @if($permission->roles->count() > 3)
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">
                                                    +{{ $permission->roles->count() - 3 }} more
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <p class="text-sm text-gray-500 italic">No roles assigned</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout> 