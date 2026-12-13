// Guides for new users: the dashboard welcome (dashboard/partials/onboarding-welcome.blade.php) and the editor tour
// (livewire/partials/editor-tour.blade.php). Closing or finishing a guide tells the server (OnboardingController),
// so it no longer opens by itself, on any device.

const TIP_WIDTH = 320;
const GAP = 16;

function markSeen(url) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    return fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
        credentials: 'same-origin',
    }).catch(() => {});
}

window.onboardingWelcome = ({ open, seenUrl }) => ({
    open,

    show() {
        this.open = true;
    },

    close() {
        this.open = false;
        markSeen(seenUrl);
    },
});

window.editorTour = ({ autoStart, seenUrl, steps }) => ({
    active: false,
    index: 0,
    steps,
    box: { top: 0, left: 0, width: 0, height: 0 },
    tip: { top: 0, left: 0 },

    init() {
        if (autoStart) {
            // Let the preview frame and the panels lay out first, so the spotlight lands on their final size.
            setTimeout(() => this.start(), 700);
        }
    },

    start() {
        this.index = 0;
        this.active = true;
        this.show();
    },

    next() {
        if (this.index >= this.steps.length - 1) {
            this.finish();

            return;
        }

        this.index++;
        this.show();
    },

    back() {
        this.index = Math.max(0, this.index - 1);
        this.show();
    },

    finish() {
        this.active = false;
        markSeen(seenUrl);
    },

    // On phones the editor shows one panel at a time: open the one this step talks about, then measure it.
    show() {
        window.dispatchEvent(new CustomEvent('editor-tour-panel', { detail: this.steps[this.index].panel }));
        requestAnimationFrame(() => requestAnimationFrame(() => {
            this.place();
            this.$refs.tip?.focus({ preventScroll: true });
        }));
    },

    place() {
        const target = document.querySelector(`[data-tour="${this.steps[this.index].target}"]`);

        if (! target) {
            return;
        }

        const rect = target.getBoundingClientRect();
        const width = Math.min(TIP_WIDTH, window.innerWidth - 2 * GAP);
        const height = this.$refs.tip?.offsetHeight || 220;

        this.box = { top: rect.top - 6, left: rect.left - 6, width: rect.width + 12, height: rect.height + 12 };

        // Beside the part when there is room (right first), else below it, else above, always inside the window.
        let left;
        let top;

        if (rect.right + GAP + width <= window.innerWidth - GAP) {
            left = rect.right + GAP;
            top = rect.top;
        } else if (rect.left - GAP - width >= GAP) {
            left = rect.left - GAP - width;
            top = rect.top;
        } else {
            left = rect.left + rect.width / 2 - width / 2;
            top = rect.bottom + GAP + height <= window.innerHeight ? rect.bottom + GAP : rect.top - GAP - height;
        }

        this.tip = {
            left: Math.min(Math.max(GAP, left), window.innerWidth - width - GAP),
            top: Math.min(Math.max(GAP, top), window.innerHeight - height - GAP),
        };
    },
});
