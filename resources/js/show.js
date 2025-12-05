document.addEventListener('DOMContentLoaded', () => {
    const qCard = document.querySelector('[id^="question-"]');

    if(qCard) {
        const questionId = qCard.id.replace('question-', '');
        const qEditBtn = document.getElementById(`edit-btn-${questionId}`);
        const qEditFormContainer = document.getElementById(`edit-form-${questionId}`);
        const displayTitle = document.getElementById(`display-title-${questionId}`);
        const displayBody = document.getElementById(`display-body-${questionId}`);

    if(qEditBtn && qEditFormContainer) {
        const qCancelBtn = qEditFormContainer.querySelector('.cancel-btn');
        const qForm = qEditFormContainer.querySelector('form');

        qEditBtn.addEventListener('click', () => {
            qCard.classList.add('hidden');
            qEditFormContainer.classList.remove('hidden');
        });

        qCancelBtn.addEventListener('click', () => {
            qEditFormContainer.classList.add('hidden');
            qCard.classList.remove('hidden');
        });

        if(qForm) {
            qForm.addEventListener('submit', function(e) {
                e.preventDefault();
                handleAjaxSubmit(this, qEditFormContainer, qCard, displayBody, displayTitle);
            });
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
            button.classList.contains('question-downvote-btn') ||
            button.classList.contains('comment-upvote-btn') || 
            button.classList.contains('comment-downvote-btn')) {
            return;
        }

        const answerId = button.dataset.answerId;
        if (!answerId) return;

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

    const container = document.getElementById('answers-container');
    if (!container) return;
    
    container.addEventListener('click', (e) => {
        if(e.target &&  e.target.id.startsWith('edit-answer-btn-')) {
            const answerId = e.target.id.replace('edit-answer-btn-', '');
            const display = document.getElementById('answer-' + answerId).querySelector('#display-answer-' + answerId);
            const formDiv = document.getElementById('edit-answer-form-' + answerId);

            display.classList.add('hidden');
            formDiv.classList.remove('hidden');
            e.target.classList.add('hidden');
        }

        if(e.target && e.target.classList.contains('cancel-btn')) {
            const formDiv = e.target.closest('div[id^="edit-answer-form-"]');
            if(!formDiv) return;

            const answerId = formDiv.id.replace('edit-answer-form-', '');
            const display = document.getElementById('answer-' + answerId).querySelector('#display-answer-' + answerId);
            const editBtn = document.getElementById('edit-answer-btn-' + answerId);

            formDiv.classList.add('hidden');
            display.classList.remove('hidden');
            if(editBtn) editBtn.classList.remove('hidden');
        }

        if(e.target && e.target.tagName === 'BUTTON' && e.target.type === 'submit' && e.target.closest('div[id^="edit-answer-form-"]')) {
            const form = e.target.closest('form');
            e.preventDefault();
            const formDiv = form.closest('div[id^="edit-answer-form-"]');
            const answerId = formDiv.id.replace('edit-answer-form-', '');
            const display = document.getElementById('answer-' + answerId).querySelector('#display-answer-' + answerId);
            handleAjaxSubmit(form, formDiv, display, display, null, document.getElementById('edit-answer-btn-' + answerId));
        }
    });

    document.addEventListener('click', async function(e) {
        let button = e.target;
        if (!button.classList.contains('comment-upvote-btn') && !button.classList.contains('comment-downvote-btn')) {
            return;
        }
        if (button.disabled) return;

        const commentId = button.dataset.commentId;
        const voteValue = button.dataset.voteValue;
        const voteCountElement = document.getElementById(`vote-count-comment-${commentId}`);
        
        const upvoteBtn = document.querySelector(`.comment-upvote-btn[data-comment-id="${commentId}"]`);
        const downvoteBtn = document.querySelector(`.comment-downvote-btn[data-comment-id="${commentId}"]`);

        try {
            const response = await fetch(`/comments/${commentId}/vote`, {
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

    // Delegated listener for DELETE forms
    container.addEventListener('submit', (e) => {
        const form = e.target;
        const methodInput = form.querySelector('input[name="_method"]');
        
        if (methodInput && methodInput.value === 'DELETE') {
            if (!confirm('Are you sure you want to delete this answer?')) {
                e.preventDefault(); // Prevent submission if user cancels
                return;
            }
            e.preventDefault(); // Stop standard submit
            handleAjaxDelete(form);
        }
    });

    const answerForm = document.getElementById('answer-form');
    if(answerForm) {
        answerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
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
                    answerForm.reset();
                    showSuccessMessage(json.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error posting answer.');
            }
        });
    }

    async function handleAjaxDelete(form) {
        const formData = new FormData(form);
        try {
            const response = await fetch(form.action, {
                method: 'POST', // Laravel handles DELETE via _method
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            });

            if (!response.ok) throw new Error('Network error');
            const json = await response.json();

            if (json.success) {
                const data = json.data;
                // Update UI
                const answerId = data.id;
                const answerContainer = document.getElementById('answer-' + answerId);
                if (answerContainer) {
                    const displayBody = answerContainer.querySelector('#display-answer-' + answerId);
                    if (displayBody) displayBody.textContent = data.content_body;
                    
                    // Remove buttons
                    const buttonsContainer = answerContainer.querySelector('.absolute.bottom-2.right-2');
                    if (buttonsContainer) buttonsContainer.remove();
                }
                showSuccessMessage(json.message);
            }
        } catch (err) {
            console.error(err);
            alert('Error deleting answer.');
        }
    }

    function createAnswerHtml(data) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        
        // Escape content for display (preserve newlines as <br>)
        const tempDiv = document.createElement('div');
        tempDiv.textContent = data.content_body;
        const safeContent = tempDiv.innerHTML.replace(/\n/g, '<br>');
        const safeRawContent = tempDiv.innerHTML; // For textarea

        // Edit button
        let editBtn = '';
        if (data.can_update) {
            editBtn = `<button id="edit-answer-btn-${data.id}" class="bg-gray-200 px-2 py-1 rounded text-sm hover:bg-gray-300">Edit</button>`;
        }

        // Delete form
        let deleteForm = '';
        if (data.can_delete) {
            deleteForm = `
                <form action="${data.delete_url}" method="POST" class="inline-block delete-answer-form">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button class="bg-red-600 text-white px-2 py-1 rounded text-sm hover:bg-red-700">Delete</button>
                </form>
            `;
        }

        const voteButtons = `
            <div class="absolute top-2 right-2 flex flex-col items-center gap-0.5">
                <button 
                    class="vote-btn upvote-btn bg-gray-200 text-gray-700 w-5 h-5 flex items-center justify-center rounded text-xs hover:bg-green-500 hover:text-white transition leading-none"
                    data-answer-id="${data.id}"
                    data-vote-value="+1"
                >
                    ▲
                </button>
                <span id="vote-count-${data.id}" class="font-bold text-xs">0</span>
                <button 
                    class="vote-btn downvote-btn bg-gray-200 text-gray-700 w-5 h-5 flex items-center justify-center rounded text-xs hover:bg-red-500 hover:text-white transition leading-none"
                    data-answer-id="${data.id}"
                    data-vote-value="-1"
                >
                    ▼
                </button>
            </div>
        `;

        return `
            <div id="answer-${data.id}">
                <div class="answer-card bg-white border rounded shadow p-4 hover:shadow-lg transition relative">
                    <p id="display-answer-${data.id}" class="text-gray-700 mb-2">${safeContent}</p>
                    <p class="text-xs text-gray-500">Author: ${data.author} | Votes: 0</p>
                    ${voteButtons}
                    <div class="absolute bottom-2 right-2 flex gap-2">
                        ${editBtn}
                        ${deleteForm}
                    </div>
                </div>
                <div id="edit-answer-form-${data.id}" class="hidden border p-4 rounded bg-gray-50 mb-4">
                    <form action="${data.update_url}" method="POST" class="space-y-2">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="_method" value="PATCH">
                        <textarea name="content_body" rows="3" class="w-full border rounded p-2">${safeRawContent}</textarea>
                        <div class="flex gap-2">
                            <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Save</button>
                            <button type="button" class="cancel-btn bg-gray-300 px-3 py-1 rounded hover:bg-gray-400">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        `;
    }

    async function handleAjaxSubmit(form, containerToHide, elementToShow, bodyTextElement, titleElement = null, triggerBtn = null) {
        const formData = new FormData(form);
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

                containerToHide.classList.add('hidden');
                if(elementToShow.classList.contains('hidden')) elementToShow.classList.remove('hidden');
                if(triggerBtn) triggerBtn.classList.remove('hidden');
                showSuccessMessage(json.message);
            }
        } catch (err) {
            console.error(err);
            alert('Error updating content.');
        }
    }

    function showSuccessMessage(message) {
        const successBox = document.getElementById('js-success-message');
        const successText = document.getElementById('js-success-text');

        successText.textContent = message;
        successBox.classList.remove('hidden');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    window.toggleReplyForm = function(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.classList.toggle('hidden');
        }
    };
});