<x-layouts.auth :title="__('Create your account')" :subtitle="__('Start building beautiful digital invitations.')">
    @unless ($registrationOpen)
        <div class="rounded-xl bg-mk-blush p-4 text-sm text-mk-soft" role="status">
            <p class="font-semibold text-mk-ink">{{ __('Registration is currently closed.') }}</p>
            <p class="mt-1">{{ __('New accounts cannot be created at the moment. If you already have an account, you can log in.') }}</p>
        </div>
    @else
    @if ($googleEnabled)
        <x-auth.google-button :label="__('Sign up with Google')" />
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <x-ui.field name="name" :label="__('Full name')">
            <x-ui.input name="name" required autofocus autocomplete="name" />
        </x-ui.field>

        <x-ui.field name="email" :label="__('Email')">
            <x-ui.input name="email" type="email" required autocomplete="username" />
        </x-ui.field>

        <x-ui.field name="password" :label="__('Password')" :hint="__('At least 8 characters.')">
            <x-ui.input name="password" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.field name="password_confirmation" :label="__('Confirm password')">
            <x-ui.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.button variant="accent" size="lg" class="w-full">{{ __('Create account') }}</x-ui.button>
    </form>
    @endunless

    @if ($registrationOpen && $freeFeatures !== [])
        <x-slot:aside>
            {{-- What a new account gets right away, from the free plan in the database. --}}
            <div class="relative mx-auto max-w-md lg:mx-0">
                <p class="mk-eyebrow">{{ __('starts free, no card needed') }}</p>
                <h2 class="mk-serif mt-2 text-[2rem] leading-[1.12] text-mk-ink sm:text-[2.4rem]">{{ __('What the free plan includes') }}</h2>
                <ul class="mt-6 rounded-[28px] bg-mk-blush p-6">
                    @foreach ($freeFeatures as $key => $value)
                        <li @class(['flex items-start gap-3 py-3', 'border-t-[1.5px] border-dashed border-[#e9b8b4]' => ! $loop->first])>
                            <svg class="mt-1 h-4 w-4 shrink-0 fill-mk-rose" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z" /></svg>
                            <span class="text-[15px] text-mk-ink">
                                @if ($features[$key]['type'] === 'limit')
                                    <span class="font-bold">{{ $value === null ? __('Unlimited') : Number::format($value) }}</span>
                                @endif
                                {{ __($features[$key]['label']) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
                <p class="mk-hand mt-5 text-[1.6rem] leading-tight text-mk-rose-dark">{{ __('upgrade only when your guest list grows') }}</p>
            </div>
        </x-slot:aside>
    @endif

    <x-slot:footer>
        <p class="text-[15px] text-mk-soft">
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}" class="rounded font-semibold text-mk-rose-dark underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ __('Log in') }}</a>
        </p>
    </x-slot:footer>
</x-layouts.auth>
