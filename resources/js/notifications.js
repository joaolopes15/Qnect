if (window.Echo && document.querySelector('meta[name="user-id"]')) {
    const userId = document.querySelector('meta[name="user-id"]').content;
    
    window.Echo.channel(`user.${userId}`)
        .listen('.notification.new', (notification) => {
            console.log('New notification received:', notification);
            
            updateUnreadCount();
            
            let toastMessage = notification.data.message || 'You have a new notification';
            if (notification.type === 'badge' && notification.data.badge_name) {
                toastMessage = `You earned the ${notification.data.badge_name} badge!`;
            }
            window.showToast(toastMessage, 'info', 5000);
            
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
    
    if (type === 'badge') {
        return `
            <div class="p-4 hover:bg-gray-50 transition bg-blue-50 cursor-pointer"
                 onclick="window.location.href='${linkUrl}'">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3 flex-1">
                        <div class="flex-shrink-0">
                            <div class="h-10 w-10 rounded-full bg-gradient-to-br from-yellow-400 to-amber-500 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" class="w-6 h-6">
                                    <path fill-rule="evenodd" d="M5.166 2.621v.858c-1.035.148-2.059.33-3.071.543a.75.75 0 0 0-.584.859 6.753 6.753 0 0 0 6.138 5.6 6.73 6.73 0 0 0 2.743 1.346A6.707 6.707 0 0 1 9.279 15H8.54c-1.036 0-1.875.84-1.875 1.875V19.5h-.75a2.25 2.25 0 0 0-2.25 2.25c0 .414.336.75.75.75h15a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-2.25-2.25h-.75v-2.625c0-1.036-.84-1.875-1.875-1.875h-.739a6.706 6.706 0 0 1-1.112-3.173 6.73 6.73 0 0 0 2.743-1.347 6.753 6.753 0 0 0 6.139-5.6.75.75 0 0 0-.585-.858 47.077 47.077 0 0 0-3.07-.543V2.62a.75.75 0 0 0-.658-.744 49.22 49.22 0 0 0-6.093-.377c-2.063 0-4.096.128-6.093.377a.75.75 0 0 0-.657.744Zm0 2.629c0 1.196.312 2.32.857 3.294A5.266 5.266 0 0 1 3.16 5.337a45.6 45.6 0 0 1 2.006-.343v.256Zm13.5 0v-.256c.674.1 1.343.214 2.006.343a5.265 5.265 0 0 1-2.863 3.207 6.72 6.72 0 0 0 .857-3.294Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1">
                            <p class="text-gray-900">
                                <span class="font-semibold text-amber-600">${escapeHtml(data.badge_name || 'Badge')}</span> badge earned!
                            </p>
                            <p class="text-sm text-gray-600 mt-1">
                                ${escapeHtml(data.badge_description || 'You earned a new badge!')}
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