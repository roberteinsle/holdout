/**
 * Guest pages: a form is sent once, also when its button is tapped twice. A second
 * send would, for example, make the link in the first email invalid.
 * The button keeps the focus (aria-disabled instead of disabled) and says what happens.
 */
const RELEASE_AFTER = 15000; // In case the server never answers and the page stays.

const release = (form) => {
    const button = form.querySelector('button[type="submit"]');

    delete form.dataset.sending;

    if (button?.dataset.label) {
        button.textContent = button.dataset.label;
        button.removeAttribute('aria-disabled');
    }
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset.sending) {
        event.preventDefault();
        return;
    }

    form.dataset.sending = '1';

    const button = form.querySelector('button[type="submit"]');

    if (button?.dataset.busy) {
        button.dataset.label = button.textContent.trim();
        button.textContent = button.dataset.busy;
        button.setAttribute('aria-disabled', 'true');
    }

    setTimeout(() => release(form), RELEASE_AFTER);
});

// Coming back with the back button can restore the page as it was left.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[data-sending]').forEach(release);
    }
});
