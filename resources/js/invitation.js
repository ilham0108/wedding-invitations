// Public invitation bundle: Alpine only, no Livewire, kept small for fast mobile loads.
import Alpine from 'alpinejs';
import { setupCardLayout } from './card-layout';
import { setupCoverOpening } from './cover-opening';
import { setupDepthMotion } from './depth-motion';
import { setupNav } from './invitation-nav';
import { setupParticles } from './particles';
import { setupPageSwipe } from './page-swipe';
import { setupPhotoFrames } from './photo-frame';
import { setupTitleFit } from './title-fit';
import { setupCoverLock } from './cover-lock';
import { pageReady, setupPageLoader } from './page-loader';
import { setupAnalytics } from './analytics';
import { scrollToSection, setupSmoothScroll } from './smooth-scroll';

const pad = (value) => String(Math.max(0, value)).padStart(2, '0');

Alpine.data('countdown', (target) => ({
    days: '00',
    hours: '00',
    minutes: '00',
    seconds: '00',
    expired: false,
    timer: null,

    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
    },

    destroy() {
        clearInterval(this.timer);
    },

    tick() {
        const remaining = new Date(target).getTime() - Date.now();

        if (Number.isNaN(remaining) || remaining <= 0) {
            this.expired = true;
            clearInterval(this.timer);

            return;
        }

        const totalSeconds = Math.floor(remaining / 1000);
        this.days = pad(Math.floor(totalSeconds / 86400));
        this.hours = pad(Math.floor((totalSeconds % 86400) / 3600));
        this.minutes = pad(Math.floor((totalSeconds % 3600) / 60));
        this.seconds = pad(totalSeconds % 60);
    },
}));

Alpine.data('copyText', (text) => ({
    copied: false,

    async copy() {
        try {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        } catch {
            this.copied = false;
        }
    },
}));

// Entrance animations: reveal .inv-animate elements as they scroll into view (see invitation.css).
function setupAnimations() {
    const elements = [...document.querySelectorAll('.inv-animate')];
    const mode = document.body.dataset.invAnimation;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (! mode || mode === 'none' || reduced || ! ('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-shown'));

        return;
    }

    // "slide" alternates between entering from the left and from the right.
    elements.forEach((element, index) => (element.dataset.invSide = index % 2 ? 'right' : 'left'));

    // "reveal" hides a block with clip-path, and the browser counts a fully clipped block as never on screen, so an
    // IntersectionObserver would wait forever. Its box still moves, so check the boxes on every scroll (the page, the
    // sideways strip and the sections inside it, hence capture) and on every page turn.
    if (mode === 'reveal') {
        let waiting = elements;
        let queued = false;

        const check = () => {
            queued = false;
            waiting = waiting.filter((element) => {
                const box = element.getBoundingClientRect();
                const onScreen = box.top < window.innerHeight * 0.95 && box.bottom > 0 && box.left < window.innerWidth * 0.9 && box.right > window.innerWidth * 0.1;

                if (onScreen) {
                    element.classList.add('is-shown');
                }

                return ! onScreen;
            });

            if (waiting.length === 0) {
                window.removeEventListener('scroll', queue, { capture: true });
                window.removeEventListener('resize', queue);
                window.removeEventListener('inv-page-change', queue);
            }
        };

        const queue = () => {
            if (! queued) {
                queued = true;
                window.requestAnimationFrame(check);
            }
        };

        window.addEventListener('scroll', queue, { capture: true, passive: true });
        window.addEventListener('resize', queue, { passive: true });
        window.addEventListener('inv-page-change', queue);
        queue();

        return;
    }

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-shown');
            observer.unobserve(entry.target);
        }
    }), { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });

    elements.forEach((element) => observer.observe(element));
}

setupPageLoader();
setupAnalytics();
setupPageSwipe();
setupNav();

// Imported designs: data-inv-effect="next" moves to the following section.
document.addEventListener('click', (event) => {
    const from = event.target.closest?.('[data-inv-next]')?.closest('section');
    const next = from?.nextElementSibling;

    if (! next) {
        return;
    }

    event.preventDefault();

    if (window.invPages) {
        window.invPages.go(next);
    } else {
        scrollToSection(next, { opening: from.dataset.section === 'cover' });
    }
});

// Started once the loading screen is gone, so the cover's entrance plays in front of the guest.
pageReady.then(setupAnimations);

// Entrance of single elements in sections with their own animations (data-inv-anim, see invitation.css).
// The design's block animation stays still in those sections, so the elements are not animated twice.
function setupElementAnimations() {
    document.querySelectorAll('[data-inv-own-anim]').forEach((section) => {
        [section, ...section.querySelectorAll('.inv-animate')].forEach((element) => element.classList.add('is-shown'));
    });

    const elements = [...document.querySelectorAll('[data-inv-anim]')];
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (elements.some((element) => /left|right/.test(element.dataset.invAnim))) {
        document.querySelector('[data-inv-pages]')?.classList.add('inv-clip-sides');
    }

    if (reduced || ! ('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-in'));

        return;
    }

    const finish = (element) => element.classList.remove('inv-anim-run');

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (! entry.isIntersecting) {
            return;
        }

        const element = entry.target;
        observer.unobserve(element);
        element.classList.add('inv-anim-run', 'is-in');
        element.addEventListener('transitionend', (event) => event.target === element && finish(element));
        // Fallback when no transition ends (e.g. the element is not displayed): duration + delay is at most ~3 s.
        setTimeout(() => finish(element), 3500);
    }), { threshold: 0.12, rootMargin: '0px 0px -5% 0px' });

    elements.forEach((element) => observer.observe(element));
}

pageReady.then(setupElementAnimations);

// Preview wishes (PreviewGuestbook): send the form in the background, then swap in the wishes list of the freshly
// rendered page, so every design keeps its own list markup. Without JavaScript the form posts and reloads as usual.
function setupPreviewWishes() {
    document.querySelectorAll('form[data-inv-preview-wishes]').forEach((form) => {
        const status = form.querySelector('[data-inv-wish-status]');
        const errors = form.querySelector('[data-inv-wish-errors]');
        const button = form.querySelector('button[type="submit"]');

        const showErrors = (messages) => {
            errors.textContent = '';
            errors.append(...messages.map((text) => Object.assign(document.createElement('li'), { textContent: text })));
            errors.classList.toggle('hidden', messages.length === 0);
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            button.disabled = true;
            form.setAttribute('aria-busy', 'true');
            showErrors([]);
            status.textContent = '';

            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const body = await response.json().catch(() => ({}));

                if (! response.ok) {
                    showErrors(response.status === 422 ? Object.values(body.errors ?? {}).flat() : [form.dataset.errorText]);

                    return;
                }

                form.querySelector('[name="message"]').value = '';
                status.textContent = body.status ?? '';
                await refreshWishesList(form);
            } catch {
                showErrors([form.dataset.errorText]);
            } finally {
                button.disabled = false;
                form.removeAttribute('aria-busy');
            }
        });
    });
}

async function refreshWishesList(form) {
    const section = form.closest('section');
    const current = section?.querySelector('[data-inv-wishes-list]');

    if (! current) {
        return;
    }

    const html = await (await fetch(location.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } })).text();
    const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector(`#${CSS.escape(section.id)} [data-inv-wishes-list]`);

    if (! fresh) {
        return;
    }

    // The new list is already on screen: show it at once instead of waiting for an entrance.
    fresh.querySelectorAll('[data-inv-anim]').forEach((element) => element.classList.add('is-in'));
    fresh.querySelectorAll('.inv-animate').forEach((element) => element.classList.add('is-shown'));
    current.replaceWith(document.importNode(fresh, true));
}

setupPreviewWishes();
setupPhotoFrames();
setupTitleFit();
setupCoverLock();
setupSmoothScroll();

// Background photos that change while scrolling (invitation.partials.scroll-backdrop): show the
// photo of the last section that reached the middle of the screen; sections without one keep it.
function setupScrollBackdrop() {
    const root = document.querySelector('[data-inv-backdrop-root]');

    if (! root) {
        return;
    }

    const layers = [...root.querySelectorAll('[data-photo]')];
    const sections = [...document.querySelectorAll('section[data-section]')];
    let active;

    const load = (layer) => {
        if (layer.dataset.src) {
            layer.style.backgroundImage = layer.dataset.src;
            delete layer.dataset.src;
        }
    };

    const pages = window.invPages?.pages;

    const update = () => {
        const line = window.innerHeight * 0.5;
        const middle = pages ? pages.getBoundingClientRect().left + pages.clientWidth * 0.5 : 0;
        let photo = null;
        let overlay = null;

        for (const section of sections) {
            const box = section.getBoundingClientRect();

            if (pages ? box.left >= middle : box.top > line) {
                break;
            }

            if (section.dataset.invBackdrop) {
                photo = section.dataset.invBackdrop;
                overlay = section.dataset.invBackdropOverlay ?? null;
            }
        }

        // The overlay over the photo follows the section that brought it (designs style [data-overlay]). The holder
        // gets it too, for designs that darken the holder (older browsers have no :has() to look inside it).
        if (overlay) {
            root.dataset.overlay = overlay;
            root.parentElement.dataset.invOverlay = overlay;
        } else {
            delete root.dataset.overlay;
            delete root.parentElement.dataset.invOverlay;
        }

        if (photo === active) {
            return;
        }

        active = photo;
        layers.forEach((layer) => {
            const isActive = layer.dataset.photo === photo;

            if (isActive) {
                load(layer);
            }

            layer.classList.toggle('is-active', isActive);
        });
    };

    let queued = false;
    (pages ?? window).addEventListener('scroll', () => {
        if (! queued) {
            queued = true;
            window.requestAnimationFrame(() => {
                queued = false;
                update();
            });
        }
    }, { passive: true });
    window.addEventListener('resize', update);
    window.addEventListener('hashchange', update);
    window.addEventListener('load', () => {
        // Images and fonts may have moved the sections (and the browser may have jumped to an anchor).
        update();
        // Load the remaining photos once the page is ready, so later switches are instant.
        setTimeout(() => layers.forEach(load), 1500);
    });
    update();
}

setupScrollBackdrop();

// Ornaments that "rise" slide in once their section scrolls into view (invitation.partials.ornaments).
function setupOrnaments() {
    const groups = document.querySelectorAll('[data-inv-ornaments]');

    if (! ('IntersectionObserver' in window)) {
        groups.forEach((group) => group.classList.add('is-shown'));

        return;
    }

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-shown');
            observer.unobserve(entry.target);
        }
    }), { threshold: 0.2 });

    groups.forEach((group) => observer.observe(group));
}

setupOrnaments();
// After setupPageSwipe, which sets window.invPages for the sideways strip.
setupDepthMotion();
setupCardLayout();
setupCoverOpening();
setupParticles();

// Background music (invitation.partials.music). Browsers only allow sound after the guest interacts,
// so the song starts when the guest opens the cover, or on the first tap, click or key press when no cover is locked.
function setupMusic() {
    const root = document.querySelector('[data-inv-music]');

    if (! root) {
        return;
    }

    const audio = root.querySelector('audio');
    const toggle = root.querySelector('[data-inv-music-toggle]');
    const startAt = Number(root.dataset.start) || 0;
    const loop = root.dataset.loop === '1';
    // Only the chosen part plays: from startAt for "clip" seconds (0 = to the end of the song).
    const clip = Number(root.dataset.clip) || 0;
    const endAt = clip > 0 ? startAt + clip : Infinity;
    let started = false;
    let pausedByPage = false;

    // Player cards under the quote (invitation.partials.music-player) drive this same audio.
    const players = [...document.querySelectorAll('[data-inv-music-player]')];
    const toggles = [toggle, ...players.map((player) => player.querySelector('[data-inv-player-toggle]'))];

    const render = () => {
        const playing = ! audio.paused;

        toggles.forEach((button) => {
            button.setAttribute('aria-pressed', String(playing));
            button.setAttribute('aria-label', playing ? button.dataset.labelPause : button.dataset.labelPlay);
        });
        players.forEach((player) => player.classList.toggle('is-playing', playing));
    };

    if (startAt > 0) {
        audio.addEventListener('loadedmetadata', () => { audio.currentTime = Math.min(startAt, audio.duration || startAt); }, { once: true });
    }

    const play = () => {
        started = true;

        audio.play().then(() => stopAutoplay()).catch((error) => {
            // Blocked by the browser: the next interaction tries again.
            if (error.name === 'NotAllowedError') {
                started = false;
            }
        });
    };

    audio.addEventListener('play', render);
    audio.addEventListener('pause', render);
    audio.addEventListener('ended', () => {
        if (loop) {
            audio.currentTime = startAt;
            audio.play().catch(() => {});
        }
    });
    // At the end of the chosen part: back to its start, playing on when it repeats.
    audio.addEventListener('timeupdate', () => {
        if (started && audio.currentTime >= endAt) {
            audio.currentTime = startAt;
            if (! loop) {
                audio.pause();
            }
        }
    });

    // On a touch screen the start of a touch (pointerdown, touchstart) does not allow sound yet, only lifting the
    // finger does, and a swipe may not. So these stay on until the song really plays (see play).
    const interactions = ['touchend', 'click', 'keydown'];
    // The cover still waits for its open button (cover-lock.js, designs/mocha-glass.js).
    const coverLocked = () => document.documentElement.classList.contains('inv-locked') || document.body.classList.contains('mg-locked');
    const firstInteraction = (event) => {
        if (coverLocked()) {
            return;
        }

        // The play buttons have their own handler, which would pause a song started here.
        if (audio.paused && ! toggles.some((button) => button.contains(event.target))) {
            play();
        }
    };
    const stopAutoplay = () => interactions.forEach((type) => document.removeEventListener(type, firstInteraction));

    const togglePlayback = () => {
        stopAutoplay();
        audio.paused ? play() : audio.pause();
    };

    toggles.forEach((button) => button.addEventListener('click', togglePlayback));
    setupMusicPlayers(players, audio, clip > 0 ? { start: startAt, length: clip } : null, () => {
        if (! started) {
            play();
        }
    });

    if (root.dataset.autoplay === '1') {
        // Bubble phase: the tap that opens the cover has unlocked it by the time it gets here.
        interactions.forEach((type) => document.addEventListener(type, firstInteraction));
        // Fetched while the guest is still on the cover (after the pictures), so the song starts without a wait.
        pageReady.then(() => (audio.preload = 'auto'));
    } else {
        // Editor preview: editing never starts the song, but opening the cover does, as on the real page.
        document.addEventListener('click', (event) => {
            if (! started && event.target.closest?.('[data-inv-open], [data-mg-open], section[data-section="cover"] [data-inv-next]')) {
                play();
            }
        }, true);
    }

    // Pause while the tab is hidden and resume when the guest comes back.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && ! audio.paused) {
            pausedByPage = true;
            audio.pause();
        } else if (! document.hidden && pausedByPage) {
            pausedByPage = false;
            audio.play().catch(() => {});
        }
    });
}

setupMusic();

window.Alpine = Alpine;
Alpine.start();

// Player cards under the quote (invitation.partials.music-player): progress, times, seeking and skipping on the
// invitation's single song. Seeking or skipping before the song has played starts it, then moves to the spot.
// With a chosen part ($part: { start, length } in seconds) the card shows and seeks within that part only.
function setupMusicPlayers(players, audio, part, ensureStarted) {
    if (players.length === 0) {
        return;
    }

    const format = (seconds) => {
        if (! Number.isFinite(seconds)) {
            return '--:--';
        }

        const whole = Math.max(0, Math.floor(seconds));

        return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`;
    };

    const whenReady = (callback) => {
        if (audio.readyState >= 1) {
            callback();
        } else {
            audio.addEventListener('loadedmetadata', callback, { once: true });
        }
    };

    // The card's timeline: the whole song, or only the chosen part.
    const offset = () => part?.start ?? 0;
    const length = () => (part ? Math.min(part.length, Math.max(0, (audio.duration || Infinity) - part.start)) : audio.duration);

    const moveTo = (seconds) => {
        ensureStarted();
        whenReady(() => {
            const end = part ? offset() + length() : audio.duration || seconds;
            audio.currentTime = Math.min(Math.max(offset(), seconds), end - (part ? 0.25 : 0));
        });
    };

    const update = () => {
        const duration = length();
        const elapsed = Math.max(0, audio.currentTime - offset());
        const percent = Number.isFinite(duration) && duration > 0 ? Math.min(100, (elapsed / duration) * 100) : 0;

        players.forEach((player) => {
            const seek = player.querySelector('[data-inv-player-seek]');

            // Leave the slider alone while the guest is dragging it.
            if (document.activeElement !== seek || ! seek.matches(':active')) {
                seek.value = String(percent);
            }

            seek.style.setProperty('--inv-player-progress', `${percent}%`);
            seek.setAttribute('aria-valuetext', `${format(elapsed)} / ${format(duration)}`);
            player.querySelector('[data-inv-player-current]').textContent = format(elapsed);
            player.querySelector('[data-inv-player-duration]').textContent = format(duration);
        });
    };

    ['timeupdate', 'loadedmetadata', 'durationchange', 'seeked'].forEach((type) => audio.addEventListener(type, update));

    players.forEach((player) => {
        const seek = player.querySelector('[data-inv-player-seek]');

        seek.addEventListener('input', () => {
            const ratio = Number(seek.value) / 100;
            seek.style.setProperty('--inv-player-progress', `${ratio * 100}%`);

            ensureStarted();
            whenReady(() => {
                audio.currentTime = offset() + Math.min(ratio * length(), length() - (part ? 0.25 : 0));
            });
        });

        player.querySelectorAll('[data-inv-player-skip]').forEach((button) => {
            button.addEventListener('click', () => moveTo(audio.currentTime + Number(button.dataset.invPlayerSkip)));
        });
    });
}
