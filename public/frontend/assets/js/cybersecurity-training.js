(() => {
    const page = document.querySelector('.fe-training-sales');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!page || reducedMotion.matches || !window.IntersectionObserver || !Element.prototype.animate) return;

    const entrances = [
        '.fe-pb-heading',
        '.fe-pb-facts > div',
        '.fe-pb-cards > li',
        '.fe-pb-prose',
        '.fe-pb-split:not(.is-top):not(.fe-pb-form-split) > .fe-pb-media',
        '.fe-pb.has-photo > .container',
    ].join(', ');

    const observer = new IntersectionObserver(entries => {
        for (const [index, entry] of entries.entries()) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            if (reducedMotion.matches) continue;

            entry.target.animate([
                { opacity: .75, translate: '0 15px' },
                { opacity: 1, translate: '0 0' },
            ], {
                duration: 520,
                delay: Math.min(index, 3) * 45,
                easing: 'cubic-bezier(.2,.7,.2,1)',
                fill: 'backwards',
            });
        }
    }, { threshold: 0.12 });

    for (const element of page.querySelectorAll(entrances)) {
        if (!element.closest('.fe-pb-header') && element.getBoundingClientRect().top >= window.innerHeight) {
            observer.observe(element);
        }
    }
})();
