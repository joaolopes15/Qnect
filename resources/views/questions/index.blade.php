@extends('layouts.app')

@section('content')

    {{-- Create Question --}}
    @auth
        <div class="my-8">

            <form action="{{ route('questions.store') }}" method="POST" class="space-y-4">
                <div class="flex flex-row justify-between items-center">
                    <h3 class="text-xl font-semibold mb-3">Your Question</h3>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Submit Question
                    </button>
                </div>
                @csrf

                <input type="text" name="title" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's title here...">

                <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's details here..."></textarea>
            </form>
        </div>
    @endauth

    @guest
        <p class="my-6 text-gray-600">
            <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post a question.
        </p>
    @endguest

    <h1 class="text-3xl font-bold mb-6">Top Questions</h1>

    <div class="space-y-4">
        @forelse($questions as $question)
            <div class="question-card bg-white border rounded shadow p-4 hover:shadow-lg transition">
                <h2 class="text-xl font-semibold mb-2">
                    <a href="{{ route('questions.show', $question->id) }}" class="text-blue-600 hover:underline">
                        {{ $question->title }}
                    </a>
                </h2>
                <p class="text-sm text-gray-500 mb-2">
                    Author: {{ $question->content->author->username ?? 'Unknown' }} |
                    Votes: {{ $question->votes }}
                </p>
                <div class="tags flex flex-wrap gap-2">
                    @foreach ($question->tags as $tag)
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
