{{-- Marketing wordmark: the app name in the soft serif with a small heart, used until the admin uploads a logo. --}}
@props(['light' => false])

<span data-mk-wordmark {{ $attributes->class(['inline-flex items-center gap-1.5', 'text-white' => $light, 'text-mk-ink' => ! $light]) }}>
    <span class="mk-serif text-[1.35rem] leading-none sm:text-[1.75rem]">{{ config('app.name') }}</span>
    <svg viewBox="0 0 24 24" class="h-[1.1rem] w-[1.1rem] shrink-0 fill-mk-petal" aria-hidden="true">
        <path d="M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z" />
    </svg>
</span>
