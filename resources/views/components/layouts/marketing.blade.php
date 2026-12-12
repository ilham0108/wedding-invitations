@props(['title' => null, 'description' => null, 'image' => null, 'footerEdge' => null])

{{-- $siteContact, $homeSections, $hasFaq and $footerPages come from the admin CMS (view composer in AppServiceProvider). --}}
@php
    $menu = array_filter([
        'demo' => $homeSections['demo'] ? __('Demo') : null,
        'templates' => $homeSections['templates'] ? __('Templates') : null,
        'how-it-works' => $homeSections['how-it-works'] ? __('How it works') : null,
        'features' => $homeSections['features'] ? __('Features') : null,
        'pricing' => $homeSections['pricing'] ? __('Pricing') : null,
        'faq' => $hasFaq ? __('FAQ') : null,
    ]);
    $socials = array_filter([
        'instagram' => ['fa-brands fa-instagram', 'Instagram'],
        'facebook' => ['fa-brands fa-facebook', 'Facebook'],
        'tiktok' => ['fa-brands fa-tiktok', 'TikTok'],
        'youtube' => ['fa-brands fa-youtube', 'YouTube'],
    ], fn (string $key): bool => filled($siteContact[$key] ?? null), ARRAY_FILTER_USE_KEY);
    $whatsapp = preg_replace('/\D+/', '', (string) ($siteContact['whatsapp'] ?? ''));
    $hasContact = filled($siteContact['email'] ?? null) || $whatsapp !== '' || filled($siteContact['address'] ?? null);
    $link = fn (string $anchor): string => route('home').'#'.$anchor;
    // Search and link-preview tags: the same title the browser tab shows, the URL without its query string.
    $fullTitle = $title ? $title.' · '.config('app.name') : config('app.name');
    $locale = app()->getLocale() === 'id' ? 'id_ID' : str_replace('-', '_', app()->getLocale());
@endphp

<x-layouts.base :title="$title" body-class="bg-mk-cream font-mk-sans text-mk-ink">
    <x-slot:head>
        {{-- Fraunces is self-hosted in app.css (its soft axes); Figtree and Caveat come from the font CDN. --}}
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|caveat:700&display=swap" rel="stylesheet">
        @if ($description)
            <meta name="description" content="{{ $description }}">
            <meta property="og:description" content="{{ $description }}">
        @endif
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:locale" content="{{ $locale }}">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:url" content="{{ url()->current() }}">
        @if ($image)
            <meta property="og:image" content="{{ url($image) }}">
            <meta name="twitter:card" content="summary_large_image">
        @else
            <meta name="twitter:card" content="summary">
        @endif
        {{ $head ?? '' }}
    </x-slot:head>

    <header class="sticky top-0 z-40 border-b-2 border-dashed border-mk-line bg-mk-cream/95" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:h-[4.5rem] sm:px-6">
            {{-- The logo gives way on narrow phones, so an uploaded wide logo never widens the page. --}}
            <a href="{{ route('home') }}" aria-label="{{ config('app.name') }}" class="min-w-0 overflow-hidden rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-mk-rose">
                @if ($hasUploadedLogo)
                    <x-logo height="h-10" class="max-w-full object-contain object-left" />
                @else
                    <x-marketing.brand />
                @endif
            </a>

            <nav class="hidden items-center gap-6 text-[0.95rem] font-medium text-mk-soft lg:flex" aria-label="{{ __('Main navigation') }}">
                @foreach ($menu as $anchor => $label)
                    <a href="{{ $link($anchor) }}" class="rounded py-2 transition hover:text-mk-rose-dark focus-visible:outline focus-visible:outline-2 focus-visible:outline-mk-rose">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex shrink-0 items-center gap-1 sm:gap-3">
                @auth
                    <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="mk-wig inline-flex h-11 items-center whitespace-nowrap rounded-full bg-mk-rose px-4 text-[0.95rem] font-semibold text-white shadow-[0_3px_0_#8e3a46] hover:bg-mk-rose-dark sm:px-5">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded py-2 text-[0.95rem] font-medium text-mk-soft hover:text-mk-rose-dark sm:inline">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="mk-wig inline-flex h-11 items-center whitespace-nowrap rounded-full bg-mk-rose px-4 text-[0.95rem] font-semibold text-white shadow-[0_3px_0_#8e3a46] hover:bg-mk-rose-dark sm:px-5">{{ __('Create Invitation') }}</a>
                @endauth
                {{-- Labelled from 430px; narrower phones keep the bars icon and the screen-reader label. --}}
                <button type="button" class="flex h-11 items-center gap-2 rounded-full border-2 border-mk-line bg-white px-3 text-[0.95rem] font-medium text-mk-ink transition hover:bg-mk-blush lg:hidden" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="mk-mobile-menu">
                    <i class="fa-solid" x-bind:class="open ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
                    <span class="max-[429px]:sr-only">{{ __('Menu') }}</span>
                </button>
            </div>
        </div>

        <nav id="mk-mobile-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms class="border-t-2 border-dashed border-mk-line bg-mk-cream px-4 pb-4 pt-2 font-medium lg:hidden" aria-label="{{ __('Main navigation') }}">
            @foreach ($menu as $anchor => $label)
                <a href="{{ $link($anchor) }}" x-on:click="open = false" class="block border-b border-dashed border-mk-line py-3 text-mk-soft hover:text-mk-rose-dark">{{ $label }}</a>
            @endforeach
            @guest
                <a href="{{ route('login') }}" class="block py-3 font-semibold text-mk-ink">{{ __('Log in') }}</a>
            @endguest
        </nav>
    </header>

    <main>
        {{ $slot }}
    </main>

    {{-- Footer: who we are and how to reach us, then one line of links; a lace edge joins it to the page. --}}
    <footer id="contact" class="mk-scallop scroll-mt-24 bg-mk-wine text-white" style="--mk-scallop: {{ $footerEdge ?? '#fbf6ef' }}">
        <div class="mx-auto max-w-6xl px-4 pb-10 pt-16 text-[0.95rem] sm:px-6 sm:pt-20">
            <div class="grid gap-10 md:grid-cols-[1.2fr_1fr] md:gap-16">
                <div class="space-y-4">
                    @if ($hasUploadedLogo)
                        <x-logo height="h-12" />
                    @else
                        <x-marketing.brand light />
                    @endif
                    @if (filled($siteContact['tagline'] ?? null))
                        <p class="max-w-sm leading-relaxed text-white/90">{{ $siteContact['tagline'] }}</p>
                    @endif
                </div>

                @if ($hasContact)
                    <div>
                        <p class="mk-hand text-3xl text-mk-blush-text">{{ __('questions before you start?') }}</p>
                        <div class="mt-3 space-y-1 text-white/90">
                            @if ($whatsapp !== '')
                                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="flex min-h-11 items-center gap-3 hover:text-white hover:underline"><i class="fa-brands fa-whatsapp w-4 text-mk-blush-text" aria-hidden="true"></i>{{ $siteContact['whatsapp'] }}</a>
                            @endif
                            @if (filled($siteContact['email'] ?? null))
                                <a href="mailto:{{ $siteContact['email'] }}" class="flex min-h-11 items-center gap-3 hover:text-white hover:underline"><i class="fa-regular fa-envelope w-4 text-mk-blush-text" aria-hidden="true"></i>{{ $siteContact['email'] }}</a>
                            @endif
                            @if (filled($siteContact['address'] ?? null))
                                <p class="flex items-start gap-3 py-2"><i class="fa-solid fa-location-dot mt-1 w-4 text-mk-blush-text" aria-hidden="true"></i>{{ $siteContact['address'] }}</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-10 flex flex-col gap-6 border-t-[1.5px] border-dashed border-mk-blush-text/40 pt-6 md:flex-row md:items-center md:justify-between">
                <nav class="flex flex-wrap gap-x-6" aria-label="{{ __('Footer') }}">
                    @foreach ($menu as $anchor => $label)
                        <a href="{{ $link($anchor) }}" class="inline-flex min-h-11 items-center text-white hover:underline">{{ $label }}</a>
                    @endforeach
                    @foreach ($footerPages as $footerPage)
                        <a href="{{ route('pages.show', $footerPage) }}" class="inline-flex min-h-11 items-center text-white hover:underline">{{ $footerPage->title }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center justify-between gap-6 md:justify-end">
                    @if ($socials)
                        <div class="flex gap-1 text-lg">
                            @foreach ($socials as $key => [$icon, $label])
                                <a href="{{ $siteContact[$key] }}" target="_blank" rel="noopener" class="flex h-11 w-11 items-center justify-center rounded-full text-white hover:bg-white/10" aria-label="{{ $label }}"><i class="{{ $icon }}" aria-hidden="true"></i></a>
                            @endforeach
                        </div>
                    @endif
                    <p class="text-sm text-white/90">&copy; {{ now()->year }} {{ config('app.name') }}</p>
                </div>
            </div>
        </div>
    </footer>
</x-layouts.base>
