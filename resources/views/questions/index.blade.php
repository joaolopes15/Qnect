@extends('layouts.app')

@section('content')
    <div class="py-6 px-4 max-w-7xl mx-auto">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-1">Your Feed</h1>
        </div>

        {{-- Questions Feed --}}
        <div class="space-y-3">
            @forelse($questions as $question)
                <div class="bg-white rounded-xl border border-gray-200 hover:border-brand-300 hover:shadow-md transition-all duration-200">
                    @include('partials.question-card', ['question' => $question])
                </div>
            @empty
                <div class="text-center py-16 bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl border border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">No followed questions yet</h3>
                    <p class="text-gray-500 mb-6 max-w-md mx-auto">Start following questions to see updates in your personalized feed</p>
                    <a href="{{ route('questions.popular') }}" 
                       class="inline-flex items-center px-6 py-2.5 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition-colors font-medium shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M11 3a1 1 0 100 2h2.586l-6.293 6.293a1 1 0 101.414 1.414L15 6.414V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z" />
                            <path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z" />
                        </svg>
                        Explore Popular Questions
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($questions->hasPages())
            <div class="mt-8">
                {{ $questions->links() }}
            </div>
        @endif
    </div>
@endsection

