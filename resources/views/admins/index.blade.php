<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-charcoal mb-2">Admin Management</h1>
                <p class="text-gray-600">Manage system administrators</p>
            </div>
            <a href="{{ route('admins.create') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center space-x-2">
                <i class="fa-solid fa-plus mr-2"></i>
                Add New Admin
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                    <i class="fa-solid fa-circle-check w-5 h-5 mr-2 text-green-500"></i>
                    {{ session('success') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-green-700 hover:text-green-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg relative">
                <div class="flex items-center">
                <i class="fa-solid fa-circle-info w-5 h-5 mr-2 text-blue-500"></i>
                    {{ session('error') }}
                </div>
                <button type="button" @click="show = false" class="absolute top-3 right-3 text-red-700 hover:text-red-900">
                    <i class="fa-solid fa-xmark w-5 h-5 text-gray-600"></i>
                </button>
            </div>
        @endif

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Admins</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $admins->count() }}</p>
                    </div>
                    <div class="w-12 h-12 bg-blueberry rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-people-line text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Active Admins</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $admins->where('status', true)->count() }}</p>
                    </div>
                    <div class="w-12 h-12 bg-citrus rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-white"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Super Admins</p>
                        <p class="text-3xl font-bold text-charcoal">{{ $admins->filter(function($admin) { return $admin->hasRole('super admin'); })->count() }}</p>
                    </div>
                    <div class="w-12 h-12 bg-apricot rounded-lg flex items-center justify-center">
                        <i class="fa-solid fa-lock text-white"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Table -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-charcoal">Admin Users</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Role</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Managed Locations</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Created At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-charcoal uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($admins as $admin)
                            <tr class="hover:bg-gray-50 transition-colors duration-200">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-lemon rounded-full flex items-center justify-center mr-3">
                                            <span class="text-white font-medium text-sm">{{ strtoupper(substr($admin->name, 0, 2)) }}</span>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-charcoal">{{ $admin->name }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">{{ $admin->email }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $admin->hasRole('super admin') ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                        {{ ucfirst($admin->roles->first()?->name ?? 'No Role') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($admin->locations->count() > 0)
                                        <div class="space-y-1">
                                            @foreach($admin->locations as $location)
                                                <span class="px-2 py-1 inline-flex text-xs font-medium rounded-full bg-gray-100 text-gray-800">
                                                    {{ $location->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-500">No locations assigned</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $admin->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $admin->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $admin->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex items-center space-x-3">
                                        <a href="{{ route('admins.edit', $admin) }}" class="text-lemon hover:text-citrus transition-colors duration-200">
                                            <i class="fa-solid fa-pen-to-square text-lemon"></i>
                                        </a>
                                        @if(auth()->user()->hasRole('super admin'))
                                            <a href="{{ route('admins.delete-with-reassignment', $admin) }}" 
                                               class="text-red-600 hover:text-red-800 transition-colors duration-200">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        @endif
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