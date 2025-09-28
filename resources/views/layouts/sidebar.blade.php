<aside class="bg-charcoal text-white w-64 min-h-screen flex flex-col">
    <div class="flex items-center justify-between h-24 px-4 py-8 border-b border-gray-300">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-lemon rounded-lg flex items-center justify-center">
                <span class="text-white font-bold text-sm">HQ</span>
            </div>
            <span class="text-xl font-bold text-white">HairQ</span>
        </a>

        @auth
        <div class="px-3 py-1 bg-blueberry text-gray-300 text-xs rounded-md font-medium">
            {{ Auth::user()->roles?->first()?->name ?? 'No Role' }}
        </div>
        @endauth
    </div>

    @auth
    <div class="px-4 py-6">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-blueberry rounded-full flex items-center justify-center">
                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-300 truncate">{{ Auth::user()->name }}</p>
                <p class="text-xs text-gray-400">{{ Auth::user()->email }}</p>
            </div>
        </div>
    </div>
    @endauth

    @auth
    <nav class="flex-1 mt-2">
        <ul class="space-y-2 px-4">
            @can('view_queues')
            <li>
                <a href="#" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-clock-rotate-left mr-3"></i>
                    {{ __('Queues') }}
                </a>
            </li>
            @endcan

            @canany(['view_my_schedule', 'view_staff_schedules', 'manage_schedules'])
            <li class="text-gray-300 hover:text-white transition-colors duration-200">
                <details class="group">
                    <summary class="flex items-center justify-between px-3 py-3 cursor-pointer">
                        <div class="flex items-center">
                            <i class="fa-solid fa-calendar-days mr-3"></i>
                            {{ __('Schedules') }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"></i>
                    </summary>
                    <ul class="ml-6 mt-2 space-y-1">
                        @can('view_my_schedule')
                        <li>
                            <a href="{{ route('my-schedule') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-user mr-3 text-xs"></i>
                                {{ __('My Schedule') }}
                            </a>
                        </li>
                        @endcan
                        @can('view_staff_schedules')
                        <li>
                            <a href="{{ route('schedule.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-users mr-3 text-xs"></i>
                                {{ __('Staff Schedules') }}
                            </a>
                        </li>
                        @endcan
                        @can('manage_schedules')
                        <li>
                            <a href="#" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-scissors mr-3 text-xs"></i>
                                {{ __('Managing Schedules') }}
                            </a>
                        </li>
                        @endcan
                    </ul>
                </details>
            </li>
            @endcan

            @can('view_dashboard')
            <li>
                <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200 {{ request()->routeIs('dashboard') ? 'bg-blueberry text-white' : '' }}">
                <i class="fa-solid fa-chart-line mr-3"></i>
                    {{ __('Dashboard') }}
                </a>
            </li>
            @endcan

            @can('view_reports')
            <li>
                <a href="#" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-chart-simple mr-3"></i>
                    {{ __('Reports') }}
                </a>
            </li>
            @endcan

            @can('view_notifications')
            <li>
                <a href="#" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-bell mr-3"></i>
                    {{ __('Notifications') }}
                </a>
            </li>
            @endcan

            @can('view_feedback')
            <li>
                <a href="#" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-comments mr-3"></i>
                    {{ __('Reviews') }}
                </a>
            </li>
            @endcan

            @canany(['manage_services', 'manage_categories', 'view_services', 'view_categories'])
            <li class="text-gray-300 hover:text-white transition-colors duration-200">
                <details class="group">
                    <summary class="flex items-center justify-between px-3 py-3 cursor-pointer">
                        <div class="flex items-center">
                            <i class="fa-solid fa-list mr-3"></i>
                            {{ __('Services & Categories') }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"></i>
                    </summary>
                    <ul class="ml-6 mt-2 space-y-1">
                        @can('view_services')
                        <li>
                            <a href="#" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-list mr-3 text-xs"></i>
                                {{ __('Services') }}
                            </a>
                        </li>
                        @endcan
                        @can('view_categories')
                        <li>
                            <a href="#" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-list mr-3 text-xs"></i>
                                {{ __('Categories') }}
                            </a>
                        </li>
                        @endcan
                    </ul>
                </details>
            </li>
            @endcan

            @can('view_locations')
            <li>
                <a href="{{ route('locations.index') }}" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-location-dot mr-3"></i>
                    {{ __('Locations') }}
                </a>
            </li>
            @endcan

            @canany(['manage_admins', 'manage_barbers', 'manage_customers', 'view_users'])
            <li class="text-gray-300 hover:text-white transition-colors duration-200">
                <details class="group">
                    <summary class="flex items-center justify-between px-3 py-3 cursor-pointer">
                        <div class="flex items-center">
                            <i class="fa-solid fa-users mr-3"></i>
                            {{ __('Users') }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"></i>
                    </summary>
                    <ul class="ml-6 mt-2 space-y-1">
                        @can('manage_admins')
                        <li>
                            <a href="{{ route('admins.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-user-shield mr-3 text-xs"></i>
                                {{ __('Admins') }}
                            </a>
                        </li>
                        @endcan
                        @can('manage_barbers')
                        <li>
                            <a href="{{ route('barbers.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-scissors mr-3 text-xs"></i>
                                {{ __('Barbers') }}
                            </a>
                        </li>
                        @endcan
                        @can('manage_customers')
                        <li>
                            <a href="#" class="flex items-center px-3 py-2 text-gray-400 hover:text-white">
                                <i class="fa-solid fa-people-group mr-3 text-xs"></i>
                                {{ __('Customers') }}
                            </a>
                        </li>
                        @endcan
                    </ul>
                </details>
            </li>
            @endcan

            @can('manage_roles_permissions')
            <li class="text-gray-300 hover:text-white transition-colors duration-200">
                <details class="group">
                    <summary class="flex items-center justify-between px-3 py-3 cursor-pointer">
                        <div class="flex items-center">
                            <i class="fa-solid fa-user-tie mr-3"></i>
                            {{ __('Roles & Permissions') }}
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"></i>
                    </summary>
                    <ul class="ml-6 mt-2 space-y-1">
                        <li>
                            <a href="{{ route('role-permission.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white {{ request()->routeIs('role-permission.index') ? 'text-white' : '' }}">
                                <i class="fa-solid fa-chart-pie mr-3 text-xs"></i>
                                {{ __('Overview') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('role.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white {{ request()->routeIs('role.*') ? 'text-white' : '' }}">
                                <i class="fa-solid fa-users mr-3 text-xs"></i>
                                {{ __('Roles') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('permission.index') }}" class="flex items-center px-3 py-2 text-gray-400 hover:text-white {{ request()->routeIs('permission.*') ? 'text-white' : '' }}">
                                <i class="fa-solid fa-key mr-3 text-xs"></i>
                                {{ __('Permissions') }}
                            </a>
                        </li>
                    </ul>
                </details>
            </li>
            @endcan

            <div class="border border-white border-solid mt-2"></div>

            @can('edit_profile')
            <li>
                <a href="{{ route('profile.edit') }}" class="flex items-center px-3 py-3 text-gray-300 hover:text-white transition-colors duration-200 {{ request()->routeIs('profile.edit') ? 'bg-blueberry text-white' : '' }}">
                <i class="fa-solid fa-id-badge mr-3"></i>
                    {{ __('My Profile') }}
                </a>
            </li>
            @endcan

            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center px-3 py-3 text-gray-300 hover:text-white hover:bg-red-600 transition-colors duration-200">
                    <i class="fa-solid fa-arrow-right-from-bracket mr-3"></i>
                        {{ __('Log Out') }}
                    </button>
                </form>
            </li>
        </ul>
    </nav>
    @endauth
</aside>
