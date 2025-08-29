<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- Named slot for per-page head tags (CDNs, extra meta, etc.) --}}
        {{ $head ?? '' }}
    </head>
    <body class="font-sans subpixel-antialiased bg-beige">
        <div class="min-h-screen flex">
            @include('layouts.sidebar')
            <div class="flex-1 flex flex-col min-h-screen">
                @isset($header)
                <header>
                    <div class="max-w-8xl py-6 px-4 sm:px-6 lg:px-7">
                        {{ $header }}
                    </div>
                </header>
                @endisset
                <main class="flex-1 p-6">
                    {{ $slot }}
                </main>
                @include('layouts.footer')
            </div>
        </div>
        {{-- Named slots mounted at end of <body> --}}
        {{ $modals ?? '' }}
        {{ $scripts ?? '' }}
    </body>
</html>
