// Landing page: navigation (solid once scrolled, marks the section in view, menu closes after a choice) and
// motion (sections rise into view, the tagline lights up word by word).
const menu = document.getElementById('menu');
menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => menu.hidePopover()));

if ('IntersectionObserver' in window) {
    document.documentElement.classList.add('motion');

    const header = document.querySelector('.site-header');
    new IntersectionObserver(([top]) => header.classList.toggle('is-solid', !top.isIntersecting)).observe(document.querySelector('[data-top]'));

    const current = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            const link = header.querySelector(`a[href="#${entry.target.id}"]`);
            entry.isIntersecting ? link?.setAttribute('aria-current', 'true') : link?.removeAttribute('aria-current');
        }
    }, { rootMargin: '-50% 0px -50% 0px' });
    document.querySelectorAll('main section[id]').forEach((section) => current.observe(section));

    const show = (rootMargin) => new IntersectionObserver((entries, observer) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        }
    }, { rootMargin });

    const sections = show('0px 0px -10% 0px');
    document.querySelectorAll('[data-reveal]').forEach((element) => sections.observe(element));

    const words = show('0px 0px -35% 0px');
    document.querySelectorAll('[data-word]').forEach((word, index) => {
        word.style.transitionDelay = `${index * 60}ms`;
        words.observe(word);
    });
}
