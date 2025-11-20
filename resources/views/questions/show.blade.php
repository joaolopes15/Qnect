@extends('layouts.app')

@section('content')
{{-- Question --}}
<div class="question-card bg-white border rounded shadow p-6 mb-6">
    <h1 class="text-3xl font-bold mb-3">{{ $question->title }}</h1>
    <p class="mb-4 text-gray-700">{!! nl2br(e($question->content->content_body)) !!}</p>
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

{{-- Edit Question --}}
@auth
@if(Auth::id() === $question->content->id_author)
<div class="mt-4 border p-4 rounded bg-gray-50">
    <h3 class="font-semibold mb-2">Edit Your Question</h3>

    <form action="{{ route('questions.update', $question->id) }}" method="POST" class="space-y-2">
        @csrf
        @method('PATCH')

        <input 
            type="text"
            name="title"
            value="{{ old('title', $question->title) }}"
            class="w-full border rounded p-2"
        >

        <textarea
            name="content_body"
            rows="4"
            class="w-full border rounded p-2"
        >{{ old('content_body', $question->content->content_body) }}</textarea>

        <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">
            Save Changes
        </button>
    </form>
</div>
@endif
@endauth

{{-- Create Answer --}}
@auth
<div class="mt-8">
    <h3 class="text-xl font-semibold mb-3">Your Answer</h3>

    <form action="{{ route('answers.store', $question->id) }}" method="POST" class="space-y-4">
        @csrf

        <textarea 
            name="content_body" 
            rows="5"
            class="w-full border rounded p-3 focus:outline-none focus:ring"
            placeholder="Write your answer here..."
        ></textarea>

        <button 
            type="submit" 
            class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
            Submit Answer
        </button>
    </form>
</div>
@endauth

@guest
    <p class="mt-6 text-gray-600">
        <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post an answer.
    </p>
@endguest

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
