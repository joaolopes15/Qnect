document.addEventListener('DOMContentLoaded', () => {
    
    const questionForm = document.querySelector('form[data-route]');

    if (questionForm) {
        questionForm.addEventListener('submit', (e) => {
            const title = questionForm.querySelector('input[name="title"]').value.trim();
            const body = questionForm.querySelector('textarea[name="content_body"]').value.trim();

            if (!title || !body) {
                e.preventDefault();
                if (!title) window.showToast('Title cannot be empty.', 'error', 5000);
                if (!body) window.showToast('Body cannot be empty.', 'error', 5000);
                return false;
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