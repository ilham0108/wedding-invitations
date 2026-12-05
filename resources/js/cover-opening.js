// Decoration "opening": a 3D opening when the guest taps the cover's open button. A still copy of the cover is laid
// exactly over it and opens (two doors, a card turned over, an envelope flap) while the page underneath already
// moves on, so every design keeps its own cover and its own way of moving past it.
//
// Openers: [data-inv-open] (classic and Botanical Cream buttons) and the "next" mark of imported HTML covers
// open the cover section they sit in. A design with its own cover layer (Mocha Glass) dispatches the cancelable
// window event "inv-cover-open" with detail.surface; a played opening cancels it.
// Off under prefers-reduced-motion and on still pages (the body says "none").

const OPENERS = '[data-inv-open], section[data-section="cover"] [data-inv-next]';
// Longest opening (invitation.css "Cover opening") plus a margin, for when animationend never comes.
const LONGEST = 2200;

function active() {
    const opening = document.body.dataset.invOpening;

    return Boolean(opening) && opening !== 'none' && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * A copy of $surface, cut to one part (clip-path inset values), to be fixed over it by place().
 */
function leaf(surface, box, clip, part) {
    const copy = surface.cloneNode(true);

    copy.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));
    copy.removeAttribute('id');
    copy.setAttribute('aria-hidden', 'true');
    copy.setAttribute('inert', '');
    copy.setAttribute('x-ignore', '');
    copy.classList.add('inv-opening', `inv-opening--${part}`);
    Object.assign(copy.style, {
        position: 'fixed', top: `${box.top}px`, left: `${box.left}px`, width: `${box.width}px`, height: `${box.height}px`,
        minHeight: '0', maxHeight: 'none', margin: '0', zIndex: '70', clipPath: `inset(${clip})`,
    });

    return copy;
}

/**
 * Put the copy next to the original, so the design's own rules (which often depend on the parent) still apply.
 * Called on the next frame: the open buttons find the section to go to with nextElementSibling.
 */
function place(surface, copy, box) {
    surface.after(copy);

    // A transformed ancestor turns "fixed" into "absolute" within it; shift the copy back over the original.
    const placed = copy.getBoundingClientRect();
    copy.style.top = `${box.top + (box.top - placed.top)}px`;
    copy.style.left = `${box.left + (box.left - placed.left)}px`;
}

function play(surface) {
    if (! surface || ! active()) {
        return false;
    }

    const box = surface.getBoundingClientRect();

    // Nothing to open when the cover is off screen (the guest scrolled down and came back to a button lower down).
    if (box.bottom <= 0 || box.top >= window.innerHeight) {
        return false;
    }

    const opening = document.body.dataset.invOpening;
    const parts = {
        doors: [['0 50% 0 0', 'door-left'], ['0 0 0 50%', 'door-right']],
        flip: [['0', 'flip']],
        envelope: [['0 0 50% 0', 'flap'], ['50% 0 0 0', 'pocket']],
    }[opening];

    if (! parts) {
        return false;
    }

    // Copied now, before the design changes the cover (Mocha Glass hides it right after this returns).
    const leaves = parts.map(([clip, part]) => leaf(surface, box, clip, part));

    window.requestAnimationFrame(() => leaves.forEach((copy) => {
        place(surface, copy, box);
        copy.addEventListener('animationend', (event) => event.target === copy && copy.remove());
        setTimeout(() => copy.remove(), LONGEST);
    }));

    return true;
}

export function setupCoverOpening() {
    // Capture: the copy is taken before the button's own handler starts moving the page.
    document.addEventListener('click', (event) => {
        const opener = event.target.closest?.(OPENERS);

        if (opener) {
            play(opener.closest('section'));
        }
    }, true);

    window.addEventListener('inv-cover-open', (event) => {
        if (play(event.detail?.surface)) {
            event.preventDefault();
        }
    });
}
