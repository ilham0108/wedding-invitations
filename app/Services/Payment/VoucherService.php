<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Voucher rules shared by the plans page (preview) and checkout (final check under a row lock).
 * A use is held by a paid order, or by an unpaid one whose payment window is still open.
 */
class VoucherService
{
    /**
     * The voucher for a code typed by the customer, or null when no code was given.
     *
     * @throws ValidationException
     */
    public function resolve(?string $code, User $user, ?PlanPrice $price = null): ?Voucher
    {
        $code = Voucher::normalize((string) $code);

        if ($code === '') {
            return null;
        }

        $voucher = Voucher::query()->where('code', $code)->with('plans:id')->first()
            ?? $this->fail(__('This voucher code does not exist.'));

        $this->ensureUsable($voucher, $user, $price);

        return $voucher;
    }

    /**
     * Without a price only the general rules run (the plans page); with one, everything does.
     *
     * @throws ValidationException
     */
    public function ensureUsable(Voucher $voucher, User $user, ?PlanPrice $price = null): void
    {
        $now = now();

        if (! $voucher->is_active || ($voucher->ends_at !== null && $voucher->ends_at->lte($now))) {
            $this->fail(__('This voucher is no longer valid.'));
        }

        if ($voucher->starts_at !== null && $voucher->starts_at->gt($now)) {
            $this->fail(__('This voucher can be used from :date.', ['date' => $voucher->starts_at->translatedFormat('d F Y')]));
        }

        if ($price !== null && ! $this->appliesTo($voucher, $price->plan)) {
            $this->fail(__('This voucher is not valid for the :plan plan.', ['plan' => $price->plan->name]));
        }

        if ($voucher->usage_limit !== null && $this->holding($voucher)->count() >= $voucher->usage_limit) {
            $this->fail(__('This voucher has run out.'));
        }

        // An unpaid checkout for the same price is reused, not counted as a second use.
        if ($voucher->once_per_user && $this->holding($voucher)
            ->where('user_id', $user->id)
            ->when($price !== null, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('status', OrderStatus::Paid)->orWhere('plan_price_id', '!=', $price->id)))
            ->when($price === null, fn (Builder $query) => $query->where('status', OrderStatus::Paid))
            ->exists()) {
            $this->fail(__('You have already used this voucher.'));
        }
    }

    public function appliesTo(Voucher $voucher, Plan $plan): bool
    {
        return ! $plan->is_free && ($voucher->plans->isEmpty() || $voucher->plans->contains('id', $plan->id));
    }

    /**
     * @return array{subtotal: int, discount: int, total: int}
     */
    public function quote(PlanPrice $price, ?Voucher $voucher): array
    {
        $discount = $voucher !== null && $this->appliesTo($voucher, $price->plan) ? $voucher->discountFor($price->amount) : 0;

        return ['subtotal' => $price->amount, 'discount' => $discount, 'total' => $price->amount - $discount];
    }

    /**
     * Orders currently holding a use of the voucher.
     *
     * @return Builder<Order>
     */
    public function holding(Voucher $voucher): Builder
    {
        return Order::query()
            ->where('voucher_id', $voucher->id)
            ->where(fn (Builder $query) => $query
                ->where('status', OrderStatus::Paid)
                ->orWhere(fn (Builder $pending) => $pending
                    ->where('status', OrderStatus::Pending)
                    ->where(fn (Builder $open) => $open->whereNull('expires_at')->orWhere('expires_at', '>', now()))));
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['voucher' => $message]);
    }
}
