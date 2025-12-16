@props(['tags'])

<div class="space-y-6">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">Tags Management</h2>
            <p class="mt-1 text-sm text-gray-600">Manage and organize question tags</p>
        </div>
        <form action="{{ route('admin.tags.store') }}" method="POST" class="flex gap-2">
            @csrf
            <input type="text" name="name" placeholder="New tag name" required
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
            <button type="submit"
                class="inline-flex items-center px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg shadow-sm hover:bg-brand-700 transition-all duration-200 hover:shadow-md">
                Create Tag
            </button>
        </form>
    </div>

    <div class="mb-6">
        <div class="flex gap-2">
            <input type="text" id="tag-search-input" placeholder="Search tags..." value="{{ request('tag_search') }}"
                class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
            <button type="button" id="tag-search-clear"
                class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors {{ request('tag_search') ? '' : 'hidden' }}">
                Clear
            </button>
        </div>
    </div>

    <div id="tags-table-container">
        @include('admin.partials.tags-table', ['tags' => $tags])
    </div>

    <div id="tags-pagination-container">
        @if ($tags->hasPages())
            <div class="mt-6">
                {{ $tags->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    (function() {
        const searchInput = document.getElementById('tag-search-input');
        const clearBtn = document.getElementById('tag-search-clear');
        const tableContainer = document.getElementById('tags-table-container');
        const paginationContainer = document.getElementById('tags-pagination-container');
        let searchTimeout;

        function performSearch(query) {
            const url = new URL('{{ route('admin.index') }}', window.location.origin);
            url.searchParams.set('tag_search', query);
            url.searchParams.set('type', 'tags');
            url.searchParams.set('tab', 'tags');

            fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    tableContainer.innerHTML = data.html;
                    paginationContainer.innerHTML = data.pagination ?
                        `<div class="mt-6">${data.pagination}</div>` : '';

                    if (query) {
                        clearBtn.classList.remove('hidden');
                    } else {
                        clearBtn.classList.add('hidden');
                    }

                    const pageUrl = new URL(window.location);
                    pageUrl.searchParams.set('tab', 'tags');
                    if (query) {
                        pageUrl.searchParams.set('tag_search', query);
                    } else {
                        pageUrl.searchParams.delete('tag_search');
                    }
                    window.history.pushState({}, '', pageUrl);
                })
                .catch(error => console.error('Search error:', error));
        }

        searchInput.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(e.target.value);
            }, 300);
        });

        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            performSearch('');
        });
    })();
</script>
