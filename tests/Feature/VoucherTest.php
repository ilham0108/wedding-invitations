<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\VoucherManager;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithPlans;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use InteractsWithPlans, RefreshDatabase;

    private User $user;

    private PlanPrice $price;

    protected function setUp(): void
    {
        parent::setUp();

        config(['payment.default' => 'manual']);
        $this->freePlan();
        $this->user = User::factory()->client()->create();
        $this->price = PlanPrice::factory()->for(Plan::factory()->create(['name' => 'Premium', 'rank' => 20]))->create(['amount' => 149000]);
    }

    private function checkout(?string $voucher, ?User $user = null, ?PlanPrice $price = null): TestResponse
    {
        return $this->actingAs($user ?? $this->user)->post('/dashboard/subscription/checkout', array_filter([
            'price' => ($price ?? $this->price)->ulid,
            'voucher' => $voucher,
        ]));
    }

    private function lastOrder(?User $user = null): Order
    {
        return ($user ?? $this->user)->orders()->latest('id')->firstOrFail();
    }

    public function test_percent_voucher_lowers_the_order_and_keeps_a_snapshot(): void
    {
        Voucher::factory()->create(['code' => 'HEMAT20', 'value' => 20]);

        $this->checkout('hemat20')->assertRedirect();

        $order = $this->lastOrder();
        $this->assertSame(119200, $order->amount);
        $this->assertSame(29800, $order->discount_amount);
        $this->assertSame(149000, $order->subtotal());
        $this->assertSame('HEMAT20', $order->voucher_code);
        $this->assertSame(119200, $order->latestPayment->amount);
    }

    public function test_percent_voucher_respects_its_cap_and_fixed_voucher_takes_rupiah_off(): void
    {
        Voucher::factory()->create(['code' => 'CAP', 'value' => 50, 'max_discount' => 25000]);
        Voucher::factory()->fixed(30000)->create(['code' => 'POTONG30']);

        $this->checkout('CAP');
        $this->assertSame(124000, $this->lastOrder()->amount);

        $other = User::factory()->client()->create();
        $this->checkout('POTONG30', $other);
        $this->assertSame(119000, $this->lastOrder($other)->amount);
    }

    public function test_the_gateway_is_charged_the_discounted_amount(): void
    {
        config(['payment.default' => 'doit', 'payment.gateways.doit' => ['api_key' => 'pb_test_key', 'webhook_secret' => 'x']]);
        Http::fake(['pay.doit.id/*' => Http::response(['id' => 'pay_1', 'status' => 'pending', 'hosted_url' => 'https://pay.doit.id/p/pay_1'], 201)]);
        Voucher::factory()->fixed(49000)->create(['code' => 'HEMAT']);

        $this->checkout('HEMAT')->assertRedirect('https://pay.doit.id/p/pay_1');

        Http::assertSent(fn (Request $request): bool => $request['amount'] === 100000);
    }

    public function test_a_full_discount_activates_the_plan_without_a_gateway(): void
    {
        Http::fake();
        config(['payment.default' => 'doit', 'payment.gateways.doit' => ['api_key' => 'pb_test_key', 'webhook_secret' => 'x']]);
        Voucher::factory()->create(['code' => 'GRATIS', 'value' => 100]);

        $this->checkout('GRATIS')->assertRedirect(route('dashboard.subscription.orders.show', $this->lastOrder()));

        $order = $this->lastOrder();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(0, $order->amount);
        $this->assertSame('voucher', $order->latestPayment->gateway);
        $this->assertSame(PaymentStatus::Paid, $order->latestPayment->status);
        $this->assertNotNull($this->user->subscriptions()->current()->first());
        Http::assertNothingSent();
    }

    public function test_a_remainder_below_the_gateway_minimum_is_refused(): void
    {
        Voucher::factory()->fixed(148500)->create(['code' => 'HAMPIR']);

        $this->checkout('HAMPIR')->assertSessionHasErrors('voucher');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_invalid_codes_are_refused_with_a_reason(): void
    {
        $other = Plan::factory()->create(['rank' => 30]);
        Voucher::factory()->create(['code' => 'OFF', 'is_active' => false]);
        Voucher::factory()->create(['code' => 'LATER', 'starts_at' => now()->addDay()]);
        Voucher::factory()->create(['code' => 'OVER', 'ends_at' => now()->subMinute()]);
        Voucher::factory()->create(['code' => 'OTHERPLAN'])->plans()->attach($other);

        foreach (['NOPE', 'OFF', 'LATER', 'OVER', 'OTHERPLAN'] as $code) {
            $this->checkout($code)->assertSessionHasErrors('voucher');
        }

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_voucher_limited_to_a_plan_works_for_that_plan(): void
    {
        Voucher::factory()->create(['code' => 'PREMIUM'])->plans()->attach($this->price->plan_id);

        $this->checkout('PREMIUM')->assertSessionHasNoErrors();

        $this->assertSame('PREMIUM', $this->lastOrder()->voucher_code);
    }

    public function test_the_usage_limit_counts_paid_and_open_orders(): void
    {
        Voucher::factory()->create(['code' => 'SATU', 'usage_limit' => 1]);

        $this->checkout('SATU')->assertSessionHasNoErrors();
        $this->checkout('SATU', User::factory()->client()->create())->assertSessionHasErrors('voucher');

        // Once the first checkout lapses, its use is free again.
        $this->lastOrder()->update(['expires_at' => now()->subMinute()]);
        $this->checkout('SATU', User::factory()->client()->create())->assertSessionHasNoErrors();
    }

    public function test_once_per_customer_blocks_a_second_paid_use_but_reuses_an_open_checkout(): void
    {
        Voucher::factory()->create(['code' => 'SEKALI']);

        $this->checkout('SEKALI');
        $this->checkout('SEKALI');
        $this->assertSame(1, $this->user->orders()->count());

        $this->lastOrder()->forceFill(['status' => OrderStatus::Paid])->save();
        $this->checkout('SEKALI')->assertSessionHasErrors('voucher');
    }

    public function test_the_plans_page_previews_the_discount_from_a_promo_link(): void
    {
        Voucher::factory()->create(['code' => 'PROMO', 'value' => 10]);

        $this->actingAs($this->user)->get('/dashboard/subscription?voucher=promo')
            ->assertOk()
            ->assertSee('Rp 134.100')
            ->assertSee('name="voucher" value="PROMO"', false);

        $this->actingAs($this->user)->get('/dashboard/subscription?voucher=TIDAKADA')
            ->assertOk()
            ->assertSee(__('This voucher code does not exist.'));
    }

    public function test_admin_creates_a_voucher_for_chosen_plans(): void
    {
        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(VoucherManager::class)
            ->call('create')
            ->set('form.code', 'lebaran-25')
            ->set('form.type', 'percent')
            ->set('form.value', 25)
            ->set('form.max_discount', 50000)
            ->set('form.usage_limit', 100)
            ->set('form.ends_at', now()->addMonth()->format('Y-m-d'))
            ->set('planUlids', [$this->price->plan->ulid])
            ->call('save')
            ->assertHasNoErrors();

        $voucher = Voucher::query()->sole();
        $this->assertSame('LEBARAN-25', $voucher->code);
        $this->assertSame(50000, $voucher->max_discount);
        $this->assertSame([$this->price->plan_id], $voucher->plans()->pluck('plans.id')->all());
    }

    public function test_admin_input_is_validated(): void
    {
        Voucher::factory()->create(['code' => 'ADA']);

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(VoucherManager::class)
            ->call('create')
            ->set('form.code', 'ada')
            ->set('form.value', 150)
            ->call('save')
            ->assertHasErrors(['form.code', 'form.value'])
            ->set('form.code', 'ada spasi!')
            ->call('save')
            ->assertHasErrors(['form.code']);
    }

    public function test_a_used_voucher_is_deactivated_instead_of_deleted(): void
    {
        $used = Voucher::factory()->create(['code' => 'DIPAKAI']);
        $unused = Voucher::factory()->create(['code' => 'BARU']);
        $this->checkout('DIPAKAI');

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(VoucherManager::class)
            ->call('remove', $used->ulid)
            ->call('remove', $unused->ulid);

        $this->assertFalse($used->fresh()->is_active);
        $this->assertNull($unused->fresh());
    }

    public function test_customers_cannot_open_the_voucher_admin(): void
    {
        $this->actingAs($this->user)->get('/admin/vouchers')->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/vouchers')->assertOk();
    }
}
