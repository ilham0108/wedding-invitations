<?php

namespace App\Http\Controllers;

use App\Enums\AnalyticsEvent;
use App\Models\Invitation;
use App\Services\Analytics\AnalyticsTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Events the public invitation page reports with navigator.sendBeacon (resources/js/analytics.js). Anonymous and
 * without CSRF (bootstrap/app.php): it only adds a count, never reads or changes anything else.
 */
class InvitationTrackController extends Controller
{
    public function __invoke(Request $request, string $slug, AnalyticsTracker $tracker): Response
    {
        $data = $request->validate(['event' => ['required', 'string', Rule::in(AnalyticsEvent::fromPage())]]);
        $invitation = Invitation::query()->publiclyVisible()->where('slug', $slug)->with('user:id')->first(['id', 'user_id', 'status', 'published_at']);

        if ($invitation !== null) {
            $tracker->record($invitation, AnalyticsEvent::from($data['event']), $request);
        }

        return response()->noContent();
    }
}
