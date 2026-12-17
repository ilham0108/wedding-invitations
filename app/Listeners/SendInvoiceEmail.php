<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use App\Notifications\InvoiceIssued;

class SendInvoiceEmail
{
    public function handle(PaymentCompleted $event): void
    {
        $event->order->loadMissing('user')->user->notify(new InvoiceIssued($event->order));
    }
}
