<?php

namespace App\Services\Payment\Gateways;

use App\Contracts\Payment\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\Data\PaymentIntent;
use App\Services\Payment\Data\PaymentNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * doit.id native API (https://doit.id/docs/). The customer picks QRIS, VA, or bank transfer on
 * doit's hosted page. The key prefix decides the environment: pb_test_ is sandbox, pb_live_ is live.
 * Webhooks are signed with "PayBridge-Signature: t=<unix>,v1=<hex>" over "<t>.<raw body>".
 */
class DoitGateway implements PaymentGatewayInterface
{
    private const BASE_URL = 'https://pay.doit.id';

    public function name(): string
    {
        return 'doit';
    }

    public function createPayment(Order $order, Payment $payment): PaymentIntent
    {
        $order->loadMissing('user:id,name,phone');

        $response = $this->client()
            // A retried checkout returns the first bill instead of creating a second one.
            ->withHeaders(['Idempotency-Key' => $payment->external_id])
            ->post('/v1/payments', [
                'amount' => $order->amount,
                'reference' => $payment->external_id,
                'rail' => 'any',
                'expires_in' => (int) config('payment.payment_window_hours') * 3600,
                'customer' => array_filter(['name' => $order->user->name, 'phone' => $order->user->phone]),
                'return_url' => route('dashboard.subscription.orders.show', $order),
            ]);

        if (! $response->successful() || ! is_string($response->json('hosted_url'))) {
            throw new RuntimeException('doit payment could not be created: '.($response->json('error.code') ?? 'HTTP '.$response->status()));
        }

        return new PaymentIntent(
            reference: (string) $response->json('id'),
            checkoutUrl: (string) $response->json('hosted_url'),
            expiresAt: $this->date($response->json('expires_at')),
            payload: $this->safe((array) $response->json()),
        );
    }

    /**
     * No timestamp window: doit does not document whether retries are re-signed, and a replayed
     * body is harmless because the status is always re-read from the API.
     */
    public function verifyWebhook(Request $request): bool
    {
        $secret = config('payment.gateways.doit.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', (string) $request->header('PayBridge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            match ($key) {
                't' => $timestamp = $value,
                'v1' => $signatures[] = $value,
                default => null,
            };
        }

        if ($timestamp === null || $timestamp === '' || $signatures === []) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    public function parseWebhook(Request $request): ?PaymentNotification
    {
        $type = (string) $request->input('type');
        $data = $request->input('data');

        // webhook.test, refunds and proof uploads carry nothing to apply to a pending order.
        if (! str_starts_with($type, 'payment.') || ! is_array($data) || ! is_string($data['reference'] ?? null)) {
            return null;
        }

        return $this->notification($data);
    }

    public function fetchPayment(Payment $payment): ?PaymentNotification
    {
        if ($payment->gateway_reference === null) {
            return null;
        }

        try {
            $response = $this->client()->get('/v1/payments/'.rawurlencode($payment->gateway_reference));
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() ? $this->notification((array) $response->json()) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notification(array $data): PaymentNotification
    {
        $status = match ((string) ($data['status'] ?? '')) {
            'paid' => PaymentStatus::Paid,
            'expired' => PaymentStatus::Expired,
            // Refunded before we saw it paid: nothing was kept, so the order cannot be activated.
            'failed', 'refunded' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        return new PaymentNotification(
            externalId: (string) ($data['reference'] ?? ''),
            status: $status,
            reference: isset($data['id']) ? (string) $data['id'] : null,
            // "amount" is the bill; "total_amount" may add a unique transfer code or a customer-paid fee.
            paidAmount: isset($data['amount']) ? (int) $data['amount'] : null,
            method: trim(implode(' ', array_filter([$data['rail'] ?? null, $data['va_bank'] ?? null]))) ?: null,
            paidAt: $this->date($data['paid_at'] ?? null),
            payload: $this->safe($data),
        );
    }

    private function client(): PendingRequest
    {
        $key = (string) config('payment.gateways.doit.api_key');

        if ($key === '') {
            throw new RuntimeException('DOIT_API_KEY is not configured.');
        }

        return Http::baseUrl(self::BASE_URL)->timeout(20)->acceptJson()->withToken($key);
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        try {
            return is_string($value) && $value !== '' ? CarbonImmutable::parse($value) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Keep only what helps support staff; drop the customer details doit echoes back.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function safe(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'id', 'reference', 'status', 'amount', 'total_amount', 'fee_amount', 'fee_payer',
            'rail', 'va_bank', 'provider', 'flags', 'expires_at', 'paid_at', 'created_at',
        ]));
    }
}
