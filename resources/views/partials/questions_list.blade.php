<div class="space-y-4">
    @forelse($questions as $question)
        @include('partials.question-card', ['question' => $question])
    @empty
        <p class="text-gray-600">No questions found.</p>
    @endforelse
</div>

<div class="mt-6">
    {{ $questions->withQueryString()->links() }}
</div>