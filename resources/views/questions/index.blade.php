@extends('layouts.app')

@section('content')
    <div class="py-6 px-4">
        {{-- Header with Ask Question button --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Questions</h1>
            @auth
                <button type="button" id="toggle-ask-btn"
                    class="px-6 py-2 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition whitespace-nowrap">
                    Ask Question
                </button>
            @endauth
        </div>

        {{-- Create Question Form --}}
        @auth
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
        @endphp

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
@endsection

