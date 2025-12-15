@extends('layouts.app')

@section('content')
    <div class="flex items-center justify-center min-h-screen">
        <form method="POST" action="{{ route('sendPasswordRecoveryEmail') }}"
            class="p-8 mx-2 flex flex-col bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow max-w-md w-full space-y-6">
            @csrf

            <div class="space-y-2">
                <h1 class="text-3xl font-bold text-gray-900">Reset your password</h1>
                <p class="text-gray-600 text-sm">Enter your email and we'll send a reset link</p>
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="text-sm font-medium text-gray-700">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    inputmode="email" autocomplete="email"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="you@example.com">
                @error('email')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2 pt-2">
                <button type="submit"
                    class="bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 px-4 rounded-lg w-full transition-all cursor-pointer">
                    Send Reset Link
                </button>
            </div>

            <div class="text-center mb-2">
                <p class="text-sm text-gray-600">
                    Remembered your password?
                    <a href="{{ route('login') }}"
                        class="font-semibold text-brand-600 hover:text-brand-700 hover:underline transition-colors">
                        Sign in
                    </a>
                </p>
            </div>
            <div class="text-center">
                <p class="text-sm text-gray-600">
                    Don't have an account yet?
                    <a href="{{ route('register') }}"
                        class="font-semibold text-brand-600 hover:text-brand-700 hover:underline transition-colors">
                        Create account
                    </a>
                </p>
            </div>
        </form>
    </div>
@endsection
