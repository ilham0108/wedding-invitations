// Preview sizes and the collision check of the template builder and the invitation editor
// (livewire/partials/preview-devices.blade.php). Spread into their Alpine data: x-data="{ ...previewDevices(), ... }".
//
// "fit" keeps the preview as tall as the panel; a phone size shows the page at exactly that many CSS pixels and
// scales the whole frame down to fit the panel, so what looks crowded here is crowded on that phone.
// The collision check looks inside the (same-origin) preview for text covered by a front-layer ornament, reading
// the picture's own pixels so its transparent parts do not count.

const PHONE_SIZES = {
    fit: null,
    '320x568': [320, 568],
    '360x640': [360, 640],
    '375x667': [375, 667],
    '390x844': [390, 844],
    '430x932': [430, 932],
};

const STORE_KEY = 'preview.phoneSize';
const MARK_CLASS = 'inv-collision-mark';
// Share of a text's sample points that must sit on visible ornament pixels to count as covered.
const COVERED_SHARE = 0.2;

function textElements(section) {
    return [...section.querySelectorAll('*')].filter((element) => {
        if (element.closest('.inv-ornaments') || ['SCRIPT', 'STYLE', 'SVG', 'svg'].includes(element.tagName)) {
            return false;
        }

        const ownText = [...element.childNodes].some((node) => node.nodeType === 3 && node.textContent.trim() !== '');
        const rect = element.getBoundingClientRect();
        const style = element.ownerDocument.defaultView.getComputedStyle(element);

        return ownText && rect.width > 2 && rect.height > 2 && style.visibility !== 'hidden' && parseFloat(style.opacity) > 0.05;
    });
}

// Alpha (0-255) of an ornament picture at a point of the page, or null when it cannot be read (then the box counts).
function alphaAt(img, canvasCache, x, y) {
    const rect = img.getBoundingClientRect();

    if (x < rect.left || x > rect.right || y < rect.top || y > rect.bottom) {
        return 0;
    }

    try {
        let entry = canvasCache.get(img);

        if (! entry) {
            const canvas = img.ownerDocument.createElement('canvas');
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            const context = canvas.getContext('2d', { willReadFrequently: true });
            context.drawImage(img, 0, 0);
            entry = { context, width: img.naturalWidth, height: img.naturalHeight };
            canvasCache.set(img, entry);
        }

        // A mirrored ornament is mirrored by its outer box (scale -1); read the picture the same way round.
        const box = img.closest('.inv-ornament');
        let u = (x - rect.left) / rect.width;
        let v = (y - rect.top) / rect.height;
        if (box?.classList.contains('inv-ornament--flip')) u = 1 - u;
        if (box?.classList.contains('inv-ornament--flip-y')) v = 1 - v;

        return entry.context.getImageData(Math.min(entry.width - 1, Math.floor(u * entry.width)), Math.min(entry.height - 1, Math.floor(v * entry.height)), 1, 1).data[3];
    } catch {
        return null;
    }
}

// "Cover · Raka & Sinta": the section type (names from the controls' data-section-labels) and its heading.
function sectionLabel(section) {
    let names = {};
    try {
        names = JSON.parse(document.querySelector('[data-section-labels]')?.dataset.sectionLabels || '{}');
    } catch {
        names = {};
    }

    const type = names[section.dataset.section] || section.dataset.section || '';
    const heading = section.querySelector('h1, h2, .inv-heading')?.textContent.trim().replace(/\s+/g, ' ').slice(0, 30) || '';

    return [type, heading].filter(Boolean).join(' · ');
}

window.previewDevices = () => ({
    device: 'mobile',
    phoneSize: PHONE_SIZES[localStorage.getItem(STORE_KEY)] !== undefined ? localStorage.getItem(STORE_KEY) : 'fit',
    stageScale: 1,
    collisions: null,
    checking: false,

    fixedSize() {
        return this.device === 'mobile' ? PHONE_SIZES[this.phoneSize] : null;
    },

    setPhoneSize(value) {
        this.phoneSize = value;
        localStorage.setItem(STORE_KEY, value);
        this.collisions = null;
        this.$nextTick(() => this.fitStage());
    },

    setDevice(value) {
        this.device = value;
        this.collisions = null;
        this.$nextTick(() => this.fitStage());
    },

    // Scale that fits the chosen phone into the preview panel (never enlarged).
    fitStage() {
        const stage = this.$refs.stage;
        const size = this.fixedSize();

        if (! stage || ! size) {
            this.stageScale = 1;

            return;
        }

        const box = stage.getBoundingClientRect();
        const room = { width: box.width - 32, height: box.height - (this.$refs.stageBar?.offsetHeight ?? 0) - 40 };
        this.stageScale = Math.max(0.3, Math.min(1, room.width / size[0], room.height / size[1]));
    },

    frameBoxStyle() {
        const size = this.fixedSize();

        if (! size) {
            return { maxWidth: { mobile: '400px', tablet: '780px', desktop: '100%' }[this.device] };
        }

        return { width: `${Math.round(size[0] * this.stageScale)}px`, height: `${Math.round(size[1] * this.stageScale)}px`, flex: 'none' };
    },

    frameInnerStyle() {
        const size = this.fixedSize();

        if (! size) {
            return {};
        }

        return { position: 'absolute', left: '0', top: '0', width: `${size[0]}px`, height: `${size[1]}px`, transform: `scale(${this.stageScale})`, transformOrigin: '0 0' };
    },

    clearCollisions() {
        this.collisions = null;
        const doc = this.$refs.frame?.contentDocument;
        doc?.querySelectorAll(`.${MARK_CLASS}`).forEach((element) => element.classList.remove(MARK_CLASS));
    },

    async checkCollisions() {
        const frame = this.$refs.frame;
        const doc = frame?.contentDocument;

        if (! doc) {
            return;
        }

        this.checking = true;
        this.clearCollisions();

        if (! doc.getElementById('inv-collision-style')) {
            const style = doc.createElement('style');
            style.id = 'inv-collision-style';
            style.textContent = `.${MARK_CLASS} { outline: 3px dashed #d92d20 !important; outline-offset: 2px; }`;
            doc.head.append(style);
        }

        // Ornament pictures load lazily: load them all before reading their pixels.
        const images = [...doc.querySelectorAll('.inv-ornaments--front .inv-ornament__img')];
        await Promise.all(images.map((img) => {
            img.loading = 'eager';

            return img.complete ? Promise.resolve() : img.decode().catch(() => {});
        }));

        const cache = new Map();
        const results = [];

        doc.querySelectorAll('section[data-section]').forEach((section) => {
            const ornaments = [...section.querySelectorAll('.inv-ornaments--front .inv-ornament__img')].filter((img) => img.getBoundingClientRect().width > 2);

            if (ornaments.length === 0) {
                return;
            }

            let count = 0;

            textElements(section).forEach((element) => {
                const rect = element.getBoundingClientRect();
                const covering = new Set();
                let covered = 0;
                let points = 0;

                for (let i = 1; i <= 5; i++) {
                    for (let j = 1; j <= 3; j++) {
                        const x = rect.left + (rect.width * i) / 6;
                        const y = rect.top + (rect.height * j) / 4;
                        points++;

                        const hit = ornaments.find((img) => {
                            const alpha = alphaAt(img, cache, x, y);

                            return alpha === null ? true : alpha > 40;
                        });

                        if (hit) {
                            covered++;
                            covering.add(hit);
                        }
                    }
                }

                if (covered / points >= COVERED_SHARE) {
                    count++;
                    element.classList.add(MARK_CLASS);
                    covering.forEach((img) => img.closest('.inv-ornament')?.classList.add(MARK_CLASS));
                }
            });

            if (count > 0) {
                results.push({ id: section.id, label: sectionLabel(section), count });
            }
        });

        this.collisions = results;
        this.checking = false;
    },

    // Bring a section with a collision into view inside the preview (scrolling the frame's own window only:
    // scrollIntoView would also scroll the editor page around the frame).
    showCollision(id) {
        const win = this.$refs.frame?.contentWindow;
        const element = win?.document.getElementById(id);

        if (element) {
            win.scrollTo({ top: element.getBoundingClientRect().top + win.scrollY - 16, behavior: 'instant' });
        }
    },
});
