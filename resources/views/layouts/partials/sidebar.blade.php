<aside id="sidebar"
    class="fixed md:sticky inset-y-0 left-0 top-0 z-40 w-64 h-screen transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out bg-white border-r border-gray-200 shadow-sm md:shadow-none">
    <div class="h-full flex flex-col">
        <!-- App Name Header -->
        <div class="px-4 py-4 border-b border-gray-100 flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-800">
                <a href="{{ route('questions.list') }}" class="hover:text-blue-600 transition">
                    {{ config('app.name', 'Qnect') }}
                </a>
            </h1>
            <button id="sidebarClose" class="p-2 rounded hover:bg-gray-100 md:hidden" aria-label="Close sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Navigation Links (Center) -->
        <nav class="flex-1 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                <li>
                    <a href="{{ route('questions.list') }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-100 {{ request()->routeIs('questions.*') ? 'bg-gray-100 font-medium' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                            class="w-5 h-5 text-gray-600">
                            <path
                                d="M11.47 3.84a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 0 1-1.06 1.06L12 5.56 3.84 13.6a.75.75 0 1 1-1.06-1.06l8.69-8.69Z" />
                            <path
                                d="M12 6.56 4.5 14.06V21a.75.75 0 0 0 .75.75H9a.75.75 0 0 0 .75-.75v-3.75h4.5V21a.75.75 0 0 0 .75.75h3.75A.75.75 0 0 0 19.5 21v-6.94L12 6.56Z" />
                        </svg>
                        <span>Home</span>
                    </a>
                </li>

                @auth
                    @if (Auth::user()->isAdmin())
                        <li>
                            <a href="{{ route('admin.index') }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-100 {{ request()->routeIs('admin.*') ? 'bg-gray-100 font-medium' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                    class="w-5 h-5 text-gray-600">
                                    <path
                                        d="M12 2a1 1 0 0 1 1 1v1.055a7.002 7.002 0 0 1 5.945 5.945H20a1 1 0 1 1 0 2h-1.055A7.002 7.002 0 0 1 13 17.945V19a1 1 0 1 1-2 0v-1.055A7.002 7.002 0 0 1 5.055 12H4a1 1 0 1 1 0-2h1.055A7.002 7.002 0 0 1 11 4.055V3a1 1 0 0 1 1-1Z" />
                                </svg>
                                <span>Admin Panel</span>
                            </a>
                        </li>
                    @endif
                @endauth
            </ul>
        </nav>

        <!-- Footer -->
        <div class="px-3 py-3 border-t border-gray-100 text-xs text-gray-500 text-center">
            <a href="{{ route('about') }}" class="text-gray-600 hover:text-blue-600 transition">About Us</a>
            <p class="mt-1">&copy; {{ date('Y') }} {{ config('app.name', 'Qnect') }}</p>
        </div>

        <!-- Profile & Logout (Bottom) -->
        <div class="px-3 py-4 border-t border-gray-100 space-y-2">
            @auth
                <a href="{{ route('profile.show') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-100 {{ request()->routeIs('profile.*') ? 'bg-gray-100 font-medium' : '' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                        class="w-5 h-5 text-gray-600">
                        <path
                            d="M12 12c2.761 0 5-2.686 5-6s-2.239-6-5-6-5 2.686-5 6 2.239 6 5 6Zm0 2c-4.418 0-8 3.134-8 7 0 .552.448 1 1 1h14c.552 0 1-.448 1-1 0-3.866-3.582-7-8-7Z" />
                    </svg>
                    <span>{{ Auth::user()->username }}</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-red-50 text-red-600 hover:text-red-700">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-100">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="w-5 h-5 text-gray-600">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    <span>Login</span>
                </a>
            @endauth
        </div>
    </div>
</aside>

<div id="sidebarOverlay" class="fixed inset-0 bg-black/30 z-30 hidden md:hidden"></div>
