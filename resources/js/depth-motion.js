// Decoration "depth_motion": elements with data-inv-depth (ornaments placed at a depth, see
// invitation.partials.ornaments) shift against the page so the section reads as layers. A positive depth is near the
// guest and moves ahead of the page, a negative one is far and lags behind. "scroll" follows the scroll position,
// "tilt" the tilt of the phone (or the mouse on a computer), "both" adds them up.
// In the card layout with decoration "card_tilt" on, the tilt also turns each card a little, like a card held in the hand.
// Off under prefers-reduced-motion, and on still pages (the body says "none").

// Shift in px of one depth step when its section is one screen away from the middle (or the phone fully tilted).
const STEP = { subtle: 4, normal: 8, strong: 14 };
// Tilt in degrees that counts as fully tilted, and how much of a step a full tilt is worth.
const TILT_RANGE = 25;
const TILT_SHARE = 0.7;
// Each frame closes this part of the gap to the target, which smooths out the jitter of the gyroscope.
const EASE = 0.12;
// How far a card turns at full tilt, in degrees.
const CARD_TURN = 4;

const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));

export function setupDepthMotion() {
    const body = document.body;
    const mode = body.dataset.invDepthMotion;

    if (! mode || mode === 'none' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const planes = [...document.querySelectorAll('[data-inv-depth]')]
        // Measured from the section around the plane, never from the plane itself, which the shift moves.
        .map((element) => ({ element, depth: Number(element.dataset.invDepth) || 0, scope: element.parentElement?.closest('section') ?? element.parentElement }))
        .filter((plane) => plane.depth !== 0 && plane.scope);

    const useScroll = mode === 'scroll' || mode === 'both';
    const useTilt = mode === 'tilt' || mode === 'both';
    const cards = useTilt && body.dataset.invCardTilt === 'on' ? [...document.querySelectorAll('[data-inv-pages] > section[data-section]')] : [];

    if (planes.length === 0 && cards.length === 0) {
        return;
    }

    const step = STEP[body.dataset.invDepthStrength] ?? STEP.normal;
    const pages = () => window.invPages?.pages ?? null;

    const visible = new Set();
    const tilt = { x: 0, y: 0, targetX: 0, targetY: 0 };
    let queued = false;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target)));
        planes.forEach((plane) => plane.element.classList.toggle('is-moving', visible.has(plane.scope)));
        queue();
    }, { rootMargin: '25% 25%' });

    new Set([...planes.map((plane) => plane.scope), ...cards]).forEach((scope) => observer.observe(scope));

    // How far a section's middle is from the middle of the screen, in screens: 0 when centered.
    const scrollOffset = (scope) => {
        const box = scope.getBoundingClientRect();
        const strip = pages();

        if (strip) {
            const frame = strip.getBoundingClientRect();

            return { x: clamp((box.left + box.width / 2 - (frame.left + frame.width / 2)) / frame.width, 1.5), y: 0 };
        }

        return { x: 0, y: clamp((box.top + box.height / 2 - window.innerHeight / 2) / window.innerHeight, 1.5) };
    };

    const frame = () => {
        queued = false;
        tilt.x += (tilt.targetX - tilt.x) * EASE;
        tilt.y += (tilt.targetY - tilt.y) * EASE;

        const offsets = new Map();

        planes.forEach((plane) => {
            if (! visible.has(plane.scope)) {
                return;
            }

            // The builder preview keeps the ornaments being edited still, so dragging them lands where the pointer is.
            if (plane.element.closest('.builder-ornament-target')) {
                plane.element.style.translate = '';

                return;
            }

            if (! offsets.has(plane.scope)) {
                offsets.set(plane.scope, useScroll ? scrollOffset(plane.scope) : { x: 0, y: 0 });
            }

            const scroll = offsets.get(plane.scope);
            const shift = step * plane.depth;
            const x = (scroll.x - tilt.x * TILT_SHARE) * shift;
            const y = (scroll.y - tilt.y * TILT_SHARE) * shift;

            plane.element.style.translate = `${x.toFixed(1)}px ${y.toFixed(1)}px`;
        });

        cards.forEach((card) => {
            if (! ready(card) || ! visible.has(card) || card.querySelector('.builder-ornament-target')) {
                card.style.transform = '';

                return;
            }

            card.style.transform = `perspective(1400px) rotateX(${(-tilt.y * CARD_TURN).toFixed(2)}deg) rotateY(${(tilt.x * CARD_TURN).toFixed(2)}deg)`;
        });

        // Keep easing towards the tilt until it settles.
        if (Math.abs(tilt.targetX - tilt.x) > 0.002 || Math.abs(tilt.targetY - tilt.y) > 0.002) {
            queue();
        }
    };

    // A card turns only once its entrance animation is over: until then the animation owns its transform. Then its
    // transform stops transitioning, so the turn follows the tilt at once instead of lagging behind it.
    function ready(card) {
        if (card.dataset.invTiltReady) {
            return true;
        }

        if (card.classList.contains('inv-animate') && ! card.classList.contains('is-shown')) {
            return false;
        }

        if (! card.invTiltTimer) {
            card.invTiltTimer = setTimeout(() => {
                card.dataset.invTiltReady = '1';
                card.style.transitionProperty = 'opacity, clip-path';
                queue();
            }, card.classList.contains('inv-animate') ? 1500 : 0);
        }

        return false;
    }

    function queue() {
        if (! queued) {
            queued = true;
            window.requestAnimationFrame(frame);
        }
    }

    if (useScroll) {
        window.addEventListener('scroll', queue, { capture: true, passive: true });
        window.addEventListener('inv-page-change', queue);
    }

    window.addEventListener('resize', queue, { passive: true });

    if (useTilt) {
        setupTilt(tilt, queue);
    }

    queue();
}

// Mouse on computers, the gyroscope on phones. iOS only reports the tilt after the guest allows it, and asks only
// during a tap, so the first tap on the page (usually "Open invitation") asks.
function setupTilt(tilt, queue) {
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        window.addEventListener('pointermove', (event) => {
            tilt.targetX = clamp((event.clientX / window.innerWidth) * 2 - 1, 1);
            tilt.targetY = clamp((event.clientY / window.innerHeight) * 2 - 1, 1);
            queue();
        }, { passive: true });

        return;
    }

    if (! ('DeviceOrientationEvent' in window)) {
        return;
    }

    // The first reading is how the guest holds the phone; the tilt is measured from there.
    let rest = null;

    const listen = () => window.addEventListener('deviceorientation', (event) => {
        if (event.beta === null || event.gamma === null) {
            return;
        }

        // Turned sideways, the phone's left-right tilt is its front-back one.
        const sideways = Math.abs(window.screen.orientation?.angle ?? window.orientation ?? 0) === 90;
        const across = sideways ? event.beta : event.gamma;
        const along = sideways ? event.gamma : event.beta;

        rest ??= { across, along };
        tilt.targetX = clamp((across - rest.across) / TILT_RANGE, 1);
        tilt.targetY = clamp((along - rest.along) / TILT_RANGE, 1);
        queue();
    });

    if (typeof DeviceOrientationEvent.requestPermission !== 'function') {
        listen();

        return;
    }

    const ask = () => {
        DeviceOrientationEvent.requestPermission()
            .then((state) => state === 'granted' && listen())
            .catch(() => {});
    };

    document.addEventListener('click', ask, { once: true, capture: true });
}
