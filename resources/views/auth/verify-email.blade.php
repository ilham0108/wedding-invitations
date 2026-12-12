<x-layouts.auth :title="__('Verify your email')" :show-status="false"
    :subtitle="__('We sent a verification link to your email address. Click it to activate your dashboard.')">
    @if (session('status') === 'verification-link-sent')
        <div class="mb-5 rounded-xl bg-mk-sage px-4 py-3 text-sm text-mk-sage-ink" role="status">
            {{ __('A new verification link has been sent to your email address.') }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button variant="accent" size="lg">{{ __('Resend email') }}</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button variant="secondary" size="lg">{{ __('Log out') }}</x-ui.button>
        </form>
    </div>
</x-layouts.auth>
