// DriveSchedule — tiny progressive-enhancement helpers (no dependencies).
document.addEventListener('click', (event) => {
    // Open a <dialog> modal: <button data-open="modal-id">
    const opener = event.target.closest('[data-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.open);
        if (dialog && typeof dialog.showModal === 'function') {
            event.preventDefault();
            dialog.showModal();
            dialog.querySelector('textarea, input:not([type=hidden])')?.focus();
        }
        return;
    }

    // Close a modal: <button data-close>
    if (event.target.closest('[data-close]')) {
        event.target.closest('dialog')?.close();
        return;
    }

    // Click on the backdrop closes the modal.
    if (event.target.tagName === 'DIALOG') {
        event.target.close();
        return;
    }

    // Dismiss a toast.
    const toastClose = event.target.closest('[data-dismiss-toast]');
    if (toastClose) hideToast(toastClose.closest('.toast'));
});

function hideToast(toast) {
    if (!toast || toast.classList.contains('hide')) return;
    toast.classList.add('hide');
    toast.addEventListener('animationend', () => toast.remove(), { once: true });
}

document.addEventListener('DOMContentLoaded', () => {
    // Toasts disappear by themselves after 6 seconds.
    document.querySelectorAll('.toast').forEach((toast) => setTimeout(() => hideToast(toast), 6000));

    // Prevent double submits: disable the submit button once a form is sent.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            if (form.method.toLowerCase() === 'get') return;
            form.querySelectorAll('button[type=submit], button:not([type])').forEach((b) => {
                setTimeout(() => { b.disabled = true; }, 0);
            });
        });
    });

    // Re-open a modal after a failed validation (server sets data-reopen on <body>).
    const reopen = document.body.dataset.reopen;
    if (reopen) document.getElementById(reopen)?.showModal();
});
