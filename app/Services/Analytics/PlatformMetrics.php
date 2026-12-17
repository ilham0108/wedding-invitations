<?php

namespace App\Services\Analytics;

use App\Enums\OrderStatus;
use App\Enums\WhatsAppRecipientStatus;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Rsvp;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsAppCampaignRecipient;
use App\Services\SystemSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The admin dashboard's figures (rules.md section 63): totals for the whole platform and monthly series over the
 * last twelve months, in the system's default timezone (Settings). Revenue is what paid orders charged.
 */
class PlatformMetrics
{
    public const MONTHS = 12;

    public function __construct(private SystemSettings $settings) {}

    /**
     * @return array{users: int, new_users_this_month: int, active_subscriptions: int, invitations: int, published: int,
     *     guests: int, rsvps: int, whatsapp_sent: int, revenue: int, revenue_this_month: int}
     */
    public function totals(): array
    {
        $monthStart = $this->now()->startOfMonth()->utc();
        $paid = fn () => Order::query()->where('status', OrderStatus::Paid);

        return [
            'users' => User::query()->count(),
            'new_users_this_month' => User::query()->where('created_at', '>=', $monthStart)->count(),
            'active_subscriptions' => Subscription::query()->current()->whereHas('plan', fn ($query) => $query->where('is_free', false))->count(),
            'invitations' => Invitation::query()->count(),
            'published' => Invitation::query()->publiclyVisible()->count(),
            'guests' => Guest::query()->count(),
            'rsvps' => Rsvp::query()->count(),
            'whatsapp_sent' => WhatsAppCampaignRecipient::query()->whereIn('status', WhatsAppRecipientStatus::successful())->count(),
            'revenue' => (int) $paid()->sum('amount'),
            'revenue_this_month' => (int) $paid()->where('paid_at', '>=', $monthStart)->sum('amount'),
        ];
    }

    /**
     * Each series as "Y-m" => value, oldest month first, empty months included.
     *
     * @return array{new_users: array<string, int>, new_invitations: array<string, int>, revenue: array<string, int>, subscriptions: array<string, int>}
     */
    public function monthly(): array
    {
        $from = $this->now()->startOfMonth()->subMonths(self::MONTHS - 1);
        $since = $from->utc();

        return [
            'new_users' => $this->byMonth(User::query()->where('created_at', '>=', $since)->pluck('created_at')->map(fn ($at): array => [$at, 1]), $from),
            'new_invitations' => $this->byMonth(Invitation::query()->where('created_at', '>=', $since)->pluck('created_at')->map(fn ($at): array => [$at, 1]), $from),
            'revenue' => $this->byMonth(
                Order::query()->where('status', OrderStatus::Paid)->where('paid_at', '>=', $since)->get(['paid_at', 'amount'])->map(fn (Order $order): array => [$order->paid_at, $order->amount]),
                $from,
            ),
            // Paid plans that started in the month (purchases, renewals, plans given by an admin).
            'subscriptions' => $this->byMonth(
                Subscription::query()->where('starts_at', '>=', $since)->whereHas('plan', fn ($query) => $query->where('is_free', false))->pluck('starts_at')->map(fn ($at): array => [$at, 1]),
                $from,
            ),
        ];
    }

    /**
     * @param  Collection<int, array{0: mixed, 1: int}>  $rows  [moment, amount]
     * @return array<string, int>
     */
    private function byMonth(Collection $rows, CarbonImmutable $from): array
    {
        $timezone = $this->timezone();
        $sums = [];

        foreach ($rows as [$at, $amount]) {
            $month = CarbonImmutable::parse($at)->setTimezone($timezone)->format('Y-m');
            $sums[$month] = ($sums[$month] ?? 0) + (int) $amount;
        }

        $months = [];

        for ($i = 0; $i < self::MONTHS; $i++) {
            $month = $from->addMonths($i)->format('Y-m');
            $months[$month] = $sums[$month] ?? 0;
        }

        return $months;
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    private function timezone(): string
    {
        return (string) ($this->settings->get('default_timezone') ?: config('app.timezone'));
    }
}
