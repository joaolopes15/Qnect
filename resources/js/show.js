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

        window.removeTag = function(qId, tagName) {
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

                display.classList.add('hidden');
                editContainer.classList.remove('hidden');

                editBtn.classList.add('hidden');
                saveBtn.classList.remove('hidden');
                cancelBtn.classList.remove('hidden');

                if (deleteBtn) deleteBtn.classList.add('hidden');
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

                editContainer.classList.add('hidden');
                display.classList.remove('hidden');

                editBtn.classList.remove('hidden');
                saveBtn.classList.add('hidden');
                cancelBtn.classList.add('hidden');

                if (deleteBtn) deleteBtn.classList.remove('hidden');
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

                e.preventDefault();

                handleAjaxSubmit(form, editContainer, display, display, null, [editBtn, deleteBtn], [saveBtn, cancelBtn]);
            }
        });
    }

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

                    answerForm.reset();
                    window.showToast(json.message || 'Operation successful', 'success');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error posting answer.');
            }
        });
    }

    // HELPERS

    function handleAjaxDeleteSuccess(data) {
        const commentContainer = document.getElementById('comment-' + data.id);
        if (commentContainer) {
            const displayBody = commentContainer.querySelector('#display-comment-' + data.id);
            if (displayBody) displayBody.textContent = '[deleted]';

            const buttonsContainer = commentContainer.querySelector('.flex.items-center.gap-4');
            if (buttonsContainer) buttonsContainer.remove();

        } else {
            const answerContainer = document.getElementById('answer-' + data.id);
            if (answerContainer) {
                const displayBody = answerContainer.querySelector(`#display-answer-${data.id}`);
                if (displayBody) displayBody.textContent = '[deleted]';

                const actionRow = answerContainer.querySelector('.flex.items-center.gap-6');
                if (actionRow) {
                    const voteCountSpan = actionRow.querySelector(`#vote-count-${data.id}`);
                    const voteCount = voteCountSpan ? voteCountSpan.textContent : 0;

                    actionRow.innerHTML = `
                        <span class="text-gray-400">Upvote</span>
                        <span class="text-gray-400">Downvote</span>
                        <span class="ml-auto">
                            <span id="vote-count-${data.id}" class="font-semibold">${voteCount}</span>
                            votes
                        </span>
                    `;
                }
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

        // Conditionally render Edit button
        const editBtn = data.can_update
            ? `<button id="edit-answer-btn-${data.id}" class="text-gray-500 hover:text-gray-900 transition-colors">Edit</button>`
            : '';

        // Conditionally render Save button
        const saveBtn = data.can_update
            ? `<button id="save-answer-btn-${data.id}" class="hidden text-brand-600 hover:text-brand-700 font-medium transition-colors">Save</button>`
            : '';

        // Conditionally render Cancel button
        const cancelBtn = data.can_update
            ? `<button id="cancel-answer-btn-${data.id}" class="hidden text-gray-500 hover:text-gray-900 transition-colors">Cancel</button>`
            : '';

        // Conditionally render Delete form 
        const deleteForm = data.can_delete
            ? `<form action="${data.delete_url}" method="POST" class="inline-block" data-type="answer-delete">
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
                <button id="delete-answer-btn-${data.id}" class="text-red-600 hover:text-red-800 transition-colors">Delete</button>
            </form>`
            : '';

        // Sanitize user content to prevent XSS
        const tempDiv = document.createElement('div');
        tempDiv.textContent = data.content_body;
        const safeContent = tempDiv.innerHTML.replace(/\n/g, '<br>');
        const safeRawContent = tempDiv.innerHTML;

        // Vote buttons HTML
        const voteButtons = `
            <div class="flex items-center gap-1">
                <button 
                    class="vote-btn answer-upvote-btn p-1 rounded hover:bg-gray-100 transition-colors ${userVote === '+1' ? 'text-brand-600 bg-brand-50' : 'text-gray-400 hover:text-brand-600'}"
                    data-answer-id="${data.id}" data-vote-value="+1">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-big-up"><path d="M9 18v-6H5l7-7 7 7h-4v6h-6z"/></svg>
                </button>

                <div class="px-2 py-0.5 rounded text-sm font-semibold min-w-[1rem] text-center ${aVoteStyle}">
                    <span id="vote-count-answer-${data.id}">${voteCount}</span>
                </div>

                <button 
                    class="vote-btn answer-downvote-btn p-1 rounded hover:bg-gray-100 transition-colors ${userVote === '-1' ? 'text-red-600 bg-red-50' : 'text-gray-400 hover:text-red-600'}"
                    data-answer-id="${data.id}" data-vote-value="-1">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-big-down"><path d="M15 6v6h4l-7 7-7-7h4V6h6z"/></svg>
                </button>
            </div>
        `;

        // Unified action row
        const unifiedActionRow = `
            <div class="flex items-center gap-4 pt-4 border-t border-gray-50 text-sm">
                ${voteButtons} 

                <button onclick="toggleReplyForm('reply-answer-form-${data.id}')" class="text-gray-500 hover:text-brand-600 transition-colors">
                    Reply
                </button>

                ${editBtn}
                ${saveBtn}
                ${cancelBtn}
                ${deleteForm}
            </div>
        `;

        return `
            <div id="answer-${data.id}" class="group">
                <div class="answer-card bg-white border border-gray-200 rounded-lg shadow-sm p-6 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            ${data.author_picture ? `<img src="${data.author_picture}" alt="${data.author ?? 'Unknown'}" class="w-8 h-8 rounded-full object-cover">` : ''}
                            ${data.author_profile_url ? `<span class="text-sm font-medium text-gray-900"><a href="${data.author_profile_url}">${data.author ?? 'Unknown'}</a></span>` : `<span class="text-sm font-medium text-gray-900">${data.author ?? 'Unknown'}</span>`}
                            <span class="text-xs text-gray-500">• ${formatRelativeTime(data.creation_date)}</span>
                        </div>
                         ${data.last_edited_date && new Date(data.last_edited_date).getTime() !== new Date(data.creation_date).getTime() ? `<span class="text-xs text-gray-400">edited</span>` : ''}
                    </div>
                    <div id="display-answer-${data.id}" class="prose max-w-none text-gray-800 mb-4 leading-relaxed">
                        ${safeContent}
                    </div>
                    <!-- Edit form container -->
                    <div id="edit-answer-container-${data.id}" class="hidden mb-4">
                        <form action="${data.update_url}" method="POST">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="_method" value="PATCH">
                            <textarea name="content_body" rows="4" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500">${safeRawContent}</textarea>
                        </form>
                    </div>
                    ${unifiedActionRow}
                </div>

                <!-- Reply Form -->
                <div id="reply-answer-form-${data.id}" class="ml-12 mt-4 hidden">
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                        <div class="text-xs text-gray-500 mb-2">Reply to ${data.current_user ?? 'You'}</div>
                        <form action="${data.reply_url}" method="POST" class="reply-form">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <textarea name="content_body" rows="3" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="Write a reply..."></textarea>
                            <div class="flex justify-end gap-2 mt-2">
                                <button type="button" onclick="toggleReplyForm('reply-answer-form-${data.id}')" class="px-3 py-1.5 text-sm text-gray-600 hover:text-gray-900">Cancel</button>
                                <button type="submit" class="px-3 py-1.5 text-sm bg-brand-600 text-white rounded-md hover:bg-brand-700 shadow-sm">Post Reply</button>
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

            display.classList.add('hidden');
            editBox.classList.remove('hidden');

            editBtn.classList.add('hidden');
            saveBtn.classList.remove('hidden');
            cancelBtn.classList.remove('hidden');
            if (deleteBtn) deleteBtn.classList.add('hidden');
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

            editBox.classList.add('hidden');
            display.classList.remove('hidden');

            editBtn.classList.remove('hidden');
            saveBtn.classList.add('hidden');
            cancelBtn.classList.add('hidden');
            if (deleteBtn) deleteBtn.classList.remove('hidden');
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

            e.preventDefault();

            handleAjaxSubmit(form, editBox, display, display, null, [editBtn, deleteBtn], [saveBtn, cancelBtn]);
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
            alert('Error updating content.');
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

                    // Replies exist
                    let nestedList = Array.from(parentWrapper.children).find(el =>
                        el.tagName === 'DIV' &&
                        el.classList.contains('ml-8') &&
                        el.classList.contains('border-l-2')
                    );

                    // First reply
                    if (!nestedList) {
                        nestedList = document.createElement('div');
                        nestedList.className = 'ml-8 mt-2 space-y-2 pl-4 border-l-2 border-gray-200';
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
                alert(data.message || 'Error posting reply.');
            }
        } catch (err) {
            console.error(err);
            alert('An error occurred.');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
});