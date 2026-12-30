import { useEffect } from 'react';

/**
 * Reveals `[data-reveal]` elements as they enter the viewport.
 *
 * The layout persists across Inertia visits, so a URL-keyed effect misses
 * same-URL remounts (e.g. `preserveState={false}` visits): fresh DOM nodes
 * would never be observed and stay at `opacity: 0`. A MutationObserver
 * re-scans for unrevealed elements whenever the DOM changes instead.
 */
export function useReveal(): void {
    useEffect(() => {
        const revealAll = (): void => {
            document.querySelectorAll<HTMLElement>('[data-reveal]').forEach((el) => el.classList.add('is-visible'));
        };

        if (typeof IntersectionObserver === 'undefined') {
            revealAll();
            const fallbackMutations = new MutationObserver(revealAll);
            fallbackMutations.observe(document.body, { childList: true, subtree: true });

            return () => fallbackMutations.disconnect();
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12 },
        );

        const observeUnrevealed = (): void => {
            document
                .querySelectorAll<HTMLElement>('[data-reveal]:not(.is-visible)')
                .forEach((el) => observer.observe(el));
        };

        observeUnrevealed();

        const mutations = new MutationObserver(observeUnrevealed);
        mutations.observe(document.body, { childList: true, subtree: true });

        return () => {
            mutations.disconnect();
            observer.disconnect();
        };
    }, []);
}
