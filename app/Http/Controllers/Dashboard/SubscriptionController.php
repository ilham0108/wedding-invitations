<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\Voucher;
use App\Services\Billing\InvoiceService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\VoucherService;
use App\Services\Subscription\SubscriptionLimitService;
use App\Services\WhatsApp\WhatsAppUsageService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionController extends Controller
{
    public function index(Request $request, SubscriptionLimitService $limits, WhatsAppUsageService $whatsappUsage, VoucherService $vouchers): View
    {
        Gate::authorize('subscription.manage-own');

        $user = $request->user();
        [$voucher, $voucherError] = $this->previewVoucher($request, $vouchers);
        $invitations = $user->invitations()->with('template:id,is_premium')->latest()->get(['id', 'ulid', 'user_id', 'invitation_template_id', 'title', 'created_at']);
        $currentPlan = $limits->plan($user);
        $subscription = $limits->currentSubscription($user);

        $plans = Plan::query()->active()->ordered()->with(['activePrices'])->get()->map(fn (Plan $plan): array => [
            'plan' => $plan,
            'is_current' => $currentPlan?->is($plan) ?? false,
            // Buying a lower plan while a higher one runs is blocked (PaymentService enforces it too).
            'is_lower' => $subscription !== null && $plan->rank < $subscription->plan->rank,
            'voucher_applies' => $voucher !== null && $vouchers->appliesTo($voucher, $plan),
            'quotes' => $plan->activePrices->mapWithKeys(fn (PlanPrice $price): array => [
                $price->id => $vouchers->quote($price->setRelation('plan', $plan), $voucher),
            ]),
            'renewal_notices' => $subscription !== null && $subscription->plan->is($plan)
                ? $plan->activePrices->mapWithKeys(fn (PlanPrice $price): array => [$price->id => $this->renewalNotice($subscription, $price)])
                : collect(),
        ]);

        return view('dashboard.subscription.index', [
            'currentPlan' => $currentPlan,
            'subscription' => $subscription,
            'usage' => [
                $this->meter(__('Invitations'), $invitations->count(), $limits->limit($user, 'max_invitations')),
                $this->meter(__('Guests in your largest invitation'), (int) ($user->invitations()->withCount('guests')->get(['id'])->max('guests_count') ?? 0), $limits->limit($user, 'max_guests')),
                $this->meter(__('Platform WhatsApp messages this month'), $whatsappUsage->usedThisMonth($user), $limits->limit($user, 'max_whatsapp_messages')),
            ],
            'offlineInvitations' => $invitations->reject(fn ($invitation): bool => $limits->isInvitationActive($invitation->setRelation('user', $user))),
            'plans' => $plans,
            'orders' => $user->orders()->with('plan:id,name')->latest()->paginate(10, pageName: 'ordersPage')->withQueryString(),
            'features' => config('plans.features'),
            'voucher' => $voucher,
            'voucherCode' => Voucher::normalize((string) $request->query('voucher')),
            'voucherError' => $voucherError,
        ]);
    }

    /**
     * Shown before checkout when the customer picks the plan they already have.
     */
    private function renewalNotice(Subscription $subscription, PlanPrice $price): string
    {
        if ($subscription->ends_at === null) {
            return __('You are already on the :plan plan, and it has no end date.', ['plan' => $subscription->plan->name]);
        }

        $endsAt = CarbonImmutable::instance($subscription->ends_at);

        return __('You are already on the :plan plan, active until :date. If you pay again, it is extended to :new_date.', [
            'plan' => $subscription->plan->name,
            'date' => $endsAt->translatedFormat('d F Y'),
            'new_date' => $price->billing_period->extend($endsAt, $price->duration_days)->translatedFormat('d F Y'),
        ]);
    }

    /**
     * The voucher from ?voucher= (typed in the form or opened from a promo link). General rules only;
     * plan-specific ones are shown per plan and enforced at checkout.
     *
     * @return array{0: ?Voucher, 1: ?string}
     */
    private function previewVoucher(Request $request, VoucherService $vouchers): array
    {
        $code = $request->query('voucher');

        if (! is_string($code) || mb_strlen($code) > 40) {
            return [null, null];
        }

        try {
            return [$vouchers->resolve($code, $request->user()), null];
        } catch (ValidationException $exception) {
            return [null, $exception->validator->errors()->first('voucher')];
        }
    }

    /**
     * @return array{label: string, used: int, limit: ?int, percent: float, level: string}
     */
    private function meter(string $label, int $used, ?int $limit): array
    {
        $ratio = $limit === null ? 0 : ($limit > 0 ? min(1, $used / $limit) : 1);

        return [
            'label' => $label,
            'used' => $used,
            'limit' => $limit,
            'percent' => max(2, round($ratio * 100, 1)),
            'level' => match (true) {
                $ratio >= 1 => 'full',
                $ratio >= 0.8 => 'high',
                default => 'ok',
            },
        ];
    }

    public function checkout(Request $request, PaymentService $payments, VoucherService $vouchers): RedirectResponse|Response
    {
        Gate::authorize('subscription.manage-own');

        $validated = $request->validate([
            'price' => ['required', 'string', 'size:26'],
            'method' => ['nullable', 'string', 'max:40'],
            'voucher' => ['nullable', 'string', 'max:40'],
        ]);
        $price = PlanPrice::query()->where('ulid', $validated['price'])->with('plan')->firstOrFail();
        $voucherCode = $validated['voucher'] ?? null;

        // Gateways such as Tripay need the channel first: show the picker, then come back here.
        // A voucher covering the whole price needs no payment method.
        if (empty($validated['method']) && $payments->paymentMethods() !== null
            && $vouchers->quote($price, $vouchers->resolve($voucherCode, $request->user(), $price))['total'] > 0) {
            return redirect()->route('dashboard.subscription.method', array_filter([$price->ulid, 'voucher' => $voucherCode]));
        }

        $order = $payments->checkoutOrFail($request->user(), $price, $validated['method'] ?? null, $voucherCode);
        $checkoutUrl = $order->latestPayment()->value('checkout_url');

        return $checkoutUrl
            ? redirect()->away($checkoutUrl)
            : redirect()->route('dashboard.subscription.orders.show', $order);
    }

    /**
     * Payment channel picker for gateways that need it before creating a transaction.
     */
    public function chooseMethod(Request $request, string $price, PaymentService $payments, VoucherService $vouchers): View|RedirectResponse
    {
        Gate::authorize('subscription.manage-own');

        $planPrice = PlanPrice::query()->where('ulid', $price)->where('is_active', true)->with('plan')->firstOrFail();
        $methods = $payments->paymentMethods();

        if ($methods === null) {
            return redirect()->route('dashboard.subscription.index');
        }

        $voucherCode = is_string($request->query('voucher')) ? mb_substr($request->query('voucher'), 0, 40) : null;

        try {
            $voucher = $vouchers->resolve($voucherCode, $request->user(), $planPrice);
        } catch (ValidationException $exception) {
            return redirect()->route('dashboard.subscription.index', ['voucher' => $voucherCode])->withErrors($exception->errors());
        }

        return view('dashboard.subscription.method', [
            'price' => $planPrice,
            'methods' => $methods,
            'voucher' => $voucher,
            'quote' => $vouchers->quote($planPrice, $voucher),
        ]);
    }

    public function showOrder(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('dashboard.subscription.order', ['order' => $order->load('plan:id,name')]);
    }

    public function invoice(Request $request, Order $order, InvoiceService $invoices): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return $invoices->download($order);
    }
}
