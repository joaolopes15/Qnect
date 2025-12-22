@extends('layouts.app')

@section('content')
    <div class="py-6 px-4">
        <div class="flex items-center gap-4 mb-8">
            <button id="sidebarOpen" class="md:hidden p-2 -ml-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>
            <div class="flex-1">
            <form id="search-form" action="{{ route('search.results') }}" method="GET" class="relative max-w-2xl mx-auto">
                <div class="relative">
                    <input id="search-input" name="q" value="{{ $query }}" placeholder="How to center a div?"
                        type="text" autocomplete="off"
                        class="text-lg w-full bg-white rounded-full px-6 py-4 pr-24 shadow-sm hover:shadow-md border border-gray-200 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all z-10" />

                    <div class="absolute right-2 top-1/2 transform -translate-y-1/2 flex items-center gap-2">
                        <button type="button" id="search-help-btn"
                            class="p-2 text-gray-400 hover:text-gray-600 focus:outline-none transition-colors cursor-pointer"
                            aria-label="Help" title="Search tips">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                                <path d="M12 17h.01" />
                            </svg>
                        </button>
                        <button type="submit"
                            class="bg-brand-600 hover:bg-brand-700 text-white font-semibold px-2 py-2 rounded-full shadow transition-colors cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-arrow-up-icon lucide-arrow-up">
                                <path d="m5 12 7-7 7 7" />
                                <path d="M12 19V5" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div id="search-dropdown"
                    class="hidden absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-sm hover:shadow-md border border-gray-200 hover:border-gray-300 overflow-hidden z-50 max-h-96 overflow-y-auto transition-all">
                </div>
            </form>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">Questions</h2>
                    <span class="text-sm text-gray-500" id="questions-count">{{ $questions->total() }} results</span>
                </div>

                @php
                    $sortTabs = [
                        ['id' => 'relevance', 'label' => 'Relevance'],
                        ['id' => 'votes', 'label' => 'Score'],
                        ['id' => 'date', 'label' => 'Newest'],
                    ];
                @endphp

                <div class="mb-4 border border-gray-200 rounded-lg bg-white shadow-sm hover:shadow-md transition-shadow">
                    <ul class="flex flex-row -mb-px text-sm font-medium text-center w-full relative" role="tablist">
                        <div class="absolute bg-brand-600 rounded-md transition-all duration-300 ease-in-out z-0" id="tab-indicator"></div>
                        @foreach ($sortTabs as $index => $tab)
                            <li class="m-1 w-full">
                                <button
                                    class="cursor-pointer relative z-10 w-full inline-block px-3 py-2 rounded-md transition-colors duration-300 {{ ($sort === $tab['id'] || ($index === 0 && !$sort)) ? 'text-white active' : 'text-brand-600' }}"
                                    id="{{ $tab['id'] }}-tab" data-tab="{{ $tab['id'] }}" type="button" role="tab">
                                    {{ $tab['label'] }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div id="questions-content">
                    @if ($questions->isEmpty())
                        @include('partials.no-content', [
                            'icon' => 'search',
                            'title' => 'No questions found for your search',
                            'description' => 'Try adjusting your search terms or filters',
                        ])
                    @else
                        @include('questions.partials.list', ['questions' => $questions])
                        @if ($questions->hasPages())
                            <div class="mt-6">
                                {{ $questions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold text-gray-900">Users</h2>
                    <span class="text-sm text-gray-500">{{ $users->total() }} results</span>
                </div>

                <div class="space-y-3">
                    @forelse($users as $user)
                        @include('partials.user-card', ['user' => $user])
                    @empty
                        @include('partials.no-content', [
                            'icon' => 'user',
                            'title' => 'No users found',
                            'class' => 'py-8'
                        ])
                    @endforelse
                </div>

                @if ($users->hasPages())
                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = ['relevance', 'votes', 'date'];
            const query = @json($query);
            let currentSort = @json($sort) || 'relevance';
            const indicator = document.getElementById('tab-indicator');
            const contentContainer = document.getElementById('questions-content');

            function updateIndicator(tabId) {
                const tabButton = document.getElementById(tabId + '-tab');
                if (tabButton && indicator) {
                    indicator.style.width = tabButton.offsetWidth + 'px';
                    indicator.style.height = tabButton.offsetHeight + 'px';
                    indicator.style.left = tabButton.parentElement.offsetLeft + 'px';
                    indicator.style.top = tabButton.parentElement.offsetTop + 'px';
                }
            }

            function activateTab(tabId) {
                tabs.forEach(function(id) {
                    const btn = document.getElementById(id + '-tab');
                    btn.classList.remove('text-white', 'active');
                    btn.classList.add('text-brand-600');
                });
                const tabButton = document.getElementById(tabId + '-tab');
                tabButton.classList.add('text-white', 'active');
                tabButton.classList.remove('text-brand-600');
                updateIndicator(tabId);
            }

            // Initialize indicator position
            updateIndicator(currentSort);

            tabs.forEach(function(tabId) {
                const tabButton = document.getElementById(tabId + '-tab');
                if (tabButton) {
                    tabButton.addEventListener('click', function() {
                        if (tabId === currentSort) return;
                        currentSort = tabId;
                        activateTab(tabId);

                        fetch(`/search/results?q=${encodeURIComponent(query)}&sort=${tabId}`, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => response.text())
                            .then(html => {
                                if (contentContainer) {
                                    contentContainer.innerHTML = html;
                                }
                            })
                            .catch(error => console.error('Error loading results:', error));
                    });
                }
            });

            // Handle resize for indicator position
            let resizeTimeout;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(function() {
                    updateIndicator(currentSort);
                }, 100);
            });
        });
    </script>
@endsection
