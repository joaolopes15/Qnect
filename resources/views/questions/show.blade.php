@extends('layouts.app')

@section('content')
    <div class="max-w-6xl mx-auto px-3 py-2 gap-3">
        @php
            $questionVoteCount = $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1);
            $questionUserVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;

            $qVoteStyle = '';
            if ($questionVoteCount > 0) {
                $qVoteStyle = 'bg-brand-50 text-brand-600';
            } elseif ($questionVoteCount < 0) {
                $qVoteStyle = 'bg-red-50 text-red-600';
            } else {
                $qVoteStyle = 'bg-gray-100 text-gray-700';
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
                            @if ($question->content->last_edited_date && (string) $question->content->last_edited_date !== (string) $question->content->creation_date)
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
                            <a href="{{ route('search.results', ['q' => '[' . $tag->name . ']', 'sort' => 'relevance']) }}"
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
                            <label for="title-input-{{ $question->id }}" class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                            <input id="title-input-{{ $question->id }}" type="text" name="title"
                                value="{{ old('title', $question->title) }}"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>

                        <div>
                            <label for="body-input-{{ $question->id }}" class="block text-sm font-medium text-gray-700 mb-1">Content</label>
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
                                            <label class="flex items-center px-3 py-2 hover:bg-gray-50 cursor-pointer tag-option"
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
                            
                            <input type="hidden" name="tags" id="tags-input-{{ $question->id }}" value="{{ $question->tags->pluck('name')->implode(',') }}">
                            <div id="selected-tags-{{ $question->id }}" class="flex flex-wrap gap-2 mt-2">
                                @foreach ($question->tags as $tag)
                                    <span class="inline-flex items-center px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-sm selected-tag"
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

                <div class="flex lg:flex-row flex-col justify-between">
                    @can('vote', $question)
                        <div id="voting-actions-{{ $question->id }}" class="flex items-center gap-2 pt-4 border-t border-gray-50">
                            
                            <div class="vote-btn question-upvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $questionUserVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} text-xs cursor-pointer transition-colors"
                                data-question-id="{{ $question->id }}" data-vote-value="+1"
                                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" /></svg>
                                <span>Upvote</span>
                            </div>
                            <div class="px-2 py-1 rounded-md text-xs select-none {{ $qVoteStyle }}">
                                <span id="vote-count-question-{{ $question->id }}">{{ $questionVoteCount }}</span>
                            </div>
                            <div class="vote-btn question-downvote-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $questionUserVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} text-xs cursor-pointer transition-colors"
                                data-question-id="{{ $question->id }}" data-vote-value="-1"
                                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" /></svg>
                                <span>Downvote</span>
                            </div>

                        <div class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors"
                            onclick="navigator.clipboard.writeText('{{ route('questions.show', ['id' => $question->id]) }}'); window.showToast('Link copied to clipboard', 'info');">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><circle cx="18" cy="5" r="3" /><circle cx="6" cy="12" r="3" /><circle cx="18" cy="19" r="3" /><line x1="8.59" x2="15.42" y1="13.51" y2="17.49" /><line x1="15.41" x2="8.59" y1="6.51" y2="10.49" /></svg>
                            <span>Share</span>
                        </div>

                        @auth
                            @php
                                $isQuestionAuthor = $question->content->id_author == auth()->id();
                                $isFollowingQuestion = auth()->user()->isFollowingQuestion($question->id);
                            @endphp
                            
                            @if($isQuestionAuthor)
                                <div class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-200 text-gray-700 text-xs font-semibold">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                                    <span>Following</span>
                                </div>
                            @else
                                <button 
                                    id="follow-btn-{{ $question->id }}"
                                    class="follow-btn px-2 py-1 rounded-md flex items-center gap-1 {{ $isFollowingQuestion ? 'bg-gray-200 text-gray-700 font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800' }} text-xs cursor-pointer transition-colors"
                                    data-question-id="{{ $question->id }}"
                                    data-is-following="{{ $isFollowingQuestion ? 'true' : 'false' }}"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
                                    <span class="follow-text">
                                        {{ $isFollowingQuestion ? 'Following' : 'Follow' }}
                                    </span>
                                </button>
                            @endif
                        @endauth
                    </div>
                @endcan

                    <div class="flex items-center gap-2 pt-4 ml-auto">
                        @auth
                            @can('update', $question)
                                <button id="edit-btn-{{ $question->id }}"
                                    class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors">
                                    Edit
                                </button>
                                <button id="save-edit-btn-{{ $question->id }}" 
                                    class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 text-xs font-medium cursor-pointer transition-colors">
                                    Save
                                </button>
                                <button id="cancel-edit-btn-{{ $question->id }}" 
                                    class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors">
                                    Cancel
                                </button>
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

        @include('partials.answer-form', ['question' => $question])

        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
                {{ $question->answers->count() }} {{ Str::plural('Answer', $question->answers->count()) }}
            </h2>
        </div>

        <div id="answers-container" class="space-y-6">
            @forelse($question->answers as $answer)
                @include('partials.answer', ['answer' => $answer, 'question' => $question])
            @empty
                <div class="no-answers-msg text-center py-16 bg-linear-to-br from-gray-50 to-gray-100 rounded-lg border-2 border-dashed border-gray-300">
                    <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-4 shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="w-8 h-8 text-gray-400">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                        </svg>
                    </div>
                    <p class="text-gray-600 font-medium mb-1">No answers yet</p>
                    <p class="text-sm text-gray-500">Be the first to share your knowledge and help the community!</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection