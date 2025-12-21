@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => (Auth::id() === $user->id) ? 'Your Profile' : $user->username . "'s Profile",
        ])
        <div class="flex lg:flex-row flex-col gap-6">
        <div class="flex flex-col lg:max-w-xs w-full space-y-3">
            <div
                class="p-4 flex flex-col items-center text-center bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow space-y-3 z-10">
                <div
                    class="h-48 w-48 rounded-full bg-gray-200 flex items-center justify-center text-2xl font-bold text-gray-600 shadow-sm hover:shadow-md border border-gray-200 transition-shadow overflow-hidden">
                    <img src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}" class="h-full w-full object-cover">
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $user->username }}</h1>
                <div class="flex items-center gap-2 flex-wrap justify-center">
                    <p class="px-2 py-1 rounded-md text-sm bg-gray-100 text-gray-700 border border-gray-200">Member since:
                        {{ \Carbon\Carbon::parse($user->registration_date)->format('d/m/Y') }}</p>
                    @if ($user->isAdmin())
                        <span class="inline-flex items-center px-2 py-1 rounded text-sm font-medium bg-purple-100 text-purple-800">
                            Admin
                        </span>
                    @elseif ($user->isModerator())
                        <span class="inline-flex items-center px-2 py-1 rounded text-sm font-medium bg-blue-100 text-blue-800">
                            Moderator
                        </span>
                    @endif
                </div>
                @auth
                    @if (Auth::id() === $user->id)
                        <div class="px-3 py-2 w-full rounded-md bg-gray-100 text-gray-700 text-left border border-gray-200">
                            <p class="text-xs mb-1">Email</p>
                            <p class="font-semibold">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}"
                            class="bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2 px-3 rounded-md w-full transition-all cursor-pointer text-center block">
                            Edit Profile
                        </a>
                    @endif
                @endauth
            </div>
            @if (Auth::id() === $user->id && $user->isBanned())
                <div
                    class="p-4 bg-red-50 border border-red-200 rounded-lg flex flex-col shadow-sm">
                    <h2 class="text-lg font-semibold text-red-700 mb-1">Your account is currently banned</h2>
                    <p class="text-sm text-red-600">You cannot interact with the platform anymore.</p>
                </div>
            @endif
        </div>
        @php
            $questionsContent = '';
            if ($questions->isEmpty()) {
                $questionsContent =
                    '<div class="bg-white text-gray-700 p-6 rounded-lg shadow-sm hover:shadow-md border border-gray-200 text-center w-full">
                    <p>' .
                    (Auth::check() && $user->id === Auth::id()
                        ? 'You have not asked any questions yet.'
                        : 'This user has not asked any questions yet.') .
                    '</p>
                </div>';
            } else {
                $questionsContent = '<div class="space-y-3 w-full">';
                foreach ($questions as $question) {
                    $questionsContent .= view('partials.question-card', [
                        'question' => $question,
                        'showAuthor' => false,
                    ])->render();
                }
                $questionsContent .= '</div>';
            }

            $answersContent = '';
            if ($answers->isEmpty()) {
                $answersContent =
                    '<div class="bg-white text-gray-700 p-6 rounded-lg shadow-sm hover:shadow-md border border-gray-200 text-center w-full">
                    <p>' .
                    (Auth::check() && $user->id === Auth::id()
                        ? 'You have not answered any questions yet.'
                        : 'This user has not answered any questions yet.') .
                    '</p>
                </div>';
            } else {
                $answersContent = '<div class="space-y-3 w-full">';
                foreach ($answers as $answer) {
                    $answersContent .= view('partials.answer-card', [
                        'answer' => $answer,
                        'showAuthor' => false,
                    ])->render();
                }
                $answersContent .= '</div>';
            }

            $tabs = [
                [
                    'id' => 'questions',
                    'label' => 'Questions',
                    'content' => $questionsContent,
                ],
                [
                    'id' => 'answers',
                    'label' => 'Answers',
                    'content' => $answersContent,
                ],
            ];
        @endphp
        @include('partials.tab-list', ['tabs' => $tabs])
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const successMessage = sessionStorage.getItem('profileUpdateSuccess');
            if (successMessage) {
                window.showToast(successMessage, 'success', 3000);
                sessionStorage.removeItem('profileUpdateSuccess');
            }
        });
    </script>
@endsection
