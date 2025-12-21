@props(['question', 'showAuthor' => true])

<article
    class="p-4 block group relative bg-white rounded-lg border border-gray-200 shadow-sm space-y-2 hover:shadow-md transition-shadow">
    <header class="flex flex-col mb-1">
        @if ($showAuthor)
            <div class="flex flex-row items-center gap-2 relative z-10 w-fit">
                <img src="{{ $question->content->author->getProfilePicture() }}"
                    alt="{{ $question->content->author->username }}" class="w-6 h-6 rounded-full object-cover">
                <span>
                    <a href="{{ url('/users/' . $question->content->author->username) }}"
                        class="text-sm font-semibold text-gray-600 hover:text-brand-600 transition-colors">{{ $question->content->author->username }}</a>
                    •
                    <span class="text-xs text-gray-600">{{ $question->content->creation_date->diffForHumans() }}</span>
                </span>
            </div>
        @else
            <p class="text-xs text-gray-600">{{ $question->content->creation_date->diffForHumans() }}</p>
        @endif
        <h2 class="text-lg font-semibold text-gray-900 {{ $showAuthor ? 'mt-2' : '' }}">
            <a href="{{ route('questions.show', ['id' => $question->id]) }}" class="before:absolute before:inset-0">
                {{ $question->title }}
            </a>
        </h2>
    </header>
    <section class="text-gray-800 prose max-w-full text-sm wrap-break-word">
        @php
            $maxChars = 300;
            $body = $question->content->content_body;
            $truncated = mb_strlen($body) > $maxChars ? mb_substr($body, 0, $maxChars) . '...' : $body;
        @endphp
        {!! nl2br(e($truncated)) !!}
    </section>
    <section class="flex flex-row space-x-2 relative z-10 w-fit">
        @foreach ($question->tags as $tag)
            <a href="{{ route('search.results', ['q' => '[' . $tag->name . ']', 'sort' => 'relevance']) }}"
                class="px-1 bg-gray-100 text-gray-700 text-xs rounded-sm hover:bg-gray-200 transition-colors"
                onclick="event.stopPropagation();">{{ $tag->name }}</a>
        @endforeach
    </section>
    <footer class="flex flex-row space-x-2 relative z-10 w-fit">
        @can('vote', $question)
            @php
                $voteCount = $question->vote_count ?? 0;
                $userVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;
                $voteStyle = '';
                if ($voteCount > 0) {
                    $voteStyle = 'bg-brand-50 text-brand-600';
                } elseif ($voteCount <= 0) {
                    $voteStyle = 'bg-red-50 text-red-600';
                }
            @endphp
            <div class="vote-btn question-upvote-btn px-2 py-1 rounded-md flex flex-row space-x-1 {{ $userVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} text-xs cursor-pointer transition-colors"
                data-question-id="{{ $question->id }}" data-vote-value="+1"
                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-arrow-big-up-icon lucide-arrow-big-up w-4 h-4">
                    <path
                        d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" />
                </svg>
                <span>Upvote</span>
            </div>
            <div class="px-2 py-1 rounded-md flex flex-row space-x-1 text-xs select-none {{ $voteStyle }}">
                <span id="vote-count-question-{{ $question->id }}">{{ $voteCount }}</span>
            </div>
            <div class="vote-btn question-downvote-btn px-2 py-1 rounded-md flex flex-row space-x-1 {{ $userVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} text-xs cursor-pointer transition-colors"
                data-question-id="{{ $question->id }}" data-vote-value="-1"
                data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-arrow-big-down-icon lucide-arrow-big-down w-4 h-4">
                    <path
                        d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" />
                </svg>
                <span>Downvote</span>
            </div>
        @endcan
        <div class="px-2 py-1 rounded-md flex flex-row space-x-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors"
            onclick="navigator.clipboard.writeText('{{ route('questions.show', ['id' => $question->id]) }}').then(() => window.showToast('Link copied to clipboard!', 'info'))">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="lucide lucide-share2-icon lucide-share-2 w-4 h-4">
                <circle cx="18" cy="5" r="3" />
                <circle cx="6" cy="12" r="3" />
                <circle cx="18" cy="19" r="3" />
                <line x1="8.59" x2="15.42" y1="13.51" y2="17.49" />
                <line x1="15.41" x2="8.59" y1="6.51" y2="10.49" />
            </svg>
            <span>Share</span>
        </div>
        @auth
            @php
                $isQuestionAuthor = $question->content->id_author == auth()->id();
                $isFollowingQuestion = auth()->user()->isFollowingQuestion($question->id);
            @endphp
            
            @if($isQuestionAuthor)
                <div class="px-2 py-1 rounded-md flex flex-row space-x-1 bg-gray-200 text-gray-700 text-xs font-semibold">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span>Following</span>
                </div>
            @else
                <button 
                    class="follow-btn-list px-2 py-1 rounded-md flex flex-row space-x-1 {{ $isFollowingQuestion ? 'bg-gray-200 text-gray-700 font-semibold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800' }} text-xs cursor-pointer transition-colors"
                    data-question-id="{{ $question->id }}"
                    data-is-following="{{ $isFollowingQuestion ? 'true' : 'false' }}"
                    onclick="event.stopPropagation();"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span class="follow-text">
                        {{ $isFollowingQuestion ? 'Following' : 'Follow' }}
                    </span>
                </button>
            @endif
        @endauth
    </footer>
</article>
