<div class="space-y-4">
    @forelse($questions as $question)
        @include('partials.question-card', ['question' => $question])
    @empty
        @include('partials.no-content', [
            'icon' => 'question',
            'title' => 'No questions found'
        ])
    @endforelse
</div>

<div class="mt-6">
    {{ $questions->withQueryString()->links() }}
</div>