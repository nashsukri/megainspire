/**
 * v-reveal: fades content in as it enters the viewport.
 * - Progressive: content stays visible if JS/IntersectionObserver is unavailable.
 * - Respects prefers-reduced-motion (CSS disables the transition).
 * - SSR-safe: getSSRProps returns nothing, so server HTML is fully visible.
 * Usage: v-reveal or v-reveal="150" (delay in ms).
 */
let observer;

function getObserver() {
    if (observer || typeof window === 'undefined' || !('IntersectionObserver' in window)) return observer;
    observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );
    return observer;
}

export const reveal = {
    mounted(el, binding) {
        const io = getObserver();
        if (!io) return;
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
        // Skip elements already in view on first paint (avoids flashing the hero).
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.9) return;
        if (binding.value) el.style.setProperty('--reveal-delay', `${binding.value}ms`);
        el.classList.add('reveal-ready');
        io.observe(el);
    },
    unmounted(el) {
        observer?.unobserve(el);
    },
    getSSRProps() {
        return {};
    },
};
