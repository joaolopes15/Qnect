@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">

        @if (session('status') === 'profile-updated')
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">Your profile was successfully updated!</span>
            </div>
        @endif

        @if (session('status') === 'password-updated')
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">Your password was successfully updated!</span>
            </div>
        @endif

        @if (session('status') === 'profile-picture-updated')
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">Your profile picture was successfully updated!</span>
            </div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-600 p-6">
            <div class="flex items-center justify-between">

                <div class="flex items-center">
                    <div
                        class="h-20 w-20 rounded-full bg-gray-300 flex items-center justify-center text-2xl font-bold text-gray-600 overflow-hidden border border-gray-400">
                        <img src="{{ $user->getProfilePicture() }}" alt="{{ $user->username }}"
                            class="h-full w-full object-cover">
                    </div>

                    <div class="ml-6">
                        <h1 class="text-2xl font-bold text-gray-900">{{ $user->username }}</h1>
                        <p class="text-gray-600">{{ $user->email }}</p>
                        <p class="text-sm text-gray-500 mt-1">Member since:
                            {{ \Carbon\Carbon::parse($user->registration_date)->format('d/m/Y') }}</p>
                    </div>
                </div>

                @if (Auth::check() && $user->id == Auth::id())
                    <a href="{{ route('profile.edit') }}"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition">
                        Edit Profile
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2">
            <a href="{{ route('users.questions', $user) }}"
                class="block p-6 bg-white border border-gray-400 rounded-lg hover:bg-gray-50 transition">
                <h5 class="mb-2 text-xl font-bold tracking-tight text-gray-900">Questions</h5>
                <p class="font-normal text-gray-700">See the questions this user made on Qnect.</p>
            </a>
            <a href="{{ route('users.answers', $user) }}"
                class="block p-6 bg-white border border-gray-400 rounded-lg hover:bg-gray-50 transition">
                <h5 class="mb-2 text-xl font-bold tracking-tight text-gray-900">Answers</h5>
                <p class="font-normal text-gray-700">See this user's answers to questions on Qnect.</p>
            </a>
        </div>

    </div>
@endsection
