(() => {
    const screen = document.getElementById('app-loading-screen');
    if (!screen) return;

    const authActions = new Set(['/login', '/register', '/logout']);
    let isShowing = false;

    const showLoading = () => {
        if (isShowing) return;
        isShowing = true;
        screen.hidden = false;
        screen.setAttribute('aria-hidden', 'false');
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const actionUrl = new URL(form.action, window.location.href);
        if (!authActions.has(actionUrl.pathname.replace(/\/$/, '') || '/')) return;
        showLoading();
    }, true);

    window.addEventListener('pageshow', () => {
        isShowing = false;
        screen.hidden = true;
        screen.setAttribute('aria-hidden', 'true');
    });
})();
