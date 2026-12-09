// Decoration "particles": petals and/or gold sparkles that fall once over the page when the guest opens the
// invitation (the cover's open button, the same openers as cover-opening.js), or once after loading when the page
// has no opener. Each burst is over within five seconds and leaves nothing running. Colors come from the theme:
// petals in the primary and background colors, sparkles in the secondary color.
// Off under prefers-reduced-motion and on still pages (the body says "none").

const OPENERS = '[data-inv-open], section[data-section="cover"] [data-inv-next]';
// New particles keep coming for this long, and the whole burst ends here (fading out over the last part).
const SPAWN_MS = 1600;
const TOTAL_MS = 5000;
const FADE_MS = 900;

export function setupParticles() {
    const kind = document.body.dataset.invParticles;

    if (! kind || kind === 'none' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    let running = false;

    const burst = () => {
        if (running) {
            return;
        }

        running = true;
        play(kind).finally(() => (running = false));
    };

    document.addEventListener('click', (event) => event.target.closest?.(OPENERS) && burst(), true);
    window.addEventListener('inv-cover-open', burst);

    if (! document.querySelector(`${OPENERS}, [data-mg-open]`)) {
        setTimeout(burst, 600);
    }
}

function themeColor(name, fallback) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
}

function play(kind) {
    const canvas = document.createElement('canvas');
    canvas.className = 'inv-particles';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.append(canvas);

    const context = canvas.getContext('2d');
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    const width = window.innerWidth;
    const height = window.innerHeight;
    canvas.width = width * ratio;
    canvas.height = height * ratio;
    context.scale(ratio, ratio);

    const petalColors = [themeColor('--inv-primary', '#8e1524'), themeColor('--inv-bg', '#fcf8f3'), themeColor('--inv-secondary', '#d9b65c')];
    const sparkleColor = themeColor('--inv-secondary', '#d9b65c');
    const petals = kind === 'petals' || kind === 'both' ? Math.round(Math.min(26, width / 16)) : 0;
    const sparkles = kind === 'sparkles' || kind === 'both' ? Math.round(Math.min(40, width / 10)) : 0;

    // Spread over the spawn time; each falls fast enough to leave the screen before the burst ends.
    const fall = (height + 60) / ((TOTAL_MS - SPAWN_MS) / 1000);
    const particles = [
        ...Array.from({ length: petals }, () => ({
            petal: true, x: Math.random() * width, y: -20 - Math.random() * 40, size: 7 + Math.random() * 8,
            color: petalColors[Math.floor(Math.random() * petalColors.length)], speed: fall * (0.75 + Math.random() * 0.4),
            sway: 18 + Math.random() * 26, swayRate: 1 + Math.random() * 1.6, turn: Math.random() * Math.PI, spin: (Math.random() - 0.5) * 3,
            flip: Math.random() * Math.PI, flipRate: 2 + Math.random() * 3, start: Math.random() * SPAWN_MS,
        })),
        ...Array.from({ length: sparkles }, () => ({
            petal: false, x: Math.random() * width, y: -10 - Math.random() * 30, size: 1.2 + Math.random() * 2,
            color: sparkleColor, speed: fall * (0.55 + Math.random() * 0.4), sway: 8 + Math.random() * 12, swayRate: 1.5 + Math.random(),
            twinkle: Math.random() * Math.PI, start: Math.random() * SPAWN_MS,
        })),
    ];

    return new Promise((resolve) => {
        const begin = performance.now();

        const frame = (now) => {
            const elapsed = now - begin;
            context.clearRect(0, 0, width, height);
            context.globalAlpha = elapsed > TOTAL_MS - FADE_MS ? Math.max(0, (TOTAL_MS - elapsed) / FADE_MS) : 1;

            particles.forEach((particle) => {
                const time = (elapsed - particle.start) / 1000;

                if (time < 0) {
                    return;
                }

                const x = particle.x + Math.sin(time * particle.swayRate + (particle.turn ?? particle.twinkle)) * particle.sway;
                const y = particle.y + time * particle.speed;

                if (particle.petal) {
                    // The petal turns over as it falls: its width shrinks and grows like a card seen edge-on.
                    context.save();
                    context.translate(x, y);
                    context.rotate(particle.turn + time * particle.spin);
                    context.scale(Math.max(0.18, Math.abs(Math.cos(particle.flip + time * particle.flipRate))), 1);
                    context.fillStyle = particle.color;
                    context.beginPath();
                    context.ellipse(0, 0, particle.size * 0.62, particle.size, 0, 0, Math.PI * 2);
                    context.fill();
                    context.globalAlpha *= 0.35;
                    context.fillStyle = '#ffffff';
                    context.beginPath();
                    context.ellipse(-particle.size * 0.18, -particle.size * 0.25, particle.size * 0.2, particle.size * 0.45, 0, 0, Math.PI * 2);
                    context.fill();
                    context.restore();
                } else {
                    context.save();
                    context.globalAlpha *= 0.45 + 0.55 * Math.abs(Math.sin(time * 4 + particle.twinkle));
                    context.fillStyle = particle.color;
                    context.beginPath();
                    context.arc(x, y, particle.size, 0, Math.PI * 2);
                    context.fill();
                    context.restore();
                }
            });

            if (elapsed < TOTAL_MS) {
                requestAnimationFrame(frame);
            } else {
                canvas.remove();
                resolve();
            }
        };

        requestAnimationFrame(frame);
    });
}
