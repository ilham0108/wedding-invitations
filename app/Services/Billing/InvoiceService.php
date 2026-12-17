<?php

namespace App\Services\Billing;

use App\Enums\BillingPeriod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Services\LogoService;
use App\Services\SystemSettings;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The invoice of an order: one PDF per order, numbered with the order number. It is rendered on demand
 * from the order's price snapshot, so it always matches what was charged; nothing is stored on disk.
 */
class InvoiceService
{
    public function __construct(private SystemSettings $settings, private LogoService $logo) {}

    /**
     * Unpaid orders that closed (expired, failed, cancelled) still have an invoice to download,
     * but only paid and open ones are worth emailing.
     */
    public function canEmail(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Paid, OrderStatus::Pending], true);
    }

    /**
     * Email the invoice to the order's customer. At most 3 times per order every 10 minutes,
     * whoever asks (customer or staff); false when the limit is reached or the order is not emailable.
     */
    public function email(Order $order): bool
    {
        if (! $this->canEmail($order)) {
            return false;
        }

        return RateLimiter::attempt('invoice-email:'.$order->ulid, 3, function () use ($order): void {
            $order->loadMissing('user')->user->notify(new InvoiceIssued($order));
        }, 600) !== false;
    }

    public function filename(Order $order): string
    {
        return 'invoice-'.$order->number.'.pdf';
    }

    /**
     * @param  array<string, mixed>|null  $design  unsaved settings to preview (setting keys, see SystemSettings)
     */
    public function pdf(Order $order, ?array $design = null): string
    {
        // Brand fonts (resources/fonts/invoice, OFL) are read from disk; dompdf caches their metrics here.
        File::ensureDirectoryExists(storage_path('fonts'));

        return Pdf::loadView('invoices.invoice', [...$this->data($order, $design), 'design' => $this->design($design)])
            ->setPaper('a4')
            ->setOption([
                'isRemoteEnabled' => false,
                'isFontSubsettingEnabled' => true,
                'defaultFont' => 'Figtree',
                'chroot' => [resource_path('fonts/invoice')],
                'fontDir' => storage_path('fonts'),
                'fontCache' => storage_path('fonts'),
            ])
            ->output();
    }

    /**
     * How the invoice looks, from the admin settings (/admin/settings), or $overrides while previewing.
     *
     * @param  array<string, mixed>|null  $overrides
     * @return array{title_color: string, total_color: string, show_logo: bool, footer_note: string, fonts: string}
     */
    public function design(?array $overrides = null): array
    {
        $settings = [...$this->settings->all(), ...($overrides ?? [])];
        $note = trim((string) $settings['invoice_footer_note']);

        return [
            'title_color' => strtolower((string) $settings['invoice_title_color']),
            'total_color' => strtolower((string) $settings['invoice_total_color']),
            'show_logo' => (bool) $settings['invoice_show_logo'],
            'footer_note' => $note !== '' ? $note : __('Thank you for using :app.', ['app' => $settings['site_name']]),
            'fonts' => str_replace('\\', '/', resource_path('fonts/invoice')),
        ];
    }

    /**
     * A made-up paid order for the settings preview; nothing is saved.
     */
    public function sample(): Order
    {
        $order = new Order([
            'number' => 'INV-'.now()->format('Ymd').'-CONTOH',
            'billing_period' => BillingPeriod::OneTime,
            'duration_days' => 365,
            'amount' => 129000,
            'discount_amount' => 20000,
            'voucher_code' => 'HEMAT20',
            'currency' => 'IDR',
            'status' => OrderStatus::Paid,
        ]);
        $order->ulid = (string) Str::ulid();
        $order->created_at = now();
        $order->paid_at = now();

        $plan = Plan::query()->where('is_free', false)->ordered()->first() ?? new Plan(['name' => 'Premium']);
        $payment = new Payment(['gateway' => 'sample', 'status' => PaymentStatus::Paid, 'method' => 'QRIS', 'gateway_reference' => 'REF-20261217-0001', 'paid_at' => now()]);

        return $order->setRelations([
            'user' => new User(['name' => 'Alya Putri', 'email' => 'alya@example.com', 'timezone' => $this->settings->get('default_timezone')]),
            'plan' => $plan,
            'subscription' => new Subscription(['starts_at' => now(), 'ends_at' => now()->addDays(365)]),
            'payments' => collect([$payment]),
        ]);
    }

    public function download(Order $order): Response
    {
        return new Response($this->pdf($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($order).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $overrides  unsaved settings to preview
     * @return array<string, mixed>
     */
    public function data(Order $order, ?array $overrides = null): array
    {
        if ($order->exists) {
            $order->loadMissing('user', 'plan', 'subscription', 'payments');
        }

        $settings = [...$this->settings->all(), ...($overrides ?? [])];
        $timezone = $order->user->timezone ?: (string) $settings['default_timezone'];
        $payment = $this->payment($order);
        $subscription = $order->subscription;
        $date = fn ($value): ?string => $value?->timezone($timezone)->translatedFormat('d F Y');
        $paidPayment = $payment?->status === PaymentStatus::Paid ? $payment : null;

        return [
            'order' => $order,
            'status' => $order->status,
            'paid' => $order->status === OrderStatus::Paid,
            'logo' => $this->logo->pdfDataUri(),
            'seller' => [
                'name' => filled($settings['billing_name']) ? $settings['billing_name'] : $settings['site_name'],
                // Without a business name of its own, the name is the site name the logo already shows.
                'named' => filled($settings['billing_name']),
                'address' => (string) $settings['billing_address'],
                'tax_id' => (string) $settings['billing_tax_id'],
                'email' => (string) $settings['support_email'],
            ],
            'customer' => ['name' => $order->user->name, 'email' => $order->user->email],
            'issued_at' => $date($order->created_at),
            'paid_at' => $date($order->paid_at),
            'due_at' => $order->status === OrderStatus::Pending && $order->expires_at
                ? $order->expires_at->timezone($timezone)->translatedFormat('d F Y, H:i')
                : null,
            'item' => [
                'name' => __(':plan plan', ['plan' => $order->plan->name]),
                'description' => (string) $order->plan->description,
                'period' => $order->billing_period->label(),
                'duration' => $order->duration_days ? trans_choice(':count day|:count days', $order->duration_days) : null,
                'coverage' => $subscription?->starts_at && $subscription->ends_at
                    ? $date($subscription->starts_at).' – '.$date($subscription->ends_at)
                    : null,
            ],
            'unit_price' => Money::format($order->subtotal(), $order->currency),
            'subtotal' => Money::format($order->subtotal(), $order->currency),
            'discount' => $order->discount_amount > 0 ? '− '.Money::format($order->discount_amount, $order->currency) : null,
            'voucher' => $order->voucher_code,
            'total' => Money::format($order->amount, $order->currency),
            'balance' => Money::format($order->status === OrderStatus::Paid ? 0 : $order->amount, $order->currency),
            'payment' => $payment === null ? null : [
                'method' => $this->methodLabel($payment),
                'reference' => $payment->gateway_reference ?: $payment->external_id,
                'paid_at' => $paidPayment?->paid_at?->timezone($timezone)->translatedFormat('d F Y, H:i'),
            ],
            'order_url' => route('dashboard.subscription.orders.show', $order),
        ];
    }

    /**
     * The payment that settled the order, else the last attempt.
     */
    private function payment(Order $order): ?Payment
    {
        $payments = $order->payments->sortByDesc('id');

        return $payments->first(fn (Payment $payment): bool => $payment->status === PaymentStatus::Paid) ?? $payments->first();
    }

    private function methodLabel(Payment $payment): ?string
    {
        $method = trim((string) $payment->method);

        return match (true) {
            $method === 'voucher' => __('Voucher'),
            $method === 'manual transfer', $method === '' && $payment->gateway === 'manual' => __('Bank transfer'),
            $method === '' => null,
            default => str_replace('_', ' ', $method),
        };
    }
}
