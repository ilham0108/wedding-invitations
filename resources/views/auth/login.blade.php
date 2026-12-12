<x-layouts.auth :title="__('Welcome back')" :subtitle="__('Log in to manage your invitations.')">
    @if ($googleEnabled)
        <x-auth.google-button :label="__('Continue with Google')" />
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <x-ui.field name="email" :label="__('Email')">
            <x-ui.input name="email" type="email" required autofocus autocomplete="username" />
        </x-ui.field>

        <x-ui.field name="password" :label="__('Password')">
            <x-ui.input name="password" type="password" required autocomplete="current-password" />
        </x-ui.field>

        <div class="flex items-center justify-between">
            <label for="remember" class="inline-flex min-h-11 items-center gap-2.5 text-sm text-mk-soft">
                <input id="remember" type="checkbox" name="remember" class="h-5 w-5 rounded border-2 border-[#b3838a] text-mk-rose focus:ring-mk-rose">
                {{ __('Remember me') }}
            </label>

            <a href="{{ route('password.request') }}" class="rounded text-sm font-semibold text-mk-rose-dark underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ __('Forgot password?') }}</a>
        </div>

        <x-ui.button variant="accent" size="lg" class="w-full">{{ __('Log in') }}</x-ui.button>
    </form>

    <x-slot:footer>
        <p class="text-[15px] text-mk-soft">
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}" class="rounded font-semibold text-mk-rose-dark underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ __('Create one') }}</a>
        </p>
    </x-slot:footer>
</x-layouts.auth>
