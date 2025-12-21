@extends('layouts.app')

@section('title', 'Main Features')

@section('content')
    <div class="max-w-5xl mx-auto py-6 px-4 space-y-6">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Main Features</h1>
                <p class="text-gray-600 mt-1">Discover everything you can do on Qnect</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-brand-100 rounded-lg group-hover:bg-brand-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                            <path d="M12 17h.01"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Ask Questions</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Post your questions with relevant tags and get answers from knowledgeable community members. 
                            Our tagging system helps connect your questions with the right experts.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-green-600">
                            <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Answer & Comment</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Share your knowledge by providing detailed answers. Engage in discussions through nested comments 
                            to clarify details and help build comprehensive solutions.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-purple-100 rounded-lg group-hover:bg-purple-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-purple-600">
                            <path d="m18 15-6-6-6 6"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Vote & Engage</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Upvote helpful questions and answers to highlight quality content. Downvote inaccurate information 
                            to maintain community standards and help great answers rise to the top.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-emerald-100 rounded-lg group-hover:bg-emerald-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-emerald-600">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Accept Answers</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Mark the best answer to your question as accepted. This helps future visitors quickly identify 
                            the solution and rewards contributors for their helpful responses.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-orange-100 rounded-lg group-hover:bg-orange-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-orange-600">
                            <path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/>
                            <circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Tag Organization</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Browse questions by topic using our tagging system. Follow tags that interest you 
                            to personalize your feed and stay updated on subjects you care about.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-blue-100 rounded-lg group-hover:bg-blue-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-blue-600">
                            <circle cx="12" cy="8" r="5"/>
                            <path d="M20 21a8 8 0 0 0-16 0"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">User Profiles</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Build your reputation by contributing quality content. Customize your profile, 
                            track your questions and answers, and showcase your expertise to the community.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-red-100 rounded-lg group-hover:bg-red-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-red-600">
                            <path d="M10.268 21a2 2 0 0 0 3.464 0"/>
                            <path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Notifications</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Stay updated on activity related to your content. Get notified when someone answers your question, 
                            votes on your posts, or comments on your contributions.
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 group">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-cyan-100 rounded-lg group-hover:bg-cyan-200 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-cyan-600">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">Search</h3>
                        <p class="text-gray-600 text-sm leading-relaxed">
                            Find questions, answers, and users quickly with our powerful search. 
                            Filter results by relevance, date, or votes to find exactly what you need.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-r from-brand-50 to-brand-100 border border-brand-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 text-center mt-8">
            <h2 class="text-2xl font-semibold mb-3 text-brand-800">Ready to Get Started?</h2>
            <p class="text-gray-700 mb-6 max-w-2xl mx-auto">
                Join our community today and start asking questions, sharing knowledge, and connecting with experts.
            </p>
            @guest
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('register') }}" class="inline-block bg-brand-600 text-white px-6 py-2.5 rounded-lg hover:bg-brand-700 transition-colors font-medium">
                        Create Account
                    </a>
                    <a href="{{ route('questions.list') }}" class="inline-block bg-white text-brand-700 border border-brand-300 px-6 py-2.5 rounded-lg hover:bg-brand-50 transition-colors font-medium">
                        Browse Questions
                    </a>
                </div>
            @else
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('questions.list') }}" class="inline-block bg-brand-600 text-white px-4 py-2 rounded-lg hover:bg-brand-700 transition-colors font-medium">
                        Browse Questions
                    </a>
                    <a href="{{ route('tags.index') }}" class="inline-block bg-white text-brand-700 border border-brand-300 px-4 py-2 rounded-lg hover:bg-brand-50 transition-colors font-medium">
                        Explore Tags
                    </a>
                </div>
            @endguest
        </div>
    </div>
@endsection
