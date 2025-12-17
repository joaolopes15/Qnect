@extends('layouts.app')

@section('content')
    <div class="max-w-6xl mx-auto px-3 py-2 gap-3">
        @php
            $questionVoteCount = $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
            $questionUserVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;

            $qVoteStyle = '';
            if ($questionVoteCount > 0) {
                $qVoteStyle = 'bg-brand-50 text-brand-600';
            } else {
                $qVoteStyle = 'bg-red-50 text-red-600';
            }
        @endphp

        <div id="question-card-{{ $question->id }}"
            class="bg-white rounded-lg shadow-sm hover:shadow-md transition-shadow border border-gray-200 mb-8">
            <div class="p-4">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $question->content->author->getProfilePicture() }}"
                            alt="{{ $question->content->author->username ?? 'Unknown' }}"
                            class="w-10 h-10 rounded-full object-cover">
                        <div>
                            <div class="flex items-center gap-2">
                                <a href="{{ url('/users/' . ($question->content->author->username ?? '')) }}"
                                    class="font-semibold text-gray-900 hover:text-brand-600 transition-colors">
                                    {{ $question->content->author->username ?? 'Unknown' }}
                                </a>
                                <span class="text-xs text-gray-500">•
                                    {{ \Carbon\Carbon::parse($question->content->creation_date)->diffForHumans() }}</span>
                            </div>
                            @if (
                                $question->content->last_edited_date &&
                                    (string) $question->content->last_edited_date !== (string) $question->content->creation_date)
                                <div class="text-xs text-gray-400">
                                    edited
                                    {{ \Carbon\Carbon::parse($question->content->last_edited_date)->diffForHumans() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div id="display-container-{{ $question->id }}">
                    <h1 class="text-3xl font-bold text-gray-900 mb-4 leading-tight max-w-4xl"
                        id="title-display-{{ $question->id }}">
                        {{ $question->title }}
                    </h1>

                    <div class="prose max-w-none text-gray-800 mb-4 leading-relaxed" id="body-display-{{ $question->id }}">
                        {!! nl2br(e($question->content->content_body)) !!}
                    </div>

                    <div class="flex flex-wrap gap-2 mb-4 tags">
                        @foreach ($question->tags as $tag)
                            <a href="{{ route('questions.list', ['search' => '[' . $tag->name . ']']) }}"
                                class="px-1 bg-gray-100 text-gray-700 text-xs rounded-sm hover:bg-gray-200 transition-colors">
                                {{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div id="edit-container-{{ $question->id }}" class="hidden mb-6">
                    <form action="{{ route('questions.update', $question->id) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="title-input-{{ $question->id }}"
                                class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                            <input id="title-input-{{ $question->id }}" type="text" name="title"
                                value="{{ old('title', $question->title) }}"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label for="body-input-{{ $question->id }}"
                                class="block text-sm font-medium text-gray-700 mb-1">Content</label>
                            <textarea id="body-input-{{ $question->id }}" name="content_body" rows="8"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('content_body', $question->content->content_body) }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tags</label>
                            <div class="relative">
                                <input type="text" id="tags-search-{{ $question->id }}"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                    placeholder="Search tags..." autocomplete="off">
                                <div id="tags-dropdown-{{ $question->id }}"
                                    class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                                    @if (isset($availableTags) && $availableTags->count() > 0)
                                        @foreach ($availableTags as $tag)
                                            <label
                                                class="flex items-center px-3 py-2 hover:bg-gray-50 cursor-pointer tag-option"
                                                data-tag-name="{{ strtolower($tag->name) }}">
                                                <input type="checkbox" name="tags[]" value="{{ $tag->name }}"
                                                    class="mr-2 rounded border-gray-300 text-brand-600 focus:ring-brand-500"
                                                    {{ in_array($tag->name, $question->tags->pluck('name')->toArray()) ? 'checked' : '' }}>
                                                <span class="text-sm text-gray-700">{{ $tag->name }}</span>
                                            </label>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                            <input type="hidden" name="tags" id="tags-input-{{ $question->id }}">
                            <div id="selected-tags-{{ $question->id }}" class="flex flex-wrap gap-2 mt-2">
                                @foreach ($question->tags as $tag)
                                    <span
                                        class="inline-flex items-center px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-sm selected-tag"
                                        data-tag="{{ $tag->name }}">
                                        {{ $tag->name }}
                                        <button type="button" class="ml-1 text-gray-500 hover:text-red-600"
                                            onclick="removeTag('{{ $question->id }}', '{{ $tag->name }}')">&times;</button>
                                    </span>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Select at least one tag. Click to search and select.</p>
                        </div>
                    </form>
                </div>

                <div class="flex flex-row justify-between items-center">
                    <div id="voting-actions-{{ $question->id }}"
                        class="flex items-center gap-2 pt-4 border-t border-gray-50">
                        <div class="vote-btn question-upvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $questionUserVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} text-xs cursor-pointer transition-colors"
                            data-question-id="{{ $question->id }}" data-vote-value="+1"
                            data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                <path
                                    d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" />
                            </svg>
                            <span>Upvote</span>
                        </div>
                        <div class="px-2 py-1 rounded-md text-xs select-none {{ $qVoteStyle }}">
                            <span id="vote-count-question-{{ $question->id }}">{{ $questionVoteCount }}</span>
                        </div>
                        <div class="vote-btn question-downvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $questionUserVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} text-xs cursor-pointer transition-colors"
                            data-question-id="{{ $question->id }}" data-vote-value="-1"
                            data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                <path
                                    d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" />
                            </svg>
                            <span>Downvote</span>
                        </div>
                        <div class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors"
                            onclick="navigator.clipboard.writeText('{{ route('questions.show', ['id' => $question->id]) }}'); window.showToast('Link copied to clipboard', 'info');">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="w-4 h-4">
                                <circle cx="18" cy="5" r="3" />
                                <circle cx="6" cy="12" r="3" />
                                <circle cx="18" cy="19" r="3" />
                                <line x1="8.59" x2="15.42" y1="13.51" y2="17.49" />
                                <line x1="15.41" x2="8.59" y1="6.51" y2="10.49" />
                            </svg>
                            <span>Share</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-4">
                        @auth
                            @can('update', $question)
                                <button id="edit-btn-{{ $question->id }}"
                                    class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors">Edit</button>
                                <button id="save-edit-btn-{{ $question->id }}"
                                    class="hidden px-2 py-1 rounded-md items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 text-xs font-medium cursor-pointer transition-colors">Save</button>
                                <button id="cancel-edit-btn-{{ $question->id }}"
                                    class="hidden px-2 py-1 rounded-md items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors">Cancel</button>
                            @endcan
                            @can('delete', $question)
                                <button id="delete-btn-{{ $question->id }}"
                                    class="px-2 py-1 rounded-md flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 text-xs cursor-pointer transition-colors delete-question-btn"
                                    data-question-id="{{ $question->id }}" data-question-title="{{ $question->title }}"
                                    data-delete-url="{{ route('questions.destroy', $question->id) }}">
                                    Delete
                                </button>
                            @endcan
                        @endauth
                    </div>
                </div>
            </div>
        </div>

        {{-- Answer Input --}}
        @auth
            @if (!$question->content->is_deleted)
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Your Answer</h3>
                    <form id="answer-form" action="{{ route('answers.store', $question->id) }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <textarea name="content_body" rows="5"
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                placeholder="Write your answer here..."></textarea>
                        </div>
                        <div class="flex justify-end">
                            <button type="submit"
                                class="bg-brand-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-brand-700 transition-colors shadow-sm">
                                Post Answer
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        @else
            <div class="bg-blue-50 border border-blue-100 rounded-lg p-6 mb-8 text-center">
                <p class="text-blue-800">
                    Please <a href="{{ route('login') }}" class="font-semibold underline hover:text-blue-900">log in</a> to
                    post an answer.
                </p>
            </div>
        @endauth

        {{-- Answers List --}}
        <h2 class="text-xl font-bold text-gray-900 mb-4">
            {{ $question->answers->count() }} {{ Str::plural('Answer', $question->answers->count()) }}
        </h2>

        <div id="answers-container" class="space-y-6">
            @forelse($question->answers as $answer)
                @php
                    $voteCount = $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
                    $userVote = auth()->check() ? $answer->votes->firstWhere('id_voter', auth()->id())?->value : null;
                @endphp
                <div id="answer-{{ $answer->id }}" class="group">
                    <div
                        class="answer-card bg-white border border-gray-200 rounded-lg shadow-sm p-6 hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2">
                                <img src="{{ $answer->content->author->getProfilePicture() }}"
                                    alt="{{ $answer->content->author->username ?? 'Unknown' }}"
                                    class="w-8 h-8 rounded-full object-cover">
                                <span
                                    class="text-sm font-medium text-gray-900">{{ $answer->content->author->username ?? 'Unknown' }}</span>
                                <span class="text-xs text-gray-500">•
                                    {{ \Carbon\Carbon::parse($answer->content->creation_date)->diffForHumans() }}</span>
                            </div>
                            @if (
                                $answer->content->last_edited_date &&
                                    (string) $answer->content->last_edited_date !== (string) $answer->content->creation_date)
                                <span class="text-xs text-gray-400">edited</span>
                            @endif
                        </div>

                        {{-- Content --}}
                        <div id="display-answer-{{ $answer->id }}"
                            class="prose max-w-none text-gray-800 mb-4 leading-relaxed">
                            {!! nl2br(e($answer->content->content_body)) !!}
                        </div>

                        {{-- Edit Answer Form --}}
                        <div id="edit-answer-container-{{ $answer->id }}" class="hidden mb-4">
                            <form action="{{ route('answers.update', $answer->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <textarea id="answer-input-{{ $answer->id }}" name="content_body" rows="4"
                                    class="w-full border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ $answer->content->content_body }}</textarea>
                            </form>
                        </div>

                        {{-- Actions Footer --}}
                        <div class="flex items-center gap-2 pt-4 border-t border-gray-50 text-xs">
                            @php
                                $aVoteStyle = '';
                                if ($voteCount > 0) {
                                    $aVoteStyle = 'bg-brand-50 text-brand-600';
                                } elseif ($voteCount < 0) {
                                    $aVoteStyle = 'bg-red-50 text-red-600';
                                } else {
                                    $aVoteStyle = 'bg-gray-100 text-gray-700';
                                }
                            @endphp
                            {{-- Voting --}}
                            <div class="vote-btn answer-upvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $userVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} cursor-pointer transition-colors"
                                data-answer-id="{{ $answer->id }}" data-vote-value="+1"
                                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="w-4 h-4">
                                    <path
                                        d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" />
                                </svg>
                                <span>Upvote</span>
                            </div>

                            <div class="px-2 py-1 rounded-md text-xs select-none {{ $aVoteStyle }}">
                                <span id="vote-count-answer-{{ $answer->id }}">{{ $voteCount }}</span>
                            </div>

                            <div class="vote-btn answer-downvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $userVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} cursor-pointer transition-colors"
                                data-answer-id="{{ $answer->id }}" data-vote-value="-1"
                                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="w-4 h-4">
                                    <path
                                        d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" />
                                </svg>
                                <span>Downvote</span>
                            </div>

                            @auth
                                @can('reply', $answer)
                                    <button onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')"
                                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 cursor-pointer transition-colors">Reply</button>
                                @endcan

                                @can('update', $answer)
                                    <button id="edit-answer-btn-{{ $answer->id }}"
                                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 cursor-pointer transition-colors">Edit</button>
                                    <button id="save-answer-btn-{{ $answer->id }}"
                                        class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 font-medium cursor-pointer transition-colors">Save</button>
                                    <button id="cancel-answer-btn-{{ $answer->id }}"
                                        class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 cursor-pointer transition-colors">Cancel</button>
                                @endcan

                                @can('delete', $answer)
                                    <button id="delete-answer-btn-{{ $answer->id }}"
                                        class="px-2 py-1 rounded-md flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 cursor-pointer transition-colors delete-answer-btn"
                                        data-answer-id="{{ $answer->id }}" data-question-id="{{ $question->id }}"
                                        data-delete-url="{{ route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) }}">
                                        Delete
                                    </button>
                                @endcan
                            @endauth
                        </div>
                    </div>
                </div>

                {{-- Reply Form --}}
                <div id="reply-answer-form-{{ $answer->id }}" class="ml-12 mt-4 hidden">
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div class="text-xs text-gray-500 mb-2">Reply to
                            {{ $answer->content->author->username ?? 'user' }}</div>
                        <form action="{{ route('answers.comments.store', $answer->id) }}" method="POST"
                            class="reply-form">
                            @csrf
                            <textarea name="content_body" rows="3"
                                class="w-full border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm"
                                placeholder="Write a reply..."></textarea>
                            <div class="flex justify-end gap-2 mt-2">
                                <button type="button" onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')"
                                    class="px-3 py-1.5 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                                <button type="submit"
                                    class="px-3 py-1.5 text-sm bg-brand-600 text-white rounded-md hover:bg-brand-700 shadow-sm">Post
                                    Reply</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Comments --}}
                @if ($answer->comments && $answer->comments->count() > 0)
                    <div class="ml-12 space-y-3 pl-4 border-l-2 border-gray-100">
                        @foreach ($answer->comments as $comment)
                            @include('partials.comment', ['comment' => $comment])
                        @endforeach
                    </div>
                @endif
            @empty
                <div class="text-center py-12 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                    <p class="text-gray-500">No answers yet. Be the first to share your knowledge!</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
