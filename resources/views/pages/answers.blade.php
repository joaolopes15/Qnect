@extends('layouts.app')

@section('content')
<div class="p-8">
    <h1 class="text-2xl font-bold mb-4">All Answers</h1>

    @forelse ($answers as $answer)
        <div class="border p-4 rounded-xl mb-3 shadow-sm">
            <h2 class="text-xl font-semibold text-blue-700">
                {{ $answer->question->content->title ?? '(untitled question)' }}
            </h2>
            <p class="text-gray-600 mb-2">{{ $answer->content->content_body ?? '(no answer content)' }}</p>
            <p class="text-sm text-gray-400">Votes: {{ $answer->vote_count }}</p>
        </div>
    @empty
        <p>No answers found.</p>
    @endforelse
</div>
@endsection
