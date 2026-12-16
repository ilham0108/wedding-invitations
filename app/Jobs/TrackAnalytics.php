<?php

namespace App\Jobs;

use App\Models\AnalyticsEventRecord;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stores one public invitation event (rules.md section 76), already filtered and stripped of personal data by
 * App\Services\Analytics\AnalyticsTracker. Queued so the guest's page never waits on it.
 */
class TrackAnalytics implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $invitationId,
        public string $event,
        public ?string $visitor,
        public ?string $device,
        public string $occurredAt,
    ) {}

    public function handle(): void
    {
        AnalyticsEventRecord::query()->create([
            'invitation_id' => $this->invitationId,
            'event' => $this->event,
            'visitor' => $this->visitor,
            'device' => $this->device,
            'created_at' => $this->occurredAt,
        ]);
    }
}
