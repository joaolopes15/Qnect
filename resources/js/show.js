function formatRelativeTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffSec = Math.floor(diffMs / 1000);
    const diffMin = Math.floor(diffSec / 60);
    const diffHour = Math.floor(diffMin / 60);
    const diffDay = Math.floor(diffHour / 24);
    const diffWeek = Math.floor(diffDay / 7);
    const diffMonth = Math.floor(diffDay / 30);
    const diffYear = Math.floor(diffDay / 365);

    if (diffSec < 60) return `${diffSec} second${diffSec !== 1 ? 's' : ''} ago`;
    if (diffMin < 60) return `${diffMin} minute${diffMin !== 1 ? 's' : ''} ago`;
    if (diffHour < 24) return `${diffHour} hour${diffHour !== 1 ? 's' : ''} ago`;
    if (diffDay < 7) return `${diffDay} day${diffDay !== 1 ? 's' : ''} ago`;
    if (diffWeek < 4) return `${diffWeek} week${diffWeek !== 1 ? 's' : ''} ago`;
    if (diffMonth < 12) return `${diffMonth} month${diffMonth !== 1 ? 's' : ''} ago`;
    return `${diffYear} year${diffYear !== 1 ? 's' : ''} ago`;
}

document.addEventListener('DOMContentLoaded', () => {
    const qCard = document.querySelector('[id^="question-card-"]');

    if (qCard) {
        const questionId = qCard.id.replace('question-card-', '');

        // Containers & Text
        const displayContainer = document.getElementById(`display-container-${questionId}`);
        const editContainer = document.getElementById(`edit-container-${questionId}`);
        const displayTitle = document.getElementById(`title-display-${questionId}`);
        const displayBody = document.getElementById(`body-display-${questionId}`);
        const votingActions = document.getElementById(`voting-actions-${questionId}`);

        // Buttons
        const qEditBtn = document.getElementById(`edit-btn-${questionId}`);
        const qSaveBtn = document.getElementById(`save-edit-btn-${questionId}`);
        const qCancelBtn = document.getElementById(`cancel-edit-btn-${questionId}`);
        const qDeleteBtn = document.getElementById(`delete-btn-${questionId}`);

        // Form
        const qForm = editContainer ? editContainer.querySelector('form') : null;

        // Tag functionality
        const tagsSearch = document.getElementById(`tags-search-${questionId}`);
        const tagsDropdown = document.getElementById(`tags-dropdown-${questionId}`);
        const tagsInput = document.getElementById(`tags-input-${questionId}`);
        const selectedTagsContainer = document.getElementById(`selected-tags-${questionId}`);

        if (tagsSearch && tagsDropdown) {
            // Show dropdown on focus
            tagsSearch.addEventListener('focus', () => {
                tagsDropdown.classList.remove('hidden');
            });

            // Search functionality
            tagsSearch.addEventListener('input', (e) => {
                const searchTerm = e.target.value.toLowerCase();
                const options = tagsDropdown.querySelectorAll('.tag-option');

                options.forEach(option => {
                    const tagName = option.dataset.tagName;
                    if (tagName.includes(searchTerm)) {
                        option.classList.remove('hidden');
                    } else {
                        option.classList.add('hidden');
                    }
                });
            });

            // Handle tag selection
            tagsDropdown.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                checkbox.addEventListener('change', (e) => {
                    updateSelectedTags(questionId);
                });
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!tagsSearch.contains(e.target) && !tagsDropdown.contains(e.target)) {
                    tagsDropdown.classList.add('hidden');
                }
            });
        }

        function updateSelectedTags(qId) {
            const container = document.getElementById(`selected-tags-${qId}`);
            const hiddenInput = document.getElementById(`tags-input-${qId}`);
            const checkboxes = document.querySelectorAll(`#tags-dropdown-${qId} input[type="checkbox"]:checked`);

            const selectedTags = Array.from(checkboxes).map(cb => cb.value);

            container.innerHTML = selectedTags.map(tag => `
                <span class="inline-flex items-center px-2 py-1 bg-gray-100 text-gray-700 text-xs rounded-sm selected-tag" data-tag="${tag}">
                    ${tag}
                    <button type="button" class="ml-1 text-gray-500 hover:text-red-600" onclick="removeTag('${qId}', '${tag}')">&times;</button>
                </span>
            `).join('');

            hiddenInput.value = selectedTags.join(' ');
        }

        window.removeTag = function (qId, tagName) {
            const checkbox = document.querySelector(`#tags-dropdown-${qId} input[value="${tagName}"]`);
            if (checkbox) {
                checkbox.checked = false;
                updateSelectedTags(qId);
            }
        };

        if (qEditBtn && editContainer && displayContainer) {

            // Handle "Edit" Click
            qEditBtn.addEventListener('click', () => {
                displayContainer.classList.add('hidden');
                editContainer.classList.remove('hidden');
                qEditBtn.classList.add('hidden');
                if (votingActions) votingActions.classList.add('hidden');
                if (qDeleteBtn) qDeleteBtn.classList.add('hidden');
                if (qSaveBtn) qSaveBtn.classList.remove('hidden');
                if (qCancelBtn) qCancelBtn.classList.remove('hidden');
            });

            // Handle "Cancel" Click
            if (qCancelBtn) {
                qCancelBtn.addEventListener('click', () => {
                    editContainer.classList.add('hidden');
                    displayContainer.classList.remove('hidden');
                    qEditBtn.classList.remove('hidden');
                    if (votingActions) votingActions.classList.remove('hidden');
                    if (qSaveBtn) qSaveBtn.classList.add('hidden');
                    qCancelBtn.classList.add('hidden');
                    if (qDeleteBtn) qDeleteBtn.classList.remove('hidden');
                });
            }

            // Shared submission logic
            const performUpdate = (e) => {
                e.preventDefault();
                // Validate tags
                const tagsInput = qForm.querySelector('input[name="tags"]');
                if (tagsInput) {
                    const tagsValue = tagsInput.value.trim();

                    if (!tagsValue) {
                        window.showToast('Please select at least one tag.', 'error', 5000);
                        const tagsSearch = document.getElementById(`tags-search-${questionId}`);
                        if (tagsSearch) {
                            tagsSearch.classList.add('border-red-500', 'ring-1', 'ring-red-500');
                            tagsSearch.focus();

                            setTimeout(() => {
                                tagsSearch.classList.remove('border-red-500', 'ring-1', 'ring-red-500');
                            }, 3000);
                        }
                        return;
                    }
                }

                handleAjaxSubmit(qForm, editContainer, displayContainer, displayBody, displayTitle, [qEditBtn, qDeleteBtn, votingActions], [qSaveBtn, qCancelBtn]);
            };

            // Handle "Save" Button Click
            if (qSaveBtn && qForm) {
                qSaveBtn.addEventListener('click', performUpdate);
            }

            // Handle "Enter" key submit
            if (qForm) {
                qForm.addEventListener('submit', performUpdate);
            }
        }

        const followBtn = document.getElementById(`follow-btn-${questionId}`);
        if (followBtn) {
            followBtn.addEventListener('click', async () => {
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
                        const followText = followBtn.querySelector('.follow-text');

                        if (followText) {
                            followText.textContent = data.isFollowing ? 'Following' : 'Follow';
                        }

                        if (data.isFollowing) {
                            followBtn.classList.remove('bg-gray-100', 'hover:bg-gray-200', 'hover:text-gray-800');
                            followBtn.classList.add('bg-gray-200', 'font-semibold');
                        } else {
                            followBtn.classList.remove('bg-gray-200', 'font-semibold');
                            followBtn.classList.add('bg-gray-100', 'hover:bg-gray-200', 'hover:text-gray-800');
                        }

                        followBtn.dataset.isFollowing = data.isFollowing;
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
        }

        // Handle question delete button
        if (qDeleteBtn) {
            qDeleteBtn.addEventListener('click', (e) => {
                const deleteUrl = qDeleteBtn.dataset.deleteUrl;
                const questionTitle = qDeleteBtn.dataset.questionTitle;

                showModal({
                    title: 'Delete Question',
                    content: `<p class="text-gray-600">Are you sure you want to delete <strong>"${questionTitle}"</strong>? This action cannot be undone.</p>`,
                    buttons: [
                        {
                            text: 'Cancel',
                            class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                            onClick: (modal) => modal.close()
                        },
                        {
                            text: 'Delete Question',
                            class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                            onClick: (modal) => {
                                const formData = new FormData();
                                formData.append('_method', 'DELETE');
                                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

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
                                            window.showToast(data.message || 'Question deleted successfully!', 'success');
                                            modal.close();
                                            // Redirect to questions list
                                            setTimeout(() => {
                                                window.location.href = '/questions';
                                            }, 1000);
                                        } else {
                                            window.showToast(data.message || 'Failed to delete question', 'error');
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Error:', error);
                                        window.showToast('An error occurred while deleting the question', 'error');
                                    });
                            }
                        }
                    ]
                });
            });
        }
    }

    // ANSWER INLINE EDITING

    const container = document.getElementById('answers-container');
    if (container) {
        container.addEventListener('click', (e) => {
            //CLICK: Edit answer
            if (e.target && e.target.id.startsWith('edit-answer-btn-')) {
                const answerId = e.target.id.replace('edit-answer-btn-', '');

                const display = document.getElementById(`display-answer-${answerId}`);
                const editContainer = document.getElementById(`edit-answer-container-${answerId}`);

                const editBtn = document.getElementById(`edit-answer-btn-${answerId}`);
                const saveBtn = document.getElementById(`save-answer-btn-${answerId}`);
                const cancelBtn = document.getElementById(`cancel-answer-btn-${answerId}`);

                const deleteBtn = document.getElementById(`delete-answer-btn-${answerId}`);

                const upvoteBtn = document.getElementById(`answer-upvote-btn-${answerId}`);
                const downvoteBtn = document.getElementById(`answer-downvote-btn-${answerId}`);
                const voteCountContainer = document.getElementById(`answer-vote-count-container-${answerId}`);
                const replyBtn = document.getElementById(`reply-answer-btn-${answerId}`);

                display.classList.add('hidden');
                editContainer.classList.remove('hidden');

                editBtn.classList.add('hidden');
                saveBtn.classList.remove('hidden');
                cancelBtn.classList.remove('hidden');

                if (deleteBtn) deleteBtn.classList.add('hidden');
                if (upvoteBtn) upvoteBtn.classList.add('hidden');
                if (downvoteBtn) downvoteBtn.classList.add('hidden');
                if (voteCountContainer) voteCountContainer.classList.add('hidden');
                if (replyBtn) replyBtn.classList.add('hidden');
            }

            // CLICK: Cancel edit
            if (e.target && e.target.id.startsWith('cancel-answer-btn-')) {
                const answerId = e.target.id.replace('cancel-answer-btn-', '');

                const display = document.getElementById(`display-answer-${answerId}`);
                const editContainer = document.getElementById(`edit-answer-container-${answerId}`);

                const editBtn = document.getElementById(`edit-answer-btn-${answerId}`);
                const saveBtn = document.getElementById(`save-answer-btn-${answerId}`);
                const cancelBtn = document.getElementById(`cancel-answer-btn-${answerId}`);
                const deleteBtn = document.getElementById(`delete-answer-btn-${answerId}`);

                const upvoteBtn = document.getElementById(`answer-upvote-btn-${answerId}`);
                const downvoteBtn = document.getElementById(`answer-downvote-btn-${answerId}`);
                const voteCountContainer = document.getElementById(`answer-vote-count-container-${answerId}`);
                const replyBtn = document.getElementById(`reply-answer-btn-${answerId}`);

                editContainer.classList.add('hidden');
                display.classList.remove('hidden');

                editBtn.classList.remove('hidden');
                saveBtn.classList.add('hidden');
                cancelBtn.classList.add('hidden');

                if (deleteBtn) deleteBtn.classList.remove('hidden');
                if (upvoteBtn) upvoteBtn.classList.remove('hidden');
                if (downvoteBtn) downvoteBtn.classList.remove('hidden');
                if (voteCountContainer) voteCountContainer.classList.remove('hidden');
                if (replyBtn) replyBtn.classList.remove('hidden');
            }

            // CLICK: Save edited answer
            if (e.target && e.target.id.startsWith('save-answer-btn-')) {
                const answerId = e.target.id.replace('save-answer-btn-', '');

                const editContainer = document.getElementById(`edit-answer-container-${answerId}`);
                const form = editContainer.querySelector('form');

                const display = document.getElementById(`display-answer-${answerId}`);

                const editBtn = document.getElementById(`edit-answer-btn-${answerId}`);
                const saveBtn = document.getElementById(`save-answer-btn-${answerId}`);
                const cancelBtn = document.getElementById(`cancel-answer-btn-${answerId}`);
                const deleteBtn = document.getElementById(`delete-answer-btn-${answerId}`);

                const upvoteBtn = document.getElementById(`answer-upvote-btn-${answerId}`);
                const downvoteBtn = document.getElementById(`answer-downvote-btn-${answerId}`);
                const voteCountContainer = document.getElementById(`answer-vote-count-container-${answerId}`);
                const replyBtn = document.getElementById(`reply-answer-btn-${answerId}`);

                e.preventDefault();

                handleAjaxSubmit(form, editContainer, display, display, null, [editBtn, deleteBtn, upvoteBtn, downvoteBtn, voteCountContainer, replyBtn], [saveBtn, cancelBtn]);
            }
        });

        // Delegated listener for ANSWER DELETE buttons
        container.addEventListener('click', (e) => {
            if (e.target.classList.contains('delete-answer-btn') || e.target.closest('.delete-answer-btn')) {
                const btn = e.target.classList.contains('delete-answer-btn') ? e.target : e.target.closest('.delete-answer-btn');
                const answerId = btn.dataset.answerId;
                const deleteUrl = btn.dataset.deleteUrl;

                showModal({
                    title: 'Delete Answer',
                    content: '<p class="text-gray-600">Are you sure you want to delete this answer? This action cannot be undone.</p>',
                    buttons: [
                        {
                            text: 'Cancel',
                            class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                            onClick: (modal) => modal.close()
                        },
                        {
                            text: 'Delete Answer',
                            class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                            onClick: (modal) => {
                                const formData = new FormData();
                                formData.append('_method', 'DELETE');
                                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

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
                                            window.showToast(data.message || 'Answer deleted successfully!', 'success');
                                            modal.close();
                                            handleAjaxDeleteSuccess(data.data);
                                        } else {
                                            window.showToast(data.message || 'Failed to delete answer', 'error');
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Error:', error);
                                        window.showToast('An error occurred while deleting the answer', 'error');
                                    });
                            }
                        }
                    ]
                });
            }
        });

        // Delegated listener for ACCEPT ANSWER buttons
        container.addEventListener('click', (e) => {
            if (e.target.classList.contains('accept-answer-btn') || e.target.closest('.accept-answer-btn')) {
                const btn = e.target.classList.contains('accept-answer-btn') ? e.target : e.target.closest('.accept-answer-btn');
                const answerId = btn.dataset.answerId;
                const acceptUrl = btn.dataset.acceptUrl;

                const formData = new FormData();
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                fetch(acceptUrl, {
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
                            window.showToast(data.message || 'Answer accepted!', 'success');
                            handleAcceptSuccess(answerId, acceptUrl);
                        } else {
                            window.showToast(data.message || 'Failed to accept answer', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        window.showToast('An error occurred while accepting the answer', 'error');
                    });
            }
        });

        // Delegated listener for UNACCEPT ANSWER buttons
        container.addEventListener('click', (e) => {
            if (e.target.classList.contains('unaccept-answer-btn') || e.target.closest('.unaccept-answer-btn')) {
                const btn = e.target.classList.contains('unaccept-answer-btn') ? e.target : e.target.closest('.unaccept-answer-btn');
                const answerId = btn.dataset.answerId;
                const unacceptUrl = btn.dataset.unacceptUrl;

                const formData = new FormData();
                formData.append('_method', 'DELETE');
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

                fetch(unacceptUrl, {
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
                            window.showToast(data.message || 'Answer unaccepted!', 'success');
                            handleUnacceptSuccess(answerId, unacceptUrl);
                        } else {
                            window.showToast(data.message || 'Failed to unaccept answer', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        window.showToast('An error occurred while unaccepting the answer', 'error');
                    });
            }
        });
    }

    const answerForm = document.getElementById('answer-form');
    if (answerForm) {
        answerForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const content = answerForm.querySelector('textarea[name="content_body"]').value.trim();
            if (!content) {
                window.showToast('Answer cannot be empty.', 'error');
                return;
            }

            const data = new FormData(answerForm);

            try {
                const res = await fetch(answerForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: data
                });

                if (!res.ok) throw new Error('Network response was not ok');

                const json = await res.json();
                if (json.success) {
                    const newAnswerHtml = createAnswerHtml(json.data);
                    container.insertAdjacentHTML('afterbegin', newAnswerHtml);

                    const noAnswersMsg = container.querySelector('.no-answers-msg');
                    if (noAnswersMsg) noAnswersMsg.remove();

                    const answerCountElement = document.querySelector('h2.text-2xl.font-bold.text-gray-900');
                    if (answerCountElement) {
                        const currentCount = container.querySelectorAll(':scope > [id^="answer-"]').length;
                        const pluralText = currentCount === 1 ? 'Answer' : 'Answers';
                        const svg = answerCountElement.querySelector('svg');
                        if (svg) {
                            answerCountElement.innerHTML = '';
                            answerCountElement.appendChild(svg);
                            answerCountElement.insertAdjacentText('beforeend', ` ${currentCount} ${pluralText}`);
                        }
                    }

                    answerForm.reset();
                    window.showToast(json.message || 'Operation successful', 'success');
                }
            } catch (error) {
                console.error('Error:', error);
                window.showToast('Error posting answer.', 'error');
            }
        });
    }

    // HELPERS

    function handleAjaxDeleteSuccess(data) {
        const commentContainer = document.getElementById('comment-' + data.id);
        if (commentContainer) {
            const displayBody = commentContainer.querySelector('#display-comment-' + data.id);
            if (displayBody) displayBody.textContent = '[deleted]';

            const buttonsContainer = commentContainer.querySelector('.flex.items-center.gap-2.text-xs');
            if (buttonsContainer) buttonsContainer.remove();

        } else {
            const answerContainer = document.getElementById('answer-' + data.id);
            if (answerContainer) {
                const displayBody = answerContainer.querySelector(`#display-answer-${data.id}`);
                if (displayBody) displayBody.textContent = '[deleted]';

                // Remove the buttons container, not the entire footer (to preserve padding/structure)
                const actionFooter = answerContainer.querySelector('.p-4.bg-white:has(.flex.items-center.gap-2.text-xs.flex-wrap)');
                if (actionFooter) {
                    const buttonsContainer = actionFooter.querySelector('.flex.items-center.gap-2.text-xs.flex-wrap');
                    if (buttonsContainer) buttonsContainer.remove();
                }
            }
        }
    }

    function handleAcceptSuccess(answerId, acceptUrl) {
        const container = document.getElementById('answers-container');
        if (container) {
            container.querySelectorAll('[data-is-accepted="true"]').forEach(el => {
                const oldId = el.id.replace('answer-', '');
                if (oldId !== answerId) {
                    removeAcceptedStatus(oldId);
                }
            });
        }

        addAcceptedStatus(answerId, acceptUrl);
    }

    function handleUnacceptSuccess(answerId, unacceptUrl) {
        removeAcceptedStatus(answerId, unacceptUrl);
    }

    function addAcceptedStatus(answerId, acceptUrl) {
        const answerEl = document.getElementById(`answer-${answerId}`);
        if (!answerEl) return;

        answerEl.dataset.isAccepted = 'true';

        const card = answerEl.querySelector('.answer-card');
        if (card) {
            card.classList.remove('border-gray-200');
            card.classList.add('border-green-400', 'ring-2', 'ring-green-100');
        }

        const headerDiv = answerEl.querySelector('.bg-white.p-4 .flex.items-center.justify-between');
        if (headerDiv && !headerDiv.querySelector(`#accepted-badge-${answerId}`)) {
            const badge = document.createElement('div');
            badge.id = `accepted-badge-${answerId}`;
            badge.className = 'flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium';
            badge.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                Accepted Answer
            `;
            headerDiv.appendChild(badge);
        }

        const acceptBtn = document.getElementById(`accept-answer-btn-${answerId}`);
        if (acceptBtn) {
            acceptBtn.id = `unaccept-answer-btn-${answerId}`;
            acceptBtn.className = 'px-2 py-1 rounded-md flex items-center gap-1 bg-green-100 text-green-700 hover:bg-green-200 hover:text-green-800 cursor-pointer transition-colors unaccept-answer-btn';
            acceptBtn.classList.remove('accept-answer-btn');
            acceptBtn.classList.add('unaccept-answer-btn');
            acceptBtn.dataset.unacceptUrl = acceptUrl.replace('/accept', '/accept'); // Same endpoint, different method
            delete acceptBtn.dataset.acceptUrl;
            acceptBtn.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                Unaccept
            `;
        }
    }

    function removeAcceptedStatus(answerId, unacceptUrl = null) {
        const answerEl = document.getElementById(`answer-${answerId}`);
        if (!answerEl) return;

        answerEl.dataset.isAccepted = 'false';

        const card = answerEl.querySelector('.answer-card');
        if (card) {
            card.classList.remove('border-green-400', 'ring-2', 'ring-green-100');
            card.classList.add('border-gray-200');
        }

        const badge = document.getElementById(`accepted-badge-${answerId}`);
        if (badge) badge.remove();

        const unacceptBtn = document.getElementById(`unaccept-answer-btn-${answerId}`);
        if (unacceptBtn) {
            const isDeleted = answerEl.dataset.isDeleted === 'true';
            if (isDeleted) {
                unacceptBtn.remove();
            } else {
                const acceptUrl = unacceptUrl || unacceptBtn.dataset.unacceptUrl;
                unacceptBtn.id = `accept-answer-btn-${answerId}`;
                unacceptBtn.className = 'px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-700 cursor-pointer transition-colors accept-answer-btn';
                unacceptBtn.classList.remove('unaccept-answer-btn');
                unacceptBtn.classList.add('accept-answer-btn');
                unacceptBtn.dataset.acceptUrl = acceptUrl;
                delete unacceptBtn.dataset.unacceptUrl;
                unacceptBtn.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    Accept
                `;
            }
        }
    }


    function createAnswerHtml(data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Default vote count and user vote
        const voteCount = data.vote_count || 0;
        const userVote = data.user_vote || null;

        // Vote styles
        let aVoteStyle = 'bg-gray-100 text-gray-700';
        if (voteCount > 0) aVoteStyle = 'bg-brand-50 text-brand-600';
        else if (voteCount < 0) aVoteStyle = 'bg-red-50 text-red-600';

        // Sanitize user content to prevent XSS
        const tempDiv = document.createElement('div');
        tempDiv.textContent = data.content_body;
        const safeContent = tempDiv.innerHTML.replace(/\n/g, '<br>');
        const safeRawContent = tempDiv.innerHTML;

        // Conditionally render Edit buttons
        const editButtons = data.can_update ? `
            <button id="edit-answer-btn-${data.id}"
                class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 cursor-pointer transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                </svg>
                Edit
            </button>
            <button id="save-answer-btn-${data.id}"
                class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700 font-medium cursor-pointer transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                Save
            </button>
            <button id="cancel-answer-btn-${data.id}"
                class="hidden px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 cursor-pointer transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <line x1="18" y1="6" x2="6" y2="18" />
                    <line x1="6" y1="6" x2="18" y2="18" />
                </svg>
                Cancel
            </button>
        ` : '';

        // Conditionally render Delete button
        const deleteButton = data.can_delete ? `
            <button id="delete-answer-btn-${data.id}"
                class="px-2 py-1 rounded-md flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700 cursor-pointer transition-colors delete-answer-btn"
                data-answer-id="${data.id}" data-question-id="${data.question_id}"
                data-delete-url="${data.delete_url}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                </svg>
                Delete
            </button>
        ` : '';

        // Conditionally render Reply button
        const replyButton = data.can_reply ? `
            <button onclick="toggleReplyForm('reply-answer-form-${data.id}')"
                class="px-2 py-1 rounded-md flex items-center gap-1 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-gray-400 cursor-pointer transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
                Reply
            </button>
        ` : '';

        const acceptButton = data.can_accept ? `
            <button id="accept-answer-btn-${data.id}"
                class="px-2 py-1 rounded-md flex items-center gap-1 bg-gray-100 text-gray-700 hover:bg-green-100 hover:text-green-700 cursor-pointer transition-colors accept-answer-btn"
                data-answer-id="${data.id}"
                data-accept-url="${data.accept_url}">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
                Accept
            </button>
        ` : '';

        return `
            <div id="answer-${data.id}" class="group">
                <div class="answer-card bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                    <!-- Header -->
                    <div class="bg-white p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <img src="${data.author_picture || '/images/default-avatar.png'}"
                                    alt="${data.author ?? 'Unknown'}"
                                    class="w-10 h-10 rounded-full object-cover ring-2 ring-white shadow-sm">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <a href="${data.author_profile_url || '#'}"
                                            class="text-sm font-semibold text-gray-900 hover:text-brand-600 transition-colors">
                                            ${data.author ?? 'Unknown'}
                                        </a>
                                        <span class="text-xs text-gray-500">answered ${formatRelativeTime(data.creation_date)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="px-4">
                        <div id="display-answer-${data.id}" class="prose max-w-none text-gray-800 leading-relaxed">
                            ${safeContent}
                        </div>

                        <!-- Edit form container -->
                        <div id="edit-answer-container-${data.id}" class="hidden">
                            <form action="${data.update_url}" method="POST">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="PATCH">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Edit your answer</label>
                                <textarea id="answer-input-${data.id}" name="content_body" rows="6"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500">${safeRawContent}</textarea>
                            </form>
                        </div>
                    </div>

                    <!-- Actions Footer -->
                    <div class="p-4 bg-white">
                        <div class="flex items-center gap-2 text-xs flex-wrap">
                            <!-- Voting -->
                            <div class="vote-btn answer-upvote-btn px-2 py-1 rounded-md flex items-center gap-1 ${userVote === '+1' ? 'bg-brand-100 text-brand-700 font-semibold' : 'bg-brand-50 text-brand-600 hover:bg-brand-100 hover:text-brand-700'} cursor-pointer transition-colors"
                                data-answer-id="${data.id}" data-vote-value="+1" data-authenticated="true">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                    <path d="M9 13a1 1 0 0 0-1-1H5.061a1 1 0 0 1-.75-1.811l6.836-6.835a1.207 1.207 0 0 1 1.707 0l6.835 6.835a1 1 0 0 1-.75 1.811H16a1 1 0 0 0-1 1v6a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1z" />
                                </svg>
                                <span>Upvote</span>
                            </div>

                            <div class="px-2 py-1 rounded-md text-xs select-none ${aVoteStyle}">
                                <span id="vote-count-answer-${data.id}">${voteCount}</span>
                            </div>

                            <div class="vote-btn answer-downvote-btn px-2 py-1 rounded-md flex items-center gap-1 ${userVote === '-1' ? 'bg-red-100 text-red-700 font-semibold' : 'bg-red-50 text-red-600 hover:bg-red-100 hover:text-red-700'} cursor-pointer transition-colors"
                                data-answer-id="${data.id}" data-vote-value="-1" data-authenticated="true">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                                    <path d="M15 11a1 1 0 0 0 1 1h2.939a1 1 0 0 1 .75 1.811l-6.835 6.836a1.207 1.207 0 0 1-1.707 0L4.31 13.81a1 1 0 0 1 .75-1.811H8a1 1 0 0 0 1-1V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1z" />
                                </svg>
                                <span>Downvote</span>
                            </div>

                            <div class="flex-1"></div>

                            ${replyButton}
                            ${editButtons}
                            ${deleteButton}
                            ${acceptButton}
                        </div>
                    </div>
                </div>

                <!-- Reply Form -->
                <div id="reply-answer-form-${data.id}" class="ml-12 mt-4 hidden">
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
                        <div class="flex items-center gap-2 mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-blue-600">
                                <polyline points="9 11 12 14 22 4" />
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                            </svg>
                            <span class="text-sm font-medium text-blue-900">Reply to ${data.author ?? 'user'}</span>
                        </div>
                        <form action="${data.reply_url}" method="POST" class="reply-form">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <textarea name="content_body" rows="3"
                                class="w-full px-3 py-2 border border-blue-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500 text-sm bg-white"
                                placeholder="Write your reply..."></textarea>
                            <div class="flex justify-end gap-2 mt-3">
                                <button type="button" onclick="toggleReplyForm('reply-answer-form-${data.id}')"
                                    class="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">Cancel</button>
                                <button type="submit"
                                    class="px-4 py-2 text-sm bg-brand-600 text-white rounded-lg hover:bg-brand-700 shadow-sm transition-colors">Post Reply</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        `;
    }

    document.addEventListener('click', (e) => {
        // Comment Edit
        if (e.target && e.target.id.startsWith('edit-comment-btn-')) {
            const id = e.target.id.replace('edit-comment-btn-', '');

            const display = document.getElementById(`display-comment-${id}`);
            const editBox = document.getElementById(`edit-comment-container-${id}`);

            const editBtn = document.getElementById(`edit-comment-btn-${id}`);
            const saveBtn = document.getElementById(`save-comment-btn-${id}`);
            const cancelBtn = document.getElementById(`cancel-comment-btn-${id}`);
            const deleteBtn = document.getElementById(`delete-comment-btn-${id}`);
            const replyBtn = document.querySelector(`button[onclick="toggleReplyForm('reply-form-${id}')"]`);

            display.classList.add('hidden');
            editBox.classList.remove('hidden');

            editBtn.classList.add('hidden');
            saveBtn.classList.remove('hidden');
            cancelBtn.classList.remove('hidden');
            if (deleteBtn) deleteBtn.classList.add('hidden');
            if (replyBtn) replyBtn.classList.add('hidden');
        }

        // Comment Cancel
        if (e.target && e.target.id.startsWith('cancel-comment-btn-')) {
            const id = e.target.id.replace('cancel-comment-btn-', '');

            const display = document.getElementById(`display-comment-${id}`);
            const editBox = document.getElementById(`edit-comment-container-${id}`);

            const editBtn = document.getElementById(`edit-comment-btn-${id}`);
            const saveBtn = document.getElementById(`save-comment-btn-${id}`);
            const cancelBtn = document.getElementById(`cancel-comment-btn-${id}`);
            const deleteBtn = document.getElementById(`delete-comment-btn-${id}`);
            const replyBtn = document.querySelector(`button[onclick="toggleReplyForm('reply-form-${id}')"]`);

            editBox.classList.add('hidden');
            display.classList.remove('hidden');

            editBtn.classList.remove('hidden');
            saveBtn.classList.add('hidden');
            cancelBtn.classList.add('hidden');
            if (deleteBtn) deleteBtn.classList.remove('hidden');
            if (replyBtn) replyBtn.classList.remove('hidden');
        }

        // Comment Save
        if (e.target && e.target.id.startsWith('save-comment-btn-')) {
            const id = e.target.id.replace('save-comment-btn-', '');

            const editBox = document.getElementById(`edit-comment-container-${id}`);
            const form = editBox.querySelector('form');

            const display = document.getElementById(`display-comment-${id}`);

            const editBtn = document.getElementById(`edit-comment-btn-${id}`);
            const saveBtn = document.getElementById(`save-comment-btn-${id}`);
            const cancelBtn = document.getElementById(`cancel-comment-btn-${id}`);
            const deleteBtn = document.getElementById(`delete-comment-btn-${id}`);
            const replyBtn = document.querySelector(`button[onclick="toggleReplyForm('reply-form-${id}')"]`);

            e.preventDefault();

            const buttonsToShow = [editBtn, deleteBtn];
            if (replyBtn) buttonsToShow.push(replyBtn);
            handleAjaxSubmit(form, editBox, display, display, null, buttonsToShow, [saveBtn, cancelBtn]);
        }
    });

    // COMMENT DELETE (delegated)
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('delete-comment-btn') || e.target.closest('.delete-comment-btn')) {
            const btn = e.target.classList.contains('delete-comment-btn') ? e.target : e.target.closest('.delete-comment-btn');
            const commentId = btn.dataset.commentId;
            const deleteUrl = btn.dataset.deleteUrl;

            showModal({
                title: 'Delete Comment',
                content: '<p class="text-gray-600">Are you sure you want to delete this comment? This action cannot be undone.</p>',
                buttons: [
                    {
                        text: 'Cancel',
                        class: 'px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 transition-colors cursor-pointer',
                        onClick: (modal) => modal.close()
                    },
                    {
                        text: 'Delete Comment',
                        class: 'px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-colors cursor-pointer',
                        onClick: (modal) => {
                            const formData = new FormData();
                            formData.append('_method', 'DELETE');
                            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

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
                                        window.showToast(data.message || 'Comment deleted successfully!', 'success');
                                        modal.close();
                                        handleAjaxDeleteSuccess(data.data);
                                    } else {
                                        window.showToast(data.message || 'Failed to delete comment', 'error');
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    window.showToast('An error occurred while deleting the comment', 'error');
                                });
                        }
                    }
                ]
            });
        }
    });

    async function handleAjaxSubmit(form, containerToHide, elementToShow, bodyTextElement, titleElement = null, buttonsToShow = [], buttonsToHide = []) {
        const formData = new FormData(form);
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

        let type = '';
        if (form.querySelector('input[name="title"]')) type = 'question';
        else if (form.closest('[id^="edit-answer-container-"]')) type = 'answer';
        else if (form.closest('[id^="edit-comment-container-"]')) type = 'comment';

        const titleInput = form.querySelector('input[name="title"]');
        const bodyTextarea = form.querySelector('textarea[name="content_body"]');

        if (titleInput && !titleInput.value.trim()) {
            window.showToast('Title cannot be empty.', 'error');
            if (bodyTextarea && !bodyTextarea.value.trim()) {
                if (type === 'question') window.showToast('Body cannot be empty.', 'error');
            }
            return;
        }

        if (bodyTextarea && !bodyTextarea.value.trim()) {
            if (type === 'question') window.showToast('Body cannot be empty.', 'error');
            else if (type === 'answer') window.showToast('Answer cannot be empty.', 'error');
            else if (type === 'comment') window.showToast('Comment cannot be empty.', 'error');
            else window.showToast('Content cannot be empty.', 'error');
            return;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            });
            if (!response.ok) throw new Error('Network error');
            const json = await response.json();

            if (json.success) {
                const payload = json.data;
                if (titleElement && payload.title) titleElement.textContent = payload.title;

                if (payload.body) {
                    const tempDiv = document.createElement('div');
                    tempDiv.textContent = payload.body;
                    bodyTextElement.innerHTML = tempDiv.innerHTML.replace(/\n/g, '<br>');
                }

                if (payload.tags && Array.isArray(payload.tags)) {
                    const tagsContainer = containerToHide.closest('[id^="question-card-"]')?.querySelector('.tags');
                    if (tagsContainer) {
                        tagsContainer.innerHTML = payload.tags.map(tag =>
                            `<a href="/questions?search=%5B${encodeURIComponent(tag)}%5D" class="px-1 bg-gray-100 text-gray-700 text-xs rounded-sm hover:bg-gray-200 transition-colors">${tag}</a>`
                        ).join('');
                    }
                }

                containerToHide.classList.add('hidden');
                if (elementToShow.classList.contains('hidden')) elementToShow.classList.remove('hidden');
                buttonsToHide.forEach(btn => {
                    if (btn) btn.classList.add('hidden');
                });
                buttonsToShow.forEach(btn => {
                    if (btn) btn.classList.remove('hidden');
                });
                window.showToast(json.message || 'Operation successful', 'success');
            }
        } catch (err) {
            console.error(err);
            window.showToast('Error updating content.', 'error');
        }
    }

    window.toggleReplyForm = function (formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.classList.toggle('hidden');
        }
    };

    document.addEventListener('submit', async function (e) {
        // Reply Form
        const formContainer = e.target.closest('[id^="reply-answer-form-"], [id^="reply-form-"]');
        if (!formContainer) return;

        e.preventDefault();

        const form = e.target;

        const textarea = form.querySelector('textarea[name="content_body"]');
        if (!textarea.value.trim()) {
            window.showToast('Comment cannot be empty.', 'error');
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        const formData = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                if (data.html) {
                    const parentWrapper = formContainer.parentNode;
                    const isAnswerReply = formContainer.id.startsWith('reply-answer-form-');
                    let nestedList = Array.from(parentWrapper.children).find(el =>
                        el.tagName === 'DIV' &&
                        el.classList.contains('pl-4') &&
                        el.classList.contains('border-l-2')
                    );

                    // First reply
                    if (!nestedList) {
                        nestedList = document.createElement('div');
                        if (isAnswerReply) {
                            nestedList.className = 'ml-12 mt-4 space-y-3 pl-4 border-l-2 border-gray-100';
                        } else {
                            nestedList.className = 'ml-8 mt-3 space-y-3 pl-4 border-l-2 border-gray-100';
                        }
                        formContainer.insertAdjacentElement('afterend', nestedList);
                    }

                    nestedList.insertAdjacentHTML('afterbegin', data.html);

                    // Fallback: if for some reason container isn't in DOM, append directly after the form
                    if (!nestedList.isConnected) {
                        formContainer.insertAdjacentHTML('afterend', data.html);
                    }
                }

                form.reset();
                formContainer.classList.add('hidden');

                window.showToast(data.message || 'Operation successful', 'success');
            } else {
                window.showToast(data.message || 'Error posting reply.', 'error');
            }
        } catch (err) {
            console.error(err);
            window.showToast('An error occurred.', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
});