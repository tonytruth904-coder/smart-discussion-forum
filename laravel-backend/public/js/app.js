// Smart Discussion Forum - shared front-end behaviour for the Laravel web client

document.addEventListener('DOMContentLoaded', () => {
    // Sidebar toggle (mobile)
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    // Password show/hide
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Auto-dismiss toast
    const toast = document.getElementById('pageToast');
    if (toast) {
        setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity .4s'; }, 3500);
    }

    // Online/offline sync indicator, mirrors the desktop client's SQLite queue behaviour (SDD 3.1.1 / 5.5)
    const indicator = document.getElementById('syncIndicator');
    function updateOnlineStatus() {
        if (!indicator) return;
        const online = navigator.onLine;
        indicator.dataset.online = online ? '1' : '0';
        indicator.querySelector('.sync-label').textContent = online ? 'Online' : 'Offline';
    }
    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    updateOnlineStatus();
});
