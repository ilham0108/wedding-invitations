<?php

namespace App\Models;

use App\Enums\AnalyticsEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row of analytics_events. Named "Record" so it does not clash with the App\Enums\AnalyticsEvent it stores.
 */
class AnalyticsEventRecord extends Model
{
    use MassPrunable;

    /**
     * Events are kept this long, then removed (scheduled model:prune): enough to look back on a past event.
     */
    public const PRUNE_AFTER_DAYS = 400;

    public const UPDATED_AT = null;

    protected $table = 'analytics_events';

    protected $fillable = [
        'invitation_id',
        'event',
        'visitor',
        'device',
        'created_at',
    ];

    protected $hidden = [
        'id',
        'invitation_id',
        'visitor',
    ];

    protected function casts(): array
    {
        return [
            'event' => AnalyticsEvent::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invitation, $this>
     */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::PRUNE_AFTER_DAYS));
    }
}
