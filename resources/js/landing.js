document.querySelectorAll('[data-hero-image]').forEach((image) => {
    image.addEventListener('error', () => {
        image.hidden = true;

        const fallback = image.parentElement?.querySelector('[data-hero-fallback]');

        fallback?.classList.remove('hidden');
    }, { once: true });
});

const landingRevealTargets = document.querySelectorAll('.landing-page [data-scroll-reveal]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const desktopLandingMotion = window.matchMedia('(min-width: 768px) and (prefers-reduced-motion: no-preference)');
const supportsLandingReveal = 'IntersectionObserver' in window
    && !reducedMotion.matches;

if (supportsLandingReveal && landingRevealTargets.length > 0) {
    const landingRevealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12 });

    landingRevealTargets.forEach((target) => {
        target.dataset.revealReady = 'true';
        landingRevealObserver.observe(target);
    });
}

let landingMotionCleanup = null;
let landingMotionGeneration = 0;

const stopLandingMotion = () => {
    landingMotionGeneration += 1;
    landingMotionCleanup?.();
    landingMotionCleanup = null;
    delete document.documentElement.dataset.landingMotionState;
};

const startLandingMotion = async () => {
    const root = document.documentElement;
    const generation = ++landingMotionGeneration;

    if (!document.body.classList.contains('landing-page') || root.dataset.landingMotionState || !desktopLandingMotion.matches) {
        return;
    }

    root.dataset.landingMotionState = `loading-${generation}`;

    try {
        const { initializeLandingMotion } = await import('./landing-motion.js');

        if (generation !== landingMotionGeneration || !document.body.classList.contains('landing-page')) {
            if (root.dataset.landingMotionState === `loading-${generation}`) {
                delete root.dataset.landingMotionState;
            }

            return;
        }

        landingMotionCleanup = initializeLandingMotion();
        root.dataset.landingMotionState = 'ready';
    } catch (error) {
        if (root.dataset.landingMotionState === `loading-${generation}`) {
            delete root.dataset.landingMotionState;
        }
        console.error('Animasi tambahan landing Washlog tidak tersedia; konten tetap ditampilkan.', error);
    }
};

if (document.body.classList.contains('landing-page') && !document.documentElement.dataset.landingMotionLifecycleBound) {
    document.documentElement.dataset.landingMotionLifecycleBound = 'true';
    document.addEventListener('livewire:navigate', stopLandingMotion);
    document.addEventListener('livewire:navigated', startLandingMotion);
    window.addEventListener('pagehide', stopLandingMotion);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            startLandingMotion();
        }
    });
    desktopLandingMotion.addEventListener('change', (event) => {
        if (event.matches) {
            startLandingMotion();
        } else {
            stopLandingMotion();
        }
    });
}

if (document.readyState === 'complete') {
    startLandingMotion();
} else {
    window.addEventListener('load', startLandingMotion, { once: true });
}

const setMenuExpanded = (menuButton, isExpanded) => {
    const menuPanelId = menuButton.getAttribute('aria-controls');
    const menuPanel = menuPanelId ? document.getElementById(menuPanelId) : null;

    if (!menuPanel) {
        return;
    }

    menuButton.setAttribute('aria-expanded', String(isExpanded));
    menuButton.setAttribute('aria-label', isExpanded ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    menuPanel.hidden = !isExpanded;
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const menuButton = event.target.closest('[data-menu-toggle]');

    if (menuButton) {
        const isExpanded = menuButton.getAttribute('aria-expanded') === 'true';

        setMenuExpanded(menuButton, !isExpanded);

        return;
    }

    const menuLink = event.target.closest('[data-menu-panel] a');

    if (!menuLink) {
        return;
    }

    const menuPanel = menuLink.closest('[data-menu-panel]');
    const linkedMenuButton = Array.from(document.querySelectorAll('[data-menu-toggle]'))
        .find((button) => button.getAttribute('aria-controls') === menuPanel?.id);

    if (linkedMenuButton) {
        setMenuExpanded(linkedMenuButton, false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    const expandedMenuButton = document.querySelector('[data-menu-toggle][aria-expanded="true"]');

    if (expandedMenuButton) {
        setMenuExpanded(expandedMenuButton, false);
        expandedMenuButton.focus();
    }
});

window.addEventListener('resize', () => {
    if (!window.matchMedia('(min-width: 768px)').matches) {
        return;
    }

    document.querySelectorAll('[data-menu-toggle][aria-expanded="true"]').forEach((menuButton) => {
        setMenuExpanded(menuButton, false);
    });
});
