@props(['answer', 'showAuthor' => true])

<article
    class="block group relative bg-white rounded-lg border border-gray-200 shadow-sm hover:shadow-md transition-shadow">
    <div class="bg-gray-50 px-4 py-2 border-b border-gray-200 rounded-t-lg">
        <span class="text-xs text-gray-600">
            Answer to:
            <a href="{{ route('questions.show', $answer->question->id) }}"
                class="font-semibold text-brand-600 hover:text-brand-700 transition-colors relative z-10 w-fit">
                {{ $answer->question->title }}
            </a>
        </span>
    </div>

    <div class="p-4 space-y-2 h-fit">
        @if ($showAuthor)
            <header class="flex flex-row items-center gap-2">
                <img src="{{ $answer->content->author->getProfilePicture() }}"
                    alt="{{ $answer->content->author->username }}" class="w-6 h-6 rounded-full object-cover">
                <span>
                    <a href="{{ url('/users/' . $answer->content->author->username) }}"
                        class="text-sm font-semibold text-gray-600 hover:text-brand-600 transition-colors relative z-10">{{ $answer->content->author->username }}</a>
                    •
                    <p class="text-xs text-gray-600">{{ $answer->content->creation_date->diffForHumans() }}</p>
                </span>
            </header>
        @else
            <p class="text-xs text-gray-600">{{ $answer->content->creation_date->diffForHumans() }}</p>
        @endif

        <section class="text-gray-800 prose max-w-full text-sm wrap-break-word">
            <a href="{{ route('questions.show', $answer->question->id) }}#answer-{{ $answer->id }}" class="before:absolute before:inset-0">
                @php
                    $maxChars = 300;
                    $body = $answer->content->content_body;
                    $truncated = mb_strlen($body) > $maxChars ? mb_substr($body, 0, $maxChars) . '...' : $body;
                @endphp
                {!! nl2br(e($truncated)) !!}
            </a>
        </section>

        <footer class="flex flex-row space-x-2 relative z-10 w-fit">
            @can('vote', $answer)
                @php
                    $voteCount = $answer->content->votes_count ?? 0;
                    $userVote = auth()->check()
                        ? $answer->content->votes->firstWhere('id_voter', auth()->id())?->value
                        : null;
                    $voteStyle = '';
                    if ($voteCount > 0) {
                        $voteStyle = 'bg-brand-50 text-brand-600';
                    } elseif ($voteCount <= 0) {
                        $voteStyle = 'bg-red-50 text-red-600';
                    }
                @endphp
                <div class="vote-btn answer-upvote-btn px-2 py-1 rounded-md flex flex-row space-x-1 {{ $userVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700' }} text-xs cursor-pointer transition-colors"
                    data-answer-id="{{ $answer->id }}" data-vote-value="+1"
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
                    <span id="vote-count-answer-{{ $answer->id }}">{{ $voteCount }}</span>
                </div>
                <div class="vote-btn answer-downvote-btn px-2 py-1 rounded-md flex flex-row space-x-1 {{ $userVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700' }} text-xs cursor-pointer transition-colors"
                    data-answer-id="{{ $answer->id }}" data-vote-value="-1"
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
            <div class="px-2 py-1 rounded-md flex flex-row space-x-1 bg-gray-100 text-gray-700 text-xs">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-message-circle-icon lucide-message-circle w-4 h-4">
                    <path
                        d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719" />
                </svg>
                <span>{{ $answer->comments_count ?? 0 }}</span>
            </div>
            <div class="px-2 py-1 rounded-md flex flex-row space-x-1 bg-gray-100 text-gray-700 hover:bg-gray-200 hover:text-gray-800 text-xs cursor-pointer transition-colors"
                onclick="navigator.clipboard.writeText('{{ route('questions.show', $answer->question->id) }}#answer-{{ $answer->id }}'); window.showToast('Link copied to clipboard', 'info');">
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
        </footer>
    </div>
</article>
