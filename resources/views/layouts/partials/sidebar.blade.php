@php
    $mainNavLinks = [];

    if (auth()->check()) {
        $mainNavLinks[] = [
            'name' => 'Home',
            'route' => route('home'),
            'active' => request()->routeIs('home') || request()->routeIs('questions.show'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-house-icon lucide-house w-5 h-5"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-6a2 2 0 0 1 2.582 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>',
        ];
    }

    $mainNavLinks = array_merge($mainNavLinks, [
        [
            'name' => 'Popular',
            'route' => route('questions.popular'),
            'active' => request()->routeIs('questions.popular'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-star-icon lucide-star w-5 h-5"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg>',
        ],
        [
            'name' => 'Search',
            'route' => route('search'),
            'active' => request()->routeIs('search*'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search-icon lucide-search w-5 h-5"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>',
        ],
        [
            'name' => 'Tags',
            'route' => route('tags.index'),
            'active' => request()->routeIs('tags.index'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tag-icon lucide-tag w-5 h-5"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>',
        ],
    ]);

    if (auth()->check()) {
        $mainNavLinks[] = [
            'name' => 'Notifications',
            'route' => route('notifications.index'),
            'active' => request()->routeIs('notifications.*'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell-ring-icon lucide-bell-ring w-5 h-5"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M22 8c0-2.3-.8-4.3-2-6"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/><path d="M4 2C2.8 3.7 2 5.7 2 8"/></svg>',
            'badge' => auth()->user()->unreadNotificationsCount(),
        ];
    }

    $adminLinks = [];
    if (auth()->check() && auth()->user()->isAdmin()) {
        $adminLinks[] = [
            'name' => 'Users',
            'route' => route('admin.users.index'),
            'active' => request()->routeIs('admin.users.*'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users-icon lucide-users w-5 h-5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        ];
        $adminLinks[] = [
            'name' => 'Appeals',
            'route' => route('admin.appeals.index'),
            'active' => request()->routeIs('admin.appeals.*'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-text-icon lucide-file-text w-5 h-5"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><line x1="10" x2="8" y1="9" y2="9"/></svg>',
        ];
        $adminLinks[] = [
            'name' => 'Tags',
            'route' => route('admin.tags.index'),
            'active' => request()->routeIs('admin.tags.*'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tags-icon lucide-tags w-5 h-5"><path d="m15 5 6.3 6.3a2.4 2.4 0 0 1 0 3.4L17 19"/><path d="M9.586 5.586A2 2 0 0 0 8.172 5H3a1 1 0 0 0-1 1v5.172a2 2 0 0 0 .586 1.414L8.29 18.29a2.426 2.426 0 0 0 3.42 0l3.58-3.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="6.5" cy="9.5" r=".5" fill="currentColor"/></svg>',
        ];
    }

    $infoLinks = [
        [
            'name' => 'About Us',
            'route' => route('about'),
            'active' => request()->routeIs('about'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-info w-5 h-5"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
        ],
        [
            'name' => 'Main Features',
            'route' => route('features'),
            'active' => request()->routeIs('features'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-sparkles w-5 h-5"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/></svg>',
        ],
        [
            'name' => 'Contact',
            'route' => route('contact'),
            'active' => request()->routeIs('contact'),
            'icon' =>
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail w-5 h-5"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
        ],
    ];
@endphp

<aside id="sidebar"
    class="fixed inset-y-0 left-0 top-0 z-40 w-64 h-screen transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out bg-white border-r border-gray-200 shadow-sm md:shadow-none">
    <div class="h-full flex flex-col">
        <a href="#main-content"
            class="text-center sr-only focus:not-sr-only absolute bg-brand-600 text-white px-2 py-1 font-semibold z-50">
            Skip to main content
        </a>
        <div class="px-4 py-4 border-b border-gray-100 flex items-center justify-between">
            <h1 class="text-xl font-bold text-gray-800">
                <a href="{{ route('home') }}" class="hover:text-brand-600 transition">
                    {{ config('app.name', 'Qnect') }}
                </a>
            </h1>
            <button id="sidebarClose"
                class="p-2 rounded-lg hover:bg-brand-50 text-brand-600 hover:text-brand-700 md:hidden transition-colors cursor-pointer"
                aria-label="Close sidebar">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-x-icon lucide-x w-4 h-4">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4">
            <div class="mb-4">
                <ul class="space-y-1">
                    @foreach ($mainNavLinks as $link)
                        <li>
                            <a href="{{ $link['route'] }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors hover:bg-brand-50 {{ $link['active'] ? 'bg-brand-50 font-medium' : '' }}">
                                @if (isset($link['badge']) && $link['badge'] > 0)
                                    <div class="relative">
                                        {!! $link['icon'] !!}
                                        <span
                                            class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">
                                            {{ $link['badge'] > 99 ? '99+' : $link['badge'] }}
                                        </span>
                                    </div>
                                @else
                                    {!! $link['icon'] !!}
                                @endif
                                <span>{{ $link['name'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if (count($adminLinks) > 0)
                <div class="mb-4">
                    <h3 class="px-3 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Management</h3>
                    <ul class="space-y-1">
                        @foreach ($adminLinks as $link)
                            <li>
                                <a href="{{ $link['route'] }}"
                                    class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors hover:bg-brand-50 {{ $link['active'] ? 'bg-brand-50 font-medium' : '' }}">
                                    {!! $link['icon'] !!}
                                    <span>{{ $link['name'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mb-4">
                <h3 class="px-3 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Info</h3>
                <ul class="space-y-1">
                    @foreach ($infoLinks as $link)
                        <li>
                            <a href="{{ $link['route'] }}"
                                class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors hover:bg-brand-50 {{ $link['active'] ? 'bg-brand-50 font-medium' : '' }}">
                                {!! $link['icon'] !!}
                                <span>{{ $link['name'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <div class="px-3 py-4 border-t border-gray-100">
            <div class="flex items-center justify-between gap-2">
                @auth
                    <a href="{{ route('profile.show') }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg transition-colors hover:bg-brand-50 text-brand-600 hover:text-brand-700 {{ request()->routeIs('profile.*') ? 'bg-brand-50 font-medium' : '' }}">
                        <img src="{{ Auth::user()->getProfilePicture() ?? asset('images/default-profile.png') }}"
                            alt="Profile Picture"
                            class="w-8 h-8 rounded-full object-cover border border-brand-600 hover:border-brand-700">
                        <span class="truncate max-w-32 block">{{ Auth::user()->username }}</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="p-2 rounded-lg cursor-pointer hover:bg-brand-50 text-brand-600 hover:text-brand-700 transition-colors "
                            title="Logout" aria-label="Logout">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="lucide lucide-log-out-icon lucide-log-out w-4 h-4">
                                <path d="m16 17 5-5-5-5" />
                                <path d="M21 12H9" />
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            </svg>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg w-full hover:bg-brand-50 transition-colors {{ request()->routeIs('login') || request()->routeIs('register') ? 'bg-brand-50 font-medium' : '' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="lucide lucide-log-in-icon lucide-log-in w-4 h-4">
                            <path d="m10 17 5-5-5-5" />
                            <path d="M15 12H3" />
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                        </svg>
                        <span>Login / Register</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</aside>

<div id="sidebarOverlay" class="fixed inset-0 bg-black/30 z-30 hidden md:hidden"></div>
