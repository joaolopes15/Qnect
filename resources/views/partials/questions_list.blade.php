<div class="space-y-4">
    @forelse($questions as $question)
        @php
            $voteCount = $question->vote_count ?? 0;
            $userVote = auth()->check() ? $question->votes->firstWhere('id_voter', auth()->id())?->value : null;
        @endphp
        @include('partials.question-card', ['question' => $question])
    @empty
        <p class="text-gray-600">No questions found.</p>
    @endforelse
</div>

<div class="mt-6">
    {{ $questions->withQueryString()->links() }}
</div>