<div class="space-y-5">
    @if ($type === 'cover')
        {{-- While the cover is open, a freely placed photo can be dragged in the preview (cover-photo-drag.js). --}}
        <div hidden data-cover-photo-editor="{{ $sectionUlid }}" x-data
            x-on:cover-photo-placed.window="$event.detail.section === @js($sectionUlid) && $wire.placeCoverPhoto($event.detail.x, $event.detail.y, $event.detail.width, $event.detail.tilt)"></div>
    @endif
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-display text-xl text-ink">{{ __($label) }}</h2>
        <span class="text-xs text-muted">
            <span wire:loading.remove>@if ($savedAt)<i class="fa-solid fa-check text-emerald-600" aria-hidden="true"></i> {{ __('Saved') }}@endif</span>
            <span wire:loading><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i></span>
        </span>
    </div>

    @if (count($variants) > 1)
        <div>
            <p class="mb-2 text-sm font-medium text-ink">{{ __('Layout') }}</p>
            <div class="flex rounded-full border-2 border-ink bg-white p-0.5">
                @foreach ($variants as $option)
                    <button type="button" wire:click="$set('variant', '{{ $option }}')"
                        @class(['min-h-9 flex-1 rounded-full px-2 text-xs font-semibold capitalize', 'bg-ink text-white' => $variant === $option, 'text-ink-soft hover:bg-accent-soft' => $variant !== $option]) aria-pressed="{{ $variant === $option ? 'true' : 'false' }}">{{ __(str_replace('-', ' ', $option)) }}</button>
                @endforeach
            </div>
        </div>
    @endif

    @include('livewire.partials.section-fields')

    @include('livewire.partials.illustration-picker')
</div>
