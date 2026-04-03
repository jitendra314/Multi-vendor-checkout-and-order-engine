<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkoutService) {}

    /**
     * POST /api/checkout
     *
     * Processes the authenticated customer's cart into per-vendor orders.
     */
    public function process(CheckoutRequest $request): JsonResponse
    {
        try {
            $orders = $this->checkoutService->process($request->user());
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Checkout failed. Please review the errors.',
                'errors'  => $e->errors(),
            ], 422);
        }

        return response()->json([
            'message'     => 'Checkout successful! Your orders have been placed.',
            'order_count' => $orders->count(),
            'orders'      => $orders->map(fn ($order) => [
                'order_number' => $order->order_number,
                'vendor'       => $order->vendor->only('id', 'name'),
                'status'       => $order->status,
                'total'        => $order->total,
                'item_count'   => $order->items->count(),
                'payment'      => [
                    'reference' => $order->payment->payment_reference,
                    'status'    => $order->payment->status,
                    'paid_at'   => $order->payment->paid_at?->toISOString(),
                ],
            ]),
        ], 201);
    }
}
