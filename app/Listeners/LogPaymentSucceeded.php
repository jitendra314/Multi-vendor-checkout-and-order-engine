<?php

namespace App\Listeners;

use App\Events\PaymentSucceeded;
use Illuminate\Support\Facades\Log;

class LogPaymentSucceeded
{
    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment->loadMissing('order.user');

        Log::info('PAYMENT_SUCCEEDED', [
            'payment_reference' => $payment->payment_reference,
            'order_number'      => $payment->order->order_number,
            'customer_id'       => $payment->order->user_id,
            'amount'            => $payment->amount,
            'paid_at'           => $payment->paid_at?->toISOString(),
        ]);
    }
}
