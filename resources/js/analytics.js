// Reports what guests do on their invitation (rules.md section 53) to InvitationTrackController. Only guests' pages
// carry data-inv-track (never previews or editors). sendBeacon survives the guest leaving the page, e.g. when a
// WhatsApp or Maps link opens another app. What counts:
//   invitation_view   the page opened; guest_open too when it is a personal link
//   rsvp_open         the guest starts filling in the RSVP form (once)
//   gallery_view      the gallery comes into view (once)
//   whatsapp_click / maps_click / gift_click   each tap on such a link or button
// The server drops bots and the owner's own visits, and keeps no personal data (App\Services\Analytics\AnalyticsTracker).

const WHATSAPP = /(^|\/\/)(wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com)|^whatsapp:/i;
const MAPS = /(google\.[a-z.]+\/maps|maps\.google\.|maps\.app\.goo\.gl|goo\.gl\/maps|waze\.com|maps\.apple\.com)/i;

export function setupAnalytics() {
    const url = document.body.dataset.invTrack;

    if (! url || ! navigator.sendBeacon) {
        return;
    }

    const send = (event) => {
        const data = new FormData();
        data.append('event', event);
        navigator.sendBeacon(url, data);
    };
    const once = new Set();
    const sendOnce = (event) => once.has(event) || (once.add(event), send(event));

    send('invitation_view');

    if ('invTrackGuest' in document.body.dataset) {
        send('guest_open');
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest?.('a[href]');
        const href = link?.getAttribute('href') ?? '';

        if (WHATSAPP.test(href)) {
            send('whatsapp_click');
        } else if (MAPS.test(href)) {
            send('maps_click');
        } else if (event.target.closest?.('section[data-section="gift"] :is(a, button)')) {
            send('gift_click');
        }
    }, true);

    document.querySelectorAll('section[data-section="rsvp"]').forEach((section) => {
        section.addEventListener('focusin', (event) => event.target.closest('form') && sendOnce('rsvp_open'));
    });

    const gallery = document.querySelector('section[data-section="gallery"]');

    if (gallery && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                sendOnce('gallery_view');
                observer.disconnect();
            }
        }, { threshold: 0.3 });

        observer.observe(gallery);
    }
}
