// Guides: the dashboard welcome (dashboard/partials/onboarding-welcome.blade.php), the editor tour
// (livewire/partials/editor-tour.blade.php) and the page tours (config/tours.php, partials/page-tour.blade.php).
// Closing or finishing a guide tells the server (OnboardingController), so it no longer opens by itself, on any device.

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

// A tooltip tour: a spotlight on one [data-tour] part at a time and a tip beside it. Shared by the editor tour and the
// page tours (config/tours.php, partials/page-tour.blade.php). Steps whose part is not on the page are skipped; the
// part is scrolled into view and the tip follows it when the page scrolls. "panelEvent": on pages with phone panels
// (editor, template builder) each step's "panel" is announced first, so that panel is the one shown.
function guidedTour({ autoStart, seenUrl, steps, panelEvent = null, delay = 700 }) {
    return {
        active: false,
        index: 0,
        allSteps: steps,
        steps,
        box: { top: 0, left: 0, width: 0, height: 0 },
        tip: { top: 0, left: 0 },

        init() {
            if (autoStart) {
                // Let the page lay out first, so the spotlight lands on the final size.
                setTimeout(() => this.start(), delay);
            }
        },

        start() {
            // A step whose part is hidden in a phone panel still counts: that panel opens for it.
            this.steps = this.allSteps.filter((step) => step.panel || document.querySelector(`[data-tour="${step.target}"]`));

            if (this.steps.length === 0) {
                return;
            }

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

        show() {
            const step = this.steps[this.index];

            if (panelEvent && step.panel) {
                window.dispatchEvent(new CustomEvent(panelEvent, { detail: step.panel }));
            }

            requestAnimationFrame(() => requestAnimationFrame(() => {
                const target = document.querySelector(`[data-tour="${step.target}"]`);
                const rect = target?.getBoundingClientRect();

                if (rect && (rect.top < 0 || rect.bottom > window.innerHeight)) {
                    target.scrollIntoView({ block: 'center', behavior: 'instant' });
                }

                this.place();
                this.$refs.tip?.focus({ preventScroll: true });
            }));
        },

        place() {
            const target = document.querySelector(`[data-tour="${this.steps[this.index]?.target}"]`);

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
    };
}

window.editorTour = (options) => guidedTour({ ...options, panelEvent: 'editor-tour-panel' });

window.pageTour = (options) => guidedTour({ ...options, panelEvent: 'page-tour-panel', delay: 500 });
