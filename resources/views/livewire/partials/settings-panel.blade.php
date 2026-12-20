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

                {{-- The picture of the link (ShareImage): automatic, the couple side by side, a section's photo or an own upload. --}}
                @php($tile = 'block overflow-hidden rounded-lg border-2 border-line transition peer-checked:border-accent peer-checked:ring-2 peer-checked:ring-accent/30 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent group-hover:border-ink/40')
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-ink">{{ __('Photo when the link is shared') }}</legend>
                    <div class="grid grid-cols-3 gap-2">
                        <label class="group cursor-pointer">
                            <input type="radio" name="share_image" value="" wire:model.live="shareImage" class="peer sr-only">
                            <span class="{{ $tile }}"><span class="flex h-16 items-center justify-center bg-paper text-lg text-ink-soft"><i class="fa-regular fa-images" aria-hidden="true"></i></span></span>
                            <span class="mt-1 block truncate text-xs text-ink-soft peer-checked:font-semibold peer-checked:text-ink">{{ __('Automatic') }}</span>
                        </label>
                        @if ($sharePreview['pair'])
                            <label class="group cursor-pointer">
                                <input type="radio" name="share_image" value="{{ \App\Services\Invitation\ShareImage::COUPLE }}" wire:model.live="shareImage" class="peer sr-only">
                                <span class="{{ $tile }}"><span class="flex h-16 gap-0.5 bg-white">
                                    @foreach ($sharePreview['pair'] as $photo)
                                        <img src="{{ $photo['url'] }}" alt="" loading="lazy" class="h-full w-1/2 min-w-0 object-cover" style="object-position: {{ \App\Support\PhotoStyle::focus($photo['focus']) ?? '50% 20%' }}">
                                    @endforeach
                                </span></span>
                                <span class="mt-1 block truncate text-xs text-ink-soft peer-checked:font-semibold peer-checked:text-ink">{{ __('Side by side') }}</span>
                            </label>
                        @endif
                        @foreach ($sharePreview['photos'] as $photo)
                            <label class="group cursor-pointer" wire:key="share-photo-{{ md5($photo['url']) }}">
                                <input type="radio" name="share_image" value="{{ $photo['url'] }}" wire:model.live="shareImage" class="peer sr-only">
                                <span class="{{ $tile }}"><img src="{{ $photo['url'] }}" alt="" loading="lazy" class="h-16 w-full object-cover" style="object-position: {{ \App\Support\PhotoStyle::focus($photo['focus']) ?? '50% 20%' }}"></span>
                                <span class="mt-1 block truncate text-xs text-ink-soft peer-checked:font-semibold peer-checked:text-ink">{{ $photo['label'] }}</span>
                            </label>
                        @endforeach
                        @if ($sharePreview['uploaded'])
                            <label class="group cursor-pointer" wire:key="share-photo-{{ md5($sharePreview['uploaded']) }}">
                                <input type="radio" name="share_image" value="{{ $sharePreview['uploaded'] }}" wire:model.live="shareImage" class="peer sr-only">
                                <span class="{{ $tile }}"><img src="{{ $sharePreview['uploaded'] }}" alt="" loading="lazy" class="h-16 w-full object-cover" style="object-position: 50% 20%"></span>
                                <span class="mt-1 block truncate text-xs text-ink-soft peer-checked:font-semibold peer-checked:text-ink">{{ __('Your upload') }}</span>
                            </label>
                        @endif
                    </div>
                    <x-ui.upload-progress>
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-muted px-3 py-3 text-sm text-ink-soft focus-within:ring-2 focus-within:ring-sage hover:border-ink">
                            <i class="fa-solid fa-upload" aria-hidden="true"></i> {{ $sharePreview['uploaded'] ? __('Upload another photo') : __('Upload a photo') }}
                            <input type="file" accept="image/jpeg,image/png,image/webp" wire:model="shareUpload" class="sr-only">
                        </label>
                    </x-ui.upload-progress>
                    @error('shareUpload')<p class="text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    <p class="text-xs text-muted">{{ __('A wide photo fills the preview; a tall one is shown whole. Links already sent in a chat keep their old picture.') }}</p>
                </fieldset>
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
