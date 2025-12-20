document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', async function(e) {
        let button = e.target;
        
        if (!button.classList.contains('vote-btn')) {
            button = button.closest('.vote-btn');
        }
        
        if (!button) return;
        
        const isQuestionVote = button.classList.contains('question-upvote-btn') || 
                               button.classList.contains('question-downvote-btn');
        
        const isAnswerVote = button.classList.contains('answer-upvote-btn') || 
                             button.classList.contains('answer-downvote-btn');
        
        if (!isQuestionVote && !isAnswerVote) {
            return;
        }

        e.preventDefault();
        e.stopPropagation();
        
        if (button.disabled || button.dataset.processing === 'true') return;
        
        const isAuthenticated = button.dataset.authenticated === 'true';
        if (!isAuthenticated) {
            window.location.href = '/login';
            return;
        }
        
        if (isQuestionVote) {
            await handleQuestionVote(button);
        } else if (isAnswerVote) {
            await handleAnswerVote(button);
        }
    });
    
    async function handleQuestionVote(button) {
        const questionId = button.dataset.questionId;
        if (!questionId) return;
        
        const voteValue = button.dataset.voteValue;
        
        let card = button.closest('article');
        if (!card) {
            card = button.closest(`[id="question-card-${questionId}"]`);
        }
        
        if (!card) {
            console.error('Card container not found');
            return;
        }
        
        const voteCountElement = card.querySelector(`#vote-count-question-${questionId}`);
        
        if (!voteCountElement) {
            console.error('Vote count element not found');
            return;
        }
        
        const upvoteBtn = card.querySelector(`.question-upvote-btn[data-question-id="${questionId}"]`);
        const downvoteBtn = card.querySelector(`.question-downvote-btn[data-question-id="${questionId}"]`);
        
        if (!upvoteBtn || !downvoteBtn) {
            console.error('Vote buttons not found');
            return;
        }
        
        const previousVoteCount = parseInt(voteCountElement.textContent) || 0;
        const previousUpvoteClasses = upvoteBtn.className;
        const previousDownvoteClasses = downvoteBtn.className;
        const previousCountClasses = voteCountElement.parentElement.className;
        
        const isUpvote = voteValue === '+1';
        const isDownvote = voteValue === '-1';
        const wasUpvoted = upvoteBtn.classList.contains('bg-brand-100');
        const wasDownvoted = downvoteBtn.classList.contains('bg-red-100');
        
        let newVoteCount = previousVoteCount;
        
        if (isUpvote) {
            if (wasUpvoted) {
                newVoteCount -= 1; 
            } else {
                newVoteCount += wasDownvoted ? 2 : 1; 
            }
        } else if (isDownvote) {
            if (wasDownvoted) {
                newVoteCount += 1;
            } else {
                newVoteCount -= wasUpvoted ? 2 : 1; 
            }
        }
        
        voteCountElement.textContent = newVoteCount;
        
        const voteCountContainer = voteCountElement.parentElement;
        voteCountContainer.classList.remove('bg-brand-50', 'text-brand-600', 'bg-red-50', 'text-red-600');
        if (newVoteCount > 0) {
            voteCountContainer.classList.add('bg-brand-50', 'text-brand-600');
        } else {
            voteCountContainer.classList.add('bg-red-50', 'text-red-600');
        }
        
        upvoteBtn.classList.remove('bg-brand-100', 'text-brand-700', 'font-semibold');
        upvoteBtn.classList.add('bg-brand-50', 'text-brand-600');
        downvoteBtn.classList.remove('bg-red-100', 'text-red-700', 'font-semibold');
        downvoteBtn.classList.add('bg-red-50', 'text-red-600');
        
        if (isUpvote && !wasUpvoted) {
            upvoteBtn.classList.remove('bg-brand-50', 'text-brand-600');
            upvoteBtn.classList.add('bg-brand-100', 'text-brand-700', 'font-semibold');
        } else if (isDownvote && !wasDownvoted) {
            downvoteBtn.classList.remove('bg-red-50', 'text-red-600');
            downvoteBtn.classList.add('bg-red-100', 'text-red-700', 'font-semibold');
        }
        
        button.disabled = true;
        button.dataset.processing = 'true';
        upvoteBtn.disabled = true;
        downvoteBtn.disabled = true;
        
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
            
            if (result.success && result.data.vote_count !== newVoteCount) {
                voteCountElement.textContent = result.data.vote_count;
            }
        } catch (error) {
            console.error('Vote error:', error);
            
            voteCountElement.textContent = previousVoteCount;
            upvoteBtn.className = previousUpvoteClasses;
            downvoteBtn.className = previousDownvoteClasses;
            voteCountElement.parentElement.className = previousCountClasses;
            
            alert(error.message || 'Failed to register vote. Please try again.');
        } finally {
            button.dataset.processing = 'false';
            upvoteBtn.disabled = false;
            downvoteBtn.disabled = false;
        }
    }
    
    async function handleAnswerVote(button) {
        const answerId = button.dataset.answerId;
        if (!answerId) return;
        
        const voteValue = button.dataset.voteValue;
        const voteCountElement = document.getElementById(`vote-count-answer-${answerId}`);
        
        if (!voteCountElement) {
            console.error('Vote count element not found');
            return;
        }
        
        const upvoteBtn = document.querySelector(`.answer-upvote-btn[data-answer-id="${answerId}"]`);
        const downvoteBtn = document.querySelector(`.answer-downvote-btn[data-answer-id="${answerId}"]`);
        
        if (!upvoteBtn || !downvoteBtn) {
            console.error('Vote buttons not found');
            return;
        }
        
        const previousVoteCount = parseInt(voteCountElement.textContent) || 0;
        const previousUpvoteClasses = upvoteBtn.className;
        const previousDownvoteClasses = downvoteBtn.className;
        const previousCountClasses = voteCountElement.parentElement.className;
        
        const isUpvote = voteValue === '+1';
        const isDownvote = voteValue === '-1';
        const wasUpvoted = upvoteBtn.classList.contains('bg-brand-100');
        const wasDownvoted = downvoteBtn.classList.contains('bg-red-100');
        
        let newVoteCount = previousVoteCount;
        
        if (isUpvote) {
            if (wasUpvoted) {
                newVoteCount -= 1;
            } else {
                newVoteCount += wasDownvoted ? 2 : 1; 
            }
        } else if (isDownvote) {
            if (wasDownvoted) {
                newVoteCount += 1;
            } else {
                newVoteCount -= wasUpvoted ? 2 : 1;
            }
        }
        
        voteCountElement.textContent = newVoteCount;
        
        const voteCountContainer = voteCountElement.parentElement;
        voteCountContainer.classList.remove('bg-brand-50', 'text-brand-600', 'bg-red-50', 'text-red-600', 'bg-gray-100', 'text-gray-700');
        if (newVoteCount > 0) {
            voteCountContainer.classList.add('bg-brand-50', 'text-brand-600');
        } else if (newVoteCount < 0) {
            voteCountContainer.classList.add('bg-red-50', 'text-red-600');
        } else {
            voteCountContainer.classList.add('bg-gray-100', 'text-gray-700');
        }
        
        upvoteBtn.classList.remove('bg-brand-100', 'text-brand-700', 'font-semibold');
        upvoteBtn.classList.add('bg-brand-50', 'text-brand-600');
        downvoteBtn.classList.remove('bg-red-100', 'text-red-700', 'font-semibold');
        downvoteBtn.classList.add('bg-red-50', 'text-red-600');
        
        if (isUpvote && !wasUpvoted) {
            upvoteBtn.classList.remove('bg-brand-50', 'text-brand-600');
            upvoteBtn.classList.add('bg-brand-100', 'text-brand-700', 'font-semibold');
        } else if (isDownvote && !wasDownvoted) {
            downvoteBtn.classList.remove('bg-red-50', 'text-red-600');
            downvoteBtn.classList.add('bg-red-100', 'text-red-700', 'font-semibold');
        }
        
        button.disabled = true;
        button.dataset.processing = 'true';
        upvoteBtn.disabled = true;
        downvoteBtn.disabled = true;
        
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
            
            if (result.success && result.data.vote_count !== newVoteCount) {
                voteCountElement.textContent = result.data.vote_count;
            }
        } catch (error) {
            console.error('Vote error:', error);
            
            voteCountElement.textContent = previousVoteCount;
            upvoteBtn.className = previousUpvoteClasses;
            downvoteBtn.className = previousDownvoteClasses;
            voteCountElement.parentElement.className = previousCountClasses;
            
            alert(error.message || 'Failed to register vote. Please try again.');
        } finally {
            button.dataset.processing = 'false';
            upvoteBtn.disabled = false;
            downvoteBtn.disabled = false;
        }
    }
});
