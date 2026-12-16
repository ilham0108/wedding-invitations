// The invitation stays on its cover until the guest taps the open button: the page does not scroll (nor swipe, in
// the sideways layout) and the sections behind the cover are inert, so Tab cannot reach them either. A cover taller
// than the screen scrolls on its own (invitation.css "Cover lock"), so the button is always within reach.
//
// Skipped when the address points past the cover (#rsvp-form after a form, a menu link, an editor jumping to a
// section), as Mocha Glass does with its own cover layer (resources/js/designs/mocha-glass.js), which this leaves alone.
// A cover without an open button is never locked: there would be no way in.

const OPENERS = '[data-inv-open], section[data-section="cover"] [data-inv-next]';
const SWIPE_DISTANCE = 50;

/**
 * Whether an anchor ("#section-rsvp") points outside the cover section. Unknown anchors count as the cover.
 */
function pointsPastCover(hash) {
    const target = hash && hash.length > 1 ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;

    return target !== null && target.closest('section[data-section="cover"]') === null;
}

export function setupCoverLock() {
    // Editors' frames scroll freely (data-inv-cover-lock="off" on the body).
    if (document.querySelector('[data-mg-root]') || document.body.dataset.invCoverLock === 'off') {
        return;
    }

    const sections = [...document.querySelectorAll('section[data-section]')];
    const cover = sections[0]?.dataset.section === 'cover' ? sections[0] : null;
    const opener = cover?.querySelector(OPENERS);

    if (! opener) {
        return;
    }

    const root = document.documentElement;
    const pages = document.querySelector('[data-inv-scroll="horizontal"] [data-inv-pages]');
    const behind = sections.slice(1);

    const lock = () => {
        root.classList.add('inv-locked');
        behind.forEach((section) => section.setAttribute('inert', ''));
        window.scrollTo(0, 0);
        pages?.scrollTo({ left: 0, behavior: 'auto' });
    };

    const unlock = () => {
        if (! root.classList.contains('inv-locked')) {
            return;
        }

        root.classList.remove('inv-locked');
        behind.forEach((section) => section.removeAttribute('inert'));
    };

    // Capture phase: unlocked before the button's own handler scrolls to the next section.
    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[href^="#"]');

        if (event.target.closest?.(OPENERS) || (link && pointsPastCover(link.getAttribute('href')))) {
            unlock();
        }
    }, true);

    window.addEventListener('hashchange', () => pointsPastCover(window.location.hash) && unlock());

    // An icon-only button promises scrolling, so a wheel turn or an upward swipe on the cover opens it too.
    if (opener.classList.contains('inv-cue')) {
        let touchY = null;
        const open = () => root.classList.contains('inv-locked') && opener.click();

        cover.addEventListener('wheel', (event) => event.deltaY > 0 && open(), { passive: true });
        cover.addEventListener('touchstart', (event) => {
            touchY = event.touches.length === 1 ? event.touches[0].clientY : null;
        }, { passive: true });
        cover.addEventListener('touchend', (event) => {
            if (touchY !== null && touchY - event.changedTouches[0].clientY >= SWIPE_DISTANCE) {
                open();
            }

            touchY = null;
        }, { passive: true });
    }

    // Editor previews (resources/js/preview-frame.js) announce the section they are about to scroll to.
    window.addEventListener('inv-preview-section', (event) => {
        pointsPastCover(`#section-${event.detail.key}`) ? unlock() : lock();
    });

    const previewSection = new URLSearchParams(window.location.search).get('preview_section');

    if (! pointsPastCover(window.location.hash || (previewSection ? `#section-${previewSection}` : ''))) {
        // A reload would otherwise put the guest back halfway down a page that cannot scroll.
        if ('scrollRestoration' in window.history) {
            window.history.scrollRestoration = 'manual';
        }

        lock();
    }
}
