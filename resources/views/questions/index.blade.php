@extends('layouts.app')

@section('content')
<div class="p-8">
    <h1 class="text-2xl font-bold mb-4">All Questions</h1>

    @forelse ($questions as $question)
        <div class="border p-4 rounded-xl mb-3 shadow-sm">
            <h2 class="text-xl font-semibold">{{ $question->title }}</h2>
            <p class="text-gray-600">{{ $question->content->content_body ?? '(no content body)' }}</p>
            <p class="text-sm text-gray-400">Votes: {{ $question->vote_count }}</p>
        </div>
    @empty
        <p>No questions found.</p>
    @endforelse
</div>
@endsection
