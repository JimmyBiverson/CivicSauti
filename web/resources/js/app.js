const sidebar = document.querySelector('#app-sidebar');
const sidebarToggle = document.querySelector('.menu-toggle');
const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

function setSidebarOpen(isOpen) {
    if (!sidebar || !sidebarToggle || !sidebarBackdrop) {
        return;
    }

    sidebar.classList.toggle('is-open', isOpen);
    sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    sidebarBackdrop.hidden = !isOpen;
}

sidebarToggle?.addEventListener('click', () => {
    setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
});

sidebarBackdrop?.addEventListener('click', () => setSidebarOpen(false));

document.querySelectorAll('#app-sidebar a').forEach((link) => {
    link.addEventListener('click', () => setSidebarOpen(false));
});

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const feedback = document.querySelector('.copy-feedback');
        const value = button.getAttribute('data-copy');

        if (!feedback || !value) {
            return;
        }

        try {
            await navigator.clipboard.writeText(value);
            feedback.textContent = `${button.textContent.trim()} copied.`;
        } catch {
            feedback.textContent = 'Copy was unavailable. Select and copy the value manually.';
        }
    });
});
