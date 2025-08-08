<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center space-x-4">
            <a href="{{ route('dashboard') }}" class="text-blueberry hover:text-citrus transition-colors duration-200">
                <i class="fa-solid fa-arrow-left mr-2"></i>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Role & Permission Management</h1>
                <p class="text-gray-600">Manage roles and permissions</p>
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

        <!-- User Overview -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-charcoal">User Overview</h3>
                    <div class="flex items-center space-x-2">
                        <form method="GET" action="{{ route('role-permission.index') }}" class="flex items-center space-x-2">
                            <div class="relative">
                                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search by name or email..." 
                                       class="w-64 px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-lemon focus:border-transparent text-charcoal placeholder-gray-400 transition-colors duration-200">
                            </div>
                            <button type="submit" class="bg-lemon hover:bg-citrus text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors duration-200">
                                Search
                            </button>
                            @if($search ?? false)
                                <a href="{{ route('role-permission.index') }}" class="text-gray-500 hover:text-gray-700 text-sm">
                                    Clear
                                </a>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Roles</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Permissions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody" class="bg-white divide-y divide-gray-200">
                        @foreach($users as $user)
                            <tr class="hover:bg-gray-50 transition-colors duration-200">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-lemon rounded-full flex items-center justify-center mr-3">
                                            <span class="text-white font-medium text-sm">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-charcoal">{{ $user->name }}</div>
                                            <div class="text-sm text-gray-600">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($user->roles as $role)
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                {{ ucfirst($role->name) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">
                                        {{ $user->permissions->count() }} direct permissions
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $user->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $user->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center space-x-2">
                                        <a href="{{ route('role-permission.user-roles') }}?user={{ $user->id }}" 
                                           class="inline-flex items-center px-3 py-2 border border-transparent text-xs font-medium rounded-md text-white bg-blueberry hover:bg-citrus focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blueberry transition-colors duration-200">
                                            <i class="fa-solid fa-users mr-1"></i>
                                            Edit Roles
                                        </a>
                                        <a href="{{ route('role-permission.user-permissions') }}?user={{ $user->id }}" 
                                           class="inline-flex items-center px-3 py-2 border border-transparent text-xs font-medium rounded-md text-white bg-apricot hover:bg-citrus focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-apricot transition-colors duration-200">
                                            <i class="fa-solid fa-key mr-1"></i>
                                            Edit Permissions
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout> 