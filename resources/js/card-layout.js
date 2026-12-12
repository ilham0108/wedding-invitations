// Card layout (decoration "section_layout" = cards, invitation.css "Card layout"). A frame image keeps its
// proportions: the parts above and below a thin band are drawn at the card's width and their own height, and only
// the band (a plain run of the side carving) is drawn taller when the card is taller than the frame. So
// a long section gets longer side carving, never a stretched arch or stretched roses. The space above and below the
// content is a percent of the frame's own height, as measured on the image. Sets on each card: .is-sliced, the
// border-image slices and heights, --inv-card-natural (the frame's height at the card's width) and the padding.
// A frame that has no intrinsic size (an SVG made to stretch) and cards without a frame keep the stretched frame,
// with the space above and below in percent of the card height (--inv-card-unit).

// The band drawn taller is this many percent of the frame high, centred on --inv-card-band (percent of its height,
// 50 by default): a run of plain carving, not a lantern or a flower.
const BAND = 2;
// Stretched frames: the space above and below never takes more than this share of the card.
const MAX_SHARE = 0.85;

const sizes = new Map();

function naturalSize(url) {
    if (! sizes.has(url)) {
        sizes.set(url, new Promise((resolve) => {
            const image = new Image();
            image.onload = () => resolve(image.naturalWidth > 0 && image.naturalHeight > 0 ? { width: image.naturalWidth, height: image.naturalHeight } : null);
            image.onerror = () => resolve(null);
            image.src = url;
        }));
    }

    return sizes.get(url);
}

function frameUrl(style) {
    return style.getPropertyValue('--inv-card-frame').match(/url\((['"]?)(.*?)\1\)/)?.[2] ?? null;
}

export function setupCardLayout() {
    // In the flowing layout only sections with a frame picture of their own are framed (data-inv-own-frame).
    const selector = document.body.dataset.invLayout === 'cards' ? '[data-inv-pages] > section[data-section]' : '[data-inv-pages] > section[data-inv-own-frame]';
    const cards = [...document.querySelectorAll(selector)];

    if (cards.length === 0) {
        return;
    }
    const number = (style, name) => parseFloat(style.getPropertyValue(name)) || 0;
    // The card layout sets every space on the page; a framed section in the flowing layout may only set the top one,
    // and then keeps the same space below.
    const safeBottom = (style) => (style.getPropertyValue('--inv-card-safe-bottom').trim() === '' ? number(style, '--inv-card-safe-top') : number(style, '--inv-card-safe-bottom'));

    const stretched = (card, style, body) => {
        card.classList.remove('is-sliced');
        // A framed section in the flowing layout has no screen height (min-height 0): it is as tall as its content.
        const minimum = parseFloat(style.minHeight);
        const screen = Number.isFinite(minimum) ? minimum : window.innerHeight;
        const share = Math.min(MAX_SHARE, (number(style, '--inv-card-safe-top') + safeBottom(style)) / 100);
        const height = Math.max(screen, body.offsetHeight / (1 - share));

        card.style.setProperty('--inv-card-unit', `${(height / 100).toFixed(2)}px`);
    };

    const fit = async (card) => {
        const body = card?.querySelector(':scope > .inv-section-body');

        if (! body) {
            return;
        }

        const style = getComputedStyle(card);
        const url = frameUrl(style);
        const size = url ? await naturalSize(url) : null;

        if (! size) {
            stretched(card, style, body);

            return;
        }

        const natural = card.clientWidth * size.height / size.width;
        const band = Math.min(90, Math.max(10, number(style, '--inv-card-band') || 50));
        const above = (band - BAND / 2) / 100;
        const below = (100 - band - BAND / 2) / 100;

        card.style.setProperty('--inv-card-natural', `${natural.toFixed(1)}px`);
        card.style.setProperty('--inv-card-slice-top', (size.height * above).toFixed(0));
        card.style.setProperty('--inv-card-slice-bottom', (size.height * below).toFixed(0));
        card.style.setProperty('--inv-card-cap-top', `${(natural * above).toFixed(1)}px`);
        card.style.setProperty('--inv-card-cap-bottom', `${(natural * below).toFixed(1)}px`);
        card.style.setProperty('--inv-card-pad-top', `${(natural * number(style, '--inv-card-safe-top') / 100).toFixed(1)}px`);
        card.style.setProperty('--inv-card-pad-bottom', `${(natural * safeBottom(style) / 100).toFixed(1)}px`);
        card.classList.add('is-sliced');
    };

    const observer = new ResizeObserver((entries) => entries.forEach((entry) => fit(entry.target.closest('section'))));
    cards.forEach((card) => {
        const body = card.querySelector(':scope > .inv-section-body');

        if (body) {
            observer.observe(body);
        }
    });

    window.addEventListener('resize', () => cards.forEach(fit), { passive: true });
}
