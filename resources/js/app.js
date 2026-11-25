import initializeWashlogAlerts from './sweet-alert.js';

initializeWashlogAlerts();

const sessionChangeChannel = typeof BroadcastChannel === 'function'
    ? new BroadcastChannel('washlog-session-change')
    : null;
let pageSessionIsStale = false;
let sessionExpiryBanner = null;

const showSessionExpiryBanner = () => {
    if (sessionExpiryBanner?.isConnected) {
        return;
    }

    const banner = document.createElement('section');
    banner.className = 'fixed inset-x-4 top-4 z-[100] mx-auto flex max-w-2xl items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-white p-4 text-slate-900 shadow-xl';
    banner.setAttribute('role', 'alert');

    const message = document.createElement('p');
    message.className = 'text-sm leading-6';
    message.textContent = 'Sesi halaman ini sudah tidak berlaku. Muat ulang untuk melanjutkan dengan akun yang sedang aktif. Data yang belum disimpan mungkin perlu diisi kembali.';

    const actions = document.createElement('div');
    actions.className = 'flex shrink-0 items-center gap-2';

    const reloadButton = document.createElement('button');
    reloadButton.type = 'button';
    reloadButton.className = 'rounded-xl bg-wash-navy px-3 py-2 text-sm font-semibold text-white transition hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue';
    reloadButton.textContent = 'Muat Ulang';
    reloadButton.addEventListener('click', () => window.location.reload());

    const dismissButton = document.createElement('button');
    dismissButton.type = 'button';
    dismissButton.className = 'rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue';
    dismissButton.textContent = 'Batal';
    dismissButton.addEventListener('click', () => banner.remove());

    actions.append(reloadButton, dismissButton);
    banner.append(message, actions);
    document.body.prepend(banner);
    sessionExpiryBanner = banner;
};

const markPageSessionStale = () => {
    pageSessionIsStale = true;

    const message = 'Sesi halaman ini sudah tidak berlaku. Muat ulang untuk melanjutkan dengan akun yang sedang aktif. Data yang belum disimpan mungkin perlu diisi kembali.';

    if (typeof window.WashlogAlerts?.confirm !== 'function') {
        showSessionExpiryBanner();

        return;
    }

    window.WashlogAlerts.confirm({
        title: 'Sesi halaman sudah tidak berlaku',
        text: message,
        confirmButtonText: 'Muat Ulang',
        cancelButtonText: 'Batal',
    }).then((shouldReload) => {
        if (shouldReload) {
            window.location.reload();

            return;
        }

        showSessionExpiryBanner();
    });
};

if (sessionChangeChannel) {
    sessionChangeChannel.addEventListener('message', (event) => {
        if (document.body.hasAttribute('data-session-protected') && event.data?.type === 'session-changed') {
            markPageSessionStale();
        }
    });

    window.addEventListener('washlog-session-changed', () => {
        sessionChangeChannel.postMessage({ type: 'session-changed' });
    });
}

document.addEventListener('livewire:init', () => {
    if (typeof window.Livewire?.interceptRequest !== 'function') {
        return;
    }

    window.Livewire.interceptRequest(({ request, onError }) => {
        if (pageSessionIsStale) {
            request.cancel();
            showSessionExpiryBanner();

            return;
        }

        onError(({ response, preventDefault }) => {
            if (response.status !== 419) {
                return;
            }

            preventDefault();
            markPageSessionStale();
        });
    });
});

document.querySelectorAll('[data-hero-image]').forEach((image) => {
    image.addEventListener('error', () => {
        image.hidden = true;

        const fallback = image.parentElement?.querySelector('[data-hero-fallback]');

        fallback?.classList.remove('hidden');
    }, { once: true });
});

const landingRevealTargets = document.querySelectorAll('.landing-page [data-scroll-reveal]');
const supportsLandingReveal = 'IntersectionObserver' in window
    && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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

    if (!document.body.classList.contains('landing-page') || root.dataset.landingMotionState) {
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
}

startLandingMotion();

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

