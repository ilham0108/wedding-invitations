<x-layouts.app area="dashboard" :title="__('Analytics')">
    @if ($selected === null)
        <x-ui.card padding="p-0">
            <x-ui.empty-state icon="fa-solid fa-chart-line" :title="__('No invitation yet.')"
                :description="__('Create and publish an invitation; its visits and clicks show up here.')">
                <x-slot:action>
                    <x-ui.button :href="route('dashboard.invitations.create')" variant="accent" icon="fa-solid fa-plus">{{ __('Create Invitation') }}</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </x-ui.card>
    @elseif (! $enabled)
        <x-ui.card padding="p-0">
            <x-ui.empty-state icon="fa-solid fa-chart-line" :title="__('Analytics is not in your plan.')"
                :description="__('See how many guests open the invitation, answer the RSVP and tap the map, WhatsApp and gift buttons. Visits are already being counted, so everything shows once you upgrade.')">
                <x-slot:action>
                    <x-ui.button :href="route('dashboard.subscription.index')" variant="accent" icon="fa-regular fa-gem">{{ __('See plans') }}</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        </x-ui.card>
    @else
        <x-slot:actions>
            <form method="GET" action="{{ route('dashboard.analytics.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="period" value="{{ $period }}">
                <label for="invitation" class="text-sm text-muted">{{ __('Invitation') }}</label>
                <select id="invitation" name="invitation" onchange="this.form.submit()" class="rounded-lg border-line text-sm focus:border-sage focus:ring-sage">
                    @foreach ($invitations as $invitation)
                        <option value="{{ $invitation->ulid }}" @selected($invitation->ulid === $selected->ulid)>{{ $invitation->title }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>

        @php
            $totals = $summary['totals'];
            $devices = $summary['devices'];
            $deviceTotal = array_sum($devices);
            $deviceRows = [
                ['label' => __('Mobile phone'), 'value' => $devices['mobile'], 'color' => 'var(--viz-series-1)'],
                ['label' => __('Tablet'), 'value' => $devices['tablet'], 'color' => 'var(--viz-series-2)'],
                ['label' => __('Computer'), 'value' => $devices['desktop'], 'color' => 'var(--viz-series-3)'],
            ];
            $percent = fn (int $value): string => $deviceTotal > 0 ? Number::format($value / $deviceTotal * 100, maxPrecision: 0).'%' : '0%';
        @endphp

        <div class="viz-root space-y-6">
            {{-- Filters: one row above everything they scope (dataviz interaction rules). --}}
            <nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('Period') }}" data-tour="analytics-period">
                {{-- PHP turns the numeric keys into integers: compare as strings. --}}
                @foreach (['7' => __('Last 7 days'), '30' => __('Last 30 days'), '90' => __('Last 90 days'), 'all' => __('Since the invitation was made')] as $key => $label)
                    @php($key = (string) $key)
                    <a href="{{ route('dashboard.analytics.index', ['invitation' => $selected->ulid, 'period' => $key]) }}"
                        @class(['rounded-full border-2 px-3.5 py-1.5 text-sm font-medium', 'border-ink bg-white text-ink shadow-[2px_2px_0_#3a2a2e]' => $period === $key, 'border-transparent text-ink-soft hover:bg-accent-soft hover:text-ink' => $period !== $key])
                        @if ($period === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
                <span class="text-sm text-muted">{{ $summary['from']->translatedFormat('j M Y') }} – {{ $summary['to']->translatedFormat('j M Y') }}</span>
            </nav>

            {{-- KPI row (rules.md section 54). --}}
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" data-tour="analytics-figures">
                <x-ui.stat-card :label="__('Views')" :value="Number::format($totals['invitation_view'])">
                    {{ trans_choice(':count from personal links|:count from personal links', $totals['guest_open'], ['count' => Number::format($totals['guest_open'])]) }}
                </x-ui.stat-card>
                <x-ui.stat-card :label="__('Unique visitors')" :value="Number::format($summary['visitors'])">{{ __('Counted per day') }}</x-ui.stat-card>
                <x-ui.stat-card :label="__('RSVP')" :value="Number::format($summary['rsvps'])">
                    {{ trans_choice(':count started the form|:count started the form', $totals['rsvp_open'], ['count' => Number::format($totals['rsvp_open'])]) }}
                </x-ui.stat-card>
                <x-ui.stat-card :label="__('RSVP conversion')" :value="$summary['conversion'] === null ? '–' : Number::format($summary['conversion'], maxPrecision: 1).'%'">{{ __('RSVP per unique visitor') }}</x-ui.stat-card>
                <x-ui.stat-card :label="__('WhatsApp clicks')" :value="Number::format($totals['whatsapp_click'])" />
                <x-ui.stat-card :label="__('Maps clicks')" :value="Number::format($totals['maps_click'])" />
                <x-ui.stat-card :label="__('Gift clicks')" :value="Number::format($totals['gift_click'])" />
                <x-ui.stat-card :label="__('Gallery views')" :value="Number::format($totals['gallery_view'])" />
            </div>

            <div class="grid gap-6 lg:grid-cols-2" data-tour="analytics-charts">
                <x-ui.card :title="__('Views by date')">
                    @include('partials.column-chart', ['points' => $summary['views_by_day'], 'name' => __('Views')])
                </x-ui.card>
                <x-ui.card :title="__('RSVP by date')">
                    @include('partials.column-chart', ['points' => $summary['rsvps_by_day'], 'name' => __('RSVP')])
                </x-ui.card>
            </div>

            {{-- Part-to-whole of three: one segmented bar, the legend carries every number (slot 3 is below 3:1). --}}
            <x-ui.card :title="__('Devices')">
                @if ($deviceTotal === 0)
                    <p class="text-sm text-muted">{{ __('Nothing in this period yet.') }}</p>
                @else
                    <div class="flex h-4 w-full gap-[2px] overflow-hidden rounded bg-white" role="img"
                        aria-label="{{ collect($deviceRows)->map(fn ($row) => $row['label'].': '.$row['value'].' ('.$percent($row['value']).')')->implode(', ') }}">
                        @foreach ($deviceRows as $row)
                            @if ($row['value'] > 0)
                                <div class="h-full" style="flex: {{ $row['value'] }} 1 0; background: {{ $row['color'] }};" title="{{ $row['label'] }}: {{ Number::format($row['value']) }} ({{ $percent($row['value']) }})"></div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                        @foreach ($deviceRows as $row)
                            <li class="flex items-center gap-2 text-ink-soft">
                                <span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $row['color'] }};" aria-hidden="true"></span>
                                {{ $row['label'] }} <span class="font-semibold tabular-nums text-ink">{{ Number::format($row['value']) }}</span> <span class="tabular-nums">({{ $percent($row['value']) }})</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <p class="text-xs text-muted">
                <i class="fa-solid fa-shield-halved mr-1" aria-hidden="true"></i>{{ __('Only visits by guests count: not your own, not previews, not link previews in chat apps. No IP address or personal data is stored, so a guest coming back on another day counts as a new visitor.') }}
            </p>
        </div>
    @endif
</x-layouts.app>
