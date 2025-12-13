<div class="space-y-4">
    @forelse($questions as $question)
        @php
            $voteCount = $question->vote_count ?? 0;
            $userVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;
        @endphp
        <div class="question-card bg-white border rounded shadow p-6 hover:shadow-lg transition">
            <div class="mb-3 flex items-center gap-2">
                <img 
                    src="{{ $question->content->author->getProfilePicture() }}" 
                    alt="{{ $question->content->author->username ?? 'Unknown' }}" 
                    class="w-6 h-6 rounded-full object-cover"
                >
                <a href="{{ url('/users/' . ($question->content->author->username ?? '')) }}" class="text-sm text-gray-600 hover:text-blue-600 transition">{{ $question->content->author->username ?? 'Unknown' }}</a>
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
                    <a href="{{ route('questions.list', ['search' => '[' . $tag->name . ']']) }}" class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium hover:bg-blue-200 transition">{{ $tag->name }}</a>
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
    {{ $questions->withQueryString()->links() }}
</div>