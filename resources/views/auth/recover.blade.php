@extends('layouts.app')

@section('title', 'Recover Password - Qnect')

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

        <form method="POST" action="{{ route('sendPasswordRecoveryEmail') }}" id="resetForm"
            class="p-8 mx-2 flex flex-col bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow max-w-md w-full space-y-6 z-10">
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
                <button type="submit" id="submitBtn"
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

        <div id="successContainer"
            class="hidden p-8 mx-2 flex-col bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow max-w-md w-full space-y-6 z-10">
            <div class="space-y-2 text-gray-900">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="lucide lucide-mail-check-icon lucide-mail-check">
                    <path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12c0 1.1.9 2 2 2h8" />
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                    <path d="m16 19 2 2 4-4" />
                </svg>
                <h1 class="text-3xl font-bold">Reset Link Sent</h1>
                <p class="text-gray-600 text-sm">If an account with that email exists, a password reset link has been sent.
                </p>
            </div>
            <div class="text-center">
                <a href="{{ route('login') }}"
                    class="inline-block bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 px-4 rounded-lg transition-all cursor-pointer w-full">
                    Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const form = this;
            const submitBtn = document.getElementById('submitBtn');
            const formContainer = document.getElementById('resetForm');
            const successContainer = document.getElementById('successContainer');

            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';

            const formData = new FormData(form);

            fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        formContainer.classList.add('hidden');
                        successContainer.classList.remove('hidden');
                    } else {
                        window.showToast('Error when sending. Try again later.', 'error', 5000);
                    }
                })
                .catch(error => {
                    window.showToast('Error when sending. Try again later.', 'error', 5000);
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Send Reset Link';
                });
        });
    </script>
@endsection
