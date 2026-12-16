<?php

namespace App\Services\Analytics;

use App\Enums\AnalyticsEvent;
use App\Jobs\TrackAnalytics;
use App\Models\Invitation;
use Illuminate\Http\Request;

/**
 * Records what guests do on a public invitation (rules.md section 53) without keeping personal data: no IP, no user
 * agent and no guest. The device is reduced to mobile, tablet or desktop, and the visitor to a hash of IP and user
 * agent salted with the app key and the day, so a visitor can be told apart within one day and never followed
 * across days. Bots and link-preview crawlers (WhatsApp fetches every link it shows) and the owner's own visits are
 * not counted.
 */
class AnalyticsTracker
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|whatsapp|facebookexternalhit|facebot|telegram|twitterbot|linkedin|discord|skype|embedly|headless|lighthouse|curl|wget|python|go-http|java\//i';

    public function record(Invitation $invitation, AnalyticsEvent $event, Request $request): void
    {
        $agent = (string) $request->userAgent();

        if ($agent === '' || preg_match(self::BOTS, $agent) === 1 || $request->user()?->is($invitation->user)) {
            return;
        }

        TrackAnalytics::dispatch(
            $invitation->getKey(),
            $event->value,
            substr(hash_hmac('sha256', now()->toDateString().'|'.$request->ip().'|'.$agent, (string) config('app.key')), 0, 16),
            $this->device($agent),
            now()->toDateTimeString(),
        );
    }

    public function device(string $agent): string
    {
        return match (true) {
            preg_match('/ipad|tablet|kindle|silk|playbook|android(?!.*mobile)/i', $agent) === 1 => 'tablet',
            preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $agent) === 1 => 'mobile',
            default => 'desktop',
        };
    }
}
