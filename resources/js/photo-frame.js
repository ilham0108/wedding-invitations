// Fits framed portraits (invitation.partials.framed-photo) to the frame's opening: the transparent area
// connected to the frame's center. A frame whose center is covered (two hearts or rings joined in the middle)
// is read from points left and right of it: one photo shows through both openings, or, with a second photo,
// each photo fills its own opening. Photos are sized to their opening and masked by it, so their corners never
// show past a curved frame. Frames whose opening cannot be read keep the inset from invitation.css.

const WIDTH = 360;
const WALL_ALPHA = 32;
const MIN_AREA = 0.05;
// Small gaps in thin frames are closed before filling; the opening then grows back under the frame's line.
const GAPS = [0, 2, 4, 8];
const BLEED = 3;

const measured = new Map();

function grow(mask, width, height, passes) {
    let current = mask;

    for (let pass = 0; pass < passes; pass++) {
        const next = current.slice();

        for (let i = 0; i < current.length; i++) {
            if (current[i]) {
                if (i % width > 0) next[i - 1] = 1;
                if (i % width < width - 1) next[i + 1] = 1;
                if (i >= width) next[i - width] = 1;
                if (i < current.length - width) next[i + width] = 1;
            }
        }

        current = next;
    }

    return current;
}

// The area connected to $start, or null when that point is covered or the fill escapes past the edge.
function fill(walls, width, height, start) {
    if (walls[start]) {
        return null;
    }

    const region = new Uint8Array(walls.length);
    const stack = new Int32Array(walls.length);
    let size = 0;
    stack[size++] = start;
    region[start] = 1;

    while (size > 0) {
        const i = stack[--size];
        const x = i % width;

        if (x === 0 || x === width - 1 || i < width || i >= walls.length - width) {
            return null;
        }

        for (const next of [i - 1, i + 1, i - width, i + width]) {
            if (! walls[next] && ! region[next]) {
                region[next] = 1;
                stack[size++] = next;
            }
        }
    }

    return region;
}

function openingAt(walls, width, height, start) {
    for (const gap of GAPS) {
        const region = fill(grow(walls, width, height, gap), width, height, start);

        if (region) {
            return grow(region, width, height, gap + BLEED);
        }
    }

    return null;
}

// The frame's openings: the one around the center, or, when the center is covered (two hearts or rings joined
// in the middle), the ones left and right of it. Empty when none can be read.
function openings(walls, width, height) {
    const middle = Math.floor(height / 2) * width;
    const center = openingAt(walls, width, height, middle + Math.floor(width / 2));

    if (center) {
        return [center];
    }

    return [0.25, 0.75]
        .map((share) => openingAt(walls, width, height, middle + Math.floor(width * share)))
        .filter(Boolean);
}

function maskOf(region, width, left, top, right, bottom) {
    const canvas = document.createElement('canvas');
    canvas.width = right - left + 1;
    canvas.height = bottom - top + 1;

    const context = canvas.getContext('2d');
    const image = context.createImageData(canvas.width, canvas.height);

    for (let y = top; y <= bottom; y++) {
        for (let x = left; x <= right; x++) {
            image.data[((y - top) * canvas.width + (x - left)) * 4 + 3] = region[y * width + x] ? 255 : 0;
        }
    }

    context.putImageData(image, 0, 0);

    return canvas.toDataURL('image/png');
}

// Position, size and mask of one opening in percent of the frame, or null when it is too small to hold a photo.
function boxOf(region, width, height, minimum) {
    let [left, top, right, bottom, area] = [width, height, 0, 0, 0];

    for (let i = 0; i < region.length; i++) {
        if (region[i]) {
            const x = i % width;
            const y = Math.floor(i / width);
            left = Math.min(left, x);
            right = Math.max(right, x);
            top = Math.min(top, y);
            bottom = Math.max(bottom, y);
            area++;
        }
    }

    if (area < region.length * minimum) {
        return null;
    }

    return {
        left: (left / width) * 100,
        top: (top / height) * 100,
        width: ((right - left + 1) / width) * 100,
        height: ((bottom - top + 1) / height) * 100,
        mask: maskOf(region, width, left, top, right, bottom),
    };
}

// Every opening on its own, left to right, and all of them joined (for a single photo seen through each).
async function measure(url) {
    const source = new Image();

    if (new URL(url, location.href).origin !== location.origin) {
        source.crossOrigin = 'anonymous';
    }

    source.src = url;
    await source.decode();

    const width = WIDTH;
    const height = Math.max(1, Math.round((WIDTH * source.naturalHeight) / source.naturalWidth));
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(source, 0, 0, width, height);

    const { data } = context.getImageData(0, 0, width, height);
    const walls = new Uint8Array(width * height);

    for (let i = 0; i < walls.length; i++) {
        walls[i] = data[i * 4 + 3] >= WALL_ALPHA ? 1 : 0;
    }

    const regions = openings(walls, width, height);

    if (regions.length === 0) {
        return null;
    }

    const joined = boxOf(regions.reduce((all, region) => all.map((value, i) => value | region[i])), width, height, MIN_AREA);
    const each = regions.map((region) => boxOf(region, width, height, MIN_AREA / 2)).filter(Boolean).sort((a, b) => a.left - b.left);

    return joined ? { joined, each } : null;
}

function fit(photo, box) {
    const mask = `url("${box.mask}")`;

    Object.assign(photo.style, {
        inset: 'auto',
        left: `${box.left}%`,
        top: `${box.top}%`,
        width: `${box.width}%`,
        height: `${box.height}%`,
        maskImage: mask,
        webkitMaskImage: mask,
        maskSize: '100% 100%',
        webkitMaskSize: '100% 100%',
    });
}

export function setupPhotoFrames() {
    document.querySelectorAll('.inv-photo--framed').forEach(async (block) => {
        const photos = [...block.querySelectorAll('.inv-photo__image')];
        const frame = block.querySelector('.inv-photo__frame');

        if (photos.length === 0 || ! frame) {
            return;
        }

        try {
            if (! measured.has(frame.src)) {
                measured.set(frame.src, measure(frame.src));
            }

            const box = await measured.get(frame.src);

            if (box && photos.length > 1 && box.each.length > 1) {
                // A second photo (cover "photo_second") goes in the second opening, e.g. the groom left, the bride right.
                photos.forEach((photo, i) => box.each[i] && fit(photo, box.each[i]));
                block.classList.add('has-second-photo');
            } else if (box) {
                fit(photos[0], box.joined);
            }
        } catch {
            // Unreadable frame (other origin without CORS, broken file): the inset from invitation.css stays.
        }

        photos.forEach((photo) => photo.classList.add('is-fitted'));
    });
}
