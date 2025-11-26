@extends('layouts.app')

@section('title', 'About Us')

@section('content')
<div class="max-w-4xl mx-auto">
    <h1 class="text-3xl cfont-bold mb-6 text-center">About Qnect</h1>

    <div class="bg-white border rounded shadow p-6 mb-6">
        <h2 class="text-2xl font-semibold mb-4 text-blue-600">Who We Are</h2>
        <p class="text-gray-700 leading-relaxed mb-4">
            Qnect is a community-driven Q&A platform designed to help people find answers to their questions and share their knowledge with others. 
            We believe that everyone has something valuable to contribute, and our mission is to connect those who ask with those who know.
        </p>
        <p class="text-gray-700 leading-relaxed">
            Whether you're looking for technical advice, academic help, or general knowledge, Qnect provides a collaborative space where 
            questions meet expertise and curiosity meets clarity.
        </p>
    </div>

    <div class="bg-white border rounded shadow p-6 mb-6">
        <h2 class="text-2xl font-semibold mb-4 text-blue-600">Our Mission</h2>
        <p class="text-gray-700 leading-relaxed">
            Our goal is to build a knowledge-sharing community where users can freely ask questions, provide thoughtful answers, 
            and learn from each other in a respectful and supportive environment. We strive to make information accessible, 
            reliable, and easy to find for everyone.
        </p>
    </div>

    <div class="bg-white border rounded shadow p-6 mb-6">
        <h2 class="text-2xl font-semibold mb-4 text-blue-600">Key Features</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="border border-gray-300 rounded p-4 hover:bg-gray-50 transition">
                <h3 class="font-semibold text-lg mb-2">Ask Questions</h3>
                <p class="text-gray-600 text-sm">Post your questions and get answers from knowledgeable community members.</p>
            </div>
            <div class="border border-gray-300 rounded p-4 hover:bg-gray-50 transition">
                <h3 class="font-semibold text-lg mb-2">Share Knowledge</h3>
                <p class="text-gray-600 text-sm">Contribute by answering questions and helping others learn.</p>
            </div>
            <div class="border border-gray-300 rounded p-4 hover:bg-gray-50 transition">
                <h3 class="font-semibold text-lg mb-2">Vote & Engage</h3>
                <p class="text-gray-600 text-sm">Upvote helpful answers and engage with the community through comments.</p>
            </div>
            <div class="border border-gray-300 rounded p-4 hover:bg-gray-50 transition">
                <h3 class="font-semibold text-lg mb-2">Organize with Tags</h3>
                <p class="text-gray-600 text-sm">Use tags to categorize questions and find relevant topics easily.</p>
            </div>
        </div>
    </div>

    <div class="bg-white border rounded shadow p-6 mb-6">
        <h2 class="text-2xl font-semibold mb-4 text-blue-600">Get Started</h2>
        <p class="text-gray-700 leading-relaxed mb-4">
            Ready to join our community? Here's how you can get started:
        </p>
        <ol class="list-decimal list-inside space-y-2 text-gray-700 ml-4">
            <li>Create a free account to participate in discussions</li>
            <li>Browse existing questions or search for specific topics</li>
            <li>Ask your own questions or provide answers to others</li>
            <li>Earn reputation by contributing quality content</li>
            <li>Connect with other members who share your interests</li>
        </ol>
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded shadow p-6 text-center">
        <h2 class="text-2xl font-semibold mb-3 text-blue-700">Join Qnect Today</h2>
        <p class="text-gray-700 mb-4">
            Become part of our growing community of learners and contributors.
        </p>
        @guest
            <div class="space-x-4">
                <a href="{{ route('register') }}" class="inline-block bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">
                    Sign Up
                </a>
                <a href="{{ route('login') }}" class="inline-block bg-gray-600 text-white px-6 py-2 rounded hover:bg-gray-700 transition">
                    Log In
                </a>
            </div>
        @else
            <a href="{{ route('questions.list') }}" class="inline-block bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 transition">
                Browse Questions
            </a>
        @endguest
    </div>
</div>
@endsection
