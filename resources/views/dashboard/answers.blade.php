@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        @php $isMe = isset($profileUser) ? (Auth::check() && $profileUser->id === Auth::id()) : false; @endphp
        <h1 class="text-3xl font-bold text-gray-900 mb-6">
            {{ $isMe ? 'My Answers' : $profileUser->username . "'s Answers" }}</h1>

        <div class="space-y-6">
            @forelse ($answers as $answer)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600">

                    <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 text-sm text-gray-600">
                        This is an answer to:
                        <a href="{{ route('questions.show', $answer->question->id) }}"
                            class="font-semibold text-blue-600 hover:underline">
                            {{ $answer->question->title }}
                        </a>
                    </div>

                    <div class="p-6">
                        <p class="text-gray-700 mb-4 text-base leading-relaxed">
                            {!! nl2br(e($answer->content->content_body)) !!}
                        </p>

                        <div
                            class="flex items-center justify-between text-sm text-gray-500 border-t border-gray-100 pt-4 mt-2">
                            <div class="flex items-center space-x-4">
                                <span>
                                    <span class="font-semibold text-gray-900 mr-1">{{ $answer->comments_count }}</span>
                                    Comments
                                </span>
                                <span class="text-gray-300">|</span>
                                <span>
                                    <span
                                        class="font-semibold text-gray-900 mr-1">{{ $answer->content->votes_count }}</span>
                                    Votes
                                </span>
                            </div>

                            <button
                                class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-1 px-3 rounded text-xs transition">
                                Edit
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 text-center text-gray-500">
                    <p>You have not given any answers yet.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
