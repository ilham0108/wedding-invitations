{{--
    Shared page for an invitation guests cannot open (invitation.expired, invitation.offline): a sealed envelope
    on cream, a handwritten line, the heading and a short message.
--}}
@php($heart = 'M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z')

<x-layouts.base :title="$title" body-class="bg-paper">
    <main class="flex min-h-screen flex-col items-center justify-center px-6 py-16 text-center">
        <div class="relative h-28 w-40 -rotate-[4deg] overflow-hidden rounded-2xl border-2 border-ink bg-white shadow-[4px_4px_0_#3a2a2e]" aria-hidden="true">
            <div class="h-14 bg-accent-soft [clip-path:polygon(0_0,100%_0,50%_100%)]"></div>
            <div class="absolute left-1/2 top-8 flex h-11 w-11 -translate-x-1/2 items-center justify-center rounded-full bg-accent">
                <svg class="h-5 w-5 fill-white" viewBox="0 0 24 24"><path d="{{ $heart }}" /></svg>
            </div>
        </div>
        <p class="mt-8 -rotate-2 font-hand text-[1.75rem] leading-tight text-accent">{{ $eyebrow }}</p>
        <h1 class="mt-1 font-display text-[2rem] leading-tight text-ink">{{ $heading }}</h1>
        <p class="mt-3 max-w-sm leading-relaxed text-ink-soft">{{ $message }}</p>
        <x-ui.button :href="route('home')" variant="secondary" class="mt-8">{{ __('Visit :app', ['app' => config('app.name')]) }}</x-ui.button>
    </main>
</x-layouts.base>
