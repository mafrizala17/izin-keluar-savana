import { animate } from 'motion';

/**
 * Jalankan animasi masuk yang halus (150-300 ms) dengan menghormati reduced motion.
 */
export function animateEntrance(selector = '[data-motion="enter"]') {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) {
        return;
    }

    const elements = document.querySelectorAll(selector);
    if (elements.length === 0) {
        return;
    }

    animate(
        elements,
        { opacity: [0, 1], y: [8, 0] },
        { duration: 0.22, ease: 'easeOut' }
    );
}

window.motionAnimate = animate;
window.animateEntrance = animateEntrance;

window.addEventListener('DOMContentLoaded', () => {
    animateEntrance();
});
