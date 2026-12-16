<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\Analytics\InvitationAnalytics;
use App\Services\Subscription\SubscriptionLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    /**
     * Analytics of one of the user's invitations (?invitation=ULID) over a period (?period=7|30|90|all), rules.md
     * section 54. Plans without the "analytics" feature see what it offers instead; events are recorded either way,
     * so an upgrade shows the history at once.
     */
    public function index(Request $request, InvitationAnalytics $analytics, SubscriptionLimitService $limits): View
    {
        Gate::authorize('viewAny', Invitation::class);

        $invitations = $request->user()->invitations()->latest('updated_at')->get(['id', 'ulid', 'user_id', 'title', 'timezone', 'created_at']);
        $selected = $invitations->firstWhere('ulid', $request->string('invitation')->toString()) ?? $invitations->first();
        $period = in_array($request->string('period')->toString(), InvitationAnalytics::PERIODS, true) ? $request->string('period')->toString() : '30';
        $enabled = $limits->enabled($request->user(), 'analytics');

        if ($selected !== null) {
            Gate::authorize('update', $selected);
        }

        return view('dashboard.analytics.index', [
            'invitations' => $invitations,
            'selected' => $selected,
            'period' => $period,
            'enabled' => $enabled,
            'summary' => $selected !== null && $enabled ? $analytics->summary($selected, $period) : null,
        ]);
    }
}
