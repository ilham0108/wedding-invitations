{{--
    The cover date on an arched ribbon with notched tails (cover "date_style" = ribbon), in every design. The ribbon is
    drawn in the theme: the primary color for its line and folds, the surface color inside, so it suits any palette.
    The date is set inside the same drawing, along the band's centre line (halfway between its top and bottom curves)
    and centred on it, so it always follows the band's arch exactly. Screen readers get the date as plain text.
    invitation.css "Date ribbon".
--}}
@php
    $ribbonPath = 'inv-date-ribbon-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    // About 190 units of the centre line fit between the tails; a longer date gets smaller letters (26 down to 14).
    $ribbonFont = max(14, min(26, (int) floor(190 / max(1, mb_strlen((string) $config['date_text']) * 0.58))));
@endphp
<div class="inv-date-ribbon" @animate('date_text')>
    <svg class="inv-date-ribbon__shape" viewBox="0 0 300 84" aria-hidden="true" focusable="false">
        <path class="inv-date-ribbon__tail" d="M50 38 10 42l13 14-15 16 42-4Z" />
        <path class="inv-date-ribbon__tail" d="M250 38l40 4-13 14 15 16-42-4Z" />
        <path class="inv-date-ribbon__fold" d="M42 62l8 6V56ZM258 62l-8 6V56Z" />
        <path class="inv-date-ribbon__band" d="M42 26Q150 0 258 26V62Q150 36 42 62Z" />
        {{-- Centre line of the band: its ends at the middle of the band's edges, its control point between the two curves' controls. Digits sit high in the em box, so the text drops by 0.1em to look centred. --}}
        <path id="{{ $ribbonPath }}" d="M42 44Q150 18 258 44" fill="none" />
        <text class="inv-date-ribbon__text" text-anchor="middle" dominant-baseline="central" dy="0.1em" style="font-size: {{ $ribbonFont }}px">
            <textPath href="#{{ $ribbonPath }}" startOffset="50%">{{ $config['date_text'] }}</textPath>
        </text>
    </svg>
    <span class="sr-only">{{ $config['date_text'] }}</span>
</div>
