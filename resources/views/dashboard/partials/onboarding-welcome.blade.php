{{--
    Dashboard welcome guide (data from AppServiceProvider::onboarding()). Opens by itself once for a new account,
    then from the help menu ("open-onboarding" event). Closing it tells the server, so it stays closed on every device.
--}}
@php
    $current = collect($onboarding['steps'])->search(fn (array $step): bool => ! $step['done']);
    $heart = 'M12 21s-7-4.4-9.5-9C.8 8.6 2.6 4.5 6.4 4.5c2.2 0 3.6 1.3 4.6 2.8 1-1.5 2.4-2.8 4.6-2.8 3.8 0 5.6 4.1 3.9 7.5C19 16.6 12 21 12 21z';
@endphp

<div x-data="onboardingWelcome(@js(['open' => $onboarding['open'], 'seenUrl' => $onboarding['seenUrl']]))"
    x-on:open-onboarding.window="show()" x-on:keydown.escape.window="open && close()">
    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-ink/45 px-4 py-10 sm:py-16"
        x-on:click.self="close()">
        <div role="dialog" aria-modal="true" aria-labelledby="onboarding-title" x-trap.noscroll="open"
            class="relative w-full max-w-[38rem] overflow-hidden rounded-[30px] border-2 border-ink bg-white shadow-[8px_8px_0_#3a2a2e]">
            <div class="h-16 bg-accent-soft [clip-path:polygon(0_0,100%_0,50%_100%)]" aria-hidden="true"></div>
            <div class="absolute left-1/2 top-[2.1rem] flex h-14 w-14 -translate-x-1/2 items-center justify-center rounded-full bg-accent shadow-[0_0_0_4px_#fff,0_0_0_6px_#b04a57]" aria-hidden="true">
                <svg class="h-6 w-6 fill-white" viewBox="0 0 24 24"><path d="{{ $heart }}" /></svg>
            </div>
            <button type="button" x-on:click="close()" class="absolute right-4 top-3.5 flex h-10 w-10 items-center justify-center rounded-full border-2 border-ink bg-white text-ink hover:bg-accent-soft focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-accent" aria-label="{{ __('Close the guide') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>

            <div class="px-5 pb-7 pt-10 sm:px-10">
                <p class="-rotate-2 text-center font-hand text-[1.8rem] leading-tight text-accent">{{ __('hi, :name! welcome', ['name' => str($user->name)->before(' ')]) }}</p>
                <h2 id="onboarding-title" class="mt-1 text-center font-display text-[1.65rem] leading-tight text-ink sm:text-[1.85rem]">{{ __('Four steps until your invitation reaches your guests') }}</h2>

                <ol class="mt-6 space-y-2.5">
                    @foreach ($onboarding['steps'] as $index => $step)
                        <li @class([
                            'flex flex-wrap items-start gap-x-4 gap-y-3 rounded-[20px] px-4 py-3.5',
                            'bg-[#e7ecdf]' => $step['done'],
                            'border-2 border-ink bg-white shadow-[3px_3px_0_#3a2a2e]' => $index === $current,
                        ])>
                            @if ($step['done'])
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#5f7050] text-white"><i class="fa-solid fa-check" aria-hidden="true"></i><span class="sr-only">{{ __('Done') }}:</span></span>
                            @else
                                <span @class(['flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-display text-lg', 'bg-accent text-white' => $index === $current, 'border-2 border-[#b3838a] text-ink-soft' => $index !== $current])>{{ $index + 1 }}</span>
                            @endif
                            <div class="min-w-0 flex-1 basis-52">
                                <p @class(['font-bold text-ink', 'line-through decoration-ink/40' => $step['done']])>{{ $step['title'] }}</p>
                                <p class="mt-0.5 text-sm leading-relaxed text-ink-soft">{{ $step['text'] }}</p>
                            </div>
                            @if ($step['done'])
                                <span class="font-hand text-xl text-[#3f4d33]">{{ __('done!') }}</span>
                            @elseif ($index === $current)
                                <a href="{{ $step['url'] }}" x-on:click="close()" class="inline-flex h-10 items-center whitespace-nowrap rounded-full bg-ink px-4 text-sm font-semibold text-white hover:bg-ink-soft focus-visible:outline focus-visible:outline-[3px] focus-visible:outline-offset-2 focus-visible:outline-accent">{{ $step['action'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="font-hand text-xl text-accent-hover">{{ __('open it again any time from the ? button') }}</p>
                    <x-ui.button type="button" variant="secondary" x-on:click="close()">{{ $current === false ? __('Close') : __('Later') }}</x-ui.button>
                </div>
            </div>
        </div>
    </div>
</div>
