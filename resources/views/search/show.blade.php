@extends('layouts.app')

@section('content')
    <div class="relative flex items-center justify-center min-h-screen">
        <div class="absolute top-20 left-10 w-72 h-72 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
        <div class="absolute bottom-20 right-10 w-96 h-96 bg-brand-400 rounded-full blur-3xl opacity-20"></div>
        <div class="absolute top-1/2 left-1/3 w-64 h-64 bg-brand-300 rounded-full blur-3xl opacity-15"></div>

        <div class="flex flex-col gap-6 text-center">
            <div class="gap-4">
                <h1 class="text-5xl font-bold">Search on <span
                        class="text-brand-600 hover:text-brand-700 transition-colors">Qnect</span></h1>
                <p class="text-gray-600 text-lg">
                    Find questions, topics, and users across the platform.
                </p>
            </div>
            <div class="relative w-2xl mx-auto">
                <input placeholder="How to center a div?" type="text"
                    class="text-lg w-full bg-white rounded-full px-6 py-3 pr-32 shadow-sm hover:shadow-md border border-gray-200 hover:border-gray-300 transition-all z-10" />
                <button type="submit"
                    class="absolute right-2 top-1/2 transform -translate-y-1/2 bg-brand-600 hover:bg-brand-700 text-white font-semibold px-2 py-2 rounded-full shadow transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="lucide lucide-arrow-up-icon lucide-arrow-up">
                        <path d="m5 12 7-7 7 7" />
                        <path d="M12 19V5" />
                    </svg>
                </button>
            </div>
            <div class="h-48 w-full">

            </div>
        </div>
    </div>
@endsection
