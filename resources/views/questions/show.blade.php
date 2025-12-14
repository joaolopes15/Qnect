@extends('layouts.app')

@section('content')
     {{-- Question + Edit Mode (same container) --}}
    @php
        $questionVoteCount = $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
        $questionUserVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;
    @endphp
    <div id="question-card-{{ $question->id }}" class="bg-white border rounded shadow p-6 mb-6">

        {{-- Author + Metadata Header --}}
        <div class="mb-3 flex items-center justify-between">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <img 
                    src="{{ $question->content->author->getProfilePicture() }}" 
                    alt="{{ $question->content->author->username ?? 'Unknown' }}" 
                    class="w-6 h-6 rounded-full object-cover"
                >
                <a href="{{ url('/users/' . ($question->content->author->username ?? '')) }}" class="text-sm text-gray-600 hover:text-blue-600 transition truncate">{{ $question->content->author->username ?? 'Unknown' }}</a>
                <span class="text-sm text-gray-400"> on </span>
                <span class="text-sm text-gray-600">{{ $question->tags->first()->name ?? 'general' }}</span>
            </div>
            {{-- Metadata Right --}}
            <div class="text-xs text-gray-500 text-right flex whitespace-nowrap overflow-hidden text-ellipsis flex-shrink-0">
                <span>Asked {{ \Carbon\Carbon::parse($question->content->creation_date)->diffForHumans() }}</span>
                @if($question->content->last_edited_date && (string)$question->content->last_edited_date !== (string)$question->content->creation_date)
                    <span class="ml-2">/&nbsp;&nbsp;Edited {{ \Carbon\Carbon::parse($question->content->last_edited_date)->diffForHumans() }} by <a href="{{ url('/users/' . ($question->content->lastEditor->username ?? '')) }}" class="text-blue-500 hover:text-blue-700">{{ $question->content->lastEditor->username ?? 'Unknown' }}</a></span>
                @endif
            </div>
        </div>
        {{-- DISPLAY CONTAINER --}}
        <div id="display-container-{{ $question->id }}">
            <h1 class="text-3xl font-bold mb-3" id="title-display-{{ $question->id }}">
                {{ $question->title }}
            </h1>

            <p class="mb-4 text-gray-700 leading-relaxed" id="body-display-{{ $question->id }}">
                {!! nl2br(e($question->content->content_body)) !!}
            </p>
            <div class="tags flex flex-wrap gap-2 mb-4">
                @foreach ($question->tags as $tag)
                    <a href="{{ route('questions.list', ['search' => '[' . $tag->name . ']']) }}" class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium hover:bg-blue-200 transition">{{ $tag->name }}</a>
                @endforeach
            </div>
        </div>

        {{-- EDIT CONTAINER --}}
        <div id="edit-container-{{ $question->id }}" class="hidden">
            <form action="{{ route('questions.update', $question->id) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <input
                    id="title-input-{{ $question->id }}"
                    type="text"
                    name="title"
                    value="{{ old('title', $question->title) }}"
                    class="w-full border rounded p-3 text-xl font-semibold"
                >

                <textarea
                    id="body-input-{{ $question->id }}"
                    name="content_body"
                    rows="5"
                    class="w-full border rounded p-3 leading-relaxed"
                >{{ old('content_body', $question->content->content_body) }}</textarea>
            
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tags</label>
                    <input 
                        id="tags-input-{{ $question->id }}"
                        type="text" 
                        name="tags" 
                        value="{{ old('tags', $question->tags->pluck('name')->implode(' ')) }}" 
                        class="w-full border rounded p-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Tags (e.g., linux python)" 
                        list="valid-tags-list-edit-{{ $question->id }}" 
                        autocomplete="off"
                    >
                    <p class="text-xs text-gray-500 mt-1">Separate tags with spaces. Only existing tags are allowed.</p>
                    
                    <datalist id="valid-tags-list-edit-{{ $question->id }}">
                        @if(isset($availableTags) && $availableTags->count() > 0)
                            @foreach($availableTags as $tag)
                                <option value="{{ $tag->name }}"></option>
                            @endforeach
                        @else
                            {{-- Debugging option: If you see this in dev tools, your Controller is broken --}}
                            <option value="ERROR_NO_TAGS_LOADED"></option>
                        @endif
                    </datalist>
                </div>   
            </form>
        </div>
        {{-- ACTION ROW --}}
        <div class="flex items-center gap-6 text-sm text-gray-600 pt-4 border-t border-gray-100">

            {{-- Voting --}}
            @auth
                @can('vote', $question)
                    <button 
                        class="vote-btn question-upvote-btn {{ $questionUserVote === '+1' ? 'text-green-600 font-semibold' : 'hover:text-green-600' }} transition"
                        data-question-id="{{ $question->id }}"
                        data-vote-value="+1"
                    >
                        Upvote
                    </button>
                    <button 
                        class="vote-btn question-downvote-btn {{ $questionUserVote === '-1' ? 'text-red-600 font-semibold' : 'hover:text-red-600' }} transition"
                        data-question-id="{{ $question->id }}"
                        data-vote-value="-1"
                    >
                        Downvote
                    </button>
                @endcan
            @else
                <span class="text-gray-400">Upvote</span>
                <span class="text-gray-400">Downvote</span>
            @endauth

            {{-- EDIT / SAVE / CANCEL --}}
            @auth
                @can('update', $question)
                    <button 
                        id="edit-btn-{{ $question->id }}" 
                        class="hover:text-yellow-500 transition"
                    >
                        Edit
                    </button>
                    <button 
                        id="save-edit-btn-{{ $question->id }}"
                        class="hidden hover:text-blue-600 transition"
                    >
                        Save
                    </button>

                    <button 
                        id="cancel-edit-btn-{{ $question->id }}" 
                        class="hidden hover:text-yellow-500 transition"
                    >
                        Cancel
                    </button>
                @endcan

                @can('delete', $question)
                    <form action="{{ route('questions.destroy', $question->id) }}" method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this question? This cannot be undone.');"
                        class="inline-block">
                        @csrf
                        @method('DELETE')
                        <button id="delete-btn-{{ $question->id }}" class="text-red-600 hover:text-red-800 transition">
                            Delete
                        </button>
                    </form>
                @endcan
            @endauth

            {{-- Vote count --}}
            <span class="ml-auto">
                <span id="vote-count-question-{{ $question->id }}" class="font-semibold">
                    {{ $questionVoteCount }}
                </span>
                votes
            </span>
        </div>
    </div> 

    {{-- Create Answer --}}
    @auth
        @if (!$question->content->is_deleted)
            <div class="my-8">
                <form id="answer-form" action="{{ route('answers.store', $question->id) }}" method="POST" class="space-y-4">
                    <div class="flex flex-row justify-between items-center">
                        <h3 class="text-xl font-semibold mb-3">Your Answer</h3>
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                            Submit Answer
                        </button>
                    </div>
                    @csrf

                    <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                        placeholder="Write your answer here..."></textarea>
                </form>
            </div>
        @endif
    @endauth

    @guest
        <p class="mt-6 text-gray-600">
            <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post an answer.
        </p>
    @endguest

    {{-- Answers --}}
    <h2 class="text-2xl font-semibold mb-4">Answers</h2>
    <div id="answers-container" class="space-y-4">
        @forelse($question->answers as $answer)
            @php
                $voteCount = $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
                $userVote = auth()->check() ? $answer->votes->firstWhere('id_voter', auth()->id())?->value : null;
            @endphp
            <div id="answer-{{ $answer->id }}">
                <div class="answer-card bg-white border rounded shadow p-6 hover:shadow-lg transition">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <img 
                                src="{{ $answer->content->author->getProfilePicture() }}" 
                                alt="{{ $answer->content->author->username ?? 'Unknown' }}" 
                                class="w-6 h-6 rounded-full object-cover"
                            >
                            <a href="{{ url('/users/' . ($answer->content->author->username ?? '')) }}" class="text-sm text-gray-600 hover:text-blue-600 transition truncate">{{ $answer->content->author->username ?? 'Unknown' }}</a>
                        </div>
                        {{-- Metadata Right --}}
                        <div class="text-xs text-gray-500 text-right flex whitespace-nowrap overflow-hidden text-ellipsis flex-shrink-0">
                            <span>Answered {{ \Carbon\Carbon::parse($answer->content->creation_date)->diffForHumans() }}</span>
                            @if($answer->content->last_edited_date && (string)$answer->content->last_edited_date !== (string)$answer->content->creation_date)
                                <span class="ml-2">/&nbsp;&nbsp;Edited {{ \Carbon\Carbon::parse($answer->content->last_edited_date)->diffForHumans() }} by <a href="{{ url('/users/' . ($answer->content->lastEditor->username ?? '')) }}" class="text-blue-500 hover:text-blue-700">{{ $answer->content->lastEditor->username ?? 'Unknown' }}</a></span>
                            @endif
                        </div>
                    </div>
                    {{-- Display --}}
                    <p id="display-answer-{{ $answer->id }}" class="text-gray-700 mb-4 leading-relaxed">
                        {!! nl2br(e($answer->content->content_body)) !!}
                    </p>
                    {{-- Inline Edit Box --}}
                    <div id="edit-answer-container-{{ $answer->id }}" class="hidden mb-4">
                        <form action="{{ route('answers.update', $answer->id) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <textarea
                                id="answer-input-{{ $answer->id }}"
                                name="content_body"
                                rows="3"
                                class="w-full border rounded p-2"
                            >{{ $answer->content->content_body }}</textarea>
                        </form>
                    </div>

                    {{-- Unified action row --}}
                    <div class="flex items-center gap-6 text-sm text-gray-600 pt-3 border-t border-gray-100">
                        {{-- Voting --}}
                        @auth
                            @can('vote', $answer)
                                <button 
                                    class="vote-btn upvote-btn {{ $userVote === '+1' ? 'text-green-600 font-semibold' : 'hover:text-green-600' }} transition"
                                    data-answer-id="{{ $answer->id }}"
                                    data-vote-value="+1">
                                    Upvote
                                </button>
                                <button 
                                    class="vote-btn downvote-btn {{ $userVote === '-1' ? 'text-red-600 font-semibold' : 'hover:text-red-600' }} transition"
                                    data-answer-id="{{ $answer->id }}"
                                    data-vote-value="-1">
                                    Downvote
                                </button>
                            @else
                                <span class="text-gray-400">Upvote</span>
                                <span class="text-gray-400">Downvote</span>
                            @endcan
                        @else
                            <span class="text-gray-400">Upvote</span>
                            <span class="text-gray-400">Downvote</span>
                        @endauth
                        {{-- Reply --}}
                        @can('reply', $answer)
                        <button onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')" class="hover:text-blue-600 transition">
                            Reply
                        </button>
                        @endcan

                        {{-- Edit --}}
                        @can('update', $answer)
                            <button id="edit-answer-btn-{{ $answer->id }}" class="hover:text-yellow-500 transition">
                                Edit
                            </button>

                            <button id="save-answer-btn-{{ $answer->id }}" class="hidden hover:text-blue-600 transition">
                                Save
                            </button>

                            <button id="cancel-answer-btn-{{ $answer->id }}" class="hidden hover:text-yellow-500 transition">
                                Cancel
                            </button>
                        @endcan

                        {{-- Delete --}}
                        @can('delete', $answer)
                            <form
                                action="{{ route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) }}"
                                method="POST" class="inline-block"
                            >
                                @csrf
                                @method('DELETE')
                                <button id="delete-answer-btn-{{ $answer->id }}" class="text-red-600 hover:text-red-800 transition">
                                    Delete
                                </button>
                            </form>
                        @endcan

                        {{-- Vote Count --}}
                        <span class="ml-auto">
                            <span id="vote-count-{{ $answer->id }}" class="font-semibold">{{ $voteCount }}</span>
                            votes
                        </span>
                    </div>
                </div>
            </div>

            {{-- Reply Form for Answer --}}
            @auth
                <div id="reply-answer-form-{{ $answer->id }}" class="mt-4 ml-4 hidden">
                    <div class="bg-white p-4 rounded border border-gray-300 shadow-sm">
                        {{-- Author info (current user) --}}
                        <div class="mb-2">
                            <span class="text-xs text-gray-600">
                                {{ auth()->user()->username ?? 'You' }}
                            </span>
                        </div>

                        {{-- Reply textarea --}}
                        <form action="{{ route('answers.comments.store', $answer->id) }}"
                            method="POST"
                            class="reply-form">
                            @csrf
                            <textarea name="content_body"
                                    rows="3"
                                    class="w-full border rounded p-2 text-sm"
                                    placeholder="Write a reply..."></textarea>

                            {{-- Unified action row --}}
                            <div class="flex items-center gap-4 text-xs text-gray-600 pt-2 border-t border-gray-100 mt-2">
                                {{-- Post --}}
                                <button type="submit"
                                        class="px-3 py-1 rounded hover:text-blue-600 transition">
                                    Post
                                </button>
                                
                                {{-- Cancel --}}
                                <button type="button"
                                        onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')"
                                        class="hover:text-yellow-500 transition">
                                    Cancel
                                </button>

                            </div>
                        </form>
                    </div>
                </div>
            @endauth

            {{-- Comments --}}
            @if($answer->comments && $answer->comments->count() > 0)
                <div class="ml-8 mt-2 space-y-2 pl-4 border-l-2 border-gray-200">
                    @foreach($answer->comments as $comment)
                        @include('partials.comment', ['comment' => $comment])
                    @endforeach
                </div>
            @endif
            {{-- End Comments --}}
    
        @empty
            <p class="text-gray-600 no-answers-msg">No answers yet.</p>
        @endforelse
    </div>

@endsection
