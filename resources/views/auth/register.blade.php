@extends('layouts.app')

@section('content')
<div class="flex items-center justify-center min-h-screen mx-2">
  <form method="POST" action="{{ route('register') }}" class="flex flex-col bg-neutral-950 text-neutral-50 p-6 gap-4 rounded-xl shadow-md max-w-xl w-full shrink-0 select-none">
      @csrf

      <h1 class="text-2xl font-bold mb-2 text-center">Welcome!</h1>
  
      <div class="flex flex-col gap-1">
        <label for="username">Username</label>
        <input
            id="username"
            type="text"
            name="username"
            value="{{ old('username') }}"
            required
            autofocus
            autocomplete="name"
            class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >
        @error('username')
          <div class="bg-red-600 text-neutral-50 p-2 mt-2 rounded-lg text-center">
            {{ $message }}
        </div>
        @enderror
      </div>
  
      <div class="flex flex-col gap-1">
        <label for="email">Email Address</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email') }}"
            required
            autocomplete="email"
            inputmode="email"
              class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >
        @error('email')
          <div class="bg-red-600 text-neutral-50 p-2 mt-2 rounded-lg text-center">
            {{ $message }}
        </div>
        @enderror
      </div>
  
      <div class="flex flex-col gap-1">
        <label for="password">Password</label>
        <input
            id="password"
            type="password"
            name="password"
            required
            autocomplete="new-password"
              class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >
      </div>
  
      <div class="flex flex-col gap-1">
        <label for="password-confirm">Confirm Password</label>
        <input
            id="password-confirm"
            type="password"
            name="password_confirmation"
            required
            autocomplete="new-password"
              class="bg-neutral-800 rounded-lg p-2 focus:outline-none focus:ring-2 focus:ring-neutral-500 hover:brightness-110 w-full transition-all transition-duration-200"
        >

        @error('password')
          <div class="bg-red-600 text-neutral-50 p-2 mt-2 rounded-lg text-center">
            {{ $message }}
        </div>
        @enderror
      </div>
  
      <div class="flex flex-col items-center gap-4 mt-4">
        <button type="submit" class="bg-neutral-800 p-2 rounded-lg w-full hover:brightness-110 cursor-pointer transition-all transition-duration-200">Register</button>
        <div class="flex flex-row items-center justify-center gap-1 text-sm">
          <p>Already have an account?</p>
          <a href="{{ route('login') }}" class="cursor-pointer font-bold">Login</a>
        </div>
      </div>
  </form>
</div>
@endsection