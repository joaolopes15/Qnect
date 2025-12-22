@extends('layouts.app')

@section('title', 'Reset Password - Qnect')

@section('content')
    <div class="relative flex items-center justify-center min-h-screen">
        <button id="sidebarOpen" class="md:hidden absolute top-4 left-4 p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors z-20">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
        </button>
        <div class="absolute top-20 left-10 w-72 h-72 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
        <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-brand-300 rounded-full blur-3xl opacity-15"></div>

        <form method="POST" action="{{ route('password.reset') }}"
            class="p-8 mx-2 flex flex-col bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow max-w-md w-full space-y-6 z-10">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">

            <div class="space-y-2">
                <h1 class="text-3xl font-bold text-gray-900">Reset your password</h1>
                <p class="text-gray-600 text-sm">Enter your new password below</p>
            </div>

            @if (session('error'))
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-sm text-red-600">{{ session('error') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                    @foreach ($errors->all() as $error)
                        <p class="text-sm text-red-600">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-col gap-2">
                <label for="password" class="text-sm font-medium text-gray-700">New Password</label>
                <input id="password" name="password" type="password" required autofocus
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="Enter new password">
                @error('password')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password_confirmation" class="text-sm font-medium text-gray-700">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="Confirm new password">
            </div>

            <div class="space-y-2 pt-2">
                <button type="submit"
                    class="bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 px-4 rounded-lg w-full transition-all cursor-pointer">
                    Reset Password
                </button>
            </div>

            <div class="text-center">
                <p class="text-sm text-gray-600">
                    Remembered your password?
                    <a href="{{ route('login') }}"
                        class="font-semibold text-brand-600 hover:text-brand-700 hover:underline transition-colors">
                        Sign in
                    </a>
                </p>
            </div>
        </form>
    </div>
@endsection
