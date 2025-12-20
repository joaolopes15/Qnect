@extends('layouts.app')

@section('content')
    <div class="py-6 px-4">
        {{-- Header with Ask Question button --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Questions</h1>
            @can('create', App\Models\Question::class)
                <button type="button" id="toggle-ask-btn"
                    class="px-6 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition whitespace-nowrap">
                    Ask Question
                </button>
            @endcan
        </div>

        {{-- Create Question Form --}}
        @can('create', App\Models\Question::class)
            <div id="create-question-view" class="hidden mb-8 transition-opacity duration-300">
                <form action="{{ route('questions.store') }}" method="POST" data-route="{{ route('questions.store') }}"
                    class="space-y-4 bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                    <div class="flex flex-row justify-between items-center">
                        <h3 class="text-xl font-semibold flex items-center">
                            Your Question
                            <button type="button" id="question-help-btn"
                                class="ml-2 text-brand-500 hover:text-brand-700 focus:outline-none" aria-label="Help"
                                title="Help">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20"
                                    fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-3a1 1 0 00-.867.5 1 1 0 11-1.731-1A3 3 0 0113 8a3.001 3.001 0 01-2 2.83V11a1 1 0 11-2 0v-1a1 1 0 011-1 1 1 0 001-1 1 1 0 00-1-1zM9 15a1 1 0 102 0 1 1 0 00-2 0z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </h3>
                        <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded hover:bg-brand-700">
                            Submit Question
                        </button>
                    </div>
                    @csrf

                    <input type="text" name="title" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your question's title here...">

                    <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your question's details here..."></textarea>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tags</label>
                        <div class="relative">
                            <input type="text" id="tags-search-create"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                placeholder="Search tags..." autocomplete="off">
                            
                            <div id="tags-dropdown-create"
                                class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                                @if (isset($tags) && $tags->count() > 0)
                                    @foreach ($tags as $tag)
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
        @endcan

        @php
            $currentSort = request('sort', 'votes');
        @endphp

        <div id="main-feed-view">
        {{-- Sort Navigation Bar --}}
        <div class="flex border-b border-gray-200 mb-6">
            <a href="{{ route('questions.list', ['sort' => 'votes']) }}"
                class="flex-1 px-6 py-3 text-sm font-medium text-center border-b-2 transition-colors duration-200 {{ $currentSort === 'votes' ? 'border-brand-600 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Top
            </a>
            <a href="{{ route('questions.list', ['sort' => 'date']) }}"
                class="flex-1 px-6 py-3 text-sm font-medium text-center border-b-2 transition-colors duration-200 {{ $currentSort === 'date' ? 'border-brand-600 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Newest
            </a>
        </div>

        {{-- Questions List --}}
        <div class="space-y-4">
            @forelse($questions as $question)
                @include('partials.question-card', ['question' => $question])
            @empty
                <div class="text-center py-12 bg-gray-50 rounded-lg">
                    <p class="text-gray-600">No questions yet. Be the first to ask!</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($questions->hasPages())
            <div class="mt-6">
                {{ $questions->links() }}
            </div>
        @endif
        </div>
    </div>
@endsection

