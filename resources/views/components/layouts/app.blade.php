@props(['area' => 'dashboard', 'title' => null, 'eyebrow' => null, 'fullWidth' => false])

@php
    $navigation = config("navigation.{$area}", []);
@endphp

<x-layouts.base :title="$title">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen lg:flex">
        {{-- Mobile drawer backdrop --}}
        <div x-cloak x-show="sidebarOpen" x-transition.opacity x-on:click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-ink/40 lg:hidden"></div>

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[16.5rem] -translate-x-full flex-col border-r-2 border-dashed border-line bg-paper transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
            x-bind:class="{ 'translate-x-0': sidebarOpen }">
            <div class="flex h-[4.25rem] items-center justify-between gap-2 px-5">
                <a href="{{ route('home') }}" class="flex min-w-0 items-center rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent" aria-label="{{ config('app.name') }}">
                    @if ($hasLogo)
                        <x-logo height="h-8" />
                    @else
                        <x-marketing.brand />
                    @endif
                </a>
                @if ($area === 'admin')
                    <span class="font-hand -rotate-6 rounded-full bg-accent px-2.5 text-lg leading-snug text-white">{{ __('admin') }}</span>
                @endif
            </div>

            <nav class="flex-1 space-y-1.5 overflow-y-auto px-3 py-3" aria-label="{{ __('Main navigation') }}">
                @foreach ($navigation as $item)
                    @if ($item['route'])
                        @php($isActive = request()->routeIs($item['active'] ?? $item['route']))
                        <a href="{{ route($item['route']) }}"
                            @class(['nav-item', 'nav-item-active' => $isActive])
                            @if ($isActive) aria-current="page" @endif>
                            <i class="{{ $item['icon'] }} w-4 text-center" aria-hidden="true"></i>
                            {{ __($item['label']) }}
                            @if ($isActive)
                                <svg class="ml-auto h-3 w-3 fill-accent" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z" /></svg>
                            @endif
                        </a>
                    @else
                        <span class="nav-item nav-item-disabled" aria-disabled="true">
                            <i class="{{ $item['icon'] }} w-4 text-center" aria-hidden="true"></i>
                            {{ __($item['label']) }}
                            <span class="font-hand ml-auto text-lg leading-none text-accent-hover">{{ __('coming soon') }}</span>
                        </span>
                    @endif
                @endforeach
            </nav>

            @if ($area === 'dashboard' && $sidebarPlan)
                {{-- The plan in use, as a tilted note; links to the plans page. --}}
                <div class="mx-3 mb-3 -rotate-[1.5deg] rounded-[22px] bg-accent-soft px-4 py-3.5">
                    <p class="font-hand text-xl leading-none text-accent-hover">{{ __('your plan') }}</p>
                    <p class="mt-1 font-display text-[1.35rem] leading-tight text-ink">{{ $sidebarPlan['name'] }}</p>
                    @if ($sidebarPlan['limit'] !== null)
                        <p class="mt-1 text-[13px] text-ink-soft">{{ __(':used of :limit invitations used', ['used' => Number::format($sidebarPlan['used']), 'limit' => Number::format($sidebarPlan['limit'])]) }}</p>
                    @endif
                    <a href="{{ route('dashboard.subscription.index') }}" class="mt-2 inline-flex min-h-8 items-center rounded text-sm font-bold text-accent-hover underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent">{{ __('See other plans') }}</a>
                </div>
            @endif

            @if ($user->isSuperAdmin())
                <div class="border-t-2 border-dashed border-line p-3">
                    @if ($area === 'admin')
                        <a href="{{ route('dashboard') }}" class="nav-item"><i class="fa-solid fa-arrow-right-arrow-left w-4 text-center" aria-hidden="true"></i>{{ __('Client dashboard') }}</a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="nav-item"><i class="fa-solid fa-shield-halved w-4 text-center" aria-hidden="true"></i>{{ __('Admin panel') }}</a>
                    @endif
                </div>
            @endif
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- No blur: the header is solid cream with the dashed line of the marketing header. --}}
            <header class="sticky top-0 z-30 flex h-[4.25rem] items-center gap-3 border-b-2 border-dashed border-line bg-paper px-4 sm:px-6 lg:px-8">
                <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-line bg-white text-ink hover:bg-accent-soft lg:hidden" x-on:click="sidebarOpen = true" aria-label="{{ __('Open navigation') }}">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>

                <div class="ml-auto flex items-center gap-2">
                    <x-ui.dropdown width="w-72">
                        <x-slot:trigger>
                            <button type="button" class="relative flex h-11 w-11 items-center justify-center rounded-full border-2 border-line bg-white text-ink hover:bg-accent-soft" aria-label="{{ __('Notifications') }}">
                                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                                @if ($hasUnreadNotifications)
                                    <span class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-accent ring-2 ring-white"></span>
                                @endif
                            </button>
                        </x-slot:trigger>
                        @forelse ($notifications as $notification)
                            <a href="{{ $notification['url'] }}" class="block px-4 py-2.5 hover:bg-accent-soft">
                                <p class="text-sm font-medium text-ink">{{ $notification['title'] }}</p>
                                <p class="text-xs text-ink-soft">{{ $notification['message'] }}</p>
                                <p class="mt-0.5 text-[11px] text-muted">{{ $notification['time'] }}</p>
                            </a>
                        @empty
                            <p class="px-4 py-6 text-center text-sm text-muted">{{ __('You have no new notifications.') }}</p>
                        @endforelse
                        @if ($notifications)
                            <form method="POST" action="{{ route('dashboard.notifications.read') }}" class="border-t-[1.5px] border-dashed border-line">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 text-center text-sm font-semibold text-accent-hover hover:bg-accent-soft">{{ __('Mark all as read') }}</button>
                            </form>
                        @endif
                    </x-ui.dropdown>

                    {{-- Help: the guides (client dashboard, the current page's tour) and the support email. --}}
                    <x-ui.dropdown width="w-64">
                        <x-slot:trigger>
                            <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full border-2 border-line bg-white text-ink hover:bg-accent-soft" aria-label="{{ __('Help') }}" title="{{ __('Help') }}">
                                <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                            </button>
                        </x-slot:trigger>
                        @if ($area === 'dashboard' && $onboarding)
                            <button type="button" x-on:click="open = false; $dispatch('open-onboarding')" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-ink-soft hover:bg-accent-soft">
                                <i class="fa-solid fa-signs-post w-4 text-center text-accent-hover" aria-hidden="true"></i>{{ __('Guide: making an invitation') }}
                            </button>
                            @if (request()->routeIs('dashboard.invitations.edit'))
                                <button type="button" x-on:click="open = false; $dispatch('start-editor-tour')" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-ink-soft hover:bg-accent-soft">
                                    <i class="fa-solid fa-hand-pointer w-4 text-center text-accent-hover" aria-hidden="true"></i>{{ __('Guide: this editor') }}
                                </button>
                            @endif
                        @endif
                        @if ($pageTour)
                            <button type="button" x-on:click="open = false; $dispatch('start-page-tour')" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-ink-soft hover:bg-accent-soft">
                                <i class="fa-solid fa-hand-pointer w-4 text-center text-accent-hover" aria-hidden="true"></i>{{ __('Guide: this page') }}
                            </button>
                        @endif
                        <a href="mailto:{{ config('app.support_email', config('mail.from.address')) }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-ink-soft hover:bg-accent-soft">
                            <i class="fa-regular fa-envelope w-4 text-center text-accent-hover" aria-hidden="true"></i>{{ __('Contact support') }}
                        </a>
                    </x-ui.dropdown>

                    <x-ui.dropdown>
                        <x-slot:trigger>
                            <button type="button" class="flex h-11 items-center gap-2 rounded-full border-2 border-line bg-white py-1 pl-1 pr-3 hover:bg-accent-soft">
                                <span class="flex h-[2.1rem] w-[2.1rem] items-center justify-center rounded-full bg-accent font-display text-base uppercase text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                                <span class="hidden text-sm font-semibold text-ink sm:block">{{ $user->name }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px] text-ink-soft" aria-hidden="true"></i>
                            </button>
                        </x-slot:trigger>
                        <div class="border-b-[1.5px] border-dashed border-line px-4 py-2.5">
                            <p class="truncate text-sm font-medium text-ink">{{ $user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2.5 text-sm text-ink-soft hover:bg-accent-soft">{{ __('Settings') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2.5 text-left text-sm text-ink-soft hover:bg-accent-soft">{{ __('Log out') }}</button>
                        </form>
                    </x-ui.dropdown>
                </div>
            </header>

            {{-- Content uses the full width of the screen; forms keep their own readable width. --}}
            <main @class(['w-full flex-1', 'px-4 py-8 sm:px-6 lg:px-10 lg:py-10 2xl:px-12' => ! $fullWidth])>
                @if ($title)
                    <div class="mb-9 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            @if ($eyebrow)
                                <p class="font-hand -rotate-2 text-[1.75rem] leading-tight text-accent">{{ $eyebrow }}</p>
                            @endif
                            <h1 class="font-display text-[2rem] leading-tight text-ink sm:text-[2.5rem]">{{ $title }}</h1>
                            {{ $subtitle ?? '' }}
                        </div>
                        {{ $actions ?? '' }}
                    </div>
                @endif

                {{ $slot }}
            </main>

            @if ($area === 'dashboard' && $onboarding)
                @include('dashboard.partials.onboarding-welcome')
            @endif

            {{-- The current page's tooltip tour (config/tours.php). --}}
            @if ($pageTour)
                @include('partials.tour', ['factory' => 'pageTour', 'startEvent' => 'start-page-tour', 'autoStart' => $pageTour['autoStart'], 'seenUrl' => $pageTour['seenUrl'], 'steps' => $pageTour['steps']])
            @endif
        </div>
    </div>
</x-layouts.base>
