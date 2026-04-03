<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * GET /api/orders
     * List all orders for the authenticated customer.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->listForCustomer($request->user()->id);

        return response()->json($orders);
    }

    /**
     * GET /api/orders/{id}
     * Show a single order — scoped to the authenticated customer.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $order = $this->orderService->findForCustomer($id, $request->user()->id);

        return response()->json([
            'order' => [
                'id'           => $order->id,
                'order_number' => $order->order_number,
                'status'       => $order->status,
                'vendor'       => $order->vendor->only('id', 'name', 'email'),
                'subtotal'     => $order->subtotal,
                'total'        => $order->total,
                'items'        => $order->items->map(fn ($item) => [
                    'product_name' => $item->product_name,
                    'unit_price'   => $item->unit_price,
                    'quantity'     => $item->quantity,
                    'subtotal'     => $item->subtotal,
                ]),
                'payment'      => $order->payment ? [
                    'reference' => $order->payment->payment_reference,
                    'status'    => $order->payment->status,
                    'amount'    => $order->payment->amount,
                    'paid_at'   => $order->payment->paid_at?->toISOString(),
                ] : null,
                'created_at'   => $order->created_at->toISOString(),
            ],
        ]);
    }
}
