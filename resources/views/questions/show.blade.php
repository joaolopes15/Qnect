@extends('layouts.app')

@section('content')
{{-- Question --}}
<div class="question-card bg-white border rounded shadow p-6 mb-6">
    <h1 class="text-3xl font-bold mb-3">{{ $question->title }}</h1>
    <p class="mb-4 text-gray-700">{{ $question->content->content_body ?? '' }}</p>
    <p class="text-sm text-gray-500 mb-4">
        Author: {{ $question->content->author->username ?? 'Unknown' }} | 
        Votes: {{ $question->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
    </p>
    <div class="tags flex flex-wrap gap-2">
        @foreach($question->tags as $tag)
            <span class="bg-blue-200 text-blue-800 px-2 py-1 rounded text-sm">{{ $tag->name }}</span>
        @endforeach
    </div>
</div>

{{-- Answers --}}
<h2 class="text-2xl font-semibold mb-4">Answers</h2>
<div class="space-y-4">
    @forelse($question->answers->sortByDesc(fn($a) => $a->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1)) as $answer)
        <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition">
            <p class="text-gray-700 mb-2">{{ $answer->content->content_body ?? '' }}</p>
            <p class="text-xs text-gray-500">
                Author: {{ $answer->content->author->username ?? 'Unknown' }} | 
                Votes: {{ $answer->votes->sum(fn($v) => $v->value === '+1' ? 1 : -1) }}
            </p>
        </div>
    @empty
        <p class="text-gray-600">No answers yet.</p>
    @endforelse
</div>
@endsection
