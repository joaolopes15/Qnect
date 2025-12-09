@extends('layouts.app')

@section('content')
<div class="flex items-center justify-center min-h-screen mx-2">
<form method="POST" action="{{ route('login') }}" class="flex flex-col bg-neutral-950 text-neutral-50 p-6 gap-4 rounded-xl shadow-md max-w-xl w-full shrink-0 select-none">
    @csrf

    <h1 class="text-2xl font-bold mb-2 text-center">Welcome back!</h1>

    @if (session('loginError'))
        <div class="bg-red-600 text-neutral-50 p-2 rounded-lg text-center">
            {{ session('loginError') }}
        </div>
    @endif

    <div class="flex flex-col gap-1">
        <label for="email">Email</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email') }}"
            required
            autofocus
            inputmode="email"
            autocomplete="email"
            class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >
    </div>

    <div class="flex flex-col gap-1">
        <label for="password" >Password</label>
        <input
            id="password"
            name="password"
            type="password"
            required
            autocomplete="current-password"
            class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >
    </div>

    <label class="flex items-center gap-1 relative">
        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="peer w-4 h-4 appearance-none rounded-sm bg-neutral-800 focus:outline-none hover:brightness-110 transition-all duration-200">
        <span class="hidden peer-checked:flex absolute left-0 top-1 w-4 h-4 items-center justify-center text-neutral-50 pointer-events-none">✓</span>
        Remember me
    </label>

    <a href="{{ route('google-auth') }}">Continue with Google</a>

    <div class="flex flex-col items-center gap-4 mt-4">
        <button type="submit" class="bg-neutral-800 p-2 rounded-lg w-full hover:brightness-110 cursor-pointer transition-all transition-duration-200">Login</button>
        <div class="flex flex-row items-center justify-center gap-1 text-sm">
            <p>Don't have an account yet?</p>
            <a href="{{ route('register') }}" class="cursor-pointer font-bold">Register</a>
        </div>
    </div>

    @if (session('status'))
        <p class="success" role="status">{{ session('status') }}</p>
    @endif
</form>
</div>
@endsection
