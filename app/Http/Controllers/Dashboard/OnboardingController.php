<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Remembers that the user has seen a guide (dashboard welcome or editor tour), so it does not open by itself again,
 * on any device. Called by resources/js/onboarding.js when the guide is closed or finished.
 */
class OnboardingController extends Controller
{
    private const COLUMNS = ['welcome' => 'onboarding_seen_at', 'editor' => 'editor_tour_seen_at'];

    public function seen(Request $request, string $guide): Response
    {
        abort_unless(isset(self::COLUMNS[$guide]), 404);

        $user = $request->user();

        if ($user->{self::COLUMNS[$guide]} === null) {
            $user->forceFill([self::COLUMNS[$guide] => now()])->save();
        }

        return response()->noContent();
    }
}
