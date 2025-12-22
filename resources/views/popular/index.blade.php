@extends('layouts.app')

@section('title', 'Popular - Qnect')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => 'Popular Questions',
            'subtitle' => 'Trending questions from the community',
        ])

        {{-- Create Question Form --}}
        @auth
            <div id="create-question-view" class="hidden mb-8 transition-opacity duration-300">
                <form action="{{ route('questions.store') }}" method="POST" data-route="{{ route('questions.store') }}"
                    class="space-y-4 bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                    <div class="flex flex-row justify-between items-center">
                        <h3 class="text-xl font-semibold flex items-center">
                            Your Question
                            <button type="button" id="question-help-btn"
                                class="ml-2 text-brand-500 hover:text-brand-700 focus:outline-none cursor-pointer" aria-label="Help"
                                title="Help">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20"
                                    fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 001-1 1 1 0 00-1-1zM9 15a1 1 0 102 0 1 1 0 00-2 0z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </h3>
                        <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded hover:bg-brand-700 cursor-pointer">
                            Submit Question
                        </button>
                    </div>
                    @csrf

                    <input type="text" name="title" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your question's title here...">

                    <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your question's details here..."></textarea>

                    <div>
                        <input type="text" name="tags" class="w-full border rounded p-3 focus:outline-none focus:ring"
                            placeholder="Tags (e.g., sql php)" list="valid-tags-list" autocomplete="off" required>
                        <p class="text-xs text-gray-500 mt-1 ml-1">Separate tags with spaces. Only existing tags are allowed.
                        </p>

                        <datalist id="valid-tags-list">
                            @if (isset($availableTags))
                                @foreach ($availableTags as $tag)
                                    <option value="{{ $tag->name }}">
                                @endforeach
                            @endif
                        </datalist>

                        <div class="mt-3 p-3 bg-gray-50 rounded border border-gray-100">
                            <span
                                class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-2">Available
                                Tags:</span>
                            <div class="flex flex-wrap gap-2">
                                @if (isset($availableTags) && $availableTags->count() > 0)
                                    @foreach ($availableTags as $tag)
                                        <span
                                            class="inline-block bg-brand-100 text-brand-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                @else
                                    <span class="text-xs text-gray-400">No tags found.</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        @endauth

        @php
            $currentSort = request('sort', 'votes');
            $questionsHtml = view('questions.partials.list', ['questions' => $questions])->render();
            $contentHtml = '<div id="questions-content">' . $questionsHtml . '</div>';

            $tabs = [
                [
                    'id' => 'votes',
                    'label' => 'Top',
                    'content' => $contentHtml,
                ],
                [
                    'id' => 'date',
                    'label' => 'Newest',
                    'content' => $contentHtml,
                ],
            ];
        @endphp

        @include('partials.tab-list', ['tabs' => $tabs])

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const tabs = ['votes', 'date'];
                let currentSort = @json($currentSort);

                tabs.forEach(function(tabId) {
                    const tabButton = document.getElementById(tabId + '-tab');
                    if (tabButton) {
                        tabButton.addEventListener('click', function() {
                            if (tabId === currentSort) return;
                            currentSort = tabId;

                            fetch(`{{ route('questions.popular') }}?sort=${tabId}`, {
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest'
                                    }
                                })
                                .then(response => response.text())
                                .then(html => {
                                    // Update all panels with the new content
                                    tabs.forEach(function(tid) {
                                        const panel = document.getElementById(tid + '-panel');
                                        if (panel) {
                                            const container = panel.querySelector('#questions-content');
                                            if (container) {
                                                container.innerHTML = html;
                                            } else {
                                                panel.innerHTML = '<div id="questions-content">' + html + '</div>';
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
    </div>
@endsection

