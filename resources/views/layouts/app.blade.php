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
