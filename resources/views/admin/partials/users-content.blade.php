@props(['users'])

<div class="space-y-6">
    <div class="flex flex-col lg:flex-row justify-between items-start gap-3">
        <div class="flex lg:flex-row flex-col lg:w-2xl w-full gap-3">
            <div class="flex gap-2 w-full max-w-2xl">
                <input type="text" id="user-search-input" placeholder="Search users by name or email..."
                    value="{{ request('user_search') }}"
                    class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow w-full">
                <button type="button" id="user-search-clear"
                    class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors {{ request('user_search') ? '' : 'hidden' }}">
                    Clear
                </button>
            </div>
            <select id="user-filter-select"
                class="lg:w-fit w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-shadow">
                <option value="" {{ request('user_filter') == null ? 'selected' : '' }}>All</option>
                <option value="banned" {{ request('user_filter') == 'banned' ? 'selected' : '' }}>Banned</option>
                <option value="moderators" {{ request('user_filter') == 'moderators' ? 'selected' : '' }}>Moderators
                </option>
                <option value="administrators" {{ request('user_filter') == 'administrators' ? 'selected' : '' }}>
                    Administrators</option>
            </select>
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
        const filterSelect = document.getElementById('user-filter-select');
        const tableContainer = document.getElementById('users-table-container');
        const paginationContainer = document.getElementById('users-pagination-container');
        let searchTimeout;

        function performSearch(query) {
            const url = new URL('{{ route('admin.users.index') }}', window.location.origin);
            url.searchParams.set('user_search', query);
            url.searchParams.set('type', 'users');
            url.searchParams.set('tab', 'users');
            if (filterSelect && filterSelect.value) {
                url.searchParams.set('user_filter', filterSelect.value);
            } else {
                url.searchParams.delete('user_filter');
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
                    if (filterSelect && filterSelect.value) {
                        pageUrl.searchParams.set('user_filter', filterSelect.value);
                    } else {
                        pageUrl.searchParams.delete('user_filter');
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

        filterSelect.addEventListener('change', function() {
            performSearch(searchInput.value);
        });

        document.addEventListener('click', function(e) {
            const paginationLink = e.target.closest('#users-pagination-container a');
            if (paginationLink) {
                e.preventDefault();
                const url = new URL(paginationLink.href);
                url.searchParams.set('type', 'users');
                url.searchParams.set('tab', 'users');
                const searchQuery = document.getElementById('user-search-input').value;
                const filterValue = document.getElementById('user-filter-select').value;
                if (searchQuery) {
                    url.searchParams.set('user_search', searchQuery);
                }
                if (filterValue) {
                    url.searchParams.set('user_filter', filterValue);
                }
                
                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    paginationContainer.innerHTML = data.pagination ?
                        `<div class="mt-6">${data.pagination}</div>` : '';
                    tableContainer.innerHTML = data.html;
                    
                    const pageUrl = new URL(window.location);
                    pageUrl.searchParams.set('tab', 'users');
                    pageUrl.searchParams.set('page', url.searchParams.get('page'));
                    if (searchQuery) {
                        pageUrl.searchParams.set('user_search', searchQuery);
                    }
                    if (filterValue) {
                        pageUrl.searchParams.set('user_filter', filterValue);
                    }
                    window.history.pushState({}, '', pageUrl);
                })
                .catch(error => console.error('Pagination error:', error));
            }
        });
    })();

    function refreshUsersTable() {
        const url = new URL('{{ route('admin.users.index') }}', window.location.origin);
        const searchQuery = document.getElementById('user-search-input').value;
        url.searchParams.set('type', 'users');
        url.searchParams.set('tab', 'users');
        if (searchQuery) {
            url.searchParams.set('user_search', searchQuery);
        }
        const filterSelect = document.getElementById('user-filter-select');
        if (filterSelect && filterSelect.value) {
            url.searchParams.set('user_filter', filterSelect.value);
        }

        fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('users-table-container').innerHTML = data.html;
                document.getElementById('users-pagination-container').innerHTML = data.pagination ?
                    `<div class="mt-6">${data.pagination}</div>` : '';
            })
            .catch(error => console.error('Error refreshing table:', error));
    }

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
                                        refreshUsersTable();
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

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('edit-user-btn') || e.target.closest('.edit-user-btn')) {
            const btn = e.target.classList.contains('edit-user-btn') ? e.target : e.target.closest(
                '.edit-user-btn');
            const userId = btn.dataset.userId;
            const username = btn.dataset.userUsername;

            const formTemplate = document.getElementById('edit-user-form-' + userId);
            if (!formTemplate) return;

            const form = formTemplate.cloneNode(true);
            const passwordInput = form.querySelector('.edit-password-input');
            const confirmInput = form.querySelector('.edit-password-confirmation-input');
            const errorMsg = form.querySelector('.edit-password-error');

            function validatePasswords() {
                if (passwordInput.value) {
                    if (passwordInput.value !== confirmInput.value) {
                        confirmInput.classList.add('border-red-500');
                        errorMsg.classList.remove('hidden');
                        return false;
                    } else {
                        confirmInput.classList.remove('border-red-500');
                        errorMsg.classList.add('hidden');
                        return true;
                    }
                }
                return true;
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

            form.querySelectorAll('.role-action-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const actionUrl = btn.dataset.url;
                    const method = btn.dataset.method;
                    const message = btn.dataset.message;
                    const successMessage = btn.dataset.successMessage;

                    window.closeModal();

                    setTimeout(() => {
                        showModal({
                            title: 'Confirm Role Change',
                            content: `<p class="text-gray-600">${message}</p>`,
                            buttons: [{
                                    text: 'Cancel',
                                    class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                                    onClick: (modal) => modal.close()
                                },
                                {
                                    text: 'Confirm',
                                    class: 'px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white transition-colors cursor-pointer',
                                    onClick: (modal) => {
                                        const formData = new FormData();
                                        formData.append('_token',
                                            '{{ csrf_token() }}');
                                        if (method === 'DELETE') {
                                            formData.append('_method',
                                                'DELETE');
                                        }

                                        fetch(actionUrl, {
                                                method: 'POST',
                                                headers: {
                                                    'X-Requested-With': 'XMLHttpRequest',
                                                    'Accept': 'application/json'
                                                },
                                                body: formData
                                            })
                                            .then(response => response
                                                .json())
                                            .then(data => {
                                                if (data.success) {
                                                    window
                                                        .showToast(
                                                            successMessage,
                                                            'success'
                                                        );
                                                    modal.close();
                                                    refreshUsersTable
                                                        ();
                                                } else {
                                                    window
                                                        .showToast(
                                                            data
                                                            .message ||
                                                            'Failed to change role',
                                                            'error'
                                                        );
                                                }
                                            })
                                            .catch(error => {
                                                console.error(
                                                    'Error:',
                                                    error);
                                                window.showToast(
                                                    'An error occurred while changing the role',
                                                    'error');
                                            });
                                    }
                                }
                            ]
                        });
                    }, 350);
                });
            });

            showModal({
                title: 'Editing ' + username,
                content: form,
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Update User',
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
                                                'User updated successfully!', 'success');
                                            modal.close();
                                            refreshUsersTable();
                                        } else {
                                            window.showToast(data.message ||
                                                'Failed to update user', 'error');
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Error:', error);
                                        window.showToast(
                                            'An error occurred while updating the user',
                                            'error');
                                    });
                            }
                        }
                    }
                ]
            });
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-user-btn') || e.target.closest('.delete-user-btn')) {
            const btn = e.target.classList.contains('delete-user-btn') ? e.target : e.target.closest(
                '.delete-user-btn');
            const userId = btn.dataset.userId;
            const username = btn.dataset.userUsername;
            const deleteUrl = btn.dataset.deleteUrl;

            showModal({
                title: `Delete ${username}`,
                content: `<p class="text-gray-600">Are you sure you want to delete <strong>${username}</strong>? This action cannot be undone.</p>`,
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Delete User',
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
                                            'User deleted successfully!', 'success');
                                        modal.close();

                                        if (data.data && data.data.deleted_self) {
                                            setTimeout(() => {
                                                window.location.href =
                                                    '{{ route('login') }}';
                                            }, 1500);
                                        } else {
                                            refreshUsersTable();
                                        }
                                    } else {
                                        window.showToast(data.message ||
                                            'Failed to delete user', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast(
                                        'An error occurred while deleting the user',
                                        'error');
                                });
                        }
                    }
                ]
            });
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('ban-action-btn') || e.target.closest('.ban-action-btn')) {
            const btn = e.target.classList.contains('ban-action-btn') ? e.target : e.target.closest(
                '.ban-action-btn');
            const userId = btn.dataset.userId;
            const username = btn.dataset.userUsername;
            const action = btn.dataset.action;
            const banUrl = btn.dataset.url;

            const isUnban = action === 'unban';
            const title = isUnban ? `Unban ${username}` : `Ban ${username}`;
            const message = isUnban ?
                `<p class="text-gray-600">Are you sure you want to unban <strong>${username}</strong>?</p>` :
                `<p class="text-gray-600">Are you sure you want to ban <strong>${username}</strong>? They will not be able to interact with the platform anymore.</p>`;
            const confirmText = isUnban ? 'Unban User' : 'Ban User';
            const confirmClass = isUnban ?
                'px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white transition-colors cursor-pointer' :
                'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer';

            showModal({
                title: title,
                content: message,
                buttons: [{
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: confirmText,
                        class: confirmClass,
                        onClick: (modal) => {
                            const formData = new FormData();
                            formData.append('_token', '{{ csrf_token() }}');

                            fetch(banUrl, {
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
                                        const message = isUnban ?
                                            `${username} has been unbanned successfully!` :
                                            `${username} has been banned successfully!`;
                                        window.showToast(message, 'success');
                                        modal.close();
                                        refreshUsersTable();
                                    } else {
                                        window.showToast(data.message ||
                                            'Failed to update ban status', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast(
                                        'An error occurred while updating ban status',
                                        'error');
                                });
                        }
                    }
                ]
            });
        }
    });
</script>
