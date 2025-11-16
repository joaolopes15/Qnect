@extends('layouts.app')

@section('content')
<div class="container">
    {{-- Question --}}
    <div class="question-card border p-6 rounded shadow mb-6">
        <h1 class="text-3xl font-bold mb-2">{{ $question->title }}</h1>
        <p class="mb-4">{{ $question->content->content_body ?? '' }}</p>
        <p class="text-sm text-gray-500">
            Author: {{ $question->content->author->username ?? 'Unknown' }} | 
            Votes: {{ $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
        </p>
        <div class="tags mt-2 mb-4">
            @foreach($question->tags as $tag)
                <span class="bg-blue-200 px-2 py-1 rounded mr-1">{{ $tag->name }}</span>
            @endforeach
        </div>
    </div>

    {{-- Answers --}}
    <h2 class="text-2xl font-semibold mb-4">Answers</h2>
    <div class="answers-list mb-6">
        @forelse($question->answers as $answer)
            <div class="answer-card border p-4 mb-3 rounded shadow">
                <p>{{ $answer->content->content_body ?? '' }}</p>
                <p class="text-xs text-gray-500">
                    Author: {{ $answer->content->author->username ?? 'Unknown' }} | 
                    Votes: {{ $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
                </p>
            </div>
        @empty
            <p>No answers yet.</p>
        @endforelse
    </div>

</div>
@endsection
