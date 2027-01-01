/**
 * Filament warns about unsaved changes with "beforeunload". Safari on the iPhone never shows that
 * warning, so links and the sign-out button ask in a dialog of our own (partials/unsaved-changes),
 * in every browser. Whether something is unsaved is still Filament's decision.
 */
const dialog = document.getElementById('hd-unsaved-changes');
let leaving = false;

// Already answered in the dialog: do not let the browser ask again.
window.addEventListener('beforeunload', (event) => {
    if (leaving) {
        event.stopImmediatePropagation();
    }
}, { capture: true });

/** Ask Filament's own beforeunload handlers without leaving the page. */
const hasUnsavedChanges = () => !window.dispatchEvent(new Event('beforeunload', { cancelable: true }));

const ask = (leave) => {
    dialog.returnValue = '';
    dialog.onclose = () => {
        if (dialog.returnValue === 'leave') {
            leaving = true;
            leave();
            // A download does not leave the page; warn again next time.
            setTimeout(() => (leaving = false), 2000);
        }
    };
    dialog.showModal();
};

document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');

    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const samePage = link.hash && link.href.split('#')[0] === location.href.split('#')[0];

    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || !link.protocol.startsWith('http') || samePage || !hasUnsavedChanges()) {
        return;
    }

    event.preventDefault();
    ask(() => (location.href = link.href));
});

// Forms that leave the page (sign out); Livewire's forms have no action.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented || form.method === 'dialog' || !form.hasAttribute('action') || !hasUnsavedChanges()) {
        return;
    }

    event.preventDefault();
    ask(() => form.submit());
});
