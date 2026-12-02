{{-- The people in columns next to each other, on phones as well: smaller portraits there, and names that follow the column width. --}}
@php($columns = count($config['people']) > 1)
<div class="inv-container text-center">
    @if (filled($config['opening'] ?? null))
        <p lang="ar" dir="auto" class="mb-6 text-xl" @animate('opening')>{{ $config['opening'] }}</p>
    @endif
    <h2 class="inv-heading text-4xl" @animate('heading')>{{ $config['heading'] }}</h2>
    @if (filled($config['intro']))
        <p class="mx-auto mt-4 max-w-xl inv-muted" @animate('intro')>{{ $config['intro'] }}</p>
    @endif

    <div @class(['mt-8 grid gap-y-8', 'inv-person-columns grid-cols-2 gap-x-4 sm:mt-12 sm:gap-x-10' => $columns])>
        @foreach ($config['people'] as $person)
            @include('invitation.sections.couple._person', $columns ? [
                'photoSize' => 'h-28 w-28 sm:h-40 sm:w-40',
                'photoWidth' => 'w-28 sm:w-40',
                'framedWidth' => 'w-40 sm:w-60',
            ] : [])
        @endforeach
    </div>
</div>
