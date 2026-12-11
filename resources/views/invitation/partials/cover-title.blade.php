{{--
    The cover names in the layout chosen in the cover's "title_layout" (App\Support\CoverTitle), for every design.
    "line": as typed. "stacked" and "cascade": the two names and the "&" on three lines; "cascade" steps them from
    left to right ("Raka / & / Sinta"). A title without "&" stays as typed. $ampClass: the design's own "&" style.
    $curve ("title_curve", degrees): each line set on an arc (App\Support\CurvedText::html).
--}}
@php($parts = $layout === 'line' ? null : \App\Support\CoverTitle::parts($names))
@if ($parts === null)
    {{ \App\Support\CurvedText::html($names, $curve ?? 0) }}
@else
    <span class="inv-title-lines inv-title-lines--{{ $layout }}">
        <span class="inv-title-line">{{ \App\Support\CurvedText::html($parts[0], $curve ?? 0) }}</span>
        <span @class(['inv-title-line inv-title-amp', $ampClass ?? null])>&amp;</span>
        <span class="inv-title-line">{{ \App\Support\CurvedText::html($parts[1], $curve ?? 0) }}</span>
    </span>
@endif
