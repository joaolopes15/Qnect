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
                    $questionsHtml = view('partials.questions_list', ['questions' => $questions])->render();
                    if ($questions->isEmpty()) {
                        $questionsHtml = '<div class="text-center py-12 bg-gray-50 rounded-lg">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="mt-4 text-gray-600">No questions found for your search.</p>
                        </div>';
                    }
                    $paginationHtml = $questions->hasPages()
                        ? '<div class="mt-6">' . $questions->links()->toHtml() . '</div>'
                        : '';
                    $contentHtml = '<div id="questions-content">' . $questionsHtml . $paginationHtml . '</div>';

                    $sortTabs = [
                        ['id' => 'relevance', 'label' => 'Relevance', 'content' => $contentHtml],
                        ['id' => 'votes', 'label' => 'Score', 'content' => $contentHtml],
                        ['id' => 'date', 'label' => 'Newest', 'content' => $contentHtml],
                    ];
                @endphp

                @include('partials.tab-list', ['tabs' => $sortTabs])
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
                        <div class="text-center py-8 bg-gray-50 rounded-lg">
                            <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <p class="mt-3 text-sm text-gray-600">No users found.</p>
                        </div>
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
            let currentSort = @json($sort);

            tabs.forEach(function(tabId) {
                const tabButton = document.getElementById(tabId + '-tab');
                if (tabButton) {
                    tabButton.addEventListener('click', function() {
                        if (tabId === currentSort) return;
                        currentSort = tabId;

                        fetch(`/search/results?q=${encodeURIComponent(query)}&sort=${tabId}`, {
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => response.text())
                            .then(html => {
                                tabs.forEach(function(tid) {
                                    const panel = document.getElementById(tid +
                                        '-panel');
                                    if (panel) {
                                        const container = panel.querySelector(
                                            '#questions-content');
                                        if (container) {
                                            container.innerHTML = html;
                                        } else {
                                            panel.innerHTML =
                                                '<div id="questions-content">' + html +
                                                '</div>';
                                        }
                                    }
                                });
                            })
                            .catch(error => console.error('Error loading results:', error));
                    });
                }
            });
        });
    </script>
@endsection
