<?php

namespace App\Livewire;

use App\Enums\GuestMessageStatus;
use App\Livewire\Concerns\ResolvesEditableInvitation;
use App\Services\Rsvp\GuestbookService;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Guestbook moderation (rules.md section 38): approve, hide, delete, optional auto-approve. The list can be narrowed
 * by status and by a search over the name and the message, and sorted newest first, oldest first, or waiting first.
 */
class GuestbookModeration extends Component
{
    use ResolvesEditableInvitation, WithPagination;

    public const SORTS = ['newest', 'oldest', 'waiting'];

    #[Url(as: 'messages', except: '')]
    public string $status = '';

    #[Url(as: 'sort', except: 'newest')]
    public string $sort = 'newest';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public bool $autoApprove = false;

    public function mount(string $invitationUlid): void
    {
        $this->invitationUlid = $invitationUlid;
        $this->autoApprove = (bool) $this->invitation()->settings()->value('guestbook_auto_approve');
    }

    public function updatedStatus(): void
    {
        $this->resetPage(pageName: 'messagesPage');
    }

    public function updatedSort(): void
    {
        $this->resetPage(pageName: 'messagesPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage(pageName: 'messagesPage');
    }

    public function updatedAutoApprove(GuestbookService $guestbook): void
    {
        $guestbook->setAutoApprove($this->invitation(), $this->autoApprove);
    }

    public function approve(string $messageUlid, GuestbookService $guestbook): void
    {
        $guestbook->setStatus($this->invitation(), $messageUlid, GuestMessageStatus::Approved);
    }

    public function hide(string $messageUlid, GuestbookService $guestbook): void
    {
        $guestbook->setStatus($this->invitation(), $messageUlid, GuestMessageStatus::Hidden);
    }

    public function delete(string $messageUlid, GuestbookService $guestbook): void
    {
        $guestbook->delete($this->invitation(), $messageUlid);
    }

    public function render(): View
    {
        $invitation = $this->invitation();
        $status = GuestMessageStatus::tryFrom($this->status);
        $search = trim(mb_substr($this->search, 0, 100));
        $sort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'newest';
        $counts = collect(GuestMessageStatus::cases())->mapWithKeys(fn (GuestMessageStatus $case): array => [
            $case->value => $invitation->guestMessages()->where('status', $case)->count(),
        ]);

        $messages = $invitation->guestMessages()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where('name', 'like', $like)->orWhere('message', 'like', $like);
            }))
            // "waiting": the statuses sort "pending" > "hidden" > "approved", so descending puts the waiting ones first.
            ->when($sort === 'waiting', fn ($query) => $query->orderByDesc('status'))
            ->when($sort === 'oldest', fn ($query) => $query->oldest()->oldest('id'), fn ($query) => $query->latest()->latest('id'))
            ->paginate(20, pageName: 'messagesPage');

        return view('livewire.guestbook-moderation', [
            'messages' => $messages,
            'pendingCount' => $counts[GuestMessageStatus::Pending->value],
            'counts' => $counts,
            'total' => $counts->sum(),
            'filtered' => $status !== null || $search !== '',
            'statuses' => GuestMessageStatus::cases(),
        ]);
    }
}
