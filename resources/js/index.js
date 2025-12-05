document.addEventListener('DOMContentLoaded', () => {
    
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
                
                upvoteBtn.classList.remove('bg-green-600', 'text-white');
                upvoteBtn.classList.add('bg-gray-200', 'text-gray-700');
                downvoteBtn.classList.remove('bg-red-600', 'text-white');
                downvoteBtn.classList.add('bg-gray-200', 'text-gray-700');
                
                if (currentVote === '+1') {
                    upvoteBtn.classList.remove('bg-gray-200', 'text-gray-700');
                    upvoteBtn.classList.add('bg-green-600', 'text-white');
                } else if (currentVote === '-1') {
                    downvoteBtn.classList.remove('bg-gray-200', 'text-gray-700');
                    downvoteBtn.classList.add('bg-red-600', 'text-white');
                }
            }
        } catch (error) {
            console.error('Vote error:', error);
            alert(error.message || 'Failed to register vote. Please try again.');
        }
    });
});