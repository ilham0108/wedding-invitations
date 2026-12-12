{{--
    The part of the song that plays (resources/js/music-clip.js): a length (whole song or a number of seconds)
    and a box dragged along the song's waveform to choose where that part starts.
    $url: the chosen song; $start, $clip: the saved part; $lengths: config("invitation.music.clip_lengths");
    $maxStart: config("invitation.music.max_start_at"); $save: the Livewire method taking (startAt, clip).
    wire:ignore keeps Alpine's state while Livewire re-renders the panel; a new song gets a new key.
--}}
<div wire:key="music-clip-{{ md5($url) }}" wire:ignore class="space-y-3"
    x-data="musicClip(@js(['url' => $url, 'start' => $start, 'clip' => $clip, 'maxStart' => $maxStart, 'save' => $save]))">
    <div class="flex items-baseline justify-between gap-3">
        <p class="text-sm font-medium text-ink">{{ __('Part that plays') }}</p>
        <span class="text-xs tabular-nums text-muted" x-text="label"></span>
    </div>

    <div role="radiogroup" aria-label="{{ __('Length') }}" class="flex flex-wrap gap-1.5">
        @foreach ($lengths as $length)
            <button type="button" role="radio" x-on:click="setLength({{ $length }})" x-bind:aria-checked="clip === {{ $length }} ? 'true' : 'false'"
                x-bind:class="clip === {{ $length }} ? 'border-ink bg-ink text-white' : 'border-line text-ink-soft hover:bg-paper hover:text-ink'"
                class="min-h-9 rounded-full border px-3 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                {{ $length === 0 ? __('Whole song') : __(':seconds sec', ['seconds' => $length]) }}
            </button>
        @endforeach
    </div>

    <div class="flex items-center gap-3">
        <button type="button" x-on:click="toggle()" x-bind:disabled="! ready"
            x-bind:aria-label="playing ? @js(__('Stop')) : @js(__('Listen to this part'))"
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-ink text-white transition-opacity disabled:opacity-40">
            <i class="fa-solid text-sm" x-bind:class="playing ? 'fa-stop' : 'fa-play'" aria-hidden="true"></i>
        </button>

        <div x-ref="track" x-on:pointerdown="grab($event)" class="relative h-14 flex-1 cursor-pointer touch-none select-none rounded-lg bg-paper">
            <div class="absolute inset-x-1 inset-y-2 flex items-center gap-px" aria-hidden="true">
                <template x-for="(peak, bar) in peaks" x-bind:key="bar">
                    <span class="flex-1 rounded-full transition-colors" x-bind:class="inside(bar) ? 'bg-ink' : 'bg-ink/20'"
                        x-bind:style="`height: ${Math.max(10, peak * 100)}%`"></span>
                </template>
            </div>

            <div x-ref="box" data-clip-box role="slider" tabindex="0" x-on:keydown="key($event)"
                aria-label="{{ __('Start of the part that plays') }}" aria-valuemin="0"
                x-bind:aria-valuemax="latestStart" x-bind:aria-valuenow="start" x-bind:aria-valuetext="label"
                x-bind:style="`left: ${left}%; width: ${width}%`"
                class="absolute inset-y-0 cursor-grab rounded-lg border-2 border-sage bg-sage/10 active:cursor-grabbing focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"></div>

            <span x-show="playing" x-cloak class="pointer-events-none absolute inset-y-1 w-0.5 rounded-full bg-red-600" x-bind:style="{ left: playhead + '%' }" aria-hidden="true"></span>
        </div>
    </div>

    <p class="text-xs text-muted" x-show="ready">{{ __('Drag the box, or use the arrow keys, to choose the part of the song that plays.') }}</p>
    <p class="text-xs text-muted" x-show="! ready">{{ __('Loading the song…') }}</p>
</div>
