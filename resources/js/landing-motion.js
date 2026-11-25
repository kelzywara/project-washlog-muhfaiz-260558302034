import { animate } from 'motion/mini';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

const reducedMotionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

const prepareLandingExperience = () => {
    const root = document.documentElement;
    const splitInstances = [];
    const motionObservers = [];
    const motionAnimations = [];
    const revealedHeadings = new WeakSet();
    const lenis = new Lenis({
        anchors: false,
        autoRaf: false,
        lerp: 0.12,
        stopInertiaOnNavigate: true,
    });
    const updateScrollTriggers = () => ScrollTrigger.update();
    const updateLenis = (time) => lenis.raf(time * 1000);
    const previousScrollRestoration = history.scrollRestoration;
    let layoutRefreshFrame = 0;
    let animationContext = null;
    let isCleanedUp = false;

    const scrollToHash = (hash, immediate = false) => {
        if (!hash || hash === '#') {
            lenis.scrollTo(0, { immediate });

            return;
        }

        let target;

        try {
            target = document.getElementById(decodeURIComponent(hash.slice(1)));
        } catch {
            return;
        }

        if (!target) {
            return;
        }

        lenis.scrollTo(target, { immediate });
        target.focus({ preventScroll: true });
    };

    const handleLandingAnchorClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

        if (!link || link.target || link.hasAttribute('download')) {
            return;
        }

        const destination = new URL(link.href, window.location.href);
        const current = new URL(window.location.href);

        if (destination.origin !== current.origin || destination.pathname !== current.pathname || destination.search !== current.search || !destination.hash) {
            return;
        }

        let target;

        try {
            target = document.getElementById(decodeURIComponent(destination.hash.slice(1)));
        } catch {
            return;
        }

        if (!target?.matches('.landing-anchor-target')) {
            return;
        }

        event.preventDefault();
        history.replaceState({ ...(history.state ?? {}), washlogScrollY: window.scrollY }, '', current.href);
        history.pushState({ ...(history.state ?? {}), washlogAnchorNavigation: true }, '', `${destination.pathname}${destination.search}${destination.hash}`);
        scrollToHash(destination.hash);
    };

    const handlePopState = (event) => {
        if (window.location.hash) {
            scrollToHash(window.location.hash);

            return;
        }

        if (Number.isFinite(event.state?.washlogScrollY)) {
            lenis.scrollTo(event.state.washlogScrollY);

            return;
        }

        lenis.scrollTo(0);
    };

    const layoutObserver = new ResizeObserver(() => {
        cancelAnimationFrame(layoutRefreshFrame);
        layoutRefreshFrame = requestAnimationFrame(() => ScrollTrigger.refresh());
    });

    const cleanup = () => {
        if (isCleanedUp) {
            return;
        }

        isCleanedUp = true;
        motionObservers.forEach((stopObserving) => stopObserving());
        motionAnimations.forEach((animation) => animation.stop());
        animationContext?.revert();
        splitInstances.forEach((splitInstance) => splitInstance.revert());
        layoutObserver.disconnect();
        cancelAnimationFrame(layoutRefreshFrame);
        document.removeEventListener('click', handleLandingAnchorClick);
        window.removeEventListener('popstate', handlePopState);
        history.scrollRestoration = previousScrollRestoration;
        lenis.off('scroll', updateScrollTriggers);
        gsap.ticker.remove(updateLenis);
        gsap.ticker.lagSmoothing(500, 33);
        lenis.destroy();
        root.classList.remove('landing-lenis-active');

        document.querySelectorAll('.landing-page [data-motion-ready]').forEach((element) => {
            element.removeAttribute('data-motion-ready');
            element.removeAttribute('data-motion-revealed');
            element.style.removeProperty('opacity');
            element.style.removeProperty('transform');
        });
    };

    try {
        gsap.registerPlugin(ScrollTrigger, SplitText);

        lenis.on('scroll', updateScrollTriggers);
        gsap.ticker.add(updateLenis);
        gsap.ticker.lagSmoothing(0);
        root.classList.add('landing-lenis-active');
        history.scrollRestoration = 'manual';
        document.addEventListener('click', handleLandingAnchorClick);
        window.addEventListener('popstate', handlePopState);
        layoutObserver.observe(document.body);

        animationContext = gsap.context(() => {
            document.querySelectorAll('.landing-page .landing-word-heading h2').forEach((heading) => {
                const splitInstance = SplitText.create(heading, {
                    aria: 'auto',
                    autoSplit: true,
                    linesClass: 'landing-title-line++',
                    onSplit: (splitText) => {
                        if (revealedHeadings.has(heading)) {
                            gsap.set(splitText.words, { autoAlpha: 1, y: 0 });

                            return;
                        }

                        return gsap.from(splitText.words, {
                            autoAlpha: 0,
                            duration: 0.55,
                            ease: 'power3.out',
                            onStart: () => revealedHeadings.add(heading),
                            stagger: 0.055,
                            y: 20,
                            scrollTrigger: {
                                once: true,
                                start: 'top 85%',
                                trigger: heading,
                            },
                        });
                    },
                    type: 'lines,words',
                });

                splitInstances.push(splitInstance);
            });
        }, document.body);

        const motionGroups = Array.from(document.querySelectorAll('.landing-page [data-motion-group]'))
            .map((group) => ({
                group,
                items: Array.from(group.querySelectorAll('[data-motion-item]')),
            }))
            .filter(({ items }) => items.length > 0);

        if (motionGroups.length > 0) {
            const motionObserver = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting || entry.target.hasAttribute('data-motion-revealed')) {
                        return;
                    }

                    const motionGroup = motionGroups.find(({ group }) => group === entry.target);

                    if (!motionGroup) {
                        return;
                    }

                    entry.target.setAttribute('data-motion-revealed', 'true');
                    motionObserver.unobserve(entry.target);

                    motionGroup.items.forEach((item, index) => {
                        const animation = animate(item, {
                            opacity: [0, 1],
                            y: [18, 0],
                        }, {
                            delay: index * 0.065,
                            duration: 0.52,
                            ease: [0.22, 1, 0.36, 1],
                        });

                        motionAnimations.push(animation);
                    });
                });
            }, { threshold: 0.16 });

            motionObservers.push(() => motionObserver.disconnect());

            motionGroups.forEach(({ group, items }) => {
                items.forEach((item) => item.setAttribute('data-motion-ready', 'true'));
                motionObserver.observe(group);
            });
        }

        ScrollTrigger.refresh();

        if (window.location.hash) {
            requestAnimationFrame(() => scrollToHash(window.location.hash, true));
        }

        return cleanup;
    } catch (error) {
        cleanup();
        console.error('Animasi landing Washlog gagal dimuat; konten tetap ditampilkan.', error);

        return () => {};
    }
};

export const initializeLandingMotion = () => {
    let isDisposed = false;
    let setupGeneration = 0;
    let cleanupExperience = () => {};

    const startExperience = async () => {
        const generation = ++setupGeneration;

        if (isDisposed || reducedMotionPreference.matches) {
            return;
        }

        try {
            await document.fonts?.ready;

            if (isDisposed || generation !== setupGeneration || reducedMotionPreference.matches) {
                return;
            }

            cleanupExperience = prepareLandingExperience();
        } catch (error) {
            console.error('Animasi landing Washlog gagal disiapkan; konten tetap ditampilkan.', error);
        }
    };

    const handleMotionPreferenceChange = (event) => {
        setupGeneration += 1;
        cleanupExperience();
        cleanupExperience = () => {};

        if (!event.matches) {
            startExperience();
        }
    };

    reducedMotionPreference.addEventListener('change', handleMotionPreferenceChange);
    startExperience();

    return () => {
        isDisposed = true;
        setupGeneration += 1;
        reducedMotionPreference.removeEventListener('change', handleMotionPreferenceChange);
        cleanupExperience();
    };
};
