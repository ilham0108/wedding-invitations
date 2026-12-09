<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Jobs\ProcessPaymentWebhook;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Payment\PaymentService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * doit.id native API against faked HTTP (no real doit account is called).
 */
class DoitGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private PlanPrice $price;

    /** What GET /v1/payments/{id} answers; tests change it to simulate time passing at doit. */
    private string $doitStatus = 'paid';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.default' => 'doit',
            'payment.gateways.doit' => ['api_key' => 'pb_test_key', 'webhook_secret' => 'whsec_123'],
        ]);

        $this->user = User::factory()->client()->create(['name' => 'Buyer', 'phone' => '6281234567890']);
        $this->price = PlanPrice::factory()->for(Plan::factory()->create(['name' => 'Premium']))->create(['amount' => 149000]);
    }

    private function fakeDoit(string $status = 'paid', int $amount = 149000): void
    {
        $this->doitStatus = $status;

        Http::fake(function (Request $request) use ($amount) {
            $status = $this->doitStatus;

            return match (true) {
                $request->method() === 'POST' && str_ends_with($request->url(), '/v1/payments') => Http::response([
                    'id' => 'pay_001',
                    'status' => 'pending',
                    'amount' => $request['amount'],
                    'rail' => null,
                    'reference' => $request['reference'],
                    'hosted_url' => 'https://pay.doit.id/p/pay_001',
                    'expires_at' => now()->addDay()->toIso8601String(),
                    'customer' => ['name' => 'Buyer', 'phone' => '6281234567890'],
                ], 201),
                str_ends_with($request->url(), '/v1/payments/pay_001') => Http::response([
                    'id' => 'pay_001',
                    'status' => $status,
                    'amount' => $amount,
                    'total_amount' => $amount,
                    'rail' => 'qris',
                    'va_bank' => null,
                    'reference' => Order::query()->first()?->latestPayment()->value('external_id'),
                    'paid_at' => $status === 'paid' ? now()->toIso8601String() : null,
                ]),
                default => Http::response(['error' => ['code' => 'payment_not_found']], 404),
            };
        });
    }

    private function checkout(): TestResponse
    {
        return $this->actingAs($this->user)->post('/dashboard/subscription/checkout', ['price' => $this->price->ulid]);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function sendWebhook(array $body, string $secret = 'whsec_123', ?string $header = null): TestResponse
    {
        $raw = (string) json_encode($body);
        $timestamp = (string) now()->timestamp;

        return $this->call('POST', '/webhooks/payments/doit', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYBRIDGE_SIGNATURE' => $header ?? 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$raw, $secret),
        ], content: $raw);
    }

    /**
     * @return array<string, mixed>
     */
    private function paidEvent(string $reference): array
    {
        return [
            'id' => 'evt_001',
            'type' => 'payment.paid',
            'created_at' => now()->toIso8601String(),
            'data' => ['id' => 'pay_001', 'status' => 'paid', 'amount' => 149000, 'reference' => $reference],
        ];
    }

    public function test_checkout_sends_the_customer_to_the_hosted_page(): void
    {
        $this->fakeDoit();

        $this->checkout()->assertRedirect('https://pay.doit.id/p/pay_001');

        $payment = $this->user->orders()->sole()->latestPayment()->first();
        $this->assertSame('doit', $payment->gateway);
        $this->assertSame('pay_001', $payment->gateway_reference);
        $this->assertArrayNotHasKey('customer', $payment->payload);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://pay.doit.id/v1/payments'
            && $request->hasHeader('Authorization', 'Bearer pb_test_key')
            && $request->hasHeader('Idempotency-Key', $payment->external_id)
            && $request['reference'] === $payment->external_id
            && $request['amount'] === 149000
            && $request['rail'] === 'any'
            && $request['expires_in'] === 86400
            && $request['customer'] === ['name' => 'Buyer', 'phone' => '6281234567890']);
    }

    public function test_signed_webhook_activates_after_the_api_confirms(): void
    {
        $this->fakeDoit('paid');
        $this->checkout();
        $payment = $this->user->orders()->sole()->latestPayment()->first();

        $this->sendWebhook($this->paidEvent($payment->external_id))->assertOk();

        $this->assertSame(OrderStatus::Paid, $this->user->orders()->sole()->status);
        $this->assertSame('qris', $payment->fresh()->method);
        $this->assertNotNull($this->user->subscriptions()->current()->first());
    }

    public function test_bad_signatures_are_rejected(): void
    {
        Queue::fake();
        $this->fakeDoit();
        $this->checkout();
        $event = $this->paidEvent($this->user->orders()->sole()->latestPayment()->value('external_id'));

        $this->sendWebhook($event, secret: 'wrong-secret')->assertForbidden();
        $this->sendWebhook($event, header: 'v1=abc')->assertForbidden();
        $this->sendWebhook($event, header: '')->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_webhooks_are_rejected_when_no_secret_is_configured(): void
    {
        Queue::fake();
        $this->fakeDoit();
        $this->checkout();
        $event = $this->paidEvent($this->user->orders()->sole()->latestPayment()->value('external_id'));
        config(['payment.gateways.doit.webhook_secret' => '']);

        $this->sendWebhook($event, secret: '')->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_the_portal_test_event_is_acknowledged_without_side_effects(): void
    {
        Queue::fake();

        $this->sendWebhook(['id' => 'evt_test', 'type' => 'webhook.test', 'data' => []])->assertOk();

        Queue::assertNothingPushed();
    }

    public function test_a_paid_webhook_is_not_trusted_when_the_api_says_pending(): void
    {
        Queue::fake();
        $this->fakeDoit('pending');
        $this->checkout();
        $payment = $this->user->orders()->sole()->latestPayment()->first();

        $this->sendWebhook($this->paidEvent($payment->external_id))->assertOk();
        Queue::assertPushed(ProcessPaymentWebhook::class);

        $this->expectException(RuntimeException::class);

        try {
            (new ProcessPaymentWebhook($payment->ulid))->handle(app(PaymentService::class));
        } finally {
            $this->assertSame(OrderStatus::Pending, $this->user->orders()->sole()->status);
            $this->assertSame(0, $this->user->subscriptions()->count());
        }
    }

    public function test_an_underpaid_bill_does_not_activate(): void
    {
        $this->fakeDoit('paid', 1000);
        $this->checkout();

        app(PaymentService::class)->sync($this->user->orders()->sole()->latestPayment()->first());

        $this->assertSame(OrderStatus::Pending, $this->user->orders()->sole()->status);
    }

    public function test_expired_bills_close_the_order(): void
    {
        $this->fakeDoit('expired');
        $this->checkout();

        app(PaymentService::class)->sync($this->user->orders()->sole()->latestPayment()->first());

        $this->assertSame(OrderStatus::Expired, $this->user->orders()->sole()->status);
    }

    public function test_a_payment_made_after_expiry_still_activates_the_plan(): void
    {
        $this->fakeDoit('expired');
        $this->checkout();
        $payment = $this->user->orders()->sole()->latestPayment()->first();
        app(PaymentService::class)->sync($payment);
        $this->assertSame(OrderStatus::Expired, $this->user->orders()->sole()->status);

        $this->doitStatus = 'paid';
        $this->sendWebhook($this->paidEvent($payment->external_id))->assertOk();

        $this->assertSame(OrderStatus::Paid, $this->user->orders()->sole()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertNotNull($this->user->subscriptions()->current()->first());
    }

    public function test_a_cancelled_order_paid_afterwards_still_activates_the_plan(): void
    {
        $this->fakeDoit('pending');
        $this->checkout();
        $order = $this->user->orders()->sole();
        app(PaymentService::class)->cancel($order, $this->user);

        $this->doitStatus = 'paid';
        $this->sendWebhook($this->paidEvent($order->latestPayment()->value('external_id')))->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertNotNull($this->user->subscriptions()->current()->first());
    }

    public function test_a_late_payment_never_replaces_a_higher_plan_bought_since(): void
    {
        $this->fakeDoit('expired');
        $this->checkout();
        $payment = $this->user->orders()->sole()->latestPayment()->first();
        app(PaymentService::class)->sync($payment);
        $higher = app(SubscriptionService::class)->grant($this->user, Plan::factory()->create(['rank' => 50]), 30);

        $this->doitStatus = 'paid';
        $this->sendWebhook($this->paidEvent($payment->external_id))->assertOk();

        $this->assertSame(OrderStatus::Paid, $this->user->orders()->sole()->status);
        $this->assertSame($higher->id, $this->user->subscriptions()->current()->sole()->id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.paid_needs_review']);
    }

    public function test_an_expired_payment_is_not_reopened_by_other_statuses(): void
    {
        $this->fakeDoit('expired');
        $this->checkout();
        $payment = $this->user->orders()->sole()->latestPayment()->first();
        app(PaymentService::class)->sync($payment);

        $this->doitStatus = 'failed';
        (new ProcessPaymentWebhook($payment->ulid))->handle(app(PaymentService::class));

        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Expired, $this->user->orders()->sole()->status);
    }
}
