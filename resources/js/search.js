document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('search-input');
    const searchForm = document.getElementById('search-form');
    const dropdown = document.getElementById('search-dropdown');
    const helpBtn = document.getElementById('search-help-btn');

    if (!searchInput || !searchForm || !dropdown) return;

    let searchTimeout;
    let currentFocus = -1;

    function performAutocomplete(query) {
        if (query.length < 2) {
            hideDropdown();
            return;
        }

        const url = new URL('/search/autocomplete', window.location.origin);
        url.searchParams.set('q', query);

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                renderDropdown(data);
            })
            .catch(error => {
                console.error('Search error:', error);
                hideDropdown();
            });
    }

    function renderDropdown(data) {
        const hasQuestions = data.questions && data.questions.length > 0;
        const hasUsers = data.users && data.users.length > 0;

        if (!hasQuestions && !hasUsers) {
            dropdown.innerHTML = `
                <div class="px-4 py-3 text-gray-500 text-sm">No results found</div>
            `;
            showDropdown();
            return;
        }

        let html = '';

        if (hasQuestions) {
            html += `<div class="text-left px-3 py-2 text-xs font-semibold uppercase tracking-wider">Questions</div>`;
            data.questions.forEach((q, index) => {
                html += `
                    <a href="${q.url}" 
                       class="dropdown-item flex items-center px-4 py-3 hover:bg-gray-50 transition-colors border-b border-gray-100 last:border-b-0"
                       data-index="${index}">
                        <div class="flex-1 min-w-0 text-left">
                            <p class="text-sm font-medium text-gray-900 truncate">${escapeHtml(q.title)}</p>
                            <p class="text-xs text-gray-500">by ${escapeHtml(q.author)}</p>
                        </div>
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                `;
            });
        }

        if (hasUsers) {
            html += `<div class="px-3 py-2 text-xs font-semibold uppercase tracking-wider bg-white text-left">Users</div>`;
            data.users.forEach((u, index) => {
                html += `
                    <a href="${u.url}" 
                       class="dropdown-item flex items-center px-4 py-3 hover:bg-gray-50 transition-colors border-b border-gray-100 last:border-b-0"
                       data-index="${data.questions.length + index}">
                        <img src="${u.profile_picture}" alt="${escapeHtml(u.username)}" 
                             class="w-10 h-10 rounded-full object-cover bg-gray-200">
                        <div class="ml-3 flex-1 min-w-0 text-left">
                            <p class="text-sm font-medium text-gray-900">${escapeHtml(u.username)}</p>
                            <p class="text-xs text-gray-500">User profile</p>
                        </div>
                        <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                `;
            });
        }

        html += `
            <div class="px-3 py-3 bg-gray-50 border-t border-gray-200">
                <button type="submit" form="search-form" class="w-full text-center text-sm text-brand-600 hover:text-brand-700 font-medium">
                    View all results
                </button>
            </div>
        `;

        dropdown.innerHTML = html;
        showDropdown();
        currentFocus = -1;
    }

    function showDropdown() {
        dropdown.classList.remove('hidden');
    }

    function hideDropdown() {
        dropdown.classList.add('hidden');
        currentFocus = -1;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    searchInput.addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            performAutocomplete(e.target.value);
        }, 300);
    });

    searchInput.addEventListener('focus', () => {
        if (searchInput.value.length >= 2) {
            performAutocomplete(searchInput.value);
        }
    });

    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && e.target !== searchInput) {
            hideDropdown();
        }
    });

    searchInput.addEventListener('keydown', (e) => {
        const items = dropdown.querySelectorAll('.dropdown-item');

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            currentFocus++;
            if (currentFocus >= items.length) currentFocus = 0;
            setActiveItem(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            currentFocus--;
            if (currentFocus < 0) currentFocus = items.length - 1;
            setActiveItem(items);
        } else if (e.key === 'Enter' && currentFocus > -1) {
            e.preventDefault();
            if (items[currentFocus]) {
                items[currentFocus].click();
            }
        } else if (e.key === 'Escape') {
            hideDropdown();
        }
    });

    function setActiveItem(items) {
        items.forEach((item, index) => {
            if (index === currentFocus) {
                item.classList.add('bg-gray-100');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('bg-gray-100');
            }
        });
    }

    searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const query = searchInput.value.trim();
        if (query) {
            const sortInput = document.getElementById('sort-input');
            const sort = sortInput ? sortInput.value : 'relevance';
            window.location.href = `/search/results?q=${encodeURIComponent(query)}&sort=${sort}`;
        }
    });

    const sortButtons = document.querySelectorAll('.sort-btn');
    if (sortButtons.length > 0) {
        sortButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const newSort = btn.dataset.sort;
                const sortInput = document.getElementById('sort-input');
                if (sortInput) {
                    sortInput.value = newSort;
                }

                sortButtons.forEach(b => {
                    b.classList.remove('border-brand-600', 'text-brand-600');
                    b.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                });
                btn.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                btn.classList.add('border-brand-600', 'text-brand-600');

                const query = searchInput.value.trim();
                if (query) {
                    window.location.href = `/search/results?q=${encodeURIComponent(query)}&sort=${newSort}`;
                }
            });
        });
    }

    if (helpBtn) {
        helpBtn.addEventListener('click', () => {
            window.showToast(
                "<strong>Advanced Search Filters</strong><br><br>" +
                "• <strong>[tag]</strong>: Search within a specific tag (e.g., <code>[linux]</code>).<br>" +
                "• <strong>user:name</strong>: Find posts by a specific author.<br>" +
                "• <strong>&quot;phrase&quot;</strong>: Search for an exact phrase match.<br>" +
                "• <strong>score:n</strong>: Questions with a score of <i>n</i> or higher.<br>" +
                "• <strong>answers:n</strong>: Questions with <i>n</i> or fewer answers.<br>" +
                "• <strong>accepted:yes/no</strong>: Filter by solved status.<br><br>" +
                "<strong>Pro Tip:</strong> You can combine them! Example: <code>[python] answers:0</code>",
                'info',
                0
            );
        });
    }
});

