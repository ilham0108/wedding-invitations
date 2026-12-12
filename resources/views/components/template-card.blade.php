@php($frame = ['frameWidth' => \App\View\Components\TemplateCard::FRAME_WIDTH, 'frameHeight' => \App\View\Components\TemplateCard::FRAME_HEIGHT])

@if ($compact)
    {{-- Marketing showcase: a taped polaroid. The name's link covers the whole card and opens the template preview. --}}
    <div {{ $attributes->class('mk-pol group relative block rounded-md bg-white p-3 pb-4 shadow-[0_12px_24px_-14px_rgb(58_42_46/0.45)]') }}>
        <span class="absolute -top-3 left-1/2 z-10 h-5 w-[4.5rem] -translate-x-1/2 -rotate-[4deg] bg-[#f3c6c3]/75" aria-hidden="true"></span>
        <div class="relative aspect-[9/14] overflow-hidden rounded-sm">
            @include('components.template-card-cover', $frame)
            @if ($template->is_premium)
                <span class="absolute right-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-mk-ink">{{ __('Premium') }}</span>
            @endif
        </div>
        <a href="{{ route('templates.preview', $template) }}" target="_blank" rel="noopener" class="mk-hand mt-2.5 block text-2xl leading-none text-mk-ink after:absolute after:inset-0 after:rounded-md focus-visible:outline-none focus-visible:after:outline focus-visible:after:outline-[3px] focus-visible:after:outline-offset-4 focus-visible:after:outline-mk-rose">{{ $template->name }}</a>
        <p class="mt-1 text-[13px] text-mk-soft">{{ $template->category->name }} · {{ $template->is_premium ? __('Premium') : __('Free') }}</p>
    </div>
@else
<article {{ $attributes->class('group overflow-hidden rounded-3xl border-2 border-ink bg-white shadow-[4px_4px_0_#3a2a2e] transition hover:-translate-y-1 motion-reduce:hover:translate-y-0') }}>
    <div class="relative aspect-[9/14]">
        @include('components.template-card-cover', $frame)
        <a href="{{ route('templates.preview', $template) }}" target="_blank" rel="noopener" aria-label="{{ __('Preview') }}: {{ $template->name }}" class="absolute inset-0 flex items-start justify-center pt-4">
            <span class="rounded-full bg-ink px-3 py-1 text-[11px] text-white opacity-0 transition group-hover:opacity-100">{{ __('Preview') }}</span>
        </a>
    </div>

    <div class="flex items-center justify-between gap-3 p-4">
        <div class="min-w-0">
            <h3 class="truncate font-medium text-ink">{{ $template->name }}</h3>
            <p class="text-xs text-muted">{{ $template->category->name }}</p>
        </div>
        @if ($template->is_premium)
            <x-ui.badge variant="accent">{{ __('Premium') }}</x-ui.badge>
        @endif
    </div>

    @if ($useUrl)
        <div class="flex gap-2 px-4 pb-4">
            <x-ui.button :href="route('templates.preview', $template)" variant="secondary" size="sm" class="flex-1" target="_blank">{{ __('Preview') }}</x-ui.button>
            <x-ui.button :href="$useUrl" size="sm" class="flex-1">{{ __('Use Template') }}</x-ui.button>
        </div>
    @endif
</article>
@endif
