import { Passkeys, ServerError } from '@laravel/passkeys';

const confirmRoutes = { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' };

/**
 * Small wrapper used by the login page and the Security page.
 * Errors keep their `name` (UserCancelledError, PasskeyExistsError, ...) so
 * the page can show a translated message.
 */
window.holdoutPasskeys = {
    isSupported: () => Passkeys.isSupported(),

    async login() {
        // Stop the pending autofill request first, or both ceremonies race for the same session options.
        Passkeys.cancel();
        const response = await Passkeys.verify({ remember: true });
        window.location.href = response.redirect ?? '/';
    },

    async autofill() {
        if (!(await Passkeys.isAutofillSupported())) {
            return;
        }

        const response = await Passkeys.autofill({ remember: true });

        if (response) {
            window.location.href = response.redirect ?? '/';
        }
    },

    /** Confirm the signed-in user with one of their passkeys (marks the sign-in as recent). */
    async confirm() {
        return await Passkeys.verify({ routes: confirmRoutes });
    },

    /**
     * Adding a passkey needs a recent sign-in (HTTP 423 otherwise).
     * Users who already have a passkey can confirm with it and continue.
     */
    async register(name) {
        try {
            return await Passkeys.register({ name });
        } catch (error) {
            if (!(error instanceof ServerError) || error.status !== 423) {
                throw error;
            }

            try {
                await Passkeys.verify({ routes: confirmRoutes });
            } catch {
                throw Object.assign(new Error('Recent sign-in required'), { name: 'ReauthRequired' });
            }

            return await Passkeys.register({ name });
        }
    },
};

/** While the device asks for the fingerprint or PIN and the next page loads: locked, and the button says so (data-busy). */
const setBusy = (button, busy) => {
    button.dataset.label ??= button.textContent.trim();
    button.textContent = busy ? button.dataset.busy : button.dataset.label;
    button.disabled = busy;
};

// Coming back with the back button can restore the page as it was left.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('[data-passkey-confirm][data-label], [data-passkey-login][data-label]').forEach((button) => setBusy(button, false));
    }
});

// Admin area: confirm with a passkey, then go on to the page that was asked for.
document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-passkey-confirm]');

    if (!button) {
        return;
    }

    if (!Passkeys.isSupported()) {
        button.hidden = true;
        document.querySelector('[data-passkey-unsupported]').hidden = false;
        return;
    }

    const error = document.querySelector('[data-passkey-error]');

    button.addEventListener('click', async () => {
        error.hidden = true;
        setBusy(button, true);

        try {
            const response = await window.holdoutPasskeys.confirm();
            window.location.href = response.redirect ?? '/verwaltung';
        } catch (e) {
            error.hidden = e.name === 'UserCancelledError';
            setBusy(button, false);
        }
    });
});

// The guest pages mark their passkey button with data-passkey-login.
document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-passkey-login]');

    if (!button) {
        return;
    }

    const error = document.querySelector('[data-passkey-error]');

    if (!Passkeys.isSupported()) {
        button.hidden = true;
        return;
    }

    button.addEventListener('click', async () => {
        error.hidden = true;
        setBusy(button, true);

        try {
            await window.holdoutPasskeys.login();
        } catch (e) {
            if (e.name !== 'UserCancelledError') {
                error.hidden = false;
            }
            setBusy(button, false);
        }
    });

    window.holdoutPasskeys.autofill().catch(() => {});
});
