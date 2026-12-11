<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-muted">{{ __('Customers type the code on the plans page or open its promo link. Each order keeps the discount it got, so editing a voucher never changes past orders.') }}</p>
        <x-ui.button type="button" icon="fa-solid fa-plus" wire:click="create">{{ __('New voucher') }}</x-ui.button>
    </div>

    <x-ui.card padding="p-0">
        <div class="border-b border-line p-4">
            <label for="voucher_search" class="sr-only">{{ __('Search code') }}</label>
            <input id="voucher_search" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search code') }}"
                class="h-9 w-full max-w-xs rounded-lg border-line font-mono text-sm uppercase focus:border-sage focus:ring-sage">
        </div>

        @if ($vouchers->isEmpty())
            <x-ui.empty-state icon="fa-solid fa-ticket" :title="__('No vouchers yet.')" />
        @else
            <ul class="divide-y divide-line">
                @foreach ($vouchers as $voucher)
                    @php($expired = $voucher->ends_at !== null && $voucher->ends_at->isPast())
                    <li wire:key="voucher-{{ $voucher->ulid }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3 text-sm">
                        <div class="min-w-0 basis-full sm:basis-0 sm:flex-1">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-semibold text-ink">{{ $voucher->code }}</span>
                                <span class="text-ink-soft">{{ $voucher->summary() }}</span>
                                @if (! $voucher->is_active)
                                    <x-ui.badge>{{ __('Inactive') }}</x-ui.badge>
                                @elseif ($expired)
                                    <x-ui.badge>{{ __('Ended') }}</x-ui.badge>
                                @elseif ($voucher->starts_at?->isFuture())
                                    <x-ui.badge variant="warning">{{ __('Scheduled') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="success">{{ __('Active') }}</x-ui.badge>
                                @endif
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $voucher->plans->isEmpty() ? __('All paid plans') : $voucher->plans->pluck('name')->join(', ') }}
                                ·
                                @if ($voucher->starts_at || $voucher->ends_at)
                                    {{ $voucher->starts_at?->timezone($timezone)->translatedFormat('d M Y') ?? '…' }} – {{ $voucher->ends_at?->timezone($timezone)->subSecond()->translatedFormat('d M Y') ?? '…' }}
                                @else
                                    {{ __('No end date') }}
                                @endif
                                @if ($voucher->once_per_user) · {{ __('once per customer') }}@endif
                                @if ($voucher->description) · {{ $voucher->description }}@endif
                            </p>
                        </div>
                        <span class="tabular-nums text-ink-soft" title="{{ __('Paid orders') }}">
                            {{ $voucher->usage_limit === null ? trans_choice(':count use|:count uses', $voucher->used_count) : __(':used of :limit used', ['used' => Number::format($voucher->used_count), 'limit' => Number::format($voucher->usage_limit)]) }}
                        </span>
                        <div class="flex items-center gap-1" x-data="{ copied: false }">
                            {{-- 44px targets on phones, 32px from sm up. --}}
                            <button type="button" x-on:click="navigator.clipboard.writeText(@js(route('dashboard.subscription.index', ['voucher' => $voucher->code]))); copied = true; setTimeout(() => copied = false, 1500)"
                                class="inline-flex size-11 items-center justify-center rounded-lg text-muted hover:bg-sage-soft hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-sage sm:size-8" aria-label="{{ __('Copy promo link') }}" title="{{ __('Copy promo link') }}">
                                <i class="fa-solid" x-bind:class="copied ? 'fa-check text-emerald-600' : 'fa-link'" aria-hidden="true"></i>
                            </button>
                            <x-ui.button type="button" variant="ghost" size="sm" wire:click="toggle('{{ $voucher->ulid }}')">{{ $voucher->is_active ? __('Deactivate') : __('Activate') }}</x-ui.button>
                            <x-ui.button type="button" variant="secondary" size="sm" wire:click="edit('{{ $voucher->ulid }}')">{{ __('Edit') }}</x-ui.button>
                            <button type="button" wire:click="remove('{{ $voucher->ulid }}')" data-confirm="{{ __('Delete voucher :code?', ['code' => $voucher->code]) }}"
                                class="inline-flex size-11 items-center justify-center rounded-lg text-muted hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-600 sm:size-8" aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($vouchers->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $vouchers->links() }}</div>
        @endif
    </x-ui.card>

    @if ($showForm)
        @teleport('body')
        <div class="fixed inset-0 z-[60] flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="voucher_form_title" x-data x-on:keydown.escape.window="$wire.set('showForm', false)">
            <div class="fixed inset-0 bg-ink/40" wire:click="$set('showForm', false)"></div>
            <form wire:submit="save" class="relative max-h-[90vh] w-full max-w-xl space-y-5 overflow-y-auto rounded-xl bg-white p-6 shadow-soft">
                <h2 id="voucher_form_title" class="text-lg font-semibold text-ink">{{ $editingUlid ? __('Edit voucher') : __('New voucher') }}</h2>

                <x-ui.field name="form.code" for="voucher_code" :label="__('Code')" :hint="__('Letters, numbers, dashes, and underscores. Saved in capitals; customers can type it in any case.')">
                    <input id="voucher_code" type="text" wire:model="form.code" maxlength="40" autocomplete="off" class="block w-full rounded-lg border-line font-mono text-sm uppercase focus:border-sage focus:ring-sage">
                </x-ui.field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="form.type" for="voucher_type" :label="__('Discount type')">
                        <select id="voucher_type" wire:model.live="form.type" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                    <x-ui.field name="form.value" for="voucher_value" :label="$form['type'] === 'percent' ? __('Discount (%)') : __('Discount (Rp)')">
                        <input id="voucher_value" type="number" min="1" @if ($form['type'] === 'percent') max="100" @else step="1000" @endif wire:model="form.value" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    </x-ui.field>
                </div>

                @if ($form['type'] === 'percent')
                    <x-ui.field name="form.max_discount" for="voucher_max" :label="__('Maximum discount (Rp)')" :hint="__('Optional. Leave empty for no cap.')">
                        <input id="voucher_max" type="number" min="0" step="1000" wire:model="form.max_discount" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    </x-ui.field>
                @endif

                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-ink">{{ __('Plans') }}</legend>
                    <p class="text-xs text-muted">{{ __('None ticked = every paid plan.') }}</p>
                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink-soft">
                        @foreach ($paidPlans as $plan)
                            <label class="flex items-center gap-2"><input type="checkbox" value="{{ $plan->ulid }}" wire:model="planUlids" class="rounded border-line text-sage focus:ring-sage"> {{ $plan->name }}</label>
                        @endforeach
                    </div>
                    @error('planUlids.*')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="form.starts_at" for="voucher_starts" :label="__('Valid from')" :hint="__('Optional.')">
                        <input id="voucher_starts" type="date" wire:model="form.starts_at" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    </x-ui.field>
                    <x-ui.field name="form.ends_at" for="voucher_ends" :label="__('Valid until')" :hint="__('Optional. Valid through the end of this day.')">
                        <input id="voucher_ends" type="date" wire:model="form.ends_at" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    </x-ui.field>
                </div>

                <x-ui.field name="form.usage_limit" for="voucher_limit" :label="__('Usage limit')" :hint="__('Optional. Total paid orders allowed; unpaid checkouts hold a use until they expire.')">
                    <input id="voucher_limit" type="number" min="1" wire:model="form.usage_limit" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                </x-ui.field>

                <x-ui.field name="form.description" for="voucher_description" :label="__('Internal note')" :hint="__('Only admins see this.')">
                    <input id="voucher_description" type="text" wire:model="form.description" maxlength="255" class="block w-full rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                </x-ui.field>

                <div class="flex flex-wrap gap-4 text-sm text-ink-soft">
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.once_per_user" class="rounded border-line text-sage focus:ring-sage"> {{ __('Once per customer') }}</label>
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="form.is_active" class="rounded border-line text-sage focus:ring-sage"> {{ __('Active') }}</label>
                </div>

                <div class="flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" wire:click="$set('showForm', false)">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button wire:loading.attr="disabled" wire:target="save">{{ __('Save voucher') }}</x-ui.button>
                </div>
            </form>
        </div>
        @endteleport
    @endif
</div>
