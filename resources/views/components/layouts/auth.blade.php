{{--
    Sign-in pages (login, register, password, verification) in the marketing look: the form sits in an
    envelope card sealed with a wax heart, like the closing card of the home page. $aside: an optional
    panel beside the card on wide screens (below it on phones).
--}}
@props(['title', 'subtitle' => null, 'showStatus' => true])

@php($heart = 'M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z')

<x-layouts.base :title="$title" body-class="bg-mk-cream font-mk-sans text-mk-ink">
    <div class="relative flex min-h-screen flex-col overflow-hidden">
        <svg class="absolute left-[6%] top-28 hidden h-8 w-8 fill-[#f3c6c3] sm:block" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>
        <svg class="absolute bottom-24 right-[7%] hidden h-6 w-6 rotate-[20deg] fill-mk-petal sm:block" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $heart }}" /></svg>

        <header class="relative mx-auto flex w-full max-w-5xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
            <a href="{{ route('home') }}" aria-label="{{ config('app.name') }}" class="min-w-0 rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-mk-rose">
                @if ($hasLogo)
                    <x-logo height="h-10" class="max-w-full object-contain object-left" />
                @else
                    <x-marketing.brand />
                @endif
            </a>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 shrink-0 items-center rounded-full px-3 text-[15px] font-medium text-mk-soft hover:bg-mk-blush hover:text-mk-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ __('Back to home') }}</a>
        </header>

        <main class="relative flex flex-1 items-center justify-center px-4 pb-16 pt-4 sm:px-6">
            <div @class(['grid w-full items-center gap-10', 'max-w-[28rem]' => ! isset($aside), 'max-w-[28rem] lg:max-w-5xl lg:grid-cols-[1fr_28rem] lg:gap-16' => isset($aside)])>
                <div class="lg:order-2">
                    <div class="relative overflow-hidden rounded-3xl border-2 border-mk-ink bg-white shadow-[6px_6px_0_#3a2a2e]">
                        <div class="h-16 bg-mk-blush [clip-path:polygon(0_0,100%_0,50%_100%)]" aria-hidden="true"></div>
                        <div class="absolute left-1/2 top-9 flex h-14 w-14 -translate-x-1/2 items-center justify-center rounded-full bg-mk-rose shadow-[0_0_0_4px_#fff,0_0_0_6px_#b04a57]" aria-hidden="true">
                            <svg class="h-6 w-6 fill-white" viewBox="0 0 24 24"><path d="{{ $heart }}" /></svg>
                        </div>

                        <div class="px-6 pb-8 pt-12 sm:px-8">
                            <div class="text-center">
                                <h1 class="mk-serif text-[1.9rem] leading-tight text-mk-ink">{{ $title }}</h1>
                                @if ($subtitle)
                                    <p class="mx-auto mt-2 max-w-xs text-[15px] leading-relaxed text-mk-soft">{{ $subtitle }}</p>
                                @endif
                            </div>

                            @if ($showStatus && session('status'))
                                <div class="mt-5 rounded-xl bg-mk-sage px-4 py-3 text-sm text-mk-sage-ink" role="status">{{ session('status') }}</div>
                            @endif

                            <div class="mt-7">
                                {{ $slot }}
                            </div>
                        </div>
                    </div>

                    @isset($footer)
                        <div class="mt-6 text-center">{{ $footer }}</div>
                    @endisset
                </div>

                @isset($aside)
                    <div class="lg:order-1">{{ $aside }}</div>
                @endisset
            </div>
        </main>
    </div>
</x-layouts.base>
