@extends('layouts.app')

@section('content')
<h1 class="text-3xl font-bold mb-6">Top Questions</h1>

<div class="space-y-4">
    @forelse($questions as $question)
        <div class="question-card bg-white border rounded shadow p-4 hover:shadow-lg transition">
            <h2 class="text-xl font-semibold mb-2">
                <a href="{{ route('questions.answers', $question->id) }}" class="text-blue-600 hover:underline">
                    {{ $question->title }}
                </a>
            </h2>
            <p class="text-sm text-gray-500 mb-2">
                Author: {{ $question->content->author->username ?? 'Unknown' }} | 
                Votes: {{ $question->votes }}
            </p>
            <div class="tags flex flex-wrap gap-2">
                @foreach($question->tags as $tag)
                    <span class="bg-blue-200 text-blue-800 px-2 py-1 rounded text-sm">{{ $tag->name }}</span>
                @endforeach
            </div>
        </div>
    @empty
        <p class="text-gray-600">No questions found.</p>
    @endforelse
</div>

<div class="mt-6">
    {{ $questions->links() }}
</div>
@endsection
