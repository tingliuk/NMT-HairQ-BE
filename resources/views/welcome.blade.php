<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>HairQ - Barber Admin Portal</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-beige min-h-screen flex flex-col">
        <!-- Header Navigation -->
        <header class="bg-charcoal shadow-lg border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-20">
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 p-2 bg-lemon rounded-lg flex items-center justify-center shadow-md">
                            <span class="text-white font-bold text-xl">HQ</span>
                        </div>
                        <div>
                            <span class="text-3xl font-bold text-white">HairQ</span>
                            <p class="text-sm text-gray-400 -mt-1">Barber Admin Portal</p>
                        </div>
                    </div>
                    
                    <nav class="flex items-center space-x-6">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-semibold transition-all duration-200 shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                                <div class="flex items-center space-x-2">
                                    Dashboard
                                </div>
                            </a>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-apricot text-white hover:text-lemon transition-colors duration-200 font-medium px-4 py-2 rounded-lg hover:bg-gray-50">  
                                Log Out
                                </button>
                            </form>
                        @else
                            <a href="{{ route('register') }}" class="bg-lemon hover:bg-citrus text-white px-6 py-3 rounded-lg font-semibold transition-all duration-200 shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                                <div class="flex items-center space-x-2">
                                  Get Started
                                </div>
                            </a>                 
                            <a href="{{ route('login') }}" class="bg-apricot text-white hover:text-lemon transition-colors duration-200 font-medium px-4 py-2 rounded-lg hover:bg-gray-50">  
                            Sign In
                            </a>
                        @endauth
                    </nav>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 flex items-center justify-center">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 w-full">
                <div class="text-center">
                    <h1 class="text-5xl md:text-6xl font-bold text-charcoal mb-6">
                        Welcome to the Barber Admin Portal
                    </h1>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-8">
                        Streamline your barbershop operations with our comprehensive management system.   
                    </p>
                    <p class="text-xl text-gray-600 max-w-3xl mx-auto mb-8">Manage appointments, track customers, and grow your business with ease.</p>
                </div>
            </div>
        </main>

        <!-- Footer -->
        @include('layouts.footer')
    </body>
</html>
