@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Top Questions</h1>

    <div class="questions-list">
        @forelse($questions as $question)
            <div class="question-card border p-4 mb-4 rounded shadow">
                <h2 class="text-xl font-bold">
                    <a href="{{ route('questions.show', $question->id) }}" class="text-blue-600 hover:underline">
                        {{ $question->title }}
                    </a>
                </h2>
                <p class="text-sm text-gray-500">
                    Author: {{ $question->content->author->username ?? 'Unknown' }} | Votes: {{ $question->votes }}
                </p>
                <div class="tags mt-2">
                    @foreach($question->tags as $tag)
                        <span class="bg-blue-200 px-2 py-1 rounded mr-1">{{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>
        @empty
            <p>No questions found.</p>
        @endforelse
    </div>

    <div class="pagination mt-4">
        {{ $questions->links() }}
    </div>

</div>
@endsection
