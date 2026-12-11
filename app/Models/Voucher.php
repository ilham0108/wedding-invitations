<?php

namespace App\Models;

use App\Enums\VoucherType;
use App\Support\Money;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'max_discount',
        'usage_limit',
        'once_per_user',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $hidden = [
        'id',
    ];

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

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Rupiah taken off $amount, never more than the amount itself.
     */
    public function discountFor(int $amount): int
    {
        $discount = match ($this->type) {
            VoucherType::Percent => intdiv($amount * min(100, $this->value), 100),
            VoucherType::Fixed => $this->value,
        };

        if ($this->type === VoucherType::Percent && $this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($amount, $discount));
    }

    /**
     * "20%", "20% (max Rp50.000)" or "Rp25.000".
     */
    public function summary(): string
    {
        if ($this->type === VoucherType::Fixed) {
            return Money::format($this->value);
        }

        return $this->max_discount !== null
            ? __(':percent% (max :amount)', ['percent' => $this->value, 'amount' => Money::format($this->max_discount)])
            : $this->value.'%';
    }

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => VoucherType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'usage_limit' => 'integer',
            'once_per_user' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
