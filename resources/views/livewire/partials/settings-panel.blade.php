{{-- Rendered inside InvitationEditor; binds to $settings. $sharePreview: what a chat app shows for the link. --}}
<div class="space-y-5">
    <div>
        <p class="-rotate-2 font-hand text-2xl leading-none text-accent">{{ __('this invitation') }}</p>
        <h2 class="mt-1 font-display text-xl text-ink">{{ __('Invitation settings') }}</h2>
    </div>

    <x-ui.field name="settings.title" for="settings_title" :label="__('Invitation title')">
        <input id="settings_title" type="text" wire:model.live.debounce.700ms="settings.title" maxlength="120"
            class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
    </x-ui.field>

    <x-ui.field name="settings.timezone" for="settings_timezone" :label="__('Event timezone')" :hint="__('The countdown and event times use this timezone.')">
        <select id="settings_timezone" wire:model.live="settings.timezone" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
            @foreach ($timezones as $timezone)
                <option value="{{ $timezone }}">{{ $timezone }}</option>
            @endforeach
        </select>
    </x-ui.field>

    <section class="overflow-hidden rounded-[22px] border-2 border-ink shadow-[4px_4px_0_#3a2a2e]" aria-labelledby="share-heading">
        <div class="bg-accent-soft px-4 pb-2.5 pt-3.5">
            <h3 id="share-heading" class="font-hand text-[1.6rem] leading-none text-accent-hover">{{ __('search & sharing') }}</h3>
            <p class="mt-1 text-xs text-ink-soft">{{ __('Shown when the link is shared on WhatsApp or social media.') }}</p>
        </div>

        <div class="space-y-4 p-4">
            @if ($sharePreview)
                {{-- Link preview, as a chat bubble shows it; updates after each autosave of the fields below. --}}
                <figure class="-rotate-1 rounded-2xl bg-[#e7f7dc] p-2">
                    <div class="overflow-hidden rounded-xl bg-white">
                        @if ($sharePreview['image'])
                            <img src="{{ $sharePreview['image'] }}" alt="" width="1200" height="630" class="aspect-[1200/630] w-full object-cover">
                        @endif
                        <div class="px-3 py-2">
                            <p class="line-clamp-2 text-[13px] font-bold text-ink">{{ $sharePreview['title'] }}</p>
                            <p class="mt-0.5 line-clamp-2 text-xs text-ink-soft">{{ $sharePreview['description'] }}</p>
                            <p class="mt-0.5 text-[11px] text-muted">{{ $sharePreview['host'] }}</p>
                        </div>
                    </div>
                    <figcaption class="mx-1 mt-1 font-hand text-lg leading-tight text-[#3f4d33]">{{ __('this is how it looks in WhatsApp') }}</figcaption>
                </figure>
            @endif

            <x-ui.field name="settings.meta_title" for="settings_meta_title" :label="__('Share title (optional)')">
                <input id="settings_meta_title" type="text" wire:model.live.debounce.700ms="settings.meta_title" maxlength="120"
                    class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
            </x-ui.field>

            <x-ui.field name="settings.meta_description" for="settings_meta_description" :label="__('Share description (optional)')">
                <textarea id="settings_meta_description" rows="3" wire:model.live.debounce.700ms="settings.meta_description" maxlength="300"
                    class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage"></textarea>
            </x-ui.field>

            <label class="flex items-center gap-4">
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-semibold text-ink">{{ __('Allow search engines') }}</span>
                    <span class="mt-0.5 block text-xs text-muted">{{ __('Off by default. When on, Google may list this invitation.') }}</span>
                </span>
                <input type="checkbox" role="switch" wire:model.live="settings.allow_search_indexing" class="switch">
            </label>
        </div>
    </section>
</div>
