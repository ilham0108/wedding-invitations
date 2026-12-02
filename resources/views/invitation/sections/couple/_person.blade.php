{{--
    One person centered under the portrait. Portrait size classes, all optional: $photoSize (plain photo),
    $photoWidth (photo with a shape) and $framedWidth (photo in a frame). Side-by-side shrinks them on phones.
--}}
<div @animate('people', $loop->index ?? 0)>
    @if ($person['photo'])
        @include('invitation.partials.framed-photo', [
            'src' => $person['photo'],
            'focus' => $person['photo_focus'] ?? null,
            'alt' => $person['name'] ?? '',
            'imageClass' => 'mx-auto mb-5 object-cover inv-rounded '.($photoSize ?? 'h-40 w-40'),
            'imageStyle' => 'border-radius: 9999px;',
            'wrapperClass' => 'mx-auto mb-5 '.(filled($config['photo_frame']) ? ($framedWidth ?? 'w-60') : ($photoWidth ?? 'w-40')),
        ])
    @endif
    @include('invitation.sections.couple._person-text')
</div>
