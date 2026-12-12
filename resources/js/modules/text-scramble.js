/**
 * PartKu Text Scramble Engine
 * Kinetic telemetry & hover text decode effect with reduced-motion fallback.
 */

const SCRAMBLE_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789/#*-+';

export function scrambleElement(el, options = {}) {
    if (!el) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const targetText = el.dataset.scrambleText || el.textContent.trim();
    if (!targetText) return;

    if (!el.dataset.scrambleText) {
        el.dataset.scrambleText = targetText;
    }

    if (reduced) {
        el.textContent = targetText;
        return;
    }

    const duration = options.duration || 650;
    const startTime = performance.now();

    if (el._scrambleRaf) {
        cancelAnimationFrame(el._scrambleRaf);
    }

    const frame = (now) => {
        const elapsed = now - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const revealCount = Math.floor(progress * targetText.length);

        let output = '';
        for (let i = 0; i < targetText.length; i++) {
            const char = targetText[i];
            if (char === ' ' || char === '\n') {
                output += char;
            } else if (i < revealCount) {
                output += char;
            } else {
                output += SCRAMBLE_CHARS[Math.floor(Math.random() * SCRAMBLE_CHARS.length)];
            }
        }

        el.textContent = output;

        if (progress < 1) {
            el._scrambleRaf = requestAnimationFrame(frame);
        } else {
            el.textContent = targetText;
            el._scrambleRaf = null;
        }
    };

    el._scrambleRaf = requestAnimationFrame(frame);
}

export function initTextScramble() {
    const autoElements = document.querySelectorAll('[data-scramble]');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        scrambleElement(entry.target, {
                            duration: Number(entry.target.dataset.scrambleDuration || 700),
                        });
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.25 }
        );
        autoElements.forEach((el) => observer.observe(el));
    } else {
        autoElements.forEach((el) => scrambleElement(el));
    }

    document.querySelectorAll('.scramble-hover').forEach((el) => {
        el.addEventListener('mouseenter', () => scrambleElement(el, { duration: 420 }));
    });
}
