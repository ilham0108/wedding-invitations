<x-layouts.app area="dashboard" :title="__('Send one by one')">
    <x-slot:actions>
        <x-ui.button :href="route('dashboard.guests.index', ['invitation' => $selected->ulid])" variant="secondary" icon="fa-solid fa-arrow-left">{{ __('Back to guests') }}</x-ui.button>
    </x-slot:actions>

    <p class="mb-6 text-sm text-muted">{{ __('Invitation') }}: <span class="font-medium text-ink">{{ $selected->title }}</span></p>

    <livewire:whats-app-manual-send :invitation-ulid="$selected->ulid" />
</x-layouts.app>
