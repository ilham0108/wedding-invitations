{{-- "Arina & Bagas" on three lines, as in the original design, unless the cover's "title_layout" ($layout) says otherwise. "title_curve" ($curve) bends each line on an arc. --}}
@php($parts = array_values(array_filter(array_map('trim', explode('&', (string) $names)))))
@if (\App\Support\CoverTitle::layout($layout ?? null) !== null || \App\Support\CurvedText::angle($curve ?? 0) !== 0)
    @include('invitation.partials.cover-title', ['layout' => \App\Support\CoverTitle::layout($layout ?? null) ?? 'stacked', 'curve' => $curve ?? 0])
@elseif (count($parts) === 2)
    <span>{{ $parts[0] }}</span><br>&amp;<br><span>{{ $parts[1] }}</span>
@else
    {{ $names }}
@endif
