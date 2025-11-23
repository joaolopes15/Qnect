@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        @php $isMe = isset($profileUser) ? (Auth::check() && $profileUser->id === Auth::id()) : false; @endphp
        <h1 class="text-3xl font-bold text-gray-900 mb-6">
            {{ $isMe ? 'My Questions' : $profileUser->username . "'s Questions" }}</h1>

        <div class="space-y-6">
            @forelse ($questions as $question)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">

                    <h2 class="text-xl font-bold text-gray-900 mb-2">
                        <a href="{{ route('questions.show', $question->id) }}" class="hover:underline hover:text-blue-600">
                            {{ $question->title }}
                        </a>
                    </h2>

                    <p class="text-gray-700 mb-4 text-base leading-relaxed">
                        {!! nl2br(e($question->content->content_body)) !!}
                    </p>

                    <div class="flex items-center justify-between text-sm text-gray-500 border-t border-gray-100 pt-4 mt-4">
                        <div class="flex items-center space-x-4">
                            <span class="flex items-center">
                                <span class="font-semibold text-gray-900 mr-1">{{ $question->answers_count }}</span> Answers
                            </span>

                            <span class="text-gray-300">|</span>

                            <span class="flex items-center">
                                <span class="font-semibold text-gray-900 mr-1">{{ $question->content->votes_count }}</span>
                                Votes
                            </span>
                        </div>

                        <button
                            class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-1 px-3 rounded text-xs transition">
                            Edit
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 text-center text-gray-500">
                    <p>You have not asked any questions yet.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
