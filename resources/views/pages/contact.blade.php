@extends('layouts.app')

@section('title', 'Contact')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Contact Us</h1>
                <p class="text-gray-600 mt-1">Get in touch with our team</p>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6">
            <p class="text-gray-700 leading-relaxed mb-6">
                Have questions, feedback, or need support? We're here to help! Reach out to the appropriate team below 
                and we'll get back to you as soon as possible.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="border border-gray-200 rounded-lg p-5 hover:border-brand-300 hover:bg-brand-50/30 transition-all group">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-brand-100 rounded-full group-hover:bg-brand-200 transition-colors flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-brand-600">
                                <circle cx="12" cy="8" r="5"/>
                                <path d="M20 21a8 8 0 0 0-16 0"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900 mb-1">João Lopes</h3>
                            <a href="mailto:up202307809@edu.fe.up.pt" class="text-brand-600 hover:text-brand-700 font-medium text-sm hover:underline transition-colors">
                                up202307809@edu.fe.up.pt
                            </a>
                        </div>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg p-5 hover:border-green-300 hover:bg-green-50/30 transition-all group">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-green-100 rounded-full group-hover:bg-green-200 transition-colors flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-green-600">
                                <circle cx="12" cy="8" r="5"/>
                                <path d="M20 21a8 8 0 0 0-16 0"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900 mb-1">Pedro Monteiro</h3>
                            <a href="mailto:up202307242@edu.fe.up.pt" class="text-green-600 hover:text-green-700 font-medium text-sm hover:underline transition-colors">
                                up202307242@edu.fe.up.pt
                            </a>
                        </div>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg p-5 hover:border-purple-300 hover:bg-purple-50/30 transition-all group">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-full group-hover:bg-purple-200 transition-colors flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-purple-600">
                                <circle cx="12" cy="8" r="5"/>
                                <path d="M20 21a8 8 0 0 0-16 0"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900 mb-1">Rafael Oliveira</h3>
                            <a href="mailto:up202305373@edu.fe.up.pt" class="text-purple-600 hover:text-purple-700 font-medium text-sm hover:underline transition-colors">
                                up202305373@edu.fe.up.pt
                            </a>
                        </div>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg p-5 hover:border-orange-300 hover:bg-orange-50/30 transition-all group">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 bg-orange-100 rounded-full group-hover:bg-orange-200 transition-colors flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6 text-orange-600">
                                <circle cx="12" cy="8" r="5"/>
                                <path d="M20 21a8 8 0 0 0-16 0"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h3 class="font-semibold text-gray-900 mb-1">Vicente Silva</h3>
                            <a href="mailto:up202303702@edu.fe.up.pt" class="text-orange-600 hover:text-orange-700 font-medium text-sm hover:underline transition-colors">
                                up202303702@edu.fe.up.pt
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-r from-brand-50 to-brand-100 border border-brand-200 rounded-lg shadow-sm hover:shadow-md transition-shadow p-6 text-center">
            <h2 class="text-xl font-semibold mb-2 text-brand-800">Prefer Community Support?</h2>
            <p class="text-gray-700 mb-4">
                Many questions can be answered by the community. Start searching!
            </p>
            <a href="{{ route('questions.list') }}" class="inline-block bg-brand-600 text-white px-4 py-2 rounded-lg hover:bg-brand-700 transition-colors font-medium">
                Browse Questions
            </a>
        </div>
    </div>
@endsection
