{{--
    Preview size controls shared by the template builder and the invitation editor (resources/js/preview-devices.js,
    spread into the page's Alpine data). Device, a phone size to test on, and the collision check whose findings
    are listed here and outlined in red inside the preview.
--}}
{{-- Section names for the findings list ("Sampul · Raka & Sinta"), read by preview-devices.js. --}}
<div class="hidden flex-wrap items-center gap-2 lg:flex" data-section-labels="{{ json_encode(collect(config('invitation.sections'))->map(fn (array $section): string => __($section['label']))) }}">
    <div class="flex rounded-full border-2 border-ink bg-white p-0.5" role="group" aria-label="{{ __('Preview device') }}">
        @foreach (['mobile' => ['fa-solid fa-mobile-screen', __('Phone screen')], 'tablet' => ['fa-solid fa-tablet-screen-button', __('Tablet')], 'desktop' => ['fa-solid fa-desktop', __('Desktop')]] as $mode => [$icon, $label])
            <button type="button" x-on:click="setDevice('{{ $mode }}')" class="h-9 rounded-full px-3 text-sm"
                x-bind:class="device === '{{ $mode }}' ? 'bg-ink text-white' : 'text-ink-soft hover:bg-accent-soft'"
                x-bind:aria-pressed="(device === '{{ $mode }}').toString()" aria-label="{{ $label }}" title="{{ $label }}">
                <i class="{{ $icon }}" aria-hidden="true"></i>
            </button>
        @endforeach
    </div>

    <label x-show="device === 'mobile'" class="flex items-center gap-2 text-xs text-ink-soft">
        <span class="sr-only">{{ __('Phone size') }}</span>
        <select x-on:change="setPhoneSize($event.target.value)" class="h-9 rounded-full border-2 border-[#b3838a] bg-white py-0 pl-3 pr-8 text-xs text-ink focus:border-accent focus:ring-accent">
            @foreach (['fit' => __('Fit the panel'), '320x568' => __('Small phone :size', ['size' => '320 × 568']), '360x640' => __('Phone :size', ['size' => '360 × 640']), '375x667' => __('Phone :size', ['size' => '375 × 667']), '390x844' => __('Phone :size', ['size' => '390 × 844']), '430x932' => __('Large phone :size', ['size' => '430 × 932'])] as $value => $label)
                <option value="{{ $value }}" x-bind:selected="phoneSize === '{{ $value }}'">{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <div class="relative">
        <button type="button" x-on:click="collisions ? clearCollisions() : checkCollisions()" x-bind:disabled="checking"
            class="inline-flex h-9 items-center gap-2 rounded-full border-2 border-ink bg-white px-3 text-xs font-semibold text-ink hover:bg-accent-soft disabled:opacity-60"
            x-bind:aria-expanded="(collisions !== null).toString()">
            <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
            <span x-text="checking ? @js(__('Checking…')) : (collisions ? @js(__('Hide check')) : @js(__('Check overlaps')))">{{ __('Check overlaps') }}</span>
        </button>

        <div x-cloak x-show="collisions !== null" class="absolute right-0 top-11 z-40 w-72 rounded-2xl border-2 border-ink bg-white p-3 text-sm shadow-[4px_4px_0_#3a2a2e]" role="status">
            <template x-if="collisions && collisions.length === 0">
                <p class="text-[#3f4d33]"><i class="fa-solid fa-check mr-1.5" aria-hidden="true"></i>{{ __('No text is covered by an ornament at this size.') }}</p>
            </template>
            <template x-if="collisions && collisions.length > 0">
                <div>
                    <p class="font-semibold text-red-800">{{ __('Ornaments cover text here (outlined in red):') }}</p>
                    <ul class="mt-2 space-y-1">
                        <template x-for="item in collisions" :key="item.id">
                            <li>
                                <button type="button" x-on:click="showCollision(item.id)" class="flex w-full items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-left hover:bg-accent-soft">
                                    <span class="truncate" x-text="item.label"></span>
                                    <span class="shrink-0 rounded-full bg-red-100 px-2 text-xs font-semibold text-red-800" x-text="item.count"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                    <p class="mt-2 text-xs text-muted">{{ __('Only the front layer is checked; back-layer pictures sit behind the text on purpose.') }}</p>
                </div>
            </template>
        </div>
    </div>
</div>
