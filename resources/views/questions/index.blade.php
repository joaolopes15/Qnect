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
                $defaultSort = $hasSearch ? 'relevant' : 'votes';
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

    {{-- Tag Error Message --}}
    <div id="js-tag-error-message" class="hidden mb-6 rounded-md bg-red-50 p-4 border border-red-200">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 6a1.5 1.5 0 100-3 1.5 1.5 0 000 3z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <p id="js-tag-error-text" class="text-sm font-medium text-red-800"></p>
            </div>
        </div>
    </div>

    {{-- Sort/Filter Navigation Bar --}}
    <div class="flex flex-wrap items-center justify-between border-b border-gray-200 mb-6 gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                class="sort-btn px-4 py-2 text-sm font-medium rounded-md shadow-sm {{ $currentSort === 'relevant' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                data-sort="relevant">
                Relevant
            </button>

            <button type="button"
                class="sort-btn px-4 py-2 text-sm font-medium rounded-md shadow-sm {{ $currentSort === 'votes' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                data-sort="votes">
                Top
            </button>

            <button type="button"
                class="sort-btn px-4 py-2 text-sm font-medium rounded-md shadow-sm {{ $currentSort === 'date' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                data-sort="date">
                Recent
            </button>
        </div>

        <div class="ml-4 flex-1 min-w-35">
            <input type="text" name="filter_tag" id="filter-tag-input" placeholder="Filter by tag..."
                class="h-10 w-full min-w-0 px-3 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                value="{{ request('tag') }}">
        </div>

        <div class="flex space-x-2 ml-4">
            <label class="inline-flex items-center gap-1 h-10 px-3 bg-gray-100 rounded-md shadow-sm cursor-pointer hover:bg-gray-200">
                <input type="checkbox" name="filter_solved" checked class="w-4 h-4 text-blue-600 rounded">
                <span>Solved</span>
            </label>
            <label class="inline-flex items-center gap-1 h-10 px-3 bg-gray-100 rounded-md shadow-sm cursor-pointer hover:bg-gray-200">
                <input type="checkbox" name="filter_unsolved" checked class="w-4 h-4 text-blue-600 rounded">
                <span>Unsolved</span>
            </label>
        </div>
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
    const tagInput = document.getElementById('filter-tag-input');
    const TRANSITION_DURATION = 500; 
    const FADE_DURATION = 300; // Constant for the fade transition time
    
    let currentSort = sortInput && sortInput.value ? sortInput.value : 'votes';

    function getCurrentFilters() {
        const formData = new FormData(searchForm);
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            if (value && key !== 'sort' && key !== 'tag') params.append(key, value);
        }
        const solvedCheckbox = document.querySelector('input[name="filter_solved"]');
        const unsolvedCheckbox = document.querySelector('input[name="filter_unsolved"]');
        
        const tagValue = tagInput.value.trim();
        if (tagValue) params.set('tag', tagValue); // Key is 'tag' for the backend

        if (solvedCheckbox && solvedCheckbox.checked) {
            params.set('filter_solved', '1');
        } else {
            params.delete('filter_solved');
        }
        if (unsolvedCheckbox && unsolvedCheckbox.checked) {
            params.set('filter_unsolved', '1');
        } else {
            params.delete('filter_unsolved');
        }
        return params;
    }

    function fetchQuestions(sort, direction) {
        const params = getCurrentFilters();
        params.set('sort', sort);
        params.delete('page'); 

        const url = `${searchForm.action}?${params.toString()}`;

        if (direction === 'fade') {
            const container = currentContainer;
            container.style.transition = `opacity ${FADE_DURATION}ms ease-in-out`;
            container.style.opacity = 0;

            setTimeout(() => {
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(async response => {
                        if (!response.ok) {
                            if (response.status === 422) {
                                const data = await response.json();
                                if (data.message) showTagErrorMessage(data.message);
                                throw new Error(data.message);
                            } else {
                                throw new Error('Network response error');
                            }
                        }
                        return response.text();
                    })
                    .then(html => {
                        container.innerHTML = html;
                        container.style.opacity = 1;
                        window.history.pushState({}, '', url);
                        setTimeout(() => {
                            container.style.transition = '';
                        }, FADE_DURATION); 
                    })
                    .catch(err => {
                        console.error(err);
                        container.style.opacity = 1;
                        container.style.transition = '';
                        if (err.message) {
                            showTagErrorMessage(err.message);
                        }
                    });
            }, FADE_DURATION); 
            return;
        }
        currentContainer.style.transition = '';
        currentContainer.style.opacity = '';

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

    let tagErrorTimeout;

    function showTagErrorMessage(message) {
        const errorBox = document.getElementById('js-tag-error-message');
        const errorText = document.getElementById('js-tag-error-text');

        errorText.textContent = message;
        if (tagErrorTimeout) clearTimeout(tagErrorTimeout);

        errorBox.style.display = 'block';
        errorBox.style.transition = 'none';
        errorBox.style.opacity = '1';
        errorBox.style.height = 'auto';
        errorBox.style.padding = '';
        errorBox.style.marginBottom = '';
        errorBox.style.borderWidth = '';

        const fullHeight = errorBox.scrollHeight + 'px';

        errorBox.style.opacity = '0';
        errorBox.style.height = '0';
        errorBox.style.padding = '0';
        errorBox.style.marginBottom = '0';
        errorBox.style.borderWidth = '0';
        errorBox.style.overflow = 'hidden';

        void errorBox.offsetHeight; 

        errorBox.style.transition = 'opacity 0.5s ease, height 0.5s ease, margin 0.5s ease, padding 0.5s ease, border-width 0.5s ease';
        requestAnimationFrame(() => {
            errorBox.style.opacity = '1';
            errorBox.style.height = fullHeight;
            errorBox.style.padding = '1rem';
            errorBox.style.marginBottom = '1.5rem';
            errorBox.style.borderWidth = '1px';
        });

        tagErrorTimeout = setTimeout(() => {
            errorBox.style.opacity = '0';
            errorBox.style.height = '0';
            errorBox.style.padding = '0';
            errorBox.style.marginBottom = '0';
            errorBox.style.borderWidth = '0';
            setTimeout(() => {
                errorBox.style.display = 'none';
                errorBox.style.transition = '';
                errorBox.style.opacity = '';
                errorBox.style.height = '';
                errorBox.style.padding = '';
                errorBox.style.marginBottom = '';
                errorBox.style.borderWidth = '';
                errorText.textContent = '';
            }, 500);
        }, 5000);
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const newSort = btn.dataset.sort;

            if (newSort === currentSort) return;

            let direction = 'forward';
            const sortOrder = ['relevant', 'votes', 'date'];
            const currentIndex = sortOrder.indexOf(currentSort);
            const newIndex = sortOrder.indexOf(newSort);
            
            if (newIndex < currentIndex) {
                direction = 'backward';
            }

            buttons.forEach(b => {
                b.classList.remove('bg-blue-600', 'text-white');
                b.classList.add('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            });
            btn.classList.remove('bg-gray-100', 'text-gray-700', 'hover:bg-gray-200');
            btn.classList.add('bg-blue-600', 'text-white');

            if(sortInput) sortInput.value = newSort;
            
            fetchQuestions(newSort, direction);
            
            currentSort = newSort;
        });
    });

    document.querySelectorAll('input[name^="filter_"]').forEach(checkbox => {
        checkbox.addEventListener('change', () => {
            const solved = document.querySelector('input[name="filter_solved"]');
            const unsolved = document.querySelector('input[name="filter_unsolved"]');

            if (!solved.checked && !unsolved.checked) {
                checkbox.checked = true;
                return;
            }

            fetchQuestions(currentSort, 'fade');
        });
    });

    tagInput.addEventListener('change', () => {
        fetchQuestions(currentSort, 'fade');
    });

    tagInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            fetchQuestions(currentSort, 'fade');
        }
    });

    searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchQuestions(currentSort, 'fade');
    });

    tagInput.addEventListener('input', () => {
        const pos = tagInput.selectionStart;
        tagInput.value = tagInput.value.toLowerCase();
        tagInput.setSelectionRange(pos, pos);
    });
});
</script>
@endpush