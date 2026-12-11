{{--
    The month of the event with its day marked (countdown layout "calendar", App\Support\EventCalendar), in every
    design. A real table, so screen readers announce the weekday of each date; the marked date says it is the event
    day. Colors follow the theme: invitation.css "Countdown calendar".
--}}
@php($calendar = \App\Support\EventCalendar::month($invitation->countdownTarget, $config['calendar_week_start'] ?? 'sunday', $config['calendar_day_names'] ?? 'id'))
<div @class([
    'inv-calendar',
    'inv-calendar--frame-'.($config['calendar_frame'] ?? 'dashed'),
    'inv-calendar--sunday' => $config['calendar_sunday'] ?? true,
]) @animate('timer')>
    <p class="inv-calendar__month" aria-hidden="true">{{ $calendar['month'] }}</p>
    <table class="inv-calendar__grid">
        <caption class="sr-only">{{ __('Calendar of :month', ['month' => $calendar['month']]) }}</caption>
        <thead>
            <tr>
                @foreach ($calendar['weekdays'] as $weekday)
                    <th scope="col" abbr="{{ $weekday['full'] }}" @class(['is-sunday' => $weekday['sunday']])>{{ $weekday['short'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($calendar['weeks'] as $week)
                <tr>
                    @foreach ($week as $cell)
                        @if ($cell === null)
                            <td></td>
                        @else
                            <td @class(['is-sunday' => $cell['sunday'], 'is-event' => $cell['event']]) @if ($cell['event']) aria-current="date" @endif>
                                @if ($cell['event'])
                                    @switch($config['calendar_mark'] ?? 'heart')
                                        @case('circle')
                                            <svg class="inv-calendar__mark" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="17" /></svg>
                                            @break
                                        @case('square')
                                            <svg class="inv-calendar__mark" viewBox="0 0 40 40" aria-hidden="true"><rect x="4" y="4" width="32" height="32" rx="6" /></svg>
                                            @break
                                        @default
                                            <svg class="inv-calendar__mark inv-calendar__mark--heart" viewBox="0 0 40 36" aria-hidden="true"><path d="M20 33C8 24 2 17 2 10C2 5 6 2 11 2c4 0 7 2 9 6c2-4 5-6 9-6c5 0 9 3 9 8c0 7-6 14-18 23Z" /></svg>
                                    @endswitch
                                @endif
                                <span class="inv-calendar__day">{{ $cell['day'] }}</span>
                                @if ($cell['event'])
                                    <span class="sr-only">, {{ __('the event day') }}</span>
                                @endif
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
