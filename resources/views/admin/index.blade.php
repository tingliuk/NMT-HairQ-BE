<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl leading-tight" style="color: #524f48;">
            {{ __('Admin Management') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-semibold" style="color: #524f48;">Admin Users</h3>
                        <a href="{{ route('admin.create') }}" class="px-4 py-2" style="background-color: #c79408; color: white; border-radius: 0.375rem; transition: background-color 0.2s;" onmouseover="this.style.backgroundColor='#f2e2b6';this.style.color='#524f48';" onmouseout="this.style.backgroundColor='#c79408';this.style.color='white';">
                            Add New Admin
                        </a>
                    </div>

                    @if(session('success'))
                        <div x-data="{ show: true }" x-show="show" class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded relative">
                            {{ session('success') }}
                            <button type="button" @click="show = false" class="absolute top-2 right-2 text-green-700 hover:text-green-900 text-xl font-bold leading-none focus:outline-none">&times;</button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div x-data="{ show: true }" x-show="show" class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded relative">
                            {{ session('error') }}
                            <button type="button" @click="show = false" class="absolute top-2 right-2 text-red-700 hover:text-red-900 text-xl font-bold leading-none focus:outline-none">&times;</button>
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Role</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Created At</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider" style="color: #524f48;">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($admins as $admin)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium" style="color: #524f48;">{{ $admin->name }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm" style="color: #524f48;">{{ $admin->email }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                {{ $admin->role === 'super admin' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                                {{ ucfirst($admin->role) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                {{ $admin->status ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                {{ $admin->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm" style="color: #524f48;">
                                            {{ $admin->created_at->format('M d, Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <div class="flex space-x-2">
                                                <a href="{{ route('admin.edit', $admin) }}" style="color: #c79408;" onmouseover="this.style.color='#f2e2b6';" onmouseout="this.style.color='#c79408';">Edit</a>
                                                @if($admin->id !== auth()->id())
                                                    <form method="POST" action="{{ route('admin.toggle-status', $admin) }}" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" style="color: #c79408;" onmouseover="this.style.color='#f2e2b6';" onmouseout="this.style.color='#c79408';">
                                                            {{ $admin->status ? 'Deactivate' : 'Activate' }}
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.destroy', $admin) }}" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" style="color: #c79408;" onmouseover="this.style.color='#f2e2b6';" onmouseout="this.style.color='#c79408';" onclick="return confirm('Are you sure you want to delete this admin?')">
                                                            Delete
                                                        </button>
                                                    </form>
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
        </div>
    </div>
</x-app-layout> 