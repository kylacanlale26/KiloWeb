(() => {
    const panels = document.getElementById('auth-panels');
    const heading = document.getElementById('auth-heading');
    const welcomeContent = panels?.closest('.welcome-content');

    if (!panels || !heading) return;

    panels.style.height = `${panels.querySelector('.auth-panel.is-active').scrollHeight}px`;

    panels.querySelectorAll('[data-show-panel]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = panels.querySelector('.auth-panel.is-active');
            const next = document.getElementById(button.dataset.showPanel);
            if (!next || next === current) return;

            panels.style.height = `${current.scrollHeight}px`;
            panels.classList.add('is-transitioning');

            window.setTimeout(() => {
                current.hidden = true;
                current.classList.remove('is-active');
                next.hidden = false;
                next.classList.add('is-active');
                welcomeContent?.classList.toggle('is-registering', next.id === 'sign-up');
                heading.textContent = next.id === 'sign-up' ? 'Create your account' : 'Sign in to manage your scale';
                panels.style.height = `${next.scrollHeight}px`;
                requestAnimationFrame(() => panels.classList.remove('is-transitioning'));

                window.setTimeout(() => {
                    panels.style.height = 'auto';
                }, 350);
            }, 160);
        });
    });
})();
