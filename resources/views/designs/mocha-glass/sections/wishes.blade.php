@php($wishes = $invitation->interaction['wishes'] ?? ['open' => false, 'action' => null, 'messages' => []])

<div class="mg-card inv-animate" id="wishes-form">
    <h2 class="mg-title" @animate('heading')>{{ $config['heading'] }}</h2>
    @if (filled($config['description']))
        <p class="mg-lead" @animate('description')>{{ $config['description'] }}</p>
    @endif

    @if (session('wish_saved'))
        <p class="mg-status" role="status">
            {{ session('wish_saved') === 'approved' ? __('Thank you for your wishes!') : __('Thank you! Your wishes will appear once the hosts approve them.') }}
        </p>
    @endif

    @if ($wishes['open'])
        @include('invitation.partials.wishes-form', ['formClass' => 'mg-form mg-form--glass'])
    @endif

    {{-- Swapped in place after a preview wish is sent (invitation.js, setupPreviewWishes). --}}
    <div data-inv-wishes-list @if (in_array($config['card_style'] ?? null, ['solid', 'glass', 'outline', 'plain'], true)) data-inv-card-style="{{ $config['card_style'] }}" @endif>
        @if ($wishes['messages'])
            <ul class="mg-wishes">
                @foreach ($wishes['messages'] as $message)
                    <li class="mg-wish" @animate('messages', $loop->index)>
                        <b>{{ $message['name'] }}</b>
                        <small><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $message['date'] }}</small>
                        <p>{{ $message['message'] }}</p>
                    </li>
                @endforeach
            </ul>
        @elseif (! session('wish_saved'))
            <p class="mg-small mg-center" @animate('messages')>{{ __('No wishes yet. Be the first!') }}</p>
        @endif
    </div>
</div>
