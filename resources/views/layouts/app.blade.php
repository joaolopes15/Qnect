<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="user-id" content="{{ auth()->id() }}">
    @endauth

    <title>@yield('title', config('app.name', 'Laravel'))</title>

    <!-- Styles and Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('scripts')
</head>

<body class="bg-gray-50 font-sans text-gray-800 md:flex">

    @include('layouts.partials.sidebar')

    <div class="flex-1 flex flex-col md:pl-64">
        <main class="flex-1 max-w-6xl mx-auto w-full">
            @yield('content')
        </main>
    </div>

    <!-- Mobile sidebar opener (floating) -->
    <button id="sidebarOpen"
        class="md:hidden fixed bottom-4 right-4 z-50 p-3 rounded-full shadow-lg bg-blue-600 text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
        aria-label="Open menu">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="w-6 h-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
        </svg>
    </button>

    <div id="toast-root"
        class="fixed bottom-4 right-4 z-[9999] space-y-2 flex flex-col items-end pointer-events-none">
    </div>

    <div id="flash-data"
        data-success="{{ session('success') ?? '' }}"
        data-error="{{ session('error') ?? '' }}">
    </div>

    @include('layouts.partials.global-modal')
</body>

</html>
