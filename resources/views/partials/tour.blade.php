{{--
    A tooltip tour (resources/js/onboarding.js guidedTour): a spotlight on one [data-tour] part at a time and a tip
    beside it. $factory: the Alpine data (editorTour, pageTour); $startEvent: the window event that starts it again (help
    menu); $autoStart, $seenUrl, $steps (target, title, text, optional panel). wire:ignore: Livewire updates of the page
    leave a running tour alone.
--}}
<div wire:ignore x-data="{{ $factory }}(@js(['autoStart' => $autoStart, 'seenUrl' => $seenUrl, 'steps' => $steps]))"
    x-on:{{ $startEvent }}.window="start()" x-on:keydown.escape.window="active && finish()" x-on:resize.window="active && place()" x-on:scroll.window="active && place()">
    <template x-if="active">
        <div>
            {{-- Spotlight: a hole in the dimmed page around the part being explained. --}}
            <div class="pointer-events-none fixed z-[70] rounded-[22px] shadow-[0_0_0_4px_#b04a57,0_0_0_9999px_rgb(58_42_46/0.5)] motion-safe:transition-all motion-safe:duration-300"
                x-bind:style="`top:${box.top}px;left:${box.left}px;width:${box.width}px;height:${box.height}px`" aria-hidden="true"></div>

            <div x-ref="tip" role="dialog" aria-modal="false" aria-labelledby="{{ $factory }}-title" tabindex="-1"
                class="fixed z-[71] w-[min(20rem,calc(100vw-2rem))] rounded-[22px] border-2 border-ink bg-white p-4 shadow-[5px_5px_0_#3a2a2e] focus:outline-none"
                x-bind:style="`top:${tip.top}px;left:${tip.left}px`">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-hand text-xl text-accent" x-text="@js(__(':current of :total')).replace(':current', index + 1).replace(':total', steps.length)"></span>
                    <span class="flex gap-1.5" aria-hidden="true">
                        <template x-for="(step, i) in steps" :key="i">
                            <span class="h-2 rounded-full transition-all" x-bind:class="i === index ? 'w-5 bg-accent' : 'w-2 bg-line'"></span>
                        </template>
                    </span>
                </div>
                <h3 id="{{ $factory }}-title" class="mt-1.5 font-display text-xl text-ink" x-text="steps[index].title"></h3>
                <p class="mt-1.5 text-sm leading-relaxed text-ink-soft" x-text="steps[index].text"></p>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <button type="button" x-on:click="finish()" class="min-h-10 rounded text-sm font-semibold text-muted underline underline-offset-4 hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent">{{ __('Skip the guide') }}</button>
                    <span class="flex gap-2">
                        <button type="button" x-show="index > 0" x-on:click="back()" class="inline-flex h-10 items-center rounded-full border-2 border-ink bg-white px-4 text-sm font-semibold text-ink hover:bg-accent-soft focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">{{ __('Back') }}</button>
                        <button type="button" x-on:click="next()" class="inline-flex h-10 items-center rounded-full bg-accent px-4 text-sm font-semibold text-white shadow-[0_3px_0_#8e3a46] hover:bg-accent-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            x-text="index === steps.length - 1 ? @js(__('Done')) : @js(__('Next'))"></button>
                    </span>
                </div>
            </div>
        </div>
    </template>
</div>
