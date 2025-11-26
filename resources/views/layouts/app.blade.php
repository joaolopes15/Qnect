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

            <form action="{{ route('questions.list') }}" method="GET" class="flex-1 max-w-2xl">
                    <div class="flex gap-2">
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}"
                            placeholder="Search questions..." 
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                        <button 
                            type="submit" 
                            class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition whitespace-nowrap"
                        >
                            Search
                        </button>
                    </div>
                    
                    @if(request('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif
                    @if(request('tag'))
                        <input type="hidden" name="tag" value="{{ request('tag') }}">
                    @endif
                </form>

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
