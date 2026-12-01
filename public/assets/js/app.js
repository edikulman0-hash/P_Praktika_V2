document.addEventListener('DOMContentLoaded', () => {
    const toasts = document.querySelectorAll('.app-toast');

    toasts.forEach((toast) => {
        const closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                toast.remove();
            });
        }

        setTimeout(() => {
            toast.remove();
        }, 4000);
    });
});
