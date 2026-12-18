// Shrinks cover title lines that do not fit their column (invitation.partials.cover-title, App\Support\CurvedText):
// curved text, whose letters cannot wrap, and the name lines of the three-line layouts, which would otherwise
// break inside a word. The line's font size goes down just enough to fit, never below MIN_SCALE; it is measured
// again when the column changes width (phone turned, preview resized) and once the web fonts have loaded.

const SELECTOR = '.inv-curve, .inv-title-line';
const MIN_SCALE = 0.45;

// Width of the line's content set on one line, without the box's own max-width or wrapping.
function naturalWidth(line) {
    const range = document.createRange();
    range.selectNodeContents(line.querySelector(':scope > .inv-curve__letters') ?? line);

    return range.getBoundingClientRect().width;
}

// Room the line may take: its column, minus the line's own side padding (the staggered layout steps in by it).
function availableWidth(line) {
    const box = line.classList.contains('inv-curve') ? line.parentElement : line;
    const style = getComputedStyle(box);
    const padding = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);

    return box.clientWidth - padding;
}

function fit(line) {
    line.style.removeProperty('font-size');

    const available = availableWidth(line);

    // Hidden (closed cover, inactive page): measured again when it gets a width.
    if (available <= 0) {
        return;
    }

    line.style.whiteSpace = 'nowrap';
    line.style.maxWidth = 'none';
    const natural = naturalWidth(line);
    line.style.removeProperty('white-space');
    line.style.removeProperty('max-width');

    if (natural > available) {
        line.style.fontSize = `${(Math.max(MIN_SCALE, available / natural) * 100).toFixed(2)}%`;
    }
}

export function setupTitleFit(root = document) {
    // A name line holding curved text is fitted through the curve, so it is not shrunk twice.
    const lines = [...root.querySelectorAll(SELECTOR)].filter((line) => !line.querySelector(':scope > .inv-curve'));

    if (lines.length === 0) {
        return;
    }

    const fitAll = () => lines.forEach(fit);
    const widths = new WeakMap();
    const observer = new ResizeObserver((entries) => {
        // Only a change of width matters; the line's own new height must not set it off again.
        if (entries.some((entry) => widths.get(entry.target) !== entry.contentRect.width && widths.set(entry.target, entry.contentRect.width))) {
            fitAll();
        }
    });

    new Set(lines.map((line) => (line.classList.contains('inv-curve') ? line.parentElement : line))).forEach((box) => observer.observe(box));
    fitAll();
    document.fonts?.ready.then(fitAll);
    // A font that only starts loading after "ready" (a slow phone, a face first used later) widens the line again.
    document.fonts?.addEventListener?.('loadingdone', fitAll);
}
