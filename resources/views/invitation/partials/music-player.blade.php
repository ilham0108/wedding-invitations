{{--
    Music player card under the quote (quote field "music_player"), in every design. It drives the same <audio> as the
    floating music button (invitation.partials.music; invitation.js "setupMusic"), so both always agree. An invitation
    has one song, so instead of previous/next the side buttons go back or forward ten seconds. Hidden when the
    invitation has no music. invitation.css "Music player".
--}}
@if ($invitation->music && ($config['music_player'] ?? false))
    <div class="inv-player" data-inv-music-player @animate('music_player')>
        @if (filled($config['music_player_photo'] ?? null))
            <img class="inv-player__photo" src="{{ $config['music_player_photo'] }}" alt="" loading="lazy" decoding="async"
                style="{{ \App\Support\PhotoStyle::image($config['music_player_photo_focus'] ?? null) }}">
        @endif
        <div class="inv-player__body">
            @if (($config['music_player_title'] ?? true) && filled($invitation->music['title'] ?? null))
                <p class="inv-player__title">{{ $invitation->music['title'] }}</p>
            @endif
            <input type="range" class="inv-player__seek" min="0" max="100" step="0.1" value="0" data-inv-player-seek
                aria-label="{{ __('Song position') }}" aria-valuetext="0:00">
            <div class="inv-player__times" aria-hidden="true">
                <span data-inv-player-current>0:00</span>
                <span data-inv-player-duration>--:--</span>
            </div>
            <div class="inv-player__controls">
                <button type="button" class="inv-player__button" data-inv-player-skip="-10" aria-label="{{ __('Back 10 seconds') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h2v14H6zM19 5v14L9.5 12z" /></svg>
                </button>
                <button type="button" class="inv-player__button inv-player__button--main" data-inv-player-toggle aria-pressed="false"
                    aria-label="{{ __('Play music') }}" data-label-play="{{ __('Play music') }}" data-label-pause="{{ __('Pause music') }}">
                    <svg class="inv-player__play" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15L19.5 12z" /></svg>
                    <svg class="inv-player__pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 4.5h4v15h-4zM13.5 4.5h4v15h-4z" /></svg>
                </button>
                <button type="button" class="inv-player__button" data-inv-player-skip="10" aria-label="{{ __('Forward 10 seconds') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 5h2v14h-2zM5 5v14l9.5-7z" /></svg>
                </button>
            </div>
        </div>
    </div>
@endif
