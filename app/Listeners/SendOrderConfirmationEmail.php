<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\OrderConfirmationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationEmail implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['user', 'vendor', 'items.product']);

        // ✅ Always log — regardless of mail success or failure
        Log::info('ORDER_CONFIRMATION_EMAIL', [
            'order_number' => $order->order_number,
            'customer'     => $order->user->email,
            'vendor'       => $order->vendor->name,
            'total'        => $order->total,
            'items'        => $order->items->map(fn ($i) => [
                'product'  => $i->product_name,
                'qty'      => $i->quantity,
                'subtotal' => $i->subtotal,
            ]),
        ]);

        try {
            Mail::to($order->user->email)
                ->send(new OrderConfirmationMail($order));
        } catch (\Throwable $e) {
            // Log if mail actually fails
            Log::error('ORDER_CONFIRMATION_EMAIL_FAILED', [
                'order_number' => $order->order_number,
                'error'        => $e->getMessage(),
            ]);
        }
    }
}
