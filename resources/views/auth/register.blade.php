@extends('layouts.app')

@section('title', 'Register - Qnect')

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

        <form method="POST" action="{{ route('register') }}"
            class="p-8 mx-2 flex flex-col bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow max-w-md w-full space-y-6 z-10">
            @csrf

            <div class="space-y-2">
                <h1 class="text-3xl font-bold text-gray-900">Welcome!</h1>
                <p class="text-gray-600 text-sm">Create your account to get started</p>
            </div>

            <div class="flex flex-col gap-2">
                <label for="username" class="text-sm font-medium text-gray-700">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                    autocomplete="name"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="johndoe">
                @error('username')
                    <span class="text-sm text-red-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="text-sm font-medium text-gray-700">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required inputmode="email"
                    autocomplete="email"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="you@example.com">
                @error('email')
                    <span class="text-sm text-red-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="password" class="text-sm font-medium text-gray-700">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="••••••••">
            </div>

            <div class="flex flex-col gap-2">
                <label for="password-confirm" class="text-sm font-medium text-gray-700">Confirm Password</label>
                <input id="password-confirm" name="password_confirmation" type="password" required
                    autocomplete="new-password"
                    class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                    placeholder="••••••••">
                @error('password')
                    <span class="text-sm text-red-600">{{ $message }}</span>
                @enderror
            </div>

            <div class="space-y-2 pt-2">
                <button type="submit"
                    class="bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 px-4 rounded-lg w-full transition-all cursor-pointer">
                    Create Account
                </button>

                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-300"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-4 bg-white text-gray-500">or</span>
                    </div>
                </div>

                <a href="{{ route('google-auth') }}"
                    class="flex items-center justify-center gap-3 bg-white hover:bg-gray-50 border-2 border-gray-200 text-gray-700 font-medium py-3 px-4 rounded-md w-full transition-all">
                    <svg class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="#4285F4"
                            d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                        <path fill="#34A853"
                            d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                        <path fill="#FBBC05"
                            d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                        <path fill="#EA4335"
                            d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                    </svg>
                    <span>Continue with Google</span>
                </a>
            </div>

            <div class="text-center">
                <p class="text-sm text-gray-600">
                    Already have an account?
                    <a href="{{ route('login') }}"
                        class="font-semibold text-brand-600 hover:text-brand-700 hover:underline transition-colors">
                        Sign in
                    </a>
                </p>
            </div>
        </form>
    </div>
@endsection
