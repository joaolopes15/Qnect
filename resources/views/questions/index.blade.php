@extends('layouts.app')

@section('content')
    <div class="py-6 px-4 max-w-7xl mx-auto">
        {{-- Header --}}
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-1">Your Feed</h1>
                </div>
                @auth
                    <button type="button" id="toggle-ask-btn"
                        class="px-6 py-2.5 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition-all shadow-sm hover:shadow-md whitespace-nowrap font-medium">
                        <span id="toggle-ask-text">Ask Question</span>
                    </button>
                @endauth
            </div>
        </div>

        {{-- Create Question Form --}}
        @auth
        <div id="create-question-view" class="hidden mb-8 transition-opacity duration-300 relative">
            <div class="absolute top-20 left-10 w-72 h-72 bg-brand-400 rounded-full blur-3xl opacity-20 pointer-events-none"></div>
            <div class="absolute bottom-20 right-10 w-96 h-96 bg-brand-400 rounded-full blur-3xl opacity-20 pointer-events-none"></div>
            <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-brand-300 rounded-full blur-3xl opacity-15 pointer-events-none"></div>
            <div class="relative z-10">
                <form action="{{ route('questions.store') }}" method="POST" data-route="{{ route('questions.store') }}"
                    class="space-y-4 bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
                    <div class="flex flex-row justify-between items-center">
                        <h3 class="text-xl font-semibold flex items-center">
                            Your Question
                            <button type="button" id="question-help-btn"
                                class="ml-2 p-2 text-gray-400 hover:text-gray-600 focus:outline-none transition-colors"
                                aria-label="Help" title="Help">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                                    <path d="M12 17h.01" />
                                </svg>
                            </button>
                        </h3>
                        <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg hover:bg-brand-700 font-medium">
                            Submit Question
                        </button>
                    </div>
                    @csrf

                    <input type="text" name="title" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-brand-500"
                        placeholder="Write your question's title here...">

                    <textarea name="content_body" rows="5" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-brand-500"
                        placeholder="Write your question's details here..."></textarea>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tags</label>
                        <div class="relative">
                            <input type="text" id="tags-search-create"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                placeholder="Search tags..." autocomplete="off">
                            
                            <div id="tags-dropdown-create"
                                class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                                @if (isset($availableTags) && $availableTags->count() > 0)
                                    @foreach ($availableTags as $tag)
                                        <label class="flex items-center px-3 py-2 hover:bg-gray-50 cursor-pointer tag-option"
                                            data-tag-name="{{ strtolower($tag->name) }}">
                                            <input type="checkbox" value="{{ $tag->name }}"
                                                class="mr-2 rounded border-gray-300 text-brand-600 focus:ring-brand-500 tag-checkbox">
                                            <span class="text-sm text-gray-700">{{ $tag->name }}</span>
                                        </label>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                        
                        <input type="hidden" name="tags" id="tags-input-create" value="">
                        <div id="selected-tags-create" class="flex flex-wrap gap-2 mt-2"></div>
                        <p class="text-xs text-gray-500 mt-1">Select at least one tag. Click to search and select.</p>
                    </div>
                </form>
            </div>
        </div>
        @endauth

        {{-- Questions Feed --}}
        <div id="main-feed-view" class="space-y-3">
            @forelse($questions as $question)
                <div class="bg-white rounded-xl border border-gray-200 hover:border-brand-300 hover:shadow-md transition-all duration-200">
                    @include('partials.question-card', ['question' => $question])
                </div>
            @empty
                <div class="text-center py-16 bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl border border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">No followed questions yet</h3>
                    <p class="text-gray-500 mb-6 max-w-md mx-auto">Start following questions to see updates in your personalized feed</p>
                    <a href="{{ route('questions.popular') }}" 
                       class="inline-flex items-center px-6 py-2.5 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition-colors font-medium shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M11 3a1 1 0 100 2h2.586l-6.293 6.293a1 1 0 101.414 1.414L15 6.414V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z" />
                            <path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z" />
                        </svg>
                        Explore Popular Questions
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($questions->hasPages())
            <div class="mt-8">
                {{ $questions->links() }}
            </div>
        @endif
    </div>
@endsection

