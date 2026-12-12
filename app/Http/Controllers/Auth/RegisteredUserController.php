<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Plan;
use App\Services\GoogleLoginService;
use App\Services\SystemSettings;
use App\Services\UserRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(SystemSettings $settings, GoogleLoginService $google): View
    {
        $freePlan = Plan::query()->active()->where('is_free', true)->ordered()->first();

        return view('auth.register', [
            'registrationOpen' => $settings->registrationOpen(),
            'googleEnabled' => $google->enabled(),
            // What the free plan includes, shown beside the form: only built features it really grants.
            'freeFeatures' => collect($freePlan?->resolvedFeatures() ?? [])
                ->filter(fn (mixed $value, string $key): bool => $value !== false && $value !== 0 && ! (config("plans.features.{$key}.coming_soon") ?? false) && config("plans.features.{$key}") !== null)
                ->all(),
            'features' => config('plans.features'),
        ]);
    }

    /**
     * Handle an incoming registration request; refused while the admin has closed registration.
     */
    public function store(RegisterRequest $request, UserRegistrationService $registration, SystemSettings $settings): RedirectResponse
    {
        if (! $settings->registrationOpen()) {
            return to_route('register');
        }

        $user = $registration->registerClient($request->safe()->only(['name', 'email', 'password']));

        Auth::login($user);

        return to_route('dashboard');
    }
}
