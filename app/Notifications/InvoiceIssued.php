<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Billing\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The invoice PDF by email: sent on its own once an order is paid (SendInvoiceEmail), or on request
 * from the order page or the admin order list. Queued, as rendering the PDF takes a moment.
 */
class InvoiceIssued extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoices = app(InvoiceService::class);
        $order = $this->order->loadMissing('plan');
        $paid = $order->status === OrderStatus::Paid;

        return (new MailMessage)
            ->subject(__('Invoice :number', ['number' => $order->number]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line($paid
                ? __('Thank you for your payment. The invoice for your :plan plan is attached.', ['plan' => $order->plan->name])
                : __('The invoice for your :plan plan is attached. Your plan starts once the payment is confirmed.', ['plan' => $order->plan->name]))
            ->action(__('View order'), route('dashboard.subscription.orders.show', $order))
            ->attachData($invoices->pdf($order), $invoices->filename($order), ['mime' => 'application/pdf']);
    }
}
