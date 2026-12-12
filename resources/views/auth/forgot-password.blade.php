<x-layouts.auth :title="__('Forgot your password?')" :subtitle="__('Enter your email and we will send you a link to choose a new password.')">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <x-ui.field name="email" :label="__('Email')">
            <x-ui.input name="email" type="email" required autofocus />
        </x-ui.field>

        <x-ui.button variant="accent" size="lg" class="w-full">{{ __('Email reset link') }}</x-ui.button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="rounded text-[15px] font-semibold text-mk-rose-dark underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ __('Back to log in') }}</a>
    </x-slot:footer>
</x-layouts.auth>
