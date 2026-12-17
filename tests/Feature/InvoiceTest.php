<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\OrderManager;
use App\Livewire\OrderStatus as OrderStatusComponent;
use App\Livewire\SystemSettingsForm;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Services\AuditLogger;
use App\Services\Billing\InvoiceService;
use App\Services\Payment\PaymentService;
use App\Services\SystemSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Invoices: a PDF per order, downloadable by its customer and by staff, emailed once the order is paid
 * and on request (rate limited).
 */
class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function order(User $user, array $attributes = []): Order
    {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'plan_id' => Plan::factory()->create(['name' => 'Premium'])->id,
            ...$attributes,
        ]);
        $order->payments()->create([
            'gateway' => 'manual',
            'external_id' => $order->number.'-A1B2',
            'status' => PaymentStatus::Pending,
            'amount' => $order->amount,
        ]);

        return $order;
    }

    public function test_the_customer_downloads_the_invoice_of_their_own_order_only(): void
    {
        $client = User::factory()->client()->create();
        $order = $this->order($client);

        $this->actingAs($client)->get(route('dashboard.subscription.orders.invoice', $order))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="invoice-'.$order->number.'.pdf"');

        $this->actingAs(User::factory()->client()->create())
            ->get(route('dashboard.subscription.orders.invoice', $order))
            ->assertNotFound();
    }

    public function test_the_invoice_shows_the_seller_the_voucher_and_the_payment(): void
    {
        $admin = User::factory()->superAdmin()->create();
        app(SystemSettings::class)->save([
            'billing_name' => 'PT Undangan Digital',
            'billing_address' => "Jl. Melati 12\nBandung",
            'billing_tax_id' => '01.234.567.8-901.000',
        ], $admin, app(AuditLogger::class));

        $client = User::factory()->client()->create(['name' => 'Alya Putri', 'email' => 'alya@example.com']);
        $order = $this->order($client, ['amount' => 129000, 'discount_amount' => 20000, 'voucher_code' => 'HEMAT20']);
        $order->payments()->first()->update(['status' => PaymentStatus::Paid, 'method' => 'QRIS', 'gateway_reference' => 'REF-881']);
        $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();

        $invoices = app(InvoiceService::class);
        $html = view('invoices.invoice', [...$invoices->data($order->fresh()), 'design' => $invoices->design()])->render();

        $this->assertStringContainsString($order->number, $html);
        $this->assertStringContainsString('Paid in full', $html);
        $this->assertStringContainsString('PT Undangan Digital', $html);
        $this->assertStringContainsString('Jl. Melati 12<br />', $html);
        $this->assertStringContainsString('01.234.567.8-901.000', $html);
        $this->assertStringContainsString('Alya Putri', $html);
        $this->assertStringContainsString('Premium plan', $html);
        $this->assertStringContainsString('Rp 149.000', $html);
        $this->assertStringContainsString('Voucher HEMAT20', $html);
        $this->assertStringContainsString('− Rp 20.000', $html);
        $this->assertStringContainsString('Rp 129.000', $html);
        $this->assertStringContainsString('Rp 0', $html);
        $this->assertStringContainsString('REF-881', $html);
        $this->assertStringContainsString('Total paid', $html);
        $this->assertStringContainsString('color: #8e3a46;', $html);
        $this->assertStringContainsString('background: #3a2a2e;', $html);
    }

    public function test_an_unpaid_invoice_falls_back_to_the_site_name_and_says_what_is_due(): void
    {
        $order = $this->order(User::factory()->client()->create());

        $invoices = app(InvoiceService::class);
        $data = $invoices->data($order);
        $html = view('invoices.invoice', [...$data, 'design' => $invoices->design()])->render();

        $this->assertSame(config('app.name'), $data['seller']['name']);
        $this->assertFalse($data['seller']['named']);
        $this->assertStringNotContainsString('font-weight: 600;">'.config('app.name').'</p>', $html);
        $this->assertSame('Rp 149.000', $data['balance']);
        $this->assertNotNull($data['due_at']);
        $this->assertStringContainsString('Awaiting payment', $html);
        $this->assertStringContainsString('Total due', $html);
        $this->assertStringContainsString(route('dashboard.subscription.orders.show', $order), $html);
    }

    public function test_paying_an_order_emails_the_invoice_with_the_pdf_attached(): void
    {
        Notification::fake();
        $client = User::factory()->client()->create();
        $order = $this->order($client);

        app(PaymentService::class)->confirmManually($order, User::factory()->superAdmin()->create());

        Notification::assertSentTo($client, InvoiceIssued::class, function (InvoiceIssued $notification) use ($client, $order): bool {
            $mail = $notification->toMail($client);

            return $mail->subject === 'Invoice '.$order->number
                && $mail->rawAttachments[0]['name'] === 'invoice-'.$order->number.'.pdf'
                && str_starts_with($mail->rawAttachments[0]['data'], '%PDF');
        });
    }

    public function test_the_customer_can_email_the_invoice_three_times_per_ten_minutes(): void
    {
        Notification::fake();
        $client = User::factory()->client()->create();
        $order = $this->order($client);
        RateLimiter::clear('invoice-email:'.$order->ulid);

        $component = Livewire::actingAs($client)->test(OrderStatusComponent::class, ['orderUlid' => $order->ulid])
            ->assertSee('Send to my email');

        foreach (range(1, 4) as $attempt) {
            $component->call('emailInvoice');
        }

        $component->assertDispatched('notify', type: 'error');
        Notification::assertSentToTimes($client, InvoiceIssued::class, 3);
    }

    public function test_a_closed_unpaid_order_can_be_downloaded_but_not_emailed(): void
    {
        Notification::fake();
        $client = User::factory()->client()->create();
        $order = $this->order($client, ['status' => OrderStatus::Expired]);

        Livewire::actingAs($client)->test(OrderStatusComponent::class, ['orderUlid' => $order->ulid])
            ->assertSee('Download PDF')
            ->assertDontSee('Send to my email')
            ->call('emailInvoice');

        Notification::assertNothingSent();
    }

    public function test_staff_download_and_email_any_invoice(): void
    {
        Notification::fake();
        $admin = User::factory()->superAdmin()->create();
        $client = User::factory()->client()->create(['email' => 'buyer@example.com']);
        $order = $this->order($client, ['status' => OrderStatus::Paid, 'paid_at' => now()]);
        RateLimiter::clear('invoice-email:'.$order->ulid);

        $this->actingAs($client)->get(route('admin.orders.invoice', $order))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.orders.invoice', $order))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        Livewire::actingAs($admin)->test(OrderManager::class)
            ->call('emailInvoice', $order->ulid)
            ->assertDispatched('notify', type: 'success', message: 'Invoice sent to buyer@example.com.');

        Notification::assertSentTo($client, InvoiceIssued::class);
    }

    public function test_the_admin_saves_the_seller_details(): void
    {
        $admin = User::factory()->superAdmin()->create();

        Livewire::actingAs($admin)->test(SystemSettingsForm::class)
            ->set('settings.billing_name', 'PT Undangan Digital')
            ->set('settings.billing_address', 'Jl. Melati 12, Bandung')
            ->set('settings.billing_tax_id', '01.234.567.8-901.000')
            ->call('save')
            ->assertHasNoErrors();

        $settings = app(SystemSettings::class);
        $this->assertSame('PT Undangan Digital', $settings->get('billing_name'));
        $this->assertSame('Jl. Melati 12, Bandung', $settings->get('billing_address'));
        $this->assertSame('01.234.567.8-901.000', $settings->get('billing_tax_id'));
    }

    public function test_the_invoice_design_follows_the_settings(): void
    {
        $admin = User::factory()->superAdmin()->create();
        app(SystemSettings::class)->save([
            'invoice_title_color' => '#1f4e79',
            'invoice_total_color' => '#4a573f',
            'invoice_show_logo' => false,
            'invoice_footer_note' => 'Sampai jumpa di acara Anda.',
        ], $admin, app(AuditLogger::class));

        $invoices = app(InvoiceService::class);
        $order = $invoices->sample();
        $html = view('invoices.invoice', [...$invoices->data($order), 'design' => $invoices->design()])->render();

        $this->assertStringContainsString('color: #1f4e79;', $html);
        $this->assertStringContainsString('background: #4a573f;', $html);
        $this->assertStringContainsString('Sampai jumpa di acara Anda.', $html);
        $this->assertStringNotContainsString('data:image/png', $html);
        $this->assertStringStartsWith('%PDF', $invoices->pdf($order));
    }

    public function test_the_admin_previews_unsaved_design_and_unreadable_colors_are_refused(): void
    {
        $admin = User::factory()->superAdmin()->create();

        Livewire::actingAs($admin)->test(SystemSettingsForm::class)
            ->set('settings.invoice_title_color', '#1f4e79')
            ->call('previewInvoice')
            ->assertHasNoErrors()
            ->assertFileDownloaded('invoice-sample.pdf');

        $this->assertSame('#8e3a46', app(SystemSettings::class)->get('invoice_title_color'));

        Livewire::actingAs($admin)->test(SystemSettingsForm::class)
            ->set('settings.invoice_total_color', '#f5c2c7')
            ->set('settings.invoice_title_color', 'pink')
            ->call('save')
            ->assertHasErrors(['settings.invoice_total_color', 'settings.invoice_title_color']);
    }
}
