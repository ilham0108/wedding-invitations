{{--
    The cover date on an arched ribbon with notched tails (cover "date_style" = ribbon), in every design. The ribbon is
    drawn in the theme: the primary color for its line and folds, the surface color inside, so it suits any palette.
    The date follows the ribbon's arch (App\Support\CurvedText); screen readers get it whole. invitation.css "Date ribbon".
--}}
<div class="inv-date-ribbon" @animate('date_text')>
    <svg class="inv-date-ribbon__shape" viewBox="0 0 300 84" aria-hidden="true" focusable="false">
        <path class="inv-date-ribbon__tail" d="M50 38 10 42l13 14-15 16 42-4Z" />
        <path class="inv-date-ribbon__tail" d="M250 38l40 4-13 14 15 16-42-4Z" />
        <path class="inv-date-ribbon__fold" d="M42 62l8 6V56ZM258 62l-8 6V56Z" />
        <path class="inv-date-ribbon__band" d="M42 26Q150 0 258 26V62Q150 36 42 62Z" />
    </svg>
    <p class="inv-date-ribbon__text" dir="auto">{{ \App\Support\CurvedText::html($config['date_text'], 16) }}</p>
</div>
