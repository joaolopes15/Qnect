@extends('layouts.app')

@section('title', 'Tags - ' . config('app.name'))

@section('content')
    <div class="max-w-4xl mx-auto py-6 px-4 space-y-6">
        @include('partials.page-header', [
            'title' => 'Tags',
            'subtitle' => 'Follow tags to see questions about topics you\'re interested in',
        ])

        {{-- Search --}}
        <div class="flex gap-2 w-full max-w-md">
            <input type="text" id="tag-search-input" placeholder="Search tags..." value="{{ $search ?? '' }}"
                class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
            <button type="button" id="tag-search-clear"
                class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors {{ $search ? '' : 'hidden' }}">
                Clear
            </button>
        </div>

        {{-- Tags Grid --}}
        <div id="tags-grid-container">
            @include('tags.partials.grid')
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search and Pagination Logic
            const searchInput = document.getElementById('tag-search-input');
            const clearBtn = document.getElementById('tag-search-clear');
            const gridContainer = document.getElementById('tags-grid-container');
            let searchTimeout;

            function performSearch(query, page = 1) {
                const url = new URL('{{ route('tags.index') }}', window.location.origin);
                if (query) url.searchParams.set('search', query);
                if (page > 1) url.searchParams.set('page', page);

                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    gridContainer.innerHTML = data.html;
                    
                    if (query) {
                        clearBtn.classList.remove('hidden');
                    } else {
                        clearBtn.classList.add('hidden');
                    }

                    const pageUrl = new URL(window.location);
                    if (query) {
                        pageUrl.searchParams.set('search', query);
                    } else {
                        pageUrl.searchParams.delete('search');
                    }
                    if (page > 1) {
                        pageUrl.searchParams.set('page', page);
                    } else {
                        pageUrl.searchParams.delete('page');
                    }
                    window.history.pushState({}, '', pageUrl);
                })
                .catch(error => console.error('Search error:', error));
            }

            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        performSearch(e.target.value);
                    }, 300);
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    searchInput.value = '';
                    performSearch('');
                });
            }

            // Pagination Delegation
            gridContainer.addEventListener('click', function(e) {
                const paginationLink = e.target.closest('#tags-pagination a');
                
                if (paginationLink && gridContainer.contains(paginationLink)) {
                     e.preventDefault();
                     const url = new URL(paginationLink.href);
                     const page = url.searchParams.get('page') || 1;
                     const query = searchInput.value;
                     performSearch(query, page);
                }
            });

            // Follow Button Delegation
            document.addEventListener('click', async function(e) {
                const button = e.target.closest('.follow-tag-btn');
                if (!button) return;

                const tagId = button.dataset.tagId;
                
                try {
                    const response = await fetch(`/tags/${tagId}/follow`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        // Toggle button state
                        const followingText = button.querySelector('.following-text');
                        const followText = button.querySelector('.follow-text');
                        
                        if (data.is_following) {
                            button.classList.remove('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100', 'hover:border-gray-300');
                            button.classList.add('bg-brand-50', 'border-brand-200', 'text-brand-700', 'hover:bg-brand-100');
                            followingText.style.display = '';
                            followText.style.display = 'none';
                            button.dataset.following = 'true';
                        } else {
                            button.classList.remove('bg-brand-50', 'border-brand-200', 'text-brand-700', 'hover:bg-brand-100');
                            button.classList.add('bg-gray-50', 'border-gray-200', 'text-gray-600', 'hover:bg-gray-100', 'hover:border-gray-300');
                            followingText.style.display = 'none';
                            followText.style.display = '';
                            button.dataset.following = 'false';
                        }
                        
                        // Show toast notification
                        if (window.showToast) {
                            window.showToast(data.message, 'success');
                        }
                    } else {
                        throw new Error(data.message || 'Failed to update follow status');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    // Check if user is authenticated (401)
                    if (error.status === 401 || (error.message && error.message.includes('Unauthenticated'))) {
                         window.location.href = '{{ route('login') }}';
                         return;
                    }

                    if (window.showToast) {
                        window.showToast('Failed to update follow status. Please try again.', 'error');
                    }
                }
            });
        });
    </script>
    @endpush
@endsection
