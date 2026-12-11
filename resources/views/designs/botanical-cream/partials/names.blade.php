{{-- Names in script; the "&" between them is set apart in a lighter style. The cover's "title_layout" ($layout) can set other lines; "title_curve" ($curve) bends them on an arc (one line unless a layout is chosen). --}}
@php($parts = preg_split('/\s*&\s*/u', (string) $names, 2))
@if (\App\Support\CoverTitle::layout($layout ?? null) !== null || \App\Support\CurvedText::angle($curve ?? 0) !== 0)
    @include('invitation.partials.cover-title', ['layout' => \App\Support\CoverTitle::layout($layout ?? null) ?? 'line', 'curve' => $curve ?? 0, 'ampClass' => 'bc-names__amp'])
@elseif (count($parts) === 2)
    <span class="bc-names__line">{{ $parts[0] }}</span>
    <span class="bc-names__line"><span class="bc-names__amp">&amp;</span>{{ $parts[1] }}</span>
@else
    <span class="bc-names__line">{{ $names }}</span>
@endif
