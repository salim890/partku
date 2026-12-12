/**
 * PartKu Motion & Animation Engine (Lando Norris-inspired kinetic web)
 * Integrates: Lenis, Vanta.js NET, GSAP + ScrollTrigger (matchMedia),
 * Rough Notation, Lottie, Motion One, and Text Scramble.
 */

import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { annotate } from 'rough-notation';
import lottie from 'lottie-web/build/player/lottie_light';
import { animate, inView, stagger } from 'motion';
import * as THREE from 'three';
import NET from 'vanta/dist/vanta.net.min';

gsap.registerPlugin(ScrollTrigger);
ScrollTrigger.config({ ignoreMobileResize: true });

function splitTextIntoWords(el) {
    if (!el || el.dataset.splitDone) return;
    const nodes = Array.from(el.childNodes);
    const fragment = document.createDocumentFragment();

    nodes.forEach((node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            const parts = node.textContent.split(/(\s+)/);
            parts.forEach((part) => {
                if (!part) return;
                if (/^\s+$/.test(part)) {
                    fragment.appendChild(document.createTextNode(part));
                } else {
                    const wordSpan = document.createElement('span');
                    wordSpan.className = 'split-word';
                    const innerSpan = document.createElement('span');
                    innerSpan.className = 'split-inner';
                    innerSpan.textContent = part;
                    wordSpan.appendChild(innerSpan);
                    fragment.appendChild(wordSpan);
                }
            });
        } else if (node.nodeType === Node.ELEMENT_NODE) {
            // Preserve inline highlights (like Rough Notation targets) cleanly
            if (node.tagName === 'BR') {
                fragment.appendChild(node.cloneNode());
            } else {
                const wordSpan = document.createElement('span');
                wordSpan.className = 'split-word';
                const innerSpan = document.createElement('span');
                innerSpan.className = 'split-inner';
                innerSpan.appendChild(node.cloneNode(true));
                wordSpan.appendChild(innerSpan);
                fragment.appendChild(wordSpan);
            }
        }
    });

    el.innerHTML = '';
    el.appendChild(fragment);
    el.dataset.splitDone = '1';
}

function initVantaHero(reducedMotion) {
    const el = document.getElementById('hero-vanta-bg');
    if (!el || reducedMotion) return null;

    try {
        const VantaTHREE = { ...THREE, VertexColors: true };
        window.THREE = VantaTHREE;

        return NET({
            el,
            THREE: VantaTHREE,
            mouseControls: true,
            touchControls: true,
            gyroControls: false,
            minHeight: 200.0,
            minWidth: 200.0,
            scale: 1.0,
            scaleMobile: 1.0,
            color: 0xff2e00,
            backgroundColor: 0x0b0c10,
            points: 11.0,
            maxDistance: 21.0,
            spacing: 16.0,
            showDots: true,
        });
    } catch (err) {
        console.warn('Vanta NET fallback activated:', err);
        return null;
    }
}

function initRoughAnnotations(reducedMotion) {
    const targets = document.querySelectorAll('[data-rough-notation]');
    if (!targets.length) return;

    const triggerAnnotation = (el) => {
        if (el.dataset.roughDone) return;
        el.dataset.roughDone = '1';

        const type = el.dataset.roughNotation || 'highlight';
        const color = el.dataset.roughColor || 'rgba(255, 46, 0, 0.35)';
        const annotation = annotate(el, {
            type,
            color,
            strokeWidth: type === 'underline' ? 3 : 2,
            padding: [2, 6],
            multiline: true,
            animate: !reducedMotion,
            animationDuration: 750,
        });
        annotation.show();
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        setTimeout(() => triggerAnnotation(entry.target), 350);
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.35 }
        );
        targets.forEach((el) => observer.observe(el));
    } else {
        targets.forEach(triggerAnnotation);
    }
}

function initLottieIllustration(reducedMotion) {
    const container = document.getElementById('partku-lottie-container');
    if (!container) return;

    try {
        const anim = lottie.loadAnimation({
            container,
            renderer: 'svg',
            loop: !reducedMotion,
            autoplay: !reducedMotion,
            path: '/lottie/partku-engineering.json',
        });
        anim.setSpeed(0.65);
    } catch (err) {
        console.warn('Lottie failed to initialize:', err);
    }
}

function initMotionOneEntrances(reducedMotion) {
    const grids = document.querySelectorAll('[data-motion-stagger]');
    if (!grids.length || reducedMotion) return;

    grids.forEach((grid) => {
        const items = grid.querySelectorAll('[data-motion-item]');
        if (!items.length) return;

        items.forEach((item) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(22px) scale(0.98)';
        });

        inView(
            grid,
            () => {
                animate(
                    items,
                    { opacity: [0, 1], transform: ['translateY(22px) scale(0.98)', 'translateY(0px) scale(1)'] },
                    { duration: 0.55, delay: stagger(0.055), easing: [0.22, 1, 0.36, 1] }
                );
            },
            { amount: 0.12 }
        );
    });
}

function initPinnedFeatureInteraction() {
    const steps = Array.from(document.querySelectorAll('.pinned-step-item'));
    const titleEl = document.getElementById('pinnedStageTitle');
    const descEl = document.getElementById('pinnedStageDesc');
    const badgeEl = document.getElementById('pinnedStageBadge');
    const metricEl = document.getElementById('pinnedStageMetric');
    if (!steps.length) return;

    const activateStep = (idx) => {
        steps.forEach((s, i) => s.classList.toggle('is-active', i === idx));
        const active = steps[idx];
        if (!active) return;
        if (titleEl) titleEl.textContent = active.dataset.title || '';
        if (descEl) descEl.textContent = active.dataset.desc || '';
        if (badgeEl) badgeEl.textContent = active.dataset.badge || '';
        if (metricEl) metricEl.textContent = active.dataset.metric || '';
    };

    steps.forEach((step, idx) => {
        step.addEventListener('click', () => activateStep(idx));
    });

    return activateStep;
}

export function initMotionEngine() {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Lenis Smooth Scroll
    let lenis = null;
    if (!reducedMotion) {
        lenis = new Lenis({
            duration: 1.15,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
        });
        window.PartKuLenis = lenis;

        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add((time) => {
            lenis.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);
    }

    // 2. Vanta.js NET Hero Background
    initVantaHero(reducedMotion);

    // 3. Rough Notation Brand Highlights
    initRoughAnnotations(reducedMotion);

    // 4. Lottie Slow Loop Illustration
    initLottieIllustration(reducedMotion);

    // 5. Motion One Staggered Card Entrances
    initMotionOneEntrances(reducedMotion);

    // 6. Pinned Feature Step State Helper
    const activatePinnedStep = initPinnedFeatureInteraction();

    // 7. GSAP ScrollTrigger + MatchMedia (Desktop vs Mobile vs Reduced Motion)
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        // Split Text Reveals
        document.querySelectorAll('.split-reveal').forEach((el) => {
            splitTextIntoWords(el);
            const inners = el.querySelectorAll('.split-inner');
            gsap.fromTo(
                inners,
                { yPercent: 110, opacity: 0 },
                {
                    yPercent: 0,
                    opacity: 1,
                    duration: 0.78,
                    stagger: 0.045,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: el,
                        start: 'top 88%',
                        once: true,
                    },
                }
            );
        });

        // Hero Parallax (Background slower than foreground)
        const heroShell = document.querySelector('.hero-vanta-shell');
        if (heroShell) {
            const bgLayer = document.getElementById('hero-vanta-bg');
            const fgLayer = document.getElementById('hero-foreground-parallax');
            const visualCard = document.getElementById('hero-visual-card');

            if (bgLayer) {
                gsap.to(bgLayer, {
                    yPercent: 18,
                    ease: 'none',
                    scrollTrigger: { trigger: heroShell, start: 'top top', end: 'bottom top', scrub: true },
                });
            }
            if (fgLayer) {
                gsap.to(fgLayer, {
                    yPercent: -10,
                    ease: 'none',
                    scrollTrigger: { trigger: heroShell, start: 'top top', end: 'bottom top', scrub: true },
                });
            }
            if (visualCard) {
                gsap.to(visualCard, {
                    y: -38,
                    rotation: 2,
                    ease: 'none',
                    scrollTrigger: { trigger: heroShell, start: 'top top', end: 'bottom top', scrub: true },
                });
            }
        }

        // Generic reveal batches
        gsap.utils.toArray('.animate-on-scroll').forEach((el) => {
            gsap.fromTo(
                el,
                { y: 26, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.65,
                    ease: 'power2.out',
                    scrollTrigger: { trigger: el, start: 'top 90%', once: true },
                }
            );
        });
    });

    // Desktop-only heavy scroll choreography (Pinned Section & Horizontal Scroll)
    mm.add('(min-width: 992px) and (prefers-reduced-motion: no-preference)', () => {
        // Pinned Features Showcase
        const pinnedWrapper = document.getElementById('pinned-features-wrapper');
        const stepCount = document.querySelectorAll('.pinned-step-item').length;
        if (pinnedWrapper && stepCount > 0 && activatePinnedStep) {
            ScrollTrigger.create({
                trigger: pinnedWrapper,
                start: 'top 96px',
                end: () => `+=${stepCount * 360}`,
                pin: true,
                scrub: 0.4,
                onUpdate: (self) => {
                    const idx = Math.min(stepCount - 1, Math.floor(self.progress * stepCount));
                    activatePinnedStep(idx);
                },
            });
        }

        // Horizontal Scroll Catalog Showcase
        const hSection = document.getElementById('horizontal-showcase-wrapper');
        const hTrack = document.getElementById('horizontal-track');
        const hProgress = document.getElementById('horizontalProgressFill');
        if (hSection && hTrack) {
            const getScrollDist = () => Math.max(0, hTrack.scrollWidth - hSection.clientWidth + 48);
            if (getScrollDist() > 40) {
                gsap.to(hTrack, {
                    x: () => -getScrollDist(),
                    ease: 'none',
                    scrollTrigger: {
                        trigger: hSection,
                        start: 'top 96px',
                        end: () => `+=${getScrollDist()}`,
                        pin: true,
                        scrub: 0.8,
                        invalidateOnRefresh: true,
                        onUpdate: (self) => {
                            if (hProgress) {
                                hProgress.style.width = `${Math.round(self.progress * 100)}%`;
                            }
                        },
                    },
                });
            }
        }
    });
}
