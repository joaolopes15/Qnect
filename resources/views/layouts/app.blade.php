<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Laravel'))</title>

    <!-- Styles -->
    @vite('resources/css/app.css')
    @stack('styles')

    <!-- Scripts -->
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')

    <!-- Tailwind -->
    @vite('resources/css/app.css')
</head>

<body class="bg-gray-50 font-sans text-gray-800">

    <header class="bg-white shadow">
        <div class="max-w-6xl mx-auto px-4 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold">
                <a href="{{ route('questions.list') }}" class="hover:text-blue-600 transition">Qnect</a>
            </h1>

            @auth
                <div class="flex items-center space-x-4">
                    <a href="{{ route('profile.show') }}" class="text-gray-700">{{ Auth::user()->username }}</a>
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.index') }}"
                            class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition inline-block">
                            Admin Panel
                        </a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700 transition">
                            Logout
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-6 min-h-screen">
        @yield('content')
    </main>

    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <a href="{{ route('about') }}" class="text-black hover:text-blue-600 transition me-3">About Us</a>
            <p class="mt-2 mb-0 text-black">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>
