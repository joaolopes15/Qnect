@props(['answer', 'question'])

@php
    $voteCount = $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
    $userVote = auth()->check() ? $answer->votes->firstWhere('id_voter', auth()->id())?->value : null;
    $isAccepted = $answer->isAccepted();
    $aVoteStyle = '';
    if ($voteCount > 0) {
        $aVoteStyle = 'bg-brand-50 text-brand-600';
    } elseif ($voteCount < 0) {
        $aVoteStyle = 'bg-red-50 text-red-600';
    } else {
        $aVoteStyle = 'bg-gray-100 text-gray-700';
    }
@endphp

<div id="answer-{{ $answer->id }}" class="group" data-is-accepted="{{ $isAccepted ? 'true' : 'false' }}" data-is-deleted="{{ $answer->content->is_deleted ? 'true' : 'false' }}">
    <div
        class="answer-card bg-white border {{ $isAccepted ? 'border-green-400 ring-2 ring-green-100' : 'border-gray-200' }} rounded-lg shadow-sm hover:shadow-md transition-shadow overflow-hidden">
        <div class="bg-white p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ $answer->content->author->getProfilePicture() }}"
                        alt="{{ $answer->content->author->username ?? 'Unknown' }}"
                        class="w-10 h-10 rounded-full object-cover ring-2 ring-white shadow-sm">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ url('/users/' . ($answer->content->author->username ?? '')) }}"
                                class="text-sm font-semibold text-gray-900 hover:text-brand-600 transition-colors">
                                {{ $answer->content->author->username ?? 'Unknown' }}
                            </a>
                            <span class="text-xs text-gray-500">answered
                                {{ \Carbon\Carbon::parse($answer->content->creation_date)->diffForHumans() }}</span>
                        </div>
                        @if (
                            $answer->content->last_edited_date &&
                                (string) $answer->content->last_edited_date !== (string) $answer->content->creation_date)
                            <span class="text-xs text-gray-400 flex items-center gap-1 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" class="w-3 h-3">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                </svg>
                                edited {{ \Carbon\Carbon::parse($answer->content->last_edited_date)->diffForHumans() }}
                            </span>
                        @endif
                    </div>
                </div>
                @if ($isAccepted)
                    <div id="accepted-badge-{{ $answer->id }}" class="flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                            <polyline points="20 6 9 17 4 12" />
                        </svg>
                        Accepted Answer
                    </div>
                @endif
            </div>
        </div>

        <div class="px-4">
            <div id="display-answer-{{ $answer->id }}" class="prose max-w-none text-gray-800 leading-relaxed">
                {!! nl2br(e($answer->content->content_body)) !!}
            </div>

            <div id="edit-answer-container-{{ $answer->id }}" class="hidden">
                <form action="{{ route('answers.update', $answer->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <label class="block text-sm font-medium text-gray-700 mb-2">Edit your answer</label>
                    <textarea id="answer-input-{{ $answer->id }}" name="content_body" rows="6"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">{{ $answer->content->content_body }}</textarea>
                </form>
            </div>
        </div>

        <div class="p-4 bg-white">
            <div class="flex items-center gap-2 text-xs flex-wrap">
                @can('vote', $answer)
                    <div id="answer-upvote-btn-{{ $answer->id }}" class="vote-btn answer-upvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $userVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} cursor-pointer transition-colors"
                        data-answer-id="{{ $answer->id }}" data-vote-value="+1"
                        data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                            <path
                                d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" />
                        </svg>
                        <span>Upvote</span>
                    </div>

                    <div id="answer-vote-count-container-{{ $answer->id }}" class="px-2 py-1 rounded-md text-xs select-none {{ $aVoteStyle }}">
                        <span id="vote-count-answer-{{ $answer->id }}">{{ $voteCount }}</span>
                    </div>

                    <div id="answer-downvote-btn-{{ $answer->id }}" class="vote-btn answer-downvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $userVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} cursor-pointer transition-colors"
                        data-answer-id="{{ $answer->id }}" data-vote-value="-1"
                        data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                            <path
                                d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" />
                        </svg>
                        <span>Downvote</span>
                    </div>
                @endcan

                <div class="flex-1"></div>

                @auth
                        @can('reply', $answer)
                            <button id="reply-answer-btn-{{ $answer->id }}" onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')"
                                class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 cursor-pointer transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                </svg>
                                Reply
                            </button>
                        @endcan

                        @can('update', $answer)
                            <button id="edit-answer-btn-{{ $answer->id }}"
                                class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 cursor-pointer transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                                </svg>
                                Edit
                            </button>
                            <button id="save-answer-btn-{{ $answer->id }}"
                                class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 font-medium cursor-pointer transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                    <polyline points="20 6 9 17 4 12" />
                                </svg>
                                Save
                            </button>
                            <button id="cancel-answer-btn-{{ $answer->id }}"
                                class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 cursor-pointer transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                                    <line x1="18" y1="6" x2="6" y2="18" />
                                    <line x1="6" y1="6" x2="18" y2="18" />
                                </svg>
                                Cancel
                            </button>
                        @endcan

                        @can('delete', $answer)
                            <button id="delete-answer-btn-{{ $answer->id }}"
                                class="px-2 py-1 rounded-md flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 cursor-pointer transition-colors delete-answer-btn"
                                data-answer-id="{{ $answer->id }}" data-question-id="{{ $question->id }}"
                                data-delete-url="{{ route('answers.destroy', ['question' => $question->id, 'answer' => $answer->id]) }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    class="w-3.5 h-3.5">
                                    <polyline points="3 6 5 6 21 6" />
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                </svg>
                                Delete
                            </button>
                        @endcan

                        @if ($isAccepted)
                            @can('unaccept', $answer)
                                <button id="unaccept-answer-btn-{{ $answer->id }}"
                                    class="px-2 py-1 rounded-md flex items-center gap-1 bg-green-100 text-green-700 hover:bg-green-200 hover:text-green-800 cursor-pointer transition-colors unaccept-answer-btn"
                                    data-answer-id="{{ $answer->id }}"
                                    data-unaccept-url="{{ route('answers.unaccept', $answer->id) }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        class="w-3.5 h-3.5">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    Unaccept
                                </button>
                            @endcan
                        @else
                            @can('accept', $answer)
                                <button id="accept-answer-btn-{{ $answer->id }}"
                                    class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-700 cursor-pointer transition-colors accept-answer-btn"
                                    data-answer-id="{{ $answer->id }}"
                                    data-accept-url="{{ route('answers.accept', $answer->id) }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                        class="w-3.5 h-3.5">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    Accept
                                </button>
                            @endcan
                        @endif
                    @endauth
                </div>
        </div>
    </div>

    <div id="reply-answer-form-{{ $answer->id }}" class="ml-12 mt-4 hidden">
        <div class="bg-linear-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
            <div class="flex items-center gap-2 mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-blue-600">
                    <polyline points="9 11 12 14 22 4" />
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                </svg>
                <span class="text-sm font-medium text-blue-900">Reply to
                    {{ $answer->content->author->username ?? 'user' }}</span>
            </div>
            <form action="{{ route('answers.comments.store', $answer->id) }}" method="POST" class="reply-form">
                @csrf
                <textarea name="content_body" rows="3"
                    class="w-full px-3 py-2 border border-blue-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 text-sm bg-white"
                    placeholder="Write your reply..."></textarea>
                <div class="flex justify-end gap-2 mt-3">
                    <button type="button" onclick="toggleReplyForm('reply-answer-form-{{ $answer->id }}')"
                        class="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer">Cancel</button>
                    <button type="submit"
                        class="px-4 py-2 text-sm bg-brand-600 text-white rounded-lg hover:bg-brand-700 shadow-sm transition-colors cursor-pointer">Post
                        Reply</button>
                </div>
            </form>
        </div>
    </div>

    @if ($answer->comments && $answer->comments->count() > 0)
        <div class="ml-12 mt-4 space-y-3 pl-4 border-l-2 border-gray-100">
            @foreach ($answer->comments as $comment)
                @include('partials.comment', ['comment' => $comment])
            @endforeach
        </div>
    @endif
</div>
