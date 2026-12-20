<?php

namespace App\Livewire;

use App\Enums\GuestInvitationStatus;
use App\Livewire\Concerns\ResolvesEditableInvitation;
use App\Models\Guest;
use App\Services\WhatsApp\ManualSendService;
use App\Services\WhatsApp\MessageRenderer;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Send one by one": one guest at a time, one button that opens WhatsApp on the client's phone (ManualSendService).
 * Phones often reload the page after the visit to WhatsApp, so what was handled is kept in the session.
 */
class WhatsAppManualSend extends Component
{
    use ResolvesEditableInvitation;

    /** Which guests are up: those not invited yet, or a reminder for those who have not opened the invitation. */
    public string $status = 'not_sent';

    public string $group = '';

    public string $message = '';

    /** @var array<int, string> Guests sent to or skipped in this round. */
    #[Locked]
    public array $handled = [];

    #[Locked]
    public ?string $lastSent = null;

    public function mount(string $invitationUlid, ManualSendService $sending): void
    {
        $this->invitationUlid = $invitationUlid;
        $this->message = $sending->message($this->invitation());

        foreach (session($this->sessionKey(), []) as $property => $value) {
            $this->{$property} = $value;
        }
    }

    public function updatedStatus(): void
    {
        $this->status = in_array($this->status, ['not_sent', 'sent'], true) ? $this->status : 'not_sent';
        $this->restart();
    }

    public function updatedGroup(): void
    {
        $this->restart();
    }

    public function updatedMessage(ManualSendService $sending): void
    {
        $this->validate(
            ['message' => ['required', 'string', 'max:'.MessageRenderer::MAX_LENGTH]],
            attributes: ['message' => mb_strtolower(__('Message'))],
        );
        $sending->saveMessage($this->invitation(), $this->message);
    }

    /**
     * Called as the button opens WhatsApp; the next guest is ready when the client comes back.
     */
    public function sent(string $guestUlid, ManualSendService $sending): void
    {
        $invitation = $this->invitation();

        if (! $invitation->isPublished()) {
            return;
        }

        $sending->markSent($this->guest($guestUlid));
        $this->handled[] = $guestUlid;
        $this->lastSent = $guestUlid;
        $this->remember();
    }

    public function undo(ManualSendService $sending): void
    {
        if ($this->lastSent === null) {
            return;
        }

        // In a reminder round the guest had been invited before; only the round takes them back.
        if ($this->status === GuestInvitationStatus::NotSent->value) {
            $sending->markNotSent($this->guest($this->lastSent));
        }

        $this->handled = array_values(array_diff($this->handled, [$this->lastSent]));
        $this->lastSent = null;
        $this->remember();
    }

    public function skip(string $guestUlid): void
    {
        $this->handled[] = $this->guest($guestUlid)->ulid;
        $this->lastSent = null;
        $this->remember();
    }

    public function restart(): void
    {
        $this->handled = [];
        $this->lastSent = null;
        $this->remember();
    }

    public function render(ManualSendService $sending): View
    {
        $invitation = $this->invitation();
        $queue = fn () => $sending->queue($invitation, GuestInvitationStatus::from($this->status), $this->group ?: null);
        $upcoming = $queue()->whereNotIn('ulid', $this->handled)->limit(2)->get();
        $guest = $upcoming->first();
        $text = $guest ? $sending->text($invitation, $guest) : null;

        return view('livewire.whats-app-manual-send', [
            'invitation' => $invitation,
            'isPublished' => $invitation->isPublished(),
            'guest' => $guest,
            'next' => $upcoming->get(1),
            'text' => $text,
            'link' => $guest ? $sending->link($guest, $text) : null,
            'left' => $queue()->whereNotIn('ulid', $this->handled)->count(),
            'skipped' => $this->handled === [] ? 0 : $queue()->whereIn('ulid', $this->handled)->count(),
            'total' => $invitation->guests()->count(),
            'invited' => $invitation->guests()->where('invitation_status', '!=', GuestInvitationStatus::NotSent)->count(),
            'lastGuest' => $this->lastSent ? $invitation->guests()->where('ulid', $this->lastSent)->first(['id', 'ulid', 'name']) : null,
            'groups' => $invitation->guestGroups()->get(['ulid', 'name']),
            'variables' => MessageRenderer::variables(),
            'hasLink' => preg_match('/\{\{\s*(invitation_url|rsvp_url)\s*\}\}/', $this->message) === 1,
        ]);
    }

    private function guest(string $ulid): Guest
    {
        return $this->invitation()->guests()->where('ulid', $ulid)->firstOrFail();
    }

    private function remember(): void
    {
        session()->put($this->sessionKey(), [
            'status' => $this->status,
            'group' => $this->group,
            'handled' => $this->handled,
            'lastSent' => $this->lastSent,
        ]);
    }

    private function sessionKey(): string
    {
        return 'whatsapp.manual.'.$this->invitationUlid;
    }
}
