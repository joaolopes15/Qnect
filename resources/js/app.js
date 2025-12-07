import './bootstrap';
import './show';
import './index';

window.showToast = function (message, type = 'success') {
    const container = document.getElementById('toast-root');
    const toast = document.createElement('div');

    toast.className = `
        relative pointer-events-auto max-w-sm w-auto px-4 py-3 rounded border
        ${type === 'error' 
            ? 'bg-red-100 border-red-400 text-red-700' 
            : 'bg-green-100 border-green-400 text-green-700'}
        shadow-md transform translate-x-40 opacity-0 transition-all duration-300
    `;

    toast.innerHTML = `
        <span>${message}</span>
        <span class="absolute top-1 right-2 cursor-pointer" onclick="this.parentElement.remove()">×</span>
    `;

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-40', 'opacity-0');
        toast.classList.add('translate-x-0', 'opacity-100');
    });

    setTimeout(() => {
        toast.classList.add('translate-x-40', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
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

// Sidebar logic
(function() {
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
