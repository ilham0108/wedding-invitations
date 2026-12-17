<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Remembers that the user has seen a guide, so it does not open by itself again, on any device: the dashboard welcome
 * and the editor tour (their own columns), or a page tour of config/tours.php (users.tours_seen). Called by
 * resources/js/onboarding.js when the guide is closed or finished.
 */
class OnboardingController extends Controller
{
    private const COLUMNS = ['welcome' => 'onboarding_seen_at', 'editor' => 'editor_tour_seen_at'];

    public function seen(Request $request, string $guide): Response
    {
        $user = $request->user();

        if (! isset(self::COLUMNS[$guide])) {
            abort_unless(array_key_exists($guide, config('tours')), 404);

            $user->forceFill(['tours_seen' => array_values(array_unique([...($user->tours_seen ?? []), $guide]))])->save();

            return response()->noContent();
        }

        if ($user->{self::COLUMNS[$guide]} === null) {
            $user->forceFill([self::COLUMNS[$guide] => now()])->save();
        }

        return response()->noContent();
    }
}
