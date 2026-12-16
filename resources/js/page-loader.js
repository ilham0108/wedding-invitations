// Loading screen of the invitation (invitation.partials.page-loader): every picture of the page (lazy ones too),
// the pictures set in inline styles and the section background photos, plus the web fonts, load before the guest
// sees the cover. The count is shown in percent. A slow connection never keeps the guest out: after MAX_WAIT the
// page shows with what has arrived. Music and video stream later and are not waited for.
//
// pageReady resolves when the screen goes, so the entrance animations start in front of the guest, not behind it.

const MAX_WAIT = 15000;
const FADE = 400;

let resolveReady;
export const pageReady = new Promise((resolve) => (resolveReady = resolve));

function imageUrls() {
    const urls = new Set();

    document.querySelectorAll('img').forEach((img) => {
        img.loading = 'eager';
        const src = img.currentSrc || img.src;

        if (src) {
            urls.add(src);
        }
    });

    document.querySelectorAll('[style*="url("]').forEach((element) => {
        for (const [, url] of element.getAttribute('style').matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) {
            urls.add(new URL(url, document.baseURI).href);
        }
    });

    document.querySelectorAll('[data-inv-backdrop]').forEach((section) => urls.add(new URL(section.dataset.invBackdrop, document.baseURI).href));

    return [...urls].filter((url) => ! url.startsWith('data:'));
}

function load(url) {
    return new Promise((resolve) => {
        const image = new Image();
        image.onload = image.onerror = () => resolve();
        image.src = url;
    });
}

export function setupPageLoader() {
    const screen = document.querySelector('[data-inv-loader]');

    if (! screen) {
        resolveReady();

        return;
    }

    const progress = screen.querySelector('[data-inv-loader-progress]');
    const urls = imageUrls();
    const total = urls.length + 1;
    let done = 0;

    const tick = () => {
        done++;
        progress.textContent = `${Math.min(100, Math.round((done / total) * 100))}%`;
    };

    const finish = () => {
        if (screen.classList.contains('is-done')) {
            return;
        }

        screen.classList.add('is-done');
        document.documentElement.classList.remove('inv-loading');
        resolveReady();
        setTimeout(() => screen.remove(), FADE);
    };

    Promise.all([
        ...urls.map((url) => load(url).then(tick)),
        (document.fonts?.ready ?? Promise.resolve()).then(tick),
    ]).then(finish);

    setTimeout(finish, MAX_WAIT);
}
