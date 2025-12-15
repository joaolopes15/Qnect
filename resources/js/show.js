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

    if(qCard) {
        const questionId = qCard.id.replace('question-card-', '');
        
        // Containers & Text
        const displayContainer = document.getElementById(`display-container-${questionId}`);
        const editContainer = document.getElementById(`edit-container-${questionId}`);
        const displayTitle = document.getElementById(`title-display-${questionId}`);
        const displayBody = document.getElementById(`body-display-${questionId}`);

        // Buttons
        const qEditBtn = document.getElementById(`edit-btn-${questionId}`);
        const qSaveBtn = document.getElementById(`save-edit-btn-${questionId}`);
        const qCancelBtn = document.getElementById(`cancel-edit-btn-${questionId}`);
        const qDeleteBtn = document.getElementById(`delete-btn-${questionId}`);

        // Form
        const qForm = editContainer ? editContainer.querySelector('form') : null;

        if(qEditBtn && editContainer && displayContainer) {
            
            // Handle "Edit" Click
            qEditBtn.addEventListener('click', () => {
                displayContainer.classList.add('hidden');
                editContainer.classList.remove('hidden');
                qEditBtn.classList.add('hidden');
                if(qDeleteBtn) qDeleteBtn.classList.add('hidden');
                if(qSaveBtn) qSaveBtn.classList.remove('hidden');
                if(qCancelBtn) qCancelBtn.classList.remove('hidden');
            });

            // Handle "Cancel" Click
            if(qCancelBtn) {
                qCancelBtn.addEventListener('click', () => {
                    editContainer.classList.add('hidden');
                    displayContainer.classList.remove('hidden');
                    qEditBtn.classList.remove('hidden');
                    if(qSaveBtn) qSaveBtn.classList.add('hidden');
                    qCancelBtn.classList.add('hidden');
                    if(qDeleteBtn) qDeleteBtn.classList.remove('hidden');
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
                        window.showToast('Please add at least one tag.', 'error', 5000);
                        tagsInput.classList.add('border-red-500', 'ring-1', 'ring-red-500');
                        tagsInput.focus();
                        
                        setTimeout(() => {
                            tagsInput.classList.remove('border-red-500', 'ring-1', 'ring-red-500');
                        }, 3000);
                        return;
                    }

                    // Check if tags are valid
                    const dataList = document.getElementById(`valid-tags-list-edit-${questionId}`);
                    if (dataList && dataList.options && dataList.options.length > 0) {
                        const validOptions = new Set(
                            Array.from(dataList.options)
                                .map(opt => opt.value.toLowerCase().trim())
                                .filter(val => val && val !== 'error_no_tags_loaded')
                        );
                        
                        const userTags = tagsValue.split(/[\s,]+/).filter(t => t.length > 0);                
                        const hasValidTag = userTags.some(tag => {
                            const cleanTag = tag.toLowerCase().trim().replace(/[\[\]"']/g, '');
                            return validOptions.has(cleanTag);
                        });

                        if (!hasValidTag) {
                            window.showToast('None of your tags exist.', 'error', 5000);
                            tagsInput.classList.add('border-red-500', 'ring-1', 'ring-red-500');
                            tagsInput.focus();
                            
                            setTimeout(() => {
                                tagsInput.classList.remove('border-red-500', 'ring-1', 'ring-red-500');
                            }, 3000);
                            return;
                        }
                    }
                }

                handleAjaxSubmit(qForm, editContainer, displayContainer, displayBody, displayTitle, [qEditBtn, qDeleteBtn], [qSaveBtn, qCancelBtn]);
            };

            // Handle "Save" Button Click
            if(qSaveBtn && qForm) {
                qSaveBtn.addEventListener('click', performUpdate);
            }

            // Handle "Enter" key submit
            if(qForm) {
                qForm.addEventListener('submit', performUpdate);
            }
        }
    }

    document.addEventListener('click', async function(e) {
        let button = e.target;
        if (!button.classList.contains('vote-btn')) {
            button = button.closest('.vote-btn');
        }
        if (!button || button.disabled) return;

        if (button.classList.contains('question-upvote-btn') || 
            button.classList.contains('question-downvote-btn')) {
            return;
        }

        const answerId = button.dataset.answerId;
        if (!answerId) return;

        if (!button.classList.contains('upvote-btn') && 
            !button.classList.contains('downvote-btn')) {
            return;
        }

        const voteValue = button.dataset.voteValue;
        const voteCountElement = document.getElementById(`vote-count-${answerId}`);
        
        const upvoteBtn = document.querySelector(`.upvote-btn[data-answer-id="${answerId}"]`);
        const downvoteBtn = document.querySelector(`.downvote-btn[data-answer-id="${answerId}"]`);

        try {
            const response = await fetch(`/answers/${answerId}/vote`, {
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

                if(deleteBtn) deleteBtn.classList.add('hidden');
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

                if(deleteBtn) deleteBtn.classList.remove('hidden');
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

    // Delegated listener for ANSWER DELETE forms
    container.addEventListener('submit', (e) => {
        const form = e.target;
        const methodInput = form.querySelector('input[name="_method"]');
        const isAnswerDelete = form.dataset.type === 'answer-delete';

        if (methodInput && methodInput.value === 'DELETE' && isAnswerDelete) {
            if (!confirm('Are you sure you want to delete this answer?')) {
                e.preventDefault();
                return;
            }
            e.preventDefault();
            handleAjaxDelete(form);
        }
    });

    const answerForm = document.getElementById('answer-form');
    if(answerForm) {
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

    async function handleAjaxDelete(form) {
        const formData = new FormData(form);
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            });

            if (!response.ok) throw new Error('Network error');
            const json = await response.json();

            if (json.success) {
                const data = json.data;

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
                window.showToast(json.message || 'Operation successful', 'success');
            }
        } catch (err) {
            console.error(err);
            alert('Error deleting item.');
        }
    }


    function createAnswerHtml(data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        // Default vote count and user vote
        const voteCount = data.vote_count || 0;
        const userVote = data.user_vote || null;

        // Conditionally render Edit button
        const editBtn = data.can_update
            ? `<button id="edit-answer-btn-${data.id}" class="hover:text-yellow-500 transition">Edit</button>`
            : '';

        // Conditionally render Save button
        const saveBtn = data.can_update
            ? `<button id="save-answer-btn-${data.id}" class="hidden hover:text-blue-600 transition">Save</button>`
            : '';

        // Conditionally render Cancel button
        const cancelBtn = data.can_update
            ? `<button id="cancel-answer-btn-${data.id}" class="hidden hover:text-yellow-500 transition">Cancel</button>`
            : '';

        // Conditionally render Delete form 
        const deleteForm = data.can_delete
            ? `<form action="${data.delete_url}" method="POST" class="inline-block" data-type="answer-delete">
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
                <button id="delete-answer-btn-${data.id}" class="text-red-600 hover:text-red-800 transition">Delete</button>
            </form>`
            : '';

        // Sanitize user content to prevent XSS
        const tempDiv = document.createElement('div');
        tempDiv.textContent = data.content_body;
        const safeContent = tempDiv.innerHTML.replace(/\n/g, '<br>'); 
        const safeRawContent = tempDiv.innerHTML; 

        // Vote buttons HTML
        const voteButtons = `
            <button 
                class="vote-btn upvote-btn ${userVote === '+1' ? 'text-green-600 font-semibold' : 'hover:text-green-600'} transition"
                data-answer-id="${data.id}" data-vote-value="+1">Upvote</button>
            <button 
                class="vote-btn downvote-btn ${userVote === '-1' ? 'text-red-600 font-semibold' : 'hover:text-red-600'} transition"
                data-answer-id="${data.id}" data-vote-value="-1">Downvote</button>
        `;

        // Unified action row
        const unifiedActionRow = `
            <div class="flex items-center gap-6 text-sm text-gray-600 pt-3 border-t border-gray-100">
                ${voteButtons}
                <button onclick="toggleReplyForm('reply-answer-form-${data.id}')" class="hover:text-blue-600 transition">
                    Reply
                </button>

                ${editBtn}
                ${saveBtn}
                ${cancelBtn}
                ${deleteForm}

                <span class="ml-auto">
                    <span id="vote-count-${data.id}" class="font-semibold">${voteCount}</span>
                    votes
                </span>
            </div>
        `;

        return `
            <div id="answer-${data.id}">
                <div class="answer-card bg-white border rounded shadow p-6 hover:shadow-lg transition">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            ${data.author_picture ? `<img src="${data.author_picture}" alt="${data.author ?? 'Unknown'}" class="w-6 h-6 rounded-full object-cover">` : ''}
                            ${data.author_profile_url ? `<a href="${data.author_profile_url}" class="text-sm text-gray-600 hover:text-blue-600 transition truncate">${data.author ?? 'Unknown'}</a>` : `<span class="text-sm text-gray-600 truncate">${data.author ?? 'Unknown'}</span>`}
                        </div>
                        <div class="text-xs text-gray-500 text-right flex whitespace-nowrap overflow-hidden text-ellipsis flex-shrink-0">
                            <span>Answered ${formatRelativeTime(data.creation_date)}</span>
                            ${data.last_edited_date && new Date(data.last_edited_date).getTime() !== new Date(data.creation_date).getTime() ? `<span class="ml-2">/&nbsp;&nbsp;Edited ${formatRelativeTime(data.last_edited_date)} by ${data.last_editor_url ? `<a href="${data.last_editor_url}" class="text-blue-500 hover:text-blue-700">${data.last_editor_username ?? 'Unknown'}</a>` : data.last_editor_username ?? 'Unknown'}</span>` : ''}
                        </div>
                    </div>
                    <p id="display-answer-${data.id}" class="text-gray-700 mb-4 leading-relaxed">
                        ${safeContent}
                    </p>
                    <!-- Edit form container -->
                    <div id="edit-answer-container-${data.id}" class="hidden mb-4">
                        <form action="${data.update_url}" method="POST">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <input type="hidden" name="_method" value="PATCH">
                            <textarea name="content_body" rows="3" class="w-full border rounded p-2">${safeRawContent}</textarea>
                        </form>
                    </div>
                    ${unifiedActionRow}
                </div>

                <!-- Reply Form -->
                <div id="reply-answer-form-${data.id}" class="mt-4 ml-4 hidden">
                    <div class="bg-white p-4 rounded border border-gray-300 shadow-sm">
                        <div class="mb-2">
                            <span class="text-xs text-gray-600">${data.current_user ?? 'You'}</span>
                        </div>
                        <form action="${data.reply_url}" method="POST" class="reply-form">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <textarea name="content_body" rows="3" class="w-full border rounded p-2 text-sm" placeholder="Write a reply..."></textarea>
                            <div class="flex items-center gap-4 text-xs text-gray-600 pt-2 border-t border-gray-100 mt-2">
                                <button type="submit" class="px-3 py-1 rounded hover:text-blue-600 transition">Post</button>
                                <button type="button" onclick="toggleReplyForm('reply-answer-form-${data.id}')" class="hover:text-yellow-500 transition">Cancel</button>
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
    document.addEventListener('submit', (e) => {
        const form = e.target;
        const methodInput = form.querySelector('input[name="_method"]');

        if (methodInput && methodInput.value === 'DELETE' && form.dataset.type === 'comment-delete') {
            e.preventDefault();

            if (!confirm('Are you sure you want to delete this comment?')) return;

            handleAjaxDelete(form);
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
            if (type === 'question') window.showToast('Body cannot be empty.', 'error');}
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
            if(!response.ok) throw new Error('Network error');
            const json = await response.json();

            if(json.success) {
                const payload = json.data;
                if(titleElement && payload.title) titleElement.textContent = payload.title;
                
                if (payload.body) {
                    const tempDiv = document.createElement('div');
                    tempDiv.textContent = payload.body;
                    bodyTextElement.innerHTML = tempDiv.innerHTML.replace(/\n/g, '<br>');
                }

                if (payload.tags && Array.isArray(payload.tags)) {
                    const tagsContainer = containerToHide.closest('[id^="question-card-"]')?.querySelector('.tags');
                    if (tagsContainer) {
                        tagsContainer.innerHTML = payload.tags.map(tag => 
                            `<a href="/questions?search=%5B${encodeURIComponent(tag)}%5D" class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-medium hover:bg-blue-200 transition">${tag}</a>`
                        ).join('');
                    }
                }

                containerToHide.classList.add('hidden');
                if(elementToShow.classList.contains('hidden')) elementToShow.classList.remove('hidden');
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

    window.toggleReplyForm = function(formId) {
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
        if(submitBtn) submitBtn.disabled = true;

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
            if(submitBtn) submitBtn.disabled = false;
        }
    });
});