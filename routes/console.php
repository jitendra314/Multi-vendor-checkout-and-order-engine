<?php

use App\Models\Order;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


/*
|--------------------------------------------------------------------------
| Auto-cancel unpaid orders older than 30 minutes
|--------------------------------------------------------------------------
|
*/
Schedule::call(function () {
    $cutoff = now()->subMinutes(30);

    $orders = Order::where('status', 'pending')
        ->where('created_at', '<', $cutoff)
        ->whereHas('payment', fn ($q) => $q->where('status', 'pending'))
        ->with('payment')
        ->get();

    foreach ($orders as $order) {
        $order->cancel();
        $order->payment?->update(['status' => 'failed']);

        Log::info('AUTO_CANCELLED_UNPAID_ORDER', [
            'order_number' => $order->order_number,
            'user_id'      => $order->user_id,
            'vendor_id'    => $order->vendor_id,
            'total'        => $order->total,
        ]);
    }

    if ($orders->isNotEmpty()) {
        Log::info("Auto-cancelled {$orders->count()} unpaid order(s).");
    }
})->everyFiveMinutes()->name('cancel-unpaid-orders')->withoutOverlapping();
