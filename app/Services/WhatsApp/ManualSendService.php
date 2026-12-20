<?php

namespace App\Services\WhatsApp;

use App\Enums\GuestInvitationStatus;
use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Sending invitations one by one from the client's own WhatsApp: a wa.me link opens the app with the guest's message
 * filled in and the client presses send there. Nothing is sent by this application, so no provider or quota is used,
 * and whether the client really pressed send is not known: the guest counts as sent once WhatsApp was opened.
 */
class ManualSendService
{
    public function __construct(private MessageRenderer $renderer) {}

    public function message(Invitation $invitation): string
    {
        return $invitation->settings?->manual_message ?: MessageRenderer::defaultTemplate();
    }

    /**
     * @throws ValidationException
     */
    public function saveMessage(Invitation $invitation, string $message): void
    {
        if ($unknown = $this->renderer->unknownVariables($message)) {
            throw ValidationException::withMessages(['message' => __('Unknown variables: :list.', ['list' => implode(', ', $unknown)])]);
        }

        $invitation->settings()->updateOrCreate([], ['manual_message' => trim($message) === trim(MessageRenderer::defaultTemplate()) ? null : $message]);
        $invitation->unsetRelation('settings');
    }

    /**
     * Guests with this status, by name.
     */
    public function queue(Invitation $invitation, GuestInvitationStatus $status, ?string $groupUlid = null): HasMany
    {
        return $invitation->guests()
            ->where('invitation_status', $status)
            ->when($groupUlid, fn ($query) => $query->whereHas('group', fn ($group) => $group->where('ulid', $groupUlid)))
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * Without a number WhatsApp asks which contact to send to.
     */
    public function link(Guest $guest, string $text): string
    {
        return 'https://wa.me/'.$guest->phone.'?text='.rawurlencode($text);
    }

    public function text(Invitation $invitation, Guest $guest): string
    {
        return $this->renderer->render($this->message($invitation), $guest, $invitation, $this->renderer->eventContext($invitation));
    }

    /**
     * WhatsApp links of several guests, e.g. one page of the guest list.
     *
     * @param  iterable<Guest>  $guests
     * @return array<string, string> keyed by guest ULID
     */
    public function links(Invitation $invitation, iterable $guests): array
    {
        $message = $this->message($invitation);
        $event = $this->renderer->eventContext($invitation);

        return collect($guests)
            ->mapWithKeys(fn (Guest $guest): array => [$guest->ulid => $this->link($guest, $this->renderer->render($message, $guest, $invitation, $event))])
            ->all();
    }

    /**
     * @return bool Whether the status changed: sending again leaves it as it was.
     */
    public function markSent(Guest $guest): bool
    {
        return $this->move($guest, GuestInvitationStatus::NotSent, GuestInvitationStatus::Sent);
    }

    public function markNotSent(Guest $guest): void
    {
        $this->move($guest, GuestInvitationStatus::Sent, GuestInvitationStatus::NotSent);
    }

    /**
     * An invitation the guest has opened keeps that status.
     */
    private function move(Guest $guest, GuestInvitationStatus $from, GuestInvitationStatus $to): bool
    {
        return $guest->invitation_status === $from && $guest->update(['invitation_status' => $to]);
    }
}
