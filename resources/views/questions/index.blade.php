@extends('layouts.app')

@section('content')
    <div class="mb-8">
        {{-- ADDED id="search-form" to link with JS --}}
        <form action="{{ route('questions.list') }}" method="GET" class="w-full" id="search-form">
            <div class="flex justify-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search questions..."
                    class="w-full max-w-xl px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit"
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition whitespace-nowrap">
                    Search
                </button>
            </div>

            @php
                $hasSearch = request('search');
                $defaultSort = $hasSearch ? 'relevance' : 'votes';
                $currentSort = request('sort', $defaultSort);
            @endphp
            
            <input type="hidden" name="sort" id="sort-input" value="{{ $currentSort }}">
            
            @if (request('tag'))
                <input type="hidden" name="tag" value="{{ request('tag') }}">
            @endif
        </form>
    </div>

    {{-- Create Question --}}
    @auth
        <div class="my-8">

            <form action="{{ route('questions.store') }}" method="POST" class="space-y-4">
                <div class="flex flex-row justify-between items-center">
                    <h3 class="text-xl font-semibold mb-3">Your Question</h3>
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        Submit Question
                    </button>
                </div>
                @csrf

                <input type="text" name="title" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's title here...">

                <textarea name="content_body" rows="5" class="w-full border rounded p-3 focus:outline-none focus:ring"
                    placeholder="Write your question's details here..."></textarea>
            </form>
        </div>
    @endauth

    @guest
        <p class="my-6 text-gray-600">
            <a href="{{ route('login') }}" class="text-blue-600 underline">Log in</a> to post a question.
        </p>
    @endguest

    {{-- Sort Navigation Bar --}}
    <div class="flex border-b border-gray-200 mb-6">
        <button type="button"
            class="sort-btn px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'relevance' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
            data-sort="relevance">
            Relevance
        </button>
        
        <button type="button"
            class="sort-btn px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'votes' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
            data-sort="votes">
            Top
        </button>
        <button type="button"
            class="sort-btn px-6 py-3 text-sm font-medium focus:outline-none border-b-2 transition-colors duration-200 {{ $currentSort === 'date' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700' }}"
            data-sort="date">
            Recent
        </button>
    </div>

    {{-- Dynamic Content Container Wrapper --}}
    <div id="questions-container-wrapper" class="relative overflow-hidden min-h-[200px]">
        <div id="questions-container" class="transition-transform duration-500 ease-in-out transform translate-x-0">
            @include('partials.questions_list', ['questions' => $questions])
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.sort-btn');
    const wrapper = document.getElementById('questions-container-wrapper');
    let currentContainer = document.getElementById('questions-container');
    const sortInput = document.getElementById('sort-input');
    const searchForm = document.getElementById('search-form'); 
    
    const TRANSITION_DURATION = 500; 
    
    let currentSort = sortInput && sortInput.value ? sortInput.value : 'votes';

    function getCurrentFilters() {
        const formData = new FormData(searchForm);
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            if (value) params.append(key, value);
        }
        return params;
    }

    function fetchQuestions(sort, direction) {
        const params = getCurrentFilters();
        params.set('sort', sort);
        params.delete('page'); 

        const url = `${searchForm.action}?${params.toString()}`;

        const slideOutClass = direction === 'forward' ? 'translate-x-[-100%]' : 'translate-x-[100%]';
        const slideInStartClass = direction === 'forward' ? 'translate-x-[100%]' : 'translate-x-[-100%]';

        wrapper.style.height = `${currentContainer.offsetHeight}px`;

        const newContainer = document.createElement('div');
        newContainer.className = `absolute inset-0 w-full transition-transform duration-500 ease-in-out transform ${slideInStartClass}`;
        
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response error');
            return response.text();
        })
        .then(html => {
            newContainer.innerHTML = html;
            wrapper.appendChild(newContainer);

            void newContainer.offsetWidth;

            currentContainer.classList.add('absolute', 'inset-0', 'w-full', slideOutClass);
            currentContainer.classList.remove('translate-x-0');
            
            newContainer.classList.remove(slideInStartClass);
            newContainer.classList.add('translate-x-0');

            setTimeout(() => {
                currentContainer.remove();
                
                newContainer.id = 'questions-container';
                newContainer.classList.remove('absolute', 'inset-0', 'w-full');
                
                currentContainer = newContainer;
                wrapper.style.height = ''; 
                
                window.history.pushState({}, '', url);
            }, TRANSITION_DURATION);
        })
        .catch(error => {
            console.error('Error:', error);
            wrapper.style.height = '';
        });
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const newSort = btn.dataset.sort;

            if (newSort === currentSort) return;

            let direction = 'forward';
            const sortOrder = ['relevance', 'votes', 'date'];
            const currentIndex = sortOrder.indexOf(currentSort);
            const newIndex = sortOrder.indexOf(newSort);
            
            if (newIndex < currentIndex) {
                direction = 'backward';
            }

            buttons.forEach(b => {
                b.classList.remove('border-blue-600', 'text-blue-600');
                b.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700');
            });
            btn.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700');
            btn.classList.add('border-blue-600', 'text-blue-600');

            if(sortInput) sortInput.value = newSort;
            
            fetchQuestions(newSort, direction);
            
            currentSort = newSort;
        });
    });
});
</script>
@endpush