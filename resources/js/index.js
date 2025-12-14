document.addEventListener('DOMContentLoaded', () => {

    function initQuestionSorting() {
        const buttons = document.querySelectorAll('.sort-btn');
        const wrapper = document.getElementById('questions-container-wrapper');
        let currentContainer = document.getElementById('questions-container');
        const sortInput = document.getElementById('sort-input');
        const searchForm = document.getElementById('search-form'); 
        
        if (!buttons.length || !wrapper || !currentContainer || !searchForm) return;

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

            const slideOutClass = direction === 'forward' ? 'translate-x-[-120%]' : 'translate-x-[120%]';
            const slideInStartClass = direction === 'forward' ? 'translate-x-[120%]' : 'translate-x-[-120%]';

            wrapper.style.height = `${currentContainer.offsetHeight}px`;

            const newContainer = document.createElement('div');
            newContainer.className = `absolute inset-0 w-full transition-transform duration-500 ease-in-out transform ${slideInStartClass}`;
            
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => {
                    if (!res.ok) throw new Error('Network response error');
                    return res.text();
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
                        
                        initFollowButtons();
                    }, TRANSITION_DURATION);
                })
                .catch(err => {
                    console.error('Error:', err);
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
                if (newIndex < currentIndex) direction = 'backward';

                buttons.forEach(b => {
                    b.classList.remove('border-blue-600', 'text-blue-600');
                    b.classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                });
                btn.classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700');
                btn.classList.add('border-blue-600', 'text-blue-600');

                if (sortInput) sortInput.value = newSort;

                fetchQuestions(newSort, direction);
                currentSort = newSort;
            });
        });
    }
    
    initQuestionSorting();

    function initFollowButtons() {
        const followBtns = document.querySelectorAll('.follow-btn-list');
    
        if (!followBtns.length) return;
        
        followBtns.forEach(btn => {
            if (!btn.parentNode) return;
    
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);
            
            newBtn.addEventListener('click', async () => {
                const questionId = newBtn.dataset.questionId;
                const followText = newBtn.querySelector('.follow-text');
                
                if (!followText) return;
                
                try {
                    const response = await fetch(`/questions/${questionId}/follow`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });
        
                    const data = await response.json();
                    
                    if (data.success) {
                        followText.textContent = data.isFollowing ? 'Following' : 'Follow';
                        
                        if (data.isFollowing) {
                            newBtn.classList.add('text-blue-600', 'font-semibold');
                        } else {
                            newBtn.classList.remove('text-blue-600', 'font-semibold');
                        }
                        
                        newBtn.dataset.isFollowing = data.isFollowing;
                        
                        if (window.showToast) {
                            window.showToast(data.message, 'success', 3000);
                        }
                    } else {
                        if (window.showToast) {
                            window.showToast(data.message || 'Failed to update follow status', 'error');
                        }
                    }
                } catch (error) {
                    console.error('Error toggling follow:', error);
                    if (window.showToast) {
                        window.showToast('Failed to update follow status', 'error');
                    }
                }
            });
        });
    }

    initFollowButtons();

    // Search/Ask mode
    const toggleAskBtn = document.getElementById('toggle-ask-btn');
    const createView = document.getElementById('create-question-view');
    const feedView = document.getElementById('main-feed-view');

    if (toggleAskBtn && createView && feedView) {
        toggleAskBtn.addEventListener('click', () => {
            const isHidden = createView.classList.contains('hidden');

            if (isHidden) {
                createView.classList.remove('hidden');
                feedView.classList.add('hidden');
                toggleAskBtn.textContent = 'Cancel';
                toggleAskBtn.classList.remove('bg-green-600', 'hover:bg-green-700');
                toggleAskBtn.classList.add('bg-gray-500', 'hover:bg-gray-600');
            } else {
                createView.classList.add('hidden');
                feedView.classList.remove('hidden');
                toggleAskBtn.textContent = 'Ask Question';
                toggleAskBtn.classList.remove('bg-gray-500', 'hover:bg-gray-600');
                toggleAskBtn.classList.add('bg-green-600', 'hover:bg-green-700');
            }
        });
    }
    
    const questionForm = document.querySelector('form[data-route]');

    if (questionForm) {
        questionForm.noValidate = true;

        questionForm.addEventListener('submit', (e) => {
            const title = questionForm.querySelector('input[name="title"]').value.trim();
            const tagsInput = questionForm.querySelector('input[name="tags"]');
            const body = questionForm.querySelector('textarea[name="content_body"]').value.trim();
            
            const tagsValue = tagsInput.value.trim();

            let hasError = false;

            if (!title) {
                window.showToast('Title cannot be empty.', 'error', 5000);
                hasError = true;
            }
            if (!tagsValue) {
                window.showToast('Please add at least one tag.', 'error', 5000);
                hasError = true;
            }
            if (!body) {
                window.showToast('Body cannot be empty.', 'error', 5000);
                hasError = true;
            }

            if (hasError) {
                e.preventDefault();
                return false;
            }

            const dataList = document.getElementById('valid-tags-list');
            if (dataList) {
                const validOptions = new Set(
                    Array.from(dataList.options).map(opt => opt.value.toLowerCase())
                );
                
                const userTags = tagsValue.split(/[\s,]+/).filter(t => t.length > 0);                
                const hasValidTag = userTags.some(tag => {
                    const cleanTag = tag.toLowerCase().replace(/[\[\]"']/g, '');
                    return validOptions.has(cleanTag);
                });

                if (!hasValidTag) {
                    e.preventDefault();
                    window.showToast('None of your tags exist. Please select a valid tag from the list.', 'error', 5000);
                    
                    tagsInput.classList.add('border-red-500', 'ring-1', 'ring-red-500');
                    tagsInput.focus();
                    
                    setTimeout(() => {
                        tagsInput.classList.remove('border-red-500', 'ring-1', 'ring-red-500');
                    }, 3000);
                    
                    return false;
                }
            }
        });
    }

    const questionHelpBtn = document.getElementById('question-help-btn');
    if (questionHelpBtn) {
        questionHelpBtn.addEventListener('click', () => {
            window.showToast(
                "<strong>How to post a good question</strong><br><br>" +
                "• <strong>Title</strong>: Summarize your question in one sentence.<br>" +
                "• <strong>Details</strong>: Explain the problem clearly and include any needed context.<br>" +
                "• <strong>Tags</strong>: Add relevant tags so others can find your question.<br><br>" +
                "Your question helps the whole community. Make it clear and complete!",
                'info',
                0
            );
        });
    }

    const searchHelpBtn = document.getElementById('search-help-btn');
    if (searchHelpBtn) {
        searchHelpBtn.addEventListener('click', () => {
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

    document.addEventListener('click', async function(e) {
        let button = e.target;
        if (!button.classList.contains('question-upvote-btn') && !button.classList.contains('question-downvote-btn')) {
            return;
        }
        if (button.disabled) return;

        const questionId = button.dataset.questionId;
        const voteValue = button.dataset.voteValue;
        const voteCountElement = document.getElementById(`vote-count-question-${questionId}`);
        
        const upvoteBtn = document.querySelector(`.question-upvote-btn[data-question-id="${questionId}"]`);
        const downvoteBtn = document.querySelector(`.question-downvote-btn[data-question-id="${questionId}"]`);

        try {
            const response = await fetch(`/questions/${questionId}/vote`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ value: voteValue })
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Vote failed');
            }
            
            if (result.success) {
                voteCountElement.textContent = result.data.vote_count;
                
                const currentVote = result.data.user_vote;
                
                upvoteBtn.classList.remove('text-green-600', 'font-semibold');
                upvoteBtn.classList.add('hover:text-green-600');
                downvoteBtn.classList.remove('text-red-600', 'font-semibold');
                downvoteBtn.classList.add('hover:text-red-600');
                
                if (currentVote === '+1') {
                    upvoteBtn.classList.remove('hover:text-green-600');
                    upvoteBtn.classList.add('text-green-600', 'font-semibold');
                } else if (currentVote === '-1') {
                    downvoteBtn.classList.remove('hover:text-red-600');
                    downvoteBtn.classList.add('text-red-600', 'font-semibold');
                }
            }
        } catch (error) {
            console.error('Vote error:', error);
            alert(error.message || 'Failed to register vote. Please try again.');
        }
    });
});