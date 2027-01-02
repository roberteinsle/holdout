/**
 * Every page of the panels is loaded in full, and an app on the home screen has no browser bar that
 * shows it. When the next page takes longer than a moment, say so (partials/page-loading). The
 * Navigation API sees every way off the page: links, Livewire redirects and sign-out. Browsers
 * without it work as before, just without the hint.
 */
const SHOW_AFTER = 300;
const GIVE_UP_AFTER = 30000; // The page stayed after all, for example after "Stop".

const hint = document.getElementById('hd-page-loading');
let showTimer;
let hideTimer;

const hide = () => {
    clearTimeout(showTimer);
    clearTimeout(hideTimer);
    hint.hidden = true;
};

/** A download does not leave the page. Links whose server answer is a file carry data-download. */
const isDownload = (event) =>
    event.downloadRequest != null || [...document.querySelectorAll('a[data-download]')].some((link) => link.href === event.destination.url);

window.navigation?.addEventListener('navigate', (event) => {
    if (event.destination.sameDocument || event.hashChange || isDownload(event) || new URL(event.destination.url).origin !== location.origin) {
        return;
    }

    hide();
    showTimer = setTimeout(() => (hint.hidden = false), SHOW_AFTER);
    hideTimer = setTimeout(hide, GIVE_UP_AFTER);
});

// Staying on the page after the browser's question about unsaved entries.
window.navigation?.addEventListener('navigateerror', hide);

// Coming back with the back button can restore the page as it was left.
window.addEventListener('pageshow', hide);
