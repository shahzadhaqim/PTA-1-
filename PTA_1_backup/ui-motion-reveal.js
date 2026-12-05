(() => {
    // Delegation also covers buttons rendered later by JavaScript.
    const neonTimers = new WeakMap();
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest('button');
        if (!button || button.disabled) return;

        clearTimeout(neonTimers.get(button));
        button.classList.remove('pta-neon-press');
        void button.offsetWidth; // Restart the glow when the same button is pressed again.
        button.classList.add('pta-neon-press');
        neonTimers.set(button, setTimeout(() => button.classList.remove('pta-neon-press'), 520));
    });

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const smallScreen = window.matchMedia('(max-width: 640px)').matches;
    if (reduceMotion || smallScreen || !('IntersectionObserver' in window)) return;

    const revealSelector = [
        '.dashboard-wrap .dashboard-header',
        '.dashboard-wrap .card-grid > .dash-card',
        '.app > .main > .content > .section',
        '.app > .main > .content > .welcome-banner',
        '.app > .main > .content > .stats-grid',
        '.app > .main > .content > .main-container',
        '.main-container > .content > .content-header',
        '.main-container > .content > .welcome-card',
        '.main-container > .content > .stats-grid > .stat-card',
        '.main-container > .content > .profile-section',
        '.main-container > .content > .form-card',
        '.main-container > .content > .ojt-shared-card',
        '.main-container > .content > .filter-card',
        '.main-container > .content > .directory-toolbar',
        '.main-container > .content .ojt-upload-card',
        '.app > .main > .content .alumni-grid > .alumni-card',
        '.app > .main > .content .ojt-grid > .ojt-card'
    ].join(',');

    let sequence = 0;
    const observed = new WeakSet();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const element = entry.target;
            observer.unobserve(element);
            element.classList.remove('motion-reveal-pending');
            element.classList.add('motion-revealed');
            element.style.removeProperty('--reveal-delay');
        });
    }, { root: null, rootMargin: '0px 0px -6% 0px', threshold: 0.08 });

    const observeRevealItems = (root) => {
        if (!(root instanceof Element || root instanceof Document)) return;
        const items = [];
        if (root instanceof Element && root.matches(revealSelector)) items.push(root);
        items.push(...root.querySelectorAll(revealSelector));

        items.forEach((element) => {
            if (observed.has(element) || element.classList.contains('motion-revealed')) return;
            observed.add(element);
            element.classList.add('motion-reveal');
            element.style.setProperty('--reveal-delay', `${Math.min(sequence % 6, 5) * 55}ms`);
            sequence += 1;

            // Keep initially visible content in place; only defer off-screen elements.
            const bounds = element.getBoundingClientRect();
            const inInitialViewport = bounds.top < window.innerHeight * 0.92 && bounds.bottom > 0;
            if (inInitialViewport) {
                element.classList.add('motion-reveal-pending');
                requestAnimationFrame(() => {
                    element.classList.remove('motion-reveal-pending');
                    element.classList.add('motion-revealed');
                    element.style.removeProperty('--reveal-delay');
                });
            } else {
                element.classList.add('motion-reveal-pending');
                observer.observe(element);
            }
        });
    };

    observeRevealItems(document);

    // Lecturer directory cards arrive asynchronously; observe them as they are rendered.
    const contentRoot = document.querySelector('.app > .main > .content');
    if (contentRoot) {
        const mutations = new MutationObserver((records) => {
            records.forEach((record) => record.addedNodes.forEach((node) => {
                if (node instanceof Element) observeRevealItems(node);
            }));
        });
        mutations.observe(contentRoot, { childList: true, subtree: true });
    }
})();
