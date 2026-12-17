{{-- Two columns from lg: words on the left (general, registration), pictures on the right (logo, site icon). --}}
<form wire:submit="save" class="max-w-6xl space-y-8">
    <div class="grid items-start gap-8 lg:grid-cols-2">
    <div class="space-y-8">
    <x-ui.card :title="__('General')">
        <div class="space-y-5">
            @foreach (['site_name' => 'text', 'support_email' => 'email'] as $key => $inputType)
                <div>
                    <label for="setting-{{ $key }}" class="block text-sm font-medium text-ink">{{ __($definitions[$key]['label']) }}</label>
                    <input id="setting-{{ $key }}" type="{{ $inputType }}" wire:model="settings.{{ $key }}"
                        class="mt-1.5 block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    <p class="mt-1 text-xs text-muted">{{ __($definitions[$key]['help']) }}</p>
                    @error("settings.{$key}")<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="setting-default_timezone" class="block text-sm font-medium text-ink">{{ __($definitions['default_timezone']['label']) }}</label>
                <select id="setting-default_timezone" wire:model="settings.default_timezone" class="mt-1.5 block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    @foreach ($timezones as $timezone)
                        <option value="{{ $timezone }}">{{ $timezone }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">{{ __($definitions['default_timezone']['help']) }}</p>
                @error('settings.default_timezone')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </x-ui.card>

    <x-ui.card :title="__('Invoices')" :description="__('The seller details printed on every invoice your clients download or receive by email.')">
        <div class="space-y-5">
            @foreach (['billing_name' => 'input', 'billing_address' => 'textarea', 'billing_tax_id' => 'input'] as $key => $field)
                <div>
                    <label for="setting-{{ $key }}" class="block text-sm font-medium text-ink">{{ __($definitions[$key]['label']) }}</label>
                    @if ($field === 'textarea')
                        <textarea id="setting-{{ $key }}" rows="3" wire:model="settings.{{ $key }}"
                            class="mt-1.5 block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage"></textarea>
                    @else
                        <input id="setting-{{ $key }}" type="text" wire:model="settings.{{ $key }}" @if ($key === 'billing_name') placeholder="{{ $settings['site_name'] ?? '' }}" @endif
                            class="mt-1.5 block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    @endif
                    <p class="mt-1 text-xs text-muted">{{ __($definitions[$key]['help']) }}</p>
                    @error("settings.{$key}")<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </x-ui.card>

    {{-- A note rather than a card: one switch, and its state said in words next to it. --}}
    <section class="-rotate-[0.6deg] rounded-[28px] bg-[#e7ecdf] px-6 py-5" aria-labelledby="registration-heading"
        x-data="{ open: @js((bool) ($settings['registration_enabled'] ?? false)) }">
        <h2 id="registration-heading" class="font-hand text-[1.75rem] leading-tight text-[#4d5c3f]">{{ __('registration') }}</h2>
        <label class="mt-2 flex items-center gap-5">
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-semibold text-ink">{{ __($definitions['registration_enabled']['label']) }}</span>
                <span class="mt-0.5 block text-[13px] leading-relaxed text-[#4a4a40]">{{ __($definitions['registration_enabled']['help']) }}</span>
            </span>
            <input type="checkbox" role="switch" wire:model="settings.registration_enabled" x-on:change="open = $event.target.checked" class="switch">
        </label>
        <p class="mt-2 font-hand text-xl text-[#3f4d33]" x-text="open ? @js(__('registration is open')) : @js(__('registration is closed'))">{{ ($settings['registration_enabled'] ?? false) ? __('registration is open') : __('registration is closed') }}</p>
    </section>
    </div>

    <div class="space-y-8">
    <x-ui.card :title="__($definitions['logo']['label'])" :description="__($definitions['logo']['help'])">
        <div class="flex h-28 items-center justify-center rounded-2xl border-2 border-dashed border-line bg-paper px-4">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ __('Current logo') }}" class="max-h-16 w-auto max-w-full">
            @else
                <span class="font-display text-xl text-ink">{{ config('app.name') }}</span>
            @endif
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <x-ui.upload-progress>
                <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="logo" aria-label="{{ __('Upload logo') }}"
                    class="block w-full max-w-full text-sm text-ink-soft file:mr-3 file:rounded-full file:border-2 file:border-ink file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:bg-accent-soft">
            </x-ui.upload-progress>
            @if ($hasUploadedLogo)
                <x-ui.button type="button" variant="ghost" size="sm" class="text-red-700" wire:click="removeLogo"
                    data-confirm="{{ __('Remove the uploaded logo?') }}">{{ __('Remove') }}</x-ui.button>
            @endif
        </div>
        @unless ($hasUploadedLogo)
            <p class="mt-2 text-xs text-muted">{{ __('No logo uploaded yet: the website shows the app name with a small heart, and the dashboard and sign-in pages show the default logo.') }}</p>
        @endunless
        @error('logo')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </x-ui.card>

    <x-ui.card :title="__($definitions['favicon']['label'])" :description="__($definitions['favicon']['help'])">
        <div class="flex items-center gap-4">
            <div class="flex h-[4.5rem] w-[4.5rem] shrink-0 -rotate-3 items-center justify-center overflow-hidden rounded-2xl bg-accent-soft">
                @if ($faviconUrl)
                    <img src="{{ $faviconUrl }}" alt="{{ __('Current site icon') }}" class="h-full w-full object-cover">
                @else
                    <i class="fa-regular fa-image text-xl text-accent-hover" aria-hidden="true"></i>
                @endif
            </div>

            <div class="min-w-0 space-y-2">
                <x-ui.upload-progress>
                    <input type="file" accept="image/png,image/jpeg,image/webp" wire:model="favicon" aria-label="{{ __('Upload site icon') }}"
                        class="block w-full max-w-full text-sm text-ink-soft file:mr-3 file:rounded-full file:border-2 file:border-ink file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:bg-accent-soft">
                </x-ui.upload-progress>
                @if ($faviconUrl)
                    <x-ui.button type="button" variant="ghost" size="sm" class="text-red-700" wire:click="removeFavicon"
                        data-confirm="{{ __('Remove the site icon?') }}">{{ __('Remove') }}</x-ui.button>
                @endif
            </div>
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Non-square images are cropped to the center.') }}</p>
        @error('favicon')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
    </x-ui.card>

    <x-ui.card :title="__('Invoice design')" :description="__('Colors, logo and closing note of the PDF invoice. Download a sample to check a change before saving it.')">
        {{-- Small stand-in for the PDF: the title and the total box in the chosen colors. --}}
        <div class="rounded-2xl border-2 border-dashed border-line bg-white p-4" aria-hidden="true">
            <div class="flex items-start justify-between gap-3 border-b-2 border-ink pb-3">
                <span class="text-xs text-muted">{{ $settings['billing_name'] ?: $settings['site_name'] }}</span>
                <span class="font-display text-2xl font-semibold leading-none" style="color: {{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) $settings['invoice_title_color']) ? $settings['invoice_title_color'] : '#8e3a46' }}">{{ __('Invoice') }}</span>
            </div>
            <div class="mt-3 flex justify-end">
                <div class="flex w-48 items-baseline justify-between rounded-md px-3 py-2 text-white" style="background: {{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) $settings['invoice_total_color']) ? $settings['invoice_total_color'] : '#3a2a2e' }}">
                    <span class="text-xs font-semibold">{{ __('Total paid') }}</span>
                    <span class="font-display text-base font-semibold">Rp 129.000</span>
                </div>
            </div>
        </div>

        <div class="mt-5 space-y-5">
            @foreach ($invoiceColors as $key => $presets)
                <fieldset>
                    <legend class="text-sm font-medium text-ink">{{ __($definitions[$key]['label']) }}</legend>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @foreach ($presets as $hex => $name)
                            <button type="button" wire:click="$set('settings.{{ $key }}', '{{ $hex }}')"
                                @class(['h-10 w-10 rounded-full border-2 transition', 'border-ink ring-2 ring-ink ring-offset-2' => strtolower((string) $settings[$key]) === $hex, 'border-white shadow-[0_0_0_1px_#ecc9c2]' => strtolower((string) $settings[$key]) !== $hex])
                                style="background: {{ $hex }}" aria-label="{{ $name }}" aria-pressed="{{ strtolower((string) $settings[$key]) === $hex ? 'true' : 'false' }}" title="{{ $name }}"></button>
                        @endforeach
                        <label class="ml-1 flex items-center gap-2">
                            <span class="sr-only">{{ __('Custom color') }}</span>
                            <input type="color" wire:model.live="settings.{{ $key }}" class="h-10 w-10 cursor-pointer rounded-full border-2 border-line bg-white p-0.5">
                        </label>
                        <input type="text" wire:model.live.debounce.400ms="settings.{{ $key }}" maxlength="7" aria-label="{{ __($definitions[$key]['label']) }} (hex)"
                            class="h-10 w-28 rounded-lg border-line font-mono text-sm uppercase focus:border-sage focus:ring-sage">
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ __($definitions[$key]['help']) }}</p>
                    @error("settings.{$key}")<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </fieldset>
            @endforeach

            <label class="flex items-center gap-5">
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-ink">{{ __($definitions['invoice_show_logo']['label']) }}</span>
                    <span class="mt-0.5 block text-xs text-muted">{{ __($definitions['invoice_show_logo']['help']) }}</span>
                </span>
                <input type="checkbox" role="switch" wire:model="settings.invoice_show_logo" class="switch">
            </label>

            <div>
                <label for="setting-invoice_footer_note" class="block text-sm font-medium text-ink">{{ __($definitions['invoice_footer_note']['label']) }}</label>
                <textarea id="setting-invoice_footer_note" rows="2" maxlength="300" wire:model="settings.invoice_footer_note"
                    placeholder="{{ __('Thank you for using :app.', ['app' => $settings['site_name']]) }}"
                    class="mt-1.5 block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage"></textarea>
                <p class="mt-1 text-xs text-muted">{{ __($definitions['invoice_footer_note']['help']) }}</p>
                @error('settings.invoice_footer_note')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <x-ui.button type="button" variant="secondary" icon="fa-solid fa-file-arrow-down" wire:click="previewInvoice" wire:loading.attr="disabled" wire:target="previewInvoice">{{ __('Download sample invoice') }}</x-ui.button>
        </div>
    </x-ui.card>

    </div>
    </div>

    <div class="flex justify-end">
        <x-ui.button type="submit" variant="accent" size="lg" icon="fa-regular fa-floppy-disk" wire:loading.attr="disabled" wire:target="save">{{ __('Save settings') }}</x-ui.button>
    </div>
</form>
