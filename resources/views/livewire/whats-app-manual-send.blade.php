<div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <div class="space-y-4">
        @unless ($isPublished)
            <div class="rounded-2xl border-2 border-amber-700 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                {{ __('Publish the invitation first. Until then guests cannot open its link.') }}
                <a href="{{ route('dashboard.invitations.edit', $invitation) }}" class="font-semibold underline">{{ __('Open the editor') }}</a>
            </div>
        @endunless

        <div class="grid grid-cols-2 gap-2">
            <label>
                <span class="mb-1 block text-xs text-muted">{{ __('Send to') }}</span>
                <select wire:model.live="status" class="h-11 w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    <option value="not_sent">{{ __('Not invited yet') }}</option>
                    <option value="sent">{{ __('Sent, not opened yet') }}</option>
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs text-muted">{{ __('Group') }}</span>
                <select wire:model.live="group" class="h-11 w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    <option value="">{{ __('All groups') }}</option>
                    @foreach ($groups as $groupOption)
                        <option value="{{ $groupOption->ulid }}">{{ $groupOption->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <x-ui.card padding="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 text-sm text-ink-soft">
                <span><span class="font-semibold tabular-nums text-ink">{{ $invited }}</span> {{ __('of :total guests invited', ['total' => Number::format($total)]) }}</span>
                @if ($guest)<span class="tabular-nums">{{ trans_choice(':count left|:count left', $left) }}</span>@endif
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-line" aria-hidden="true">
                <div class="h-full rounded-full bg-sage transition-[width] duration-300" style="width: {{ $total > 0 ? round($invited / $total * 100) : 0 }}%"></div>
            </div>

            @if ($guest)
                <div wire:key="guest-{{ $guest->ulid }}" class="mt-6" aria-live="polite">
                    <p class="break-words font-display text-3xl leading-tight text-ink">{{ $guest->name }}</p>
                    <p class="mt-1 text-sm text-muted">{{ $guest->phone ? '+'.$guest->phone : __('No number: you choose the contact in WhatsApp.') }}</p>

                    <div class="mt-5 flex flex-col gap-2 sm:flex-row" wire:loading.class="pointer-events-none opacity-50" wire:target="sent, skip, undo">
                        @if ($isPublished)
                            {{-- The link opens WhatsApp by itself; the click only moves the list on. --}}
                            <x-ui.button :href="$link" target="_blank" rel="noopener" variant="accent" size="lg" icon="fa-brands fa-whatsapp" class="min-w-0 sm:flex-1" x-on:click="$wire.sent('{{ $guest->ulid }}')">
                                {{ __('Open in WhatsApp') }}
                            </x-ui.button>
                        @endif
                        <x-ui.button type="button" variant="secondary" size="lg" wire:click="skip('{{ $guest->ulid }}')">{{ __('Skip') }}</x-ui.button>
                    </div>
                    @if ($next)
                        <p class="mt-4 truncate text-sm text-muted">{{ __('Next: :name', ['name' => $next->name]) }}</p>
                    @endif
                </div>
            @elseif ($total === 0)
                <x-ui.empty-state icon="fa-solid fa-user-plus" :title="__('Start building your guest list.')" :description="__('Add guests one by one or import a spreadsheet.')">
                    <x-slot:action><x-ui.button :href="route('dashboard.guests.index', ['invitation' => $invitation->ulid])" variant="accent">{{ __('Add Guests') }}</x-ui.button></x-slot:action>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state icon="fa-solid fa-check" :title="__('Everyone on this list is done.')" :description="$skipped > 0 ? trans_choice(':count guest was skipped or already sent in this round.|:count guests were skipped or already sent in this round.', $skipped) : __('Choose another group or status to continue.')">
                    @if ($skipped > 0)
                        <x-slot:action><x-ui.button type="button" variant="secondary" wire:click="restart">{{ __('Go through them again') }}</x-ui.button></x-slot:action>
                    @endif
                </x-ui.empty-state>
            @endif

            @if ($lastGuest)
                <div class="mt-5 flex items-center justify-between gap-3 border-t-[1.5px] border-dashed border-line pt-4 text-sm">
                    <p class="min-w-0 truncate text-ink-soft">{{ __('Marked as sent: :name', ['name' => $lastGuest->name]) }}</p>
                    <button type="button" wire:click="undo" class="min-h-11 shrink-0 rounded px-2 font-semibold text-accent-hover underline focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">{{ __('Not sent, undo') }}</button>
                </div>
            @endif
        </x-ui.card>

        <p class="text-sm text-ink-soft">{{ __('Open this page on the phone with your WhatsApp. Wait until the photo appears above the message before you press send, so it arrives sharp.') }}</p>
    </div>

    <div class="space-y-6">
        <x-ui.card :title="__('Message')">
            <x-ui.field name="message" for="manual_message" :label="__('Text for every guest')">
                <x-whatsapp.message-editor model="message" id="manual_message" :variables="$variables" />
            </x-ui.field>
            @unless ($hasLink)
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">{{ __('This message has no invitation link. Add "Invitation link" so guests can open it.') }}</p>
            @endunless
        </x-ui.card>

        @if ($text !== null)
            <x-ui.card :title="__('Preview')">
                <div class="rounded-xl bg-[#e7ddd3] p-3">
                    <div class="ml-auto max-w-[92%] whitespace-pre-line break-words rounded-lg rounded-tr-none bg-[#d9fdd3] px-3 py-2 text-sm text-ink shadow-sm">{{ $text }}</div>
                </div>
            </x-ui.card>
        @endif
    </div>
</div>
