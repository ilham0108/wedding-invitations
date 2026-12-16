<?php

namespace App\Enums;

/**
 * What a guest did on a public invitation (rules.md section 53). The page reports all but "rsvp_submit", which the
 * server records when an answer is saved.
 */
enum AnalyticsEvent: string
{
    case InvitationView = 'invitation_view';
    case GuestOpen = 'guest_open';
    case RsvpOpen = 'rsvp_open';
    case RsvpSubmit = 'rsvp_submit';
    case WhatsAppClick = 'whatsapp_click';
    case MapsClick = 'maps_click';
    case GiftClick = 'gift_click';
    case GalleryView = 'gallery_view';

    /**
     * Events the page may send to the tracking endpoint.
     *
     * @return array<int, string>
     */
    public static function fromPage(): array
    {
        return array_values(array_map(
            fn (self $event): string => $event->value,
            array_filter(self::cases(), fn (self $event): bool => $event !== self::RsvpSubmit),
        ));
    }
}
