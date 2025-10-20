<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-authenticated" content="{{ auth()->check() ? 'true' : 'false' }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans bg-gradient-to-br from-gray-50 via-white to-yellow-50 text-gray-900 antialiased min-h-screen flex flex-col">

<!-- Header -->
<header class="bg-gradient-to-r from-black via-gray-900 to-black shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">

            <!-- Logo -->
            <a href="{{ route('customer-booking.index') }}" class="flex items-center space-x-3 group">
                <div class="w-12 h-12 bg-lemon rounded-full flex items-center justify-center shadow-lg group-hover:scale-105 transition-transform">
                    <span class="text-black font-extrabold text-lg">HQ</span>
                </div>
                <span class="text-2xl font-extrabold tracking-wide text-white group-hover:text-lemon transition-colors">HairQ</span>
            </a>

            <!-- Navigation -->
            <nav class="hidden md:flex items-center space-x-10">
                <a href="{{ route('customer-booking.index') }}"
                   class="relative text-white font-medium tracking-wide hover:text-lemon transition-colors">
                    Dashboard
                    <span class="absolute left-0 -bottom-1 h-0.5 w-0 bg-lemon transition-all duration-300 group-hover:w-full"></span>
                </a>
                <a href="{{ route('customer-booking.index') }}"
                   class="relative text-white font-medium tracking-wide hover:text-lemon transition-colors">
                    Bookings
                    <span class="absolute left-0 -bottom-1 h-0.5 w-0 bg-lemon transition-all duration-300 group-hover:w-full"></span>
                </a>
                <a href="{{ route('customer-booking.index') }}"
                   class="px-4 py-2 bg-lemon text-black font-semibold rounded-full shadow-md hover:shadow-lg hover:scale-105 transition">
                    Book Now
                </a>
            </nav>

            <!-- User Dropdown or Guest Links -->
            <div class="relative">
                @auth
                    <!-- User Dropdown -->
                    <div x-data="{ open: false }" class="relative">
                        <button @click="open = !open"
                                class="flex items-center space-x-2 text-white font-medium hover:text-lemon transition-colors">
                            {{ Auth::user()->name }}
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" @click.away="open = false"
                             class="absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-lg overflow-hidden z-50">
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-3 text-gray-700 hover:bg-gray-100 transition">Profile</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                        class="w-full text-left px-4 py-3 text-gray-700 hover:bg-gray-100 transition">Log Out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <!-- Guest Links -->
                    <div class="flex items-center space-x-4">
                        <a href="{{ route('register') }}"
                           class="bg-lemon text-black font-semibold px-6 py-2 rounded-full shadow-md hover:shadow-lg hover:scale-105 transition-transform duration-200">
                            Get Started
                        </a>
                        <a href="{{ route('login') }}"
                           class="bg-transparent border-2 border-lemon text-white font-semibold px-6 py-2 rounded-full hover:bg-lemon hover:text-black hover:shadow-md transition-all duration-200">
                            Sign In
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</header>

<!-- Page Content -->
<main class="px-4 sm:px-6 lg:px-8 py-10">
    {{ $slot }}
</main>

<!-- Footer -->
@include('layouts.customers-footer')
@stack('scripts')
</body>
</html>
