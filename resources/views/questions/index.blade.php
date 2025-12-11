@extends('layouts.app')

@section('content')
    <div class="mb-8">
        {{-- ADDED id="search-form" to link with JS --}}
        <form action="{{ route('questions.list') }}" method="GET" class="w-full" id="search-form">
            <div class="flex justify-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search questions..."
                    class="w-full max-w-xl px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition whitespace-nowrap">
                    Search
                </button>

                @auth
                    {{-- NEW: Ask Question Toggle Button --}}
                    <button type="button"
                        id="toggle-ask-btn"
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition whitespace-nowrap">
                        Ask Question
                    </button>
                @endauth

                <button
                    type="button"
                    id="search-help-btn"
                    class="ml-2 text-blue-500 hover:text-blue-700 focus:outline-none"
                    aria-label="Help"
                    title="Help"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 001-1 1 1 0 00-1-1zM9 15a1 1 0 102 0 1 1 0 00-2 0z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            @php
                $hasSearch = request('search');
                $defaultSort = $hasSearch ? 'relevance' : 'votes';
                $currentSort = request('sort', $defaultSort);
            @endphp
            
            <input type="hidden" name="sort" id="sort-input" value="{{ $currentSort }}">
            
            @if (request('tag'))
                <input type="hidden" name="tag" value="{{ request('tag') }}">
            @endif
        </form>
    </div>

    {{-- Create Question --}}
    @auth
        <div id="create-question-view" class="hidden my-8 transition-opacity duration-300">
            <form action="{{ route('questions.store') }}" method="POST" data-route="{{ route('questions.store') }}" class="space-y-4">
                <div class="flex flex-row justify-between items-center">
                    <h3 class="text-xl font-semibold mb-3 flex items-center">
                        Your Question
                        <button
                            type="button"
                            id="question-help-btn"
                            class="ml-2 text-blue-500 hover:text-blue-700 focus:outline-none"
                            aria-label="Help"
                            title="Help"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 001-1 1 1 0 00-1-1zM9 15a1 1 0 102 0 1 1 0 00-2 0z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </h3>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Submit Question
                    </button>
                </div>
                @csrf

                <input type="text" name="title" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's title here...">

                <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's details here..."></textarea>
            
                <div>
                    <input 
                        type="text" 
                        name="tags" 
                        class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Tags (e.g., sql php)" 
                        list="valid-tags-list" 
                        autocomplete="off"
                        required
                    >
                    <p class="text-xs text-gray-500 mt-1 ml-1">Separate tags with spaces. Only existing tags are allowed.</p>
                    
                    <datalist id="valid-tags-list">
                        @if(isset($availableTags))
                            @foreach($availableTags as $tag)
                                <option value="{{ $tag->name }}">
                            @endforeach
                        @endif
                    </datalist>

                    <div class="mt-3 p-3 bg-gray-50 rounded border border-gray-100">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-2">Available Tags:</span>
                        <div class="flex flex-wrap gap-2">
                            @if(isset($availableTags) && $availableTags->count() > 0)
                                @foreach($availableTags as $tag)
                                    <span class="inline-block bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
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

    <div id="main-feed-view">
        {{-- Sort Navigation Bar --}}
        <div class="flex border-b border-gray-200 mb-6">
            <button type="button"
                class="sort-btn flex-1 px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'relevance' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
                data-sort="relevance">
                Relevance
            </button>
            
            <button type="button"
                class="sort-btn flex-1 px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'votes' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
                data-sort="votes">
                Score
            </button>
            <button type="button"
                class="sort-btn flex-1 px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'date' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
                data-sort="date">
                Newest
            </button>
        </div>

        {{-- Dynamic Content Container Wrapper --}}
        <div id="questions-container-wrapper" class="relative overflow-hidden min-h-[200px]">
            <div id="questions-container" class="transition-transform duration-500 ease-in-out transform translate-x-0">
                @include('partials.questions_list', ['questions' => $questions])
            </div>
        </div>
    </div>
@endsection
