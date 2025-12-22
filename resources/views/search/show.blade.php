@extends('layouts.app')

@section('title', 'Search - Qnect')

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

        <div class="flex flex-col gap-6 text-center w-full max-w-2xl px-4">
            <div class="gap-4">
                <h1 class="text-5xl font-bold">Search on <span
                        class="text-brand-600 hover:text-brand-700 transition-colors">Qnect</span></h1>
                <p class="text-gray-600 text-lg">
                    Find questions, topics, and users across the platform.
                </p>
            </div>

            <form id="search-form" class="relative w-full" action="{{ route('home') }}" method="GET">
                <div class="relative">
                    <input id="search-input" name="search" placeholder="How to center a div?" type="text"
                        autocomplete="off"
                        class="text-lg w-full bg-white rounded-full px-6 py-4 pr-24 shadow-sm hover:shadow-md border border-gray-200 hover:border-gray-300 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all z-10" />

                    <div class="absolute right-2 top-1/2 transform -translate-y-1/2 flex items-center gap-2">
                        <button type="button" id="search-help-btn"
                            class="p-2 text-gray-400 hover:text-gray-600 focus:outline-none transition-colors cursor-pointer"
                            aria-label="Help" title="Search tips">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" />
                                <path d="M12 17h.01" />
                            </svg>
                        </button>
                        <button type="submit"
                            class="bg-brand-600 hover:bg-brand-700 text-white font-semibold px-2 py-2 rounded-full shadow transition-colors cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" class="lucide lucide-arrow-up-icon lucide-arrow-up">
                                <path d="m5 12 7-7 7 7" />
                                <path d="M12 19V5" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div id="search-dropdown"
                    class="hidden absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-sm hover:shadow-md border border-gray-200 hover:border-gray-300 overflow-hidden z-50 max-h-96 overflow-y-auto transition-all">
                </div>
            </form>
            <div class="h-48 w-full"></div>
        </div>
    </div>
@endsection
