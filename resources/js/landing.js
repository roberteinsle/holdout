// Motion on the landing page: sections rise into view, the tagline lights up word by word.
if ('IntersectionObserver' in window) {
    document.documentElement.classList.add('motion');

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
