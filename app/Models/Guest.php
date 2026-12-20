<?php

namespace App\Models;

use App\Enums\GuestInvitationStatus;
use App\Enums\RsvpStatus;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory, HasUlids, MassPrunable, SoftDeletes;

    /**
     * Deleted guests are removed for good after this many days (scheduled model:prune).
     */
    public const PRUNE_AFTER_DAYS = 30;

    public const TOKEN_LENGTH = 32;

    public const LINK_CODE_LENGTH = 4;

    /** Without characters that are easily mixed up when a link is typed over (0/o, 1/i/l). */
    private const LINK_CODE_CHARACTERS = '23456789abcdefghjkmnpqrstuvwxyz';

    /** Earlier names whose links keep working after a guest is renamed. */
    private const MAX_LINK_NAMES = 10;

    protected $fillable = [
        'guest_group_id',
        'name',
        'phone',
        'email',
        'number_of_guests',
        'table_name',
        'rsvp_status',
        'invitation_status',
        'notes',
    ];

    protected $hidden = [
        'id',
        'invitation_id',
        'guest_group_id',
        'token',
        'link_code',
        'link_names',
    ];

    protected $attributes = [
        'number_of_guests' => 1,
        'rsvp_status' => 'pending',
        'invitation_status' => 'not_sent',
    ];

    protected static function booted(): void
    {
        static::creating(function (Guest $guest): void {
            $guest->token ??= static::generateToken();
            $guest->link_code ??= static::generateLinkCode($guest->invitation_id);
        });

        // A link sent before the guest was renamed must keep opening.
        static::updating(function (Guest $guest): void {
            $previous = self::linkName((string) $guest->getOriginal('name'));

            if ($guest->isDirty('name') && $previous !== self::linkName($guest->name)) {
                $guest->link_names = array_slice(array_values(array_unique([$previous, ...($guest->link_names ?? [])])), 0, self::MAX_LINK_NAMES);
            }
        });
    }

    /**
     * Unguessable token for the guest's RSVP and wishes forms, and for personal links sent before linkKey().
     */
    public static function generateToken(): string
    {
        do {
            $token = Str::random(self::TOKEN_LENGTH);
        } while (static::withTrashed()->where('token', $token)->exists());

        return $token;
    }

    /**
     * Random part of the personal link, unique within the invitation.
     */
    public static function generateLinkCode(int $invitationId): string
    {
        do {
            $code = self::randomLinkCode();
        } while (static::withTrashed()->where('invitation_id', $invitationId)->where('link_code', $code)->exists());

        return $code;
    }

    public static function randomLinkCode(): string
    {
        $last = strlen(self::LINK_CODE_CHARACTERS) - 1;

        return implode('', array_map(fn (): string => self::LINK_CODE_CHARACTERS[random_int(0, $last)], range(1, self::LINK_CODE_LENGTH)));
    }

    /**
     * A name as it is written in a link: "Bpk. Budi Santoso" gives "bpk-budi-santoso".
     */
    public static function linkName(string $name): string
    {
        return trim(Str::limit(Str::slug($name), 60, ''), '-') ?: 'tamu';
    }

    /**
     * The guest's part of the personal link: "budi-santoso-k7f3".
     */
    public function linkKey(): string
    {
        return self::linkName($this->name).'-'.$this->link_code;
    }

    /**
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function rsvp(): HasOne
    {
        return $this->hasOne(Rsvp::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(GuestGroup::class, 'guest_group_id');
    }

    /**
     * @param  Builder<Guest>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $digits = preg_replace('/\D/', '', $term);

        $query->where(function (Builder $inner) use ($term, $digits): void {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $inner->where('name', 'like', $like)->orWhere('email', 'like', $like);

            if (strlen($digits) >= 3) {
                $inner->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::PRUNE_AFTER_DAYS));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number_of_guests' => 'integer',
            'link_names' => 'array',
            'rsvp_status' => RsvpStatus::class,
            'invitation_status' => GuestInvitationStatus::class,
            'opened_at' => 'datetime',
        ];
    }
}
