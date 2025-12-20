@props(['tags'])

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row justify-between items-start gap-3">
        <div class="flex gap-2 w-full max-w-md">
            <input type="text" id="tag-search-input" placeholder="Search tags..." value="{{ request('tag_search') }}"
                class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
            <button type="button" id="tag-search-clear"
                class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors {{ request('tag_search') ? '' : 'hidden' }}">
                Clear
            </button>
        </div>
        <button type="button" id="create-tag-btn"
            class="inline-flex items-center px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg shadow-sm hover:bg-brand-700 transition-all duration-200 hover:shadow-md cursor-pointer">
            Create Tag
        </button>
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

<div style="display: none;">
    @include('admin.partials.create-tag-form')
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

        // Handle pagination clicks
        document.addEventListener('click', function(e) {
            const paginationLink = e.target.closest('#tags-pagination-container a');
            if (paginationLink) {
                e.preventDefault();
                const url = new URL(paginationLink.href);
                url.searchParams.set('type', 'tags');
                url.searchParams.set('tab', 'tags');
                const searchQuery = document.getElementById('tag-search-input').value;
                if (searchQuery) {
                    url.searchParams.set('tag_search', searchQuery);
                }
                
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
                    
                    const pageUrl = new URL(window.location);
                    pageUrl.searchParams.set('tab', 'tags');
                    pageUrl.searchParams.set('page', url.searchParams.get('page'));
                    if (searchQuery) {
                        pageUrl.searchParams.set('tag_search', searchQuery);
                    }
                    window.history.pushState({}, '', pageUrl);
                })
                .catch(error => console.error('Pagination error:', error));
            }
        });
    })();

    function refreshTagsTable() {
        const url = new URL('{{ route('admin.index') }}', window.location.origin);
        const searchQuery = document.getElementById('tag-search-input').value;
        url.searchParams.set('type', 'tags');
        url.searchParams.set('tab', 'tags');
        if (searchQuery) {
            url.searchParams.set('tag_search', searchQuery);
        }

        fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('tags-table-container').innerHTML = data.html;
                document.getElementById('tags-pagination-container').innerHTML = data.pagination ?
                    `<div class="mt-6">${data.pagination}</div>` : '';
            })
            .catch(error => console.error('Error refreshing table:', error));
    }

    document.getElementById('create-tag-btn').addEventListener('click', function() {
        const form = document.getElementById('create-tag-form').cloneNode(true);

        function validateForm() {
            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }
            return true;
        }

        form.addEventListener('submit', function(e) {
            e.preventDefault();
        });

        showModal({
            title: 'Create New Tag',
            content: form,
            buttons: [{
                    text: 'Cancel',
                    class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                    onClick: (modal) => modal.close()
                },
                {
                    text: 'Create Tag',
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
                                        window.showToast(data.message ||
                                            'Tag created successfully!', 'success');
                                        modal.close();
                                        refreshTagsTable();
                                    } else {
                                        window.showToast(data.message ||
                                            'Failed to create tag', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast(
                                        'An error occurred while creating the tag',
                                        'error');
                                });
                        }
                    }
                }
            ]
        });
    });

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-tag-btn') || e.target.closest('.delete-tag-btn')) {
            const btn = e.target.classList.contains('delete-tag-btn') ? e.target : e.target.closest(
                '.delete-tag-btn');
            const tagId = btn.dataset.tagId;
            const tagName = btn.dataset.tagName;
            const deleteUrl = btn.dataset.deleteUrl;

            showModal({
                title: `Delete ${tagName}`,
                content: `<p class=\"text-gray-600\">Are you sure you want to delete <strong>${tagName}</strong>? It will be removed from associated questions.</p>`,
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Delete Tag',
                        class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                        onClick: (modal) => {
                            const formData = new FormData();
                            formData.append('_method', 'DELETE');
                            formData.append('_token', '{{ csrf_token() }}');

                            fetch(deleteUrl, {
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
                                        window.showToast(data.message ||
                                            'Tag deleted successfully!', 'success');
                                        modal.close();
                                        refreshTagsTable();
                                    } else {
                                        window.showToast(data.message ||
                                            'Failed to delete tag', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast(
                                        'An error occurred while deleting the tag',
                                        'error');
                                });
                        }
                    }
                ]
            });
        }
    });
</script>
