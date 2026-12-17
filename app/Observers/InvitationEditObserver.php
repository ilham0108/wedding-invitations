<?php

namespace App\Observers;

use App\Models\Invitation;
use App\Models\InvitationSection;
use App\Models\InvitationSetting;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Audit log "invitation.updated" (rules.md section 60) for the owner's edits: a section or the invitation's settings
 * saved, added or removed. The editor saves on every change, so it is noted at most once an hour per invitation.
 * Edits by anyone else (an admin, a template update) and the sections made with a new invitation are left out:
 * those have their own entries (template.applied_to_invitations, invitation.created).
 */
class InvitationEditObserver
{
    public const EVERY_SECONDS = 3600;

    public function created(InvitationSection|InvitationSetting $model): void
    {
        $this->note($model, freshOnly: true);
    }

    public function updated(InvitationSection|InvitationSetting $model): void
    {
        $this->note($model);
    }

    public function deleted(InvitationSection|InvitationSetting $model): void
    {
        $this->note($model);
    }

    private function note(InvitationSection|InvitationSetting $model, bool $freshOnly = false): void
    {
        $user = Auth::user();
        $invitation = $user ? Invitation::query()->find($model->invitation_id, ['id', 'ulid', 'user_id', 'title', 'created_at']) : null;

        if ($invitation === null || $invitation->user_id !== $user->getKey() || ($freshOnly && $invitation->created_at->gt(now()->subMinute()))) {
            return;
        }

        if (Cache::add("audit:invitation-updated:{$invitation->id}", true, self::EVERY_SECONDS)) {
            app(AuditLogger::class)->record('invitation.updated', $user, $invitation, [
                'part' => $model instanceof InvitationSection ? 'section' : 'settings',
            ]);
        }
    }
}
