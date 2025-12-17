@props(['users'])

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row justify-between items-start gap-3">
        <div class="flex gap-2 w-full max-w-md">
            <input type="text" id="user-search-input" placeholder="Search users by name or email..."
                value="{{ request('user_search') }}"
                class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow w-full">
            <button type="button" id="user-search-clear"
                class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors {{ request('user_search') ? '' : 'hidden' }}">
                Clear
            </button>
        </div>
        <button type="button" id="create-user-btn"
            class="inline-flex items-center px-4 py-2 bg-brand-600 text-white text-sm font-medium rounded-lg shadow-sm hover:bg-brand-700 transition-all duration-200 hover:shadow-md cursor-pointer">
            Create User
        </button>
    </div>

    <div id="users-table-container">
        @include('admin.partials.users-table', ['users' => $users])
    </div>

    <div id="users-pagination-container">
        @if ($users->hasPages())
            <div class="mt-6">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<div style="display: none;">
    @include('admin.partials.create-user-form')
</div>

<script>
    (function() {
        const searchInput = document.getElementById('user-search-input');
        const clearBtn = document.getElementById('user-search-clear');
        const tableContainer = document.getElementById('users-table-container');
        const paginationContainer = document.getElementById('users-pagination-container');
        let searchTimeout;

        function performSearch(query) {
            const url = new URL('{{ route('admin.index') }}', window.location.origin);
            url.searchParams.set('user_search', query);
            url.searchParams.set('type', 'users');
            url.searchParams.set('tab', 'users');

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
                    pageUrl.searchParams.set('tab', 'users');
                    if (query) {
                        pageUrl.searchParams.set('user_search', query);
                    } else {
                        pageUrl.searchParams.delete('user_search');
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

    document.getElementById('create-user-btn').addEventListener('click', function() {
        const form = document.getElementById('create-user-form').cloneNode(true);
        const passwordInput = form.querySelector('#password');
        const confirmInput = form.querySelector('#password_confirmation');
        const errorMsg = form.querySelector('#password-error');

        function validatePasswords() {
            if (confirmInput.value && passwordInput.value !== confirmInput.value) {
                confirmInput.classList.add('border-red-500');
                errorMsg.classList.remove('hidden');
                return false;
            } else {
                confirmInput.classList.remove('border-red-500');
                errorMsg.classList.add('hidden');
                return true;
            }
        }

        function validateForm() {
            if (!form.checkValidity()) {
                form.reportValidity();
                return false;
            }

            if (!validatePasswords()) {
                return false;
            }

            return true;
        }

        passwordInput.addEventListener('input', validatePasswords);
        confirmInput.addEventListener('input', validatePasswords);

        form.addEventListener('submit', function(e) {
            e.preventDefault();
        });

        showModal({
            title: 'Create New User',
            content: form,
            buttons: [{
                    text: 'Cancel',
                    class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                    onClick: (modal) => modal.close()
                },
                {
                    text: 'Create User',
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
                                            'User created successfully!', 'success');
                                        modal.close();
                                    } else {
                                        window.showToast(data.message ||
                                            'Failed to create user', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast(
                                        'An error occurred while creating the user',
                                        'error');
                                });
                        }
                    }
                }
            ]
        });
    });
</script>
