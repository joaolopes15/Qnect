@props(['question'])

@auth
    @if (!auth()->user()->is_banned && !$question->content->is_deleted)
        <div class="bg-white rounded-lg shadow-sm hover:shadow-md border border-gray-200 mb-8 overflow-hidden">
            <form id="answer-form" action="{{ route('answers.store') }}" method="POST">
                @csrf
                <input type="hidden" name="question_id" value="{{ $question->id }}">
                <div class="bg-linear-to-r from-brand-50 to-brand-100/50 px-6 py-4 border-b border-brand-200">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Your Answer</h3>
                            <p class="text-xs text-gray-600">Share your knowledge and help the community</p>
                        </div>
                        <button type="submit"
                            class="inline-flex items-center gap-2 bg-brand-600 text-white px-3 py-2 rounded-lg font-medium hover:bg-brand-700 transition-all shadow-sm hover:shadow-md whitespace-nowrap cursor-pointer">
                            Post Answer
                        </button>
                    </div>
                </div>

                <div class="p-6">
                    <textarea name="content_body" id="answer-content" rows="6"
                        class="w-full px-2 py-2 border border-gray-300 rounded-b-md shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 transition-all"
                        placeholder="Write a comprehensive answer that addresses the question..."></textarea>
                </div>
            </form>
        </div>
    @endif
@else
    <div class="bg-linear-to-r from-brand-50 to-brand-100/50 border border-brand-200 rounded-lg p-8 mb-8 text-center">
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Want to contribute?</h3>
        <p class="text-brand-600">
            Please
            <a href="{{ route('login') }}" class="font-semibold hover:text-brand-700">log in</a>
            or
            <a href="{{ route('register') }}" class="font-semibold hover:text-brand-700">create an account</a>
            to post an answer and help the community.
        </p>
    </div>
@endauth
