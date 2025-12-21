@extends('layouts.app')

@section('title', 'About Us')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        <div class="flex items-center justify-between mb-2">
            <h1 class="text-3xl font-bold text-gray-900">About Qnect</h1>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-brand-100 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-semibold text-gray-900">Who We Are</h2>
            </div>
            <p class="text-gray-700 leading-relaxed mb-4">
                Qnect is a community-driven Q&A platform designed to help people find answers to their questions and share their knowledge with others. 
                We believe that everyone has something valuable to contribute, and our mission is to connect those who ask with those who know.
            </p>
            <p class="text-gray-700 leading-relaxed">
                Whether you're looking for technical advice, academic help, or general knowledge, Qnect provides a collaborative space where 
                questions meet expertise and curiosity meets clarity.
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-brand-100 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-semibold text-gray-900">Our Mission</h2>
            </div>
            <p class="text-gray-700 leading-relaxed">
                Our goal is to build a knowledge-sharing community where users can freely ask questions, provide thoughtful answers, 
                and learn from each other in a respectful and supportive environment. We strive to make information accessible, 
                reliable, and easy to find for everyone.
            </p>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="p-2 bg-brand-100 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" x2="8" y1="13" y2="13"/>
                        <line x1="16" x2="8" y1="17" y2="17"/>
                        <line x1="10" x2="8" y1="9" y2="9"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-semibold text-gray-900">Get Started</h2>
            </div>
            <p class="text-gray-700 leading-relaxed mb-4">
                Ready to join our community? Here's how you can get started:
            </p>
            <ol class="space-y-3">
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-brand-100 text-brand-700 font-semibold text-sm flex items-center justify-center">1</span>
                    <span class="text-gray-700">Create a free account to participate in discussions</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-brand-100 text-brand-700 font-semibold text-sm flex items-center justify-center">2</span>
                    <span class="text-gray-700">Browse existing questions or search for specific topics</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-brand-100 text-brand-700 font-semibold text-sm flex items-center justify-center">3</span>
                    <span class="text-gray-700">Ask your own questions or provide answers to others</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-brand-100 text-brand-700 font-semibold text-sm flex items-center justify-center">4</span>
                    <span class="text-gray-700">Earn reputation by contributing quality content</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-brand-100 text-brand-700 font-semibold text-sm flex items-center justify-center">5</span>
                    <span class="text-gray-700">Connect with other members who share your interests</span>
                </li>
            </ol>
        </div>

        <div class="bg-gradient-to-r from-brand-50 to-brand-100 border border-brand-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 text-center">
            <h2 class="text-2xl font-semibold mb-3 text-brand-800">Join Qnect Today</h2>
            <p class="text-gray-700 mb-6">
                Become part of our growing community of learners and contributors.
            </p>
            @guest
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('register') }}" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg hover:bg-brand-700 transition-colors font-medium">
                        Sign Up
                    </a>
                    <a href="{{ route('login') }}" class="inline-block bg-white text-brand-700 border border-brand-300 px-6 py-2.5 rounded-lg hover:bg-brand-50 transition-colors font-medium">
                        Log In
                    </a>
                </div>
            @else
                <a href="{{ route('questions.list') }}" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg hover:bg-brand-700 transition-colors font-medium">
                    Browse Questions
                </a>
            @endguest
        </div>
    </div>
@endsection
