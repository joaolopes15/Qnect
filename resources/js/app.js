import './bootstrap';
import './echo';
import './show';
import './index';
import './notifications';
import './content-card';
import './modal';
import './search';


// Contextual feedback
window.showToast = function (message, type = 'success', timeout = 5000) {
    const container = document.getElementById('toast-root');
    const toast = document.createElement('div');

    toast.className = `
        relative pointer-events-auto px-4 py-3 rounded border shadow-md
        transform translate-x-full opacity-0 transition-all duration-500
        max-w-xs
        ${type === 'error'
            ? 'bg-red-100 border-red-400 text-red-700'
            : type === 'info'
                ? 'bg-blue-100 border-blue-400 text-blue-700'
                : 'bg-green-100 border-green-400 text-green-700'}
    `;

    if (timeout === 0) {
        toast.innerHTML = `
            <span>${message}</span>
            <span class="absolute top-1 right-2 cursor-pointer" onclick="this.parentElement.remove()">×</span>
        `;
    }
    else {
        toast.innerHTML = `
            <span>${message}</span>
        `;
    }

    container.appendChild(toast);

    toast.getBoundingClientRect();
    toast.classList.remove('translate-x-full', 'opacity-0');
    toast.classList.add('translate-x-0', 'opacity-100');

    if (timeout) {
        setTimeout(() => {
            toast.classList.remove('translate-x-0', 'opacity-100');
            toast.classList.add('translate-x-full', 'opacity-0');

            setTimeout(() => toast.remove(), 500);
        }, timeout);
    }
};

// Flash messages
if (window.laravelFlash) {
    if (window.laravelFlash.success) {
        window.showToast(window.laravelFlash.success, 'success');
    }
    if (window.laravelFlash.error) {
        window.showToast(window.laravelFlash.error, 'error');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const flashDataEl = document.getElementById('flash-data');
    if (!flashDataEl) return;

    const successMessage = flashDataEl.dataset.success;
    const errorMessage = flashDataEl.dataset.error;

    if (successMessage) {
        window.showToast(successMessage, 'success', 5000);
    }
    if (errorMessage) {
        window.showToast(errorMessage, 'error', 5000);
    }
});

// Sidebar logic
(function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('sidebarOpen');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        overlay && overlay.classList.remove('hidden');
    }

    function closeSidebar() {
        sidebar.classList.add('-translate-x-full');
        overlay && overlay.classList.add('hidden');
    }

    openBtn && openBtn.addEventListener('click', openSidebar);
    closeBtn && closeBtn.addEventListener('click', closeSidebar);
    overlay && overlay.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeSidebar();
    });
})();

// Handle deleted user profile links
document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href*="/users/"]');
    if (!link) return;

    e.preventDefault();
    const url = link.getAttribute('href');

    fetch(url, {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
        }
    })
        .then(response => {
            if (response.ok) {
                window.location.href = url;
            } else {
                return response.json().then(data => {
                    window.showToast(data.message || 'The requested user profile does not exist.', 'error', 5000);
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            window.location.href = url;
        });
});
