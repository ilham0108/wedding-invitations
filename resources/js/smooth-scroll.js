// Gliding page scroll for invitations (Lenis): a wheel or trackpad turn eases the page to its place instead of
// jumping in steps. Touch keeps the phone's own scrolling, which already glides (Lenis smooths wheel only).
//
// Only on the vertical layout of the guest's own page: not in editor previews (an iframe, scrolled by the editor),
// not on the sideways layout or Mocha Glass (they scroll inside their own boxes), not when the guest asks the
// device to reduce motion. Boxes that scroll by themselves (wishes list, menus) keep their native scrolling.
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

// Jumps (menu, arrows) and the open button's move from the cover, in seconds. Opening is the slower one: the whole
// screen changes, and without an opening animation (cover-opening.js) nothing else covers the move.
const JUMP_DURATION = 1.2;
const OPEN_DURATION = 1.6;

// Starts and ends slowly, so a full-screen move reads as a glide rather than a jump (Lenis' default starts fast).
const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - ((-2 * t + 2) ** 3) / 2);

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function setupSmoothScroll() {
    // Also used by the cover button (invitation.sections.cover._button) and design packs (botanical-cream.js).
    window.invScrollPageTo = scrollPageTo;
    window.invScrollToSection = scrollToSection;
    window.invLayoutTop = layoutTop;

    const body = document.body;

    if (window.self !== window.top
        || body.dataset.invScroll !== 'vertical'
        || body.dataset.invCoverLock === 'off'
        || document.querySelector('[data-mg-root]')
        || reducedMotion()) {
        return;
    }

    const lenis = new Lenis({
        autoRaf: true,
        lerp: 0.09,
        smoothWheel: true,
        allowNestedScroll: true,
        respectReducedMotion: true,
    });

    // The cover lock (cover-lock.js) holds the page still until the invitation is opened.
    const root = document.documentElement;
    const follow = () => (root.classList.contains('inv-locked') ? lenis.stop() : lenis.start());
    new MutationObserver(follow).observe(root, { attributes: true, attributeFilter: ['class'] });
    follow();

    window.invLenis = lenis;
}

/**
 * Scroll the page to a y position: through Lenis when it runs, so a menu jump eases the same way as the wheel.
 * With { opening: true } (leaving the cover) the move is slower.
 */
export function scrollPageTo(top, { opening = false } = {}) {
    const lenis = window.invLenis;

    if (lenis) {
        // The open button unlocks the cover in the same click, before the lock observer has restarted Lenis.
        if (! document.documentElement.classList.contains('inv-locked')) {
            lenis.start();
        }

        // lock: a wheel or trackpad turn that opened the cover keeps sending events; they must not stop the move halfway.
        lenis.scrollTo(top, { duration: opening ? OPEN_DURATION : JUMP_DURATION, easing: easeInOutCubic, lock: opening, force: true });

        return;
    }

    window.scrollTo({ top, behavior: reducedMotion() ? 'auto' : 'smooth' });
}

/**
 * Where an element sits in the page, from the layout: getBoundingClientRect() would include the entrance animation's
 * transform (sections start 24 px lower until shown), and the page would stop that far past the section's top.
 */
export function layoutTop(element) {
    let top = 0;

    for (let node = element; node; node = node.offsetParent) {
        top += node.offsetTop;
    }

    return top;
}

/**
 * Scroll to a section, minding its scroll-margin-top as scrollIntoView() does.
 */
export function scrollToSection(section, options = {}) {
    const margin = parseFloat(window.getComputedStyle(section).scrollMarginTop) || 0;

    scrollPageTo(layoutTop(section) - margin, options);
}
