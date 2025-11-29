@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        {{-- Mantém a lógica do título --}}
        @php $isMe = isset($profileUser) ? (Auth::check() && $profileUser->id === Auth::id()) : false; @endphp
        <h1 class="text-3xl font-bold text-gray-900 mb-6">
            {{ $isMe ? 'My Answers' : $profileUser->username . "'s Answers" }}
        </h1>

        <div class="space-y-6">
            @forelse ($answers as $answer)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600">

                    {{-- Header: Link para a Pergunta --}}
                    <div class="bg-gray-50 px-6 py-3 border-b border-gray-200 text-sm text-gray-600">
                        This is an answer to:
                        <a href="{{ route('questions.show', $answer->question->id) }}"
                            class="font-semibold text-blue-600 hover:underline">
                            {{ $answer->question->title }}
                        </a>
                    </div>

                    <div class="p-6">
                        {{-- LINK --}}
                        <a href="{{ route('answers.show', $answer->id) }}" 
                           class="block text-gray-900 mb-4 text-base leading-relaxed hover:text-blue-800 transition-colors">
                            {!! nl2br(e($answer->content->content_body)) !!}
                        </a>

                        <div class="flex items-center justify-between text-sm text-gray-500 border-t border-gray-100 pt-4 mt-2">
                            <div class="flex items-center space-x-4">
                                {{-- Contadores --}}
                                <span>
                                    <span class="font-semibold text-gray-900 mr-1">{{ $answer->comments_count }}</span>
                                    Comments
                                </span>
                                <span class="text-gray-300">|</span>
                                <span>
                                    <span class="font-semibold text-gray-900 mr-1">{{ $answer->content->votes_count }}</span>
                                    Votes
                                </span>

                                {{-- Link "View Discussion" --}}
                                <span class="text-gray-300">|</span>
                                <a href="{{ route('answers.show', $answer->id) }}" 
                                   class="font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                    View Discussion
                                </a>
                            </div>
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