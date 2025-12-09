@extends('layouts.app')

@section('content')
    <div class="mb-8">
        <form action="{{ route('questions.list') }}" method="GET" class="w-full">
            <div class="flex justify-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search questions..."
                    class="w-full max-w-xl px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition whitespace-nowrap">
                    Search
                </button>
            </div>

            @if (request('sort'))
                <input type="hidden" name="sort" value="{{ request('sort') }}">
            @endif
            @if (request('tag'))
                <input type="hidden" name="tag" value="{{ request('tag') }}">
            @endif
        </form>
    </div>

    {{-- Create Question --}}
    @auth
        <div class="my-8">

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
            </form>
        </div>
    @endauth

    @guest
        <p class="my-6 text-gray-600">
            <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post a question.
        </p>
    @endguest

    <h1 class="text-3xl font-bold mb-6">Top Questions</h1>

        <div class="space-y-4">
            @forelse($questions as $question)
                @php
                    $voteCount = $question->vote_count ?? 0;
                    $userVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;
                @endphp
                <div class="question-card bg-white border rounded shadow p-6 hover:shadow-lg transition">
                    <div class="mb-3">
                        <span class="text-sm text-gray-600">{{ $question->content->author->username ?? 'Unknown' }}</span>
                        <span class="text-sm text-gray-400"> on </span>
                        <span class="text-sm text-gray-600">{{ $question->tags->first()->name ?? 'General' }}</span>
                    </div>
                    
                    <h2 class="text-xl font-semibold mb-3">
                        <a href="{{ route('questions.show', $question->id) }}" class="text-gray-900 hover:text-blue-600">
                            {{ $question->title }}
                        </a>
                    </h2>
    
                    <div class="tags flex flex-wrap gap-2 mb-4">
                        @foreach ($question->tags as $tag)
                            <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium">{{ $tag->name }}</span>
                        @endforeach
                    </div>
        
                    {{-- Action buttons at bottom --}}
                    <div class="flex items-center gap-6 text-sm text-gray-600 pt-3 border-t border-gray-100">
                        @auth
                            <button 
                                class="vote-btn question-upvote-btn {{ $userVote === '+1' ? 'text-green-600 font-semibold' : 'hover:text-green-600' }} transition"
                                data-question-id="{{ $question->id }}"
                                data-vote-value="+1"
                            >
                                Upvote
                            </button>
                            
                            <button 
                                class="vote-btn question-downvote-btn {{ $userVote === '-1' ? 'text-red-600 font-semibold' : 'hover:text-red-600' }} transition"
                                data-question-id="{{ $question->id }}"
                                data-vote-value="-1"
                            >
                                Downvote
                            </button>
                        @else
                            <span class="text-gray-400">Upvote</span>
                            <span class="text-gray-400">Downvote</span>
                        @endauth
                        
                        <a href="{{ route('questions.show', $question->id) }}#answers" class="hover:text-blue-600 transition">
                            Answers
                        </a>
                        
                        <span class="ml-auto">
                            <span id="vote-count-question-{{ $question->id }}" class="font-semibold">{{ $voteCount }}</span> votes
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-gray-600">No questions found.</p>
            @endforelse
        </div>

    <div class="mt-6">
        {{ $questions->links() }}
    </div>
@endsection
