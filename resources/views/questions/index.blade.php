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
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline-block mr-1.5 -mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                        </svg>
                        Ask Question
                    </button>
                @endauth
            </div>
        </div>

        {{-- Create Question Form --}}
        @auth
        <div class="relative flex items-center justify-center">
            <div class="absolute top-20 left-10 w-72 h-72 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
            <div class="absolute bottom-20 right-10 w-96 h-96 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
            <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-brand-300 rounded-full blur-3xl opacity-15"></div>
            <div id="create-question-view" class="hidden mb-8 transition-opacity duration-300">
                <form action="{{ route('questions.store') }}" method="POST" data-route="{{ route('questions.store') }}"
                    class="space-y-4 bg-white p-6 rounded-xl border border-gray-200 shadow-sm">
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
                        <input type="text" name="tags" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-brand-500"
                            placeholder="Tags (e.g., sql php)" list="valid-tags-list" autocomplete="off" required>
                        <p class="text-xs text-gray-500 mt-1 ml-1">Separate tags with spaces. Only existing tags are allowed.</p>

                        <datalist id="valid-tags-list">
                            @if (isset($availableTags))
                                @foreach ($availableTags as $tag)
                                    <option value="{{ $tag->name }}">
                                @endforeach
                            @endif
                        </datalist>

                        <div class="mt-3 p-3 bg-gray-50 rounded-lg border border-gray-100">
                            <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block mb-2">Available Tags:</span>
                            <div class="flex flex-wrap gap-2">
                                @if (isset($availableTags) && $availableTags->count() > 0)
                                    @foreach ($availableTags as $tag)
                                        <span class="inline-block bg-brand-100 text-brand-800 text-xs font-medium px-2.5 py-0.5 rounded-full">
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

        {{-- Questions Feed --}}
        <div class="space-y-3">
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

