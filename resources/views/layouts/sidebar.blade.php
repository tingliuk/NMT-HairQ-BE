<aside class="bg-charcoal text-white w-64 min-h-screen flex flex-col">
    <div class="flex items-center justify-between h-24 px-4 py-8 border-b border-gray-300">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-lemon rounded-lg flex items-center justify-center">
                <span class="text-white font-bold text-sm">HQ</span>
            </div>
            <span class="text-xl font-bold text-white">HairQ</span>
        </a>

        <div class="px-3 py-1 bg-blueberry text-gray-300 text-xs rounded-md font-medium">
            {{ Auth::user()->role }}    
        </div>
    </div>

    <!-- User Info Section -->
    <div class="bg-indigo px-4 py-6">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-blueberry rounded-full flex items-center justify-center">
                <i class="fa-solid fa-user text-white text-sm"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-300 truncate">{{ Auth::user()->name }}</p>
                <p class="text-xs text-gray-400">{{ Auth::user()->email }}</p>
            </div>
        </div>
    </div>

    <nav class="flex-1 mt-2">
        <ul class="space-y-2 px-4">
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-calendar-days mr-3"></i>
                    {{ __('My Schedule') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-clock-rotate-left mr-3"></i>
                    {{ __('Queues') }}
                </a>
            </li>

            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-people-group mr-3"></i>
                    {{ __('Customers') }}
                </a>
            </li>

            {{-- Admin sections --}}
            @if(Auth::user()->isAdmin() || Auth::user()->isSuperAdmin())
            <li>
                <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200 {{ request()->routeIs('dashboard') ? 'bg-blueberry text-white' : '' }}">
                <i class="fa-solid fa-chart-line mr-3"></i>
                    {{ __('Dashboard') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-scissors mr-3"></i>
                    {{ __('Barbers & Schedules') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-list mr-3"></i>
                    {{ __('Services & Categories') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-chart-simple mr-3"></i>
                    {{ __('Reports') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-bell mr-3"></i>
                    {{ __('Notifications') }}
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fa-solid fa-comments mr-3"></i>
                    {{ __('Customer Feedback') }}
                </a>
            </li>
            @endif
            
            {{-- Super admin only sections --}}
            @can('manageAdmins')
            <div class="border border-white border-dashed mt-2"></div>
            <li class="pt-4 border-t border-gray-700">
                <a href="{{ route('admin.index') }}" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white hover:bg-blueberry transition-colors duration-200 {{ request()->routeIs('admin.*') ? 'bg-blueberry text-white' : '' }}">
                <i class="fa-solid fa-lock mr-3"></i>
                    {{ __('Admin Management') }}
                </a>
            </li>
            @endcan

            <div class="border border-white border-dashed mt-2"></div>

            <li>
                <a href="{{ route('profile.edit') }}" class="flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white transition-colors duration-200 {{ request()->routeIs('profile.edit') ? 'bg-blueberry text-white' : '' }}">
                <i class="fa-solid fa-id-badge mr-3"></i>
                    {{ __('My Profile') }}
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center px-3 py-3 rounded-lg text-gray-300 hover:text-white hover:bg-red-600 transition-colors duration-200">
                    <i class="fa-solid fa-arrow-right-from-bracket mr-3"></i>
                        {{ __('Log Out') }}
                    </button>
                </form>
            </li>
        </ul>
    </nav>
</aside> 