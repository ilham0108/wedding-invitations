<div class="inv-container">
    <h2 class="inv-heading text-center text-4xl" @animate('heading')>{{ $config['heading'] }}</h2>

    <div class="mx-auto mt-10 max-w-xl divide-y" style="border-color: rgba(var(--inv-text-rgb), 0.12);">
        @foreach ($config['items'] as $item)
            <div class="flex gap-6 py-4" @animate('items', $loop->index)>
                <p class="w-20 shrink-0 font-semibold tabular-nums inv-accent">{{ $item['time'] ?? '' }}</p>
                <div>
                    <p class="font-medium">{{ $item['title'] ?? '' }}</p>
                    @if (filled($item['description'] ?? null))
                        <p class="mt-1 text-sm inv-muted">{{ $item['description'] }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
