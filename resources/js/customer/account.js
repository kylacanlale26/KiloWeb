(() => {
    const page = document.querySelector('.customer-account-content[data-profile-name]');
    if (!page) return;

    const profileForm = document.getElementById('profile-form');
    const profileFields = document.getElementById('profile-fields');
    const editButton = document.getElementById('edit-profile-button');
    const profileActions = document.getElementById('profile-form-actions');
    const feedback = document.getElementById('account-feedback');
    let retryForm = null;

    const accountTabs = [...document.querySelectorAll('[data-account-tab]')];
    const accountPanels = [...document.querySelectorAll('[data-account-panel]')];
    const accountInformation = document.querySelector('[data-account-information]');
    const activateAccountTab = (name, moveFocus = false) => {
        accountTabs.forEach((tab) => {
            const active = tab.dataset.accountTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            if (active && moveFocus) tab.focus();
        });
        accountPanels.forEach((panel) => { panel.hidden = panel.dataset.accountPanel !== name; });
        if (accountInformation) accountInformation.hidden = name === 'rewards';
    };

    accountTabs.forEach((tab) => tab.addEventListener('click', () => activateAccountTab(tab.dataset.accountTab)));
    accountTabs.forEach((tab) => tab.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const currentIndex = accountTabs.indexOf(tab);
        const nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? accountTabs.length - 1 : (currentIndex + (event.key === 'ArrowRight' ? 1 : accountTabs.length - 1)) % accountTabs.length;
        activateAccountTab(accountTabs[nextIndex].dataset.accountTab, true);
    }));

    if (document.querySelector('#password-form .account-validation-summary, #password-form .account-field-error:not(:empty)')) {
        activateAccountTab('security');
    } else {
        const selected = accountTabs.find((tab) => tab.getAttribute('aria-selected') === 'true');
        if (selected) activateAccountTab(selected.dataset.accountTab);
    }

    const showNotice = (message, type = 'success', retry = false) => {
        feedback.replaceChildren();
        feedback.className = `account-notice account-notice--${type}`;
        const text = document.createElement('span');
        text.textContent = message;
        feedback.append(text);
        if (retry) {
            const actions = document.createElement('div');
            actions.className = 'account-notice__actions';
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Retry';
            button.addEventListener('click', () => retryForm?.requestSubmit());
            actions.append(button);
            feedback.append(actions);
        }
        feedback.hidden = false;
        feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const clearNotice = () => {
        feedback.hidden = true;
        feedback.replaceChildren();
    };

    const setFieldError = (name, message = '') => {
        const target = document.getElementById(`${name.replaceAll('.', '-')}-error`);
        if (target) target.textContent = message;
    };

    const clearFieldErrors = (form) => {
        form.querySelectorAll('.account-field-error').forEach((element) => { element.textContent = ''; });
        form.querySelector('.account-validation-summary')?.remove();
    };

    const setProfileEditing = (editing) => {
        profileFields.disabled = !editing;
        editButton.hidden = editing;
        profileActions.hidden = !editing;
        if (editing) document.getElementById('profile-name').focus();
    };

    const restoreSavedProfile = () => {
        document.getElementById('profile-name').value = page.dataset.profileName || '';
        document.getElementById('profile-phone').value = page.dataset.profilePhone || '';
        document.getElementById('profile-address').value = page.dataset.profileAddress || '';
    };

    editButton?.addEventListener('click', () => {
        clearNotice();
        clearFieldErrors(profileForm);
        setProfileEditing(true);
    });

    document.getElementById('cancel-profile-edit')?.addEventListener('click', () => {
        restoreSavedProfile();
        clearFieldErrors(profileForm);
        clearNotice();
        setProfileEditing(false);
    });

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Hide' : 'Show';
            button.setAttribute('aria-label', `${reveal ? 'Hide' : 'Show'} ${input.labels?.[0]?.textContent.toLowerCase() || 'password'}`);
        });
    });

    const submitAccountForm = async (form) => {
        retryForm = form;
        clearNotice();
        clearFieldErrors(form);
        const submitButton = form.querySelector('button[type="submit"]');
        const originalLabel = submitButton?.textContent;
        if (submitButton) { submitButton.disabled = true; submitButton.textContent = 'Saving…'; }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (response.status === 401 || response.status === 419) {
                showNotice('Your session has expired. Please sign in again.', 'error');
                window.setTimeout(() => window.location.assign('/'), 1800);
                return;
            }

            let result = {};
            try { result = await response.json(); } catch { /* An HTML server error is handled below. */ }

            if (response.status === 422 && result.errors) {
                Object.entries(result.errors).forEach(([name, errors]) => setFieldError(name, errors[0] || ''));
                showNotice(result.message || 'Please correct the highlighted fields.', 'error');
                return;
            }

            if (!response.ok) {
                showNotice('Unable to save your changes. Check your connection and try again.', 'error', true);
                return;
            }

            if (form === profileForm && result.profile) {
                const { name, phone, address } = result.profile;
                page.dataset.profileName = name || '';
                page.dataset.profilePhone = phone || '';
                page.dataset.profileAddress = address || '';
                document.querySelector('.account-profile-identity h2').textContent = name || '';
                setProfileEditing(false);
            }
            if (form.id === 'password-form') form.reset();
            showNotice(result.message || 'Your changes have been saved.', 'success');
        } catch {
            showNotice('Unable to connect. Check your internet connection and try again.', 'error', true);
        } finally {
            if (submitButton) { submitButton.disabled = false; submitButton.textContent = originalLabel; }
        }
    };

    document.querySelectorAll('[data-account-request]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (form.id === 'password-form') {
                const password = document.getElementById('password').value;
                const confirmation = document.getElementById('password_confirmation').value;
                if (password && !/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(password)) {
                    setFieldError('password', 'Use at least 8 characters, including letters and numbers.');
                    document.getElementById('password').focus();
                    return;
                }
                if (password !== confirmation) {
                    setFieldError('password_confirmation', 'The new password confirmation does not match.');
                    document.getElementById('password_confirmation').focus();
                    return;
                }
            }
            submitAccountForm(form);
        });
    });

    if (profileFields && !profileFields.disabled) setProfileEditing(true);
})();
