@extends('layouts.app')

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @auth
            @include('partials.page-header', [
                'title' => 'Your Feed',
                'subtitle' => 'Questions from topics you follow',
                'actionText' => 'Ask Question',
                'actionId' => 'ask-question-btn',
            ])
        @else
            @include('partials.page-header', [
                'title' => 'Your Feed',
                'subtitle' => 'Questions from topics you follow',
            ])
        @endauth

        {{-- Questions Feed --}}
        <div id="main-feed-view" class="space-y-3">
            @forelse($questions as $question)
                @include('partials.question-card', ['question' => $question])
            @empty
                <div class="text-center py-16 bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl border border-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                    </svg>
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">No followed questions yet</h3>
                    <p class="text-gray-500 mb-6 max-w-md mx-auto">Start following questions to see updates in your personalized feed</p>
                    <a href="{{ route('questions.popular') }}" 
                       class="inline-flex items-center px-6 py-2.5 bg-brand-600 text-white rounded-lg hover:bg-brand-700 transition-colors font-medium shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M11 3a1 1 0 100 2h2.586l-6.293 6.293a1 1 0 101.414 1.414L15 6.414V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z" />
                            <path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z" />
                        </svg>
                        Explore Popular Questions
                    </a>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($questions->hasPages())
            <div class="mt-8">
                {{ $questions->links() }}
            </div>
        @endif
    </div>

    {{-- Hidden Question Form Template --}}
    @auth
    <div style="display: none;">
        <form method="POST" action="{{ route('questions.store') }}" id="create-question-form">
            @csrf
            <div class="space-y-4">
                <div class="flex flex-col gap-2">
                    <label for="question-title" class="text-sm font-medium text-gray-700">Title</label>
                    <input id="question-title" name="title" type="text" required maxlength="255"
                        class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                        placeholder="What's your question?">
                </div>

                <div class="flex flex-col gap-2">
                    <label for="question-body" class="text-sm font-medium text-gray-700">Details</label>
                    <textarea id="question-body" name="content_body" required rows="5"
                        class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400 resize-none"
                        placeholder="Provide more details about your question..."></textarea>
                </div>

                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium text-gray-700">Tags</label>
                    <input type="text" id="modal-tags-search"
                        class="bg-gray-50 border border-gray-300 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent w-full transition-all hover:border-gray-400"
                        placeholder="Search tags..." autocomplete="off">
                    
                    <div id="modal-tags-dropdown"
                        class="hidden w-full bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        @if (isset($availableTags) && $availableTags->count() > 0)
                            @foreach ($availableTags as $tag)
                                <label class="flex items-center px-3 py-2 hover:bg-gray-50 cursor-pointer modal-tag-option"
                                    data-tag-name="{{ strtolower($tag->name) }}">
                                    <input type="checkbox" value="{{ $tag->name }}"
                                        class="mr-2 rounded border-gray-300 text-brand-600 focus:ring-brand-500 modal-tag-checkbox">
                                    <span class="text-sm text-gray-700">{{ $tag->name }}</span>
                                </label>
                            @endforeach
                        @endif
                    </div>
                    
                    <input type="hidden" name="tags" id="modal-tags-input" value="">
                    <div id="modal-selected-tags" class="flex flex-wrap gap-2"></div>
                    <p class="text-xs text-gray-500">Select at least one tag.</p>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('ask-question-btn')?.addEventListener('click', function() {
            const form = document.getElementById('create-question-form').cloneNode(true);
            
            // Setup tags functionality
            const tagsSearch = form.querySelector('#modal-tags-search');
            const tagsDropdown = form.querySelector('#modal-tags-dropdown');
            const tagsInput = form.querySelector('#modal-tags-input');
            const selectedTagsContainer = form.querySelector('#modal-selected-tags');
            let selectedTags = [];

            function updateSelectedTags() {
                tagsInput.value = selectedTags.join(',');
                selectedTagsContainer.innerHTML = selectedTags.map(tag => 
                    `<span class="inline-flex items-center px-1.5 py-0.5 bg-gray-100 text-gray-700 text-xs rounded-sm">
                        ${tag}
                        <button type="button" class="ml-1 text-gray-500 hover:text-gray-700 remove-tag cursor-pointer" data-tag="${tag}">&times;</button>
                    </span>`
                ).join('');

                // Add remove handlers
                selectedTagsContainer.querySelectorAll('.remove-tag').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const tagToRemove = this.dataset.tag;
                        selectedTags = selectedTags.filter(t => t !== tagToRemove);
                        updateSelectedTags();
                        // Uncheck the corresponding checkbox
                        const checkbox = form.querySelector(`.modal-tag-checkbox[value="${tagToRemove}"]`);
                        if (checkbox) checkbox.checked = false;
                    });
                });
            }

            // Show dropdown on focus
            tagsSearch.addEventListener('focus', () => tagsDropdown.classList.remove('hidden'));
            
            // Filter tags on input
            tagsSearch.addEventListener('input', function() {
                const search = this.value.toLowerCase();
                form.querySelectorAll('.modal-tag-option').forEach(option => {
                    const tagName = option.dataset.tagName;
                    option.style.display = tagName.includes(search) ? '' : 'none';
                });
            });

            // Handle checkbox changes
            form.querySelectorAll('.modal-tag-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        if (!selectedTags.includes(this.value)) {
                            selectedTags.push(this.value);
                        }
                    } else {
                        selectedTags = selectedTags.filter(t => t !== this.value);
                    }
                    updateSelectedTags();
                });
            });

            // Close dropdown when clicking outside
            form.addEventListener('click', function(e) {
                if (!tagsSearch.contains(e.target) && !tagsDropdown.contains(e.target)) {
                    tagsDropdown.classList.add('hidden');
                }
            });

            function validateForm() {
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return false;
                }
                if (selectedTags.length === 0) {
                    window.showToast('Please select at least one tag.', 'error');
                    return false;
                }
                return true;
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();
            });

            showModal({
                title: 'Ask a Question',
                content: form,
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Submit Question',
                        class: 'px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white transition-colors cursor-pointer',
                        onClick: (modal) => {
                            if (validateForm()) {
                                const formData = new FormData(form);

                                fetch(form.action, {
                                        method: 'POST',
                                        headers: {
                                            'X-Requested-With': 'XMLHttpRequest',
                                            'Accept': 'application/json'
                                        },
                                        body: formData
                                    })
                                    .then(response => response.json())
                                    .then(data => {
                                        if (data.success) {
                                            window.showToast(data.message || 'Your question has been posted!', 'success');
                                            modal.close();
                                            // Redirect to the new question
                                            if (data.data && data.data.id) {
                                                window.location.href = `/questions/${data.data.id}`;
                                            } else {
                                                window.location.reload();
                                            }
                                        } else {
                                            window.showToast(data.message || 'Failed to post question', 'error');
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Error:', error);
                                        window.showToast('An error occurred while posting your question', 'error');
                                    });
                            }
                        }
                    }
                ]
            });
        });
    </script>
    @endauth
@endsection
