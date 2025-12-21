if (window.Echo && document.querySelector('meta[name="user-id"]')) {
    const userId = document.querySelector('meta[name="user-id"]').content;
    
    window.Echo.channel(`user.${userId}`)
        .listen('.notification.new', (notification) => {
            console.log('New notification received:', notification);
            
            updateUnreadCount();
            
            const message = notification.data.message || 'You have a new notification';
            window.showToast(message, 'info', 5000);
            
            if (window.location.pathname === '/notifications') {
                prependNotification(notification);
            }
        });
}

function updateUnreadCount() {
    fetch('/notifications/unread-count', {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        const badges = document.querySelectorAll('.notification-badge');
        badges.forEach(badge => {
            if (data.data.count > 0) {
                badge.textContent = data.data.count > 99 ? '99+' : data.data.count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        });
    })
    .catch(error => console.error('Error updating unread count:', error));
}

function prependNotification(notification) {
    const container = document.querySelector('.divide-y.divide-gray-200');
    if (!container) {
        console.log('Notifications container not found');
        return;
    }
    
    const emptyState = document.querySelector('.bg-white.rounded-lg.border.border-gray-200.p-12');
    if (emptyState) {
        emptyState.remove();
    }
    
    const html = createNotificationHTML(notification);
    container.insertAdjacentHTML('afterbegin', html);
    
    console.log('Notification prepended to page');
}

function createNotificationHTML(notification) {
    const type = notification.type;
    const data = notification.data;
    const linkUrl = data.link_url || '#';
    
    let profilePic, username, userUrl, mainMessage;
    
    if (type === 'answer') {
        profilePic = data.author_picture || '';
        username = data.author || 'Someone';
        userUrl = data.author_url || '#';
        // Use the message from backend which is already personalized
        const actionText = data.message.replace(username, '').trim();
        mainMessage = actionText;
        if (data.question_title) {
            mainMessage += ` <span class="text-blue-600 font-medium">"${escapeHtml(data.question_title.substring(0, 50))}"</span>`;
        }
    } else if (type === 'vote') {
        profilePic = data.voter_picture || '';
        username = data.voter || 'Someone';
        userUrl = data.voter_url || '#';
        const voteType = data.vote_value > 0 ? 'upvoted' : 'downvoted';
        const contentType = data.answer_id ? 'answer' : 'question';
        mainMessage = `<span class="${data.vote_value > 0 ? 'text-green-600' : 'text-red-600'}">${voteType}</span> your ${contentType}`;
        if (data.question_title) {
            mainMessage += ` on <span class="text-blue-600 font-medium">"${escapeHtml(data.question_title.substring(0, 50))}"</span>`;
        }
    }
    
    return `
        <div class="p-4 hover:bg-gray-50 transition bg-blue-50 cursor-pointer"
             onclick="window.location.href='${linkUrl}'">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3 flex-1">
                    <a href="${userUrl}" 
                       class="flex-shrink-0 relative hover:ring-2 hover:ring-blue-400 rounded-full transition"
                       onclick="event.stopPropagation();">
                        <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center overflow-hidden">
                            <img src="${profilePic}" alt="${username}" class="h-full w-full object-cover">
                        </div>
                    </a>
                    
                    <div class="flex-1">
                        <p class="text-gray-900">
                            <a href="${userUrl}" 
                               class="font-semibold hover:text-blue-600 hover:underline"
                               onclick="event.stopPropagation();">
                                ${escapeHtml(username)}
                            </a>
                            ${mainMessage}
                        </p>
                        <p class="text-sm text-gray-500 mt-1">Just now</p>
                    </div>
                </div>
                
                <div class="flex items-start gap-2" onclick="event.stopPropagation();">
                    <span class="text-blue-600 text-sm font-medium">New</span>
                </div>
            </div>
        </div>
    `;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}