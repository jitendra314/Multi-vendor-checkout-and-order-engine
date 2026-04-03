<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Order;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
        //
    }

    /**
     * GET /api/admin/orders
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->list(
            $request->only('vendor_id', 'user_id', 'status', 'from', 'to')
        );

        return response()->json($orders);
    }

    /**
     * GET /api/admin/orders/stats
     */
    public function stats(): JsonResponse
    {
        return response()->json(
            $this->orderService->stats()
        );
    }

    /**
     * GET /api/admin/orders/{order}
     */
    public function show(int $id): JsonResponse
    {
        $order = $this->orderService->findWithDetails($id);

        return response()->json([
            'order' => [
                'id'           => $order->id,
                'order_number' => $order->order_number,
                'status'       => $order->status,
                'customer'     => $order->user->only('id', 'name', 'email'),
                'vendor'       => $order->vendor->only('id', 'name', 'email'),
                'subtotal'     => $order->subtotal,
                'total'        => $order->total,
                'items'        => $order->items->map(fn ($item) => [
                    'id'           => $item->id,
                    'product_id'   => $item->product_id,
                    'product_name' => $item->product_name,
                    'unit_price'   => $item->unit_price,
                    'quantity'     => $item->quantity,
                    'subtotal'     => $item->subtotal,
                ]),
                'payment'      => $order->payment ? [
                    'reference'      => $order->payment->payment_reference,
                    'status'         => $order->payment->status,
                    'amount'         => $order->payment->amount,
                    'payment_method' => $order->payment->payment_method,
                    'paid_at'        => $order->payment->paid_at?->toISOString(),
                ] : null,
                'notes'        => $order->notes,
                'cancelled_at' => $order->cancelled_at?->toISOString(),
                'created_at'   => $order->created_at->toISOString(),
                'updated_at'   => $order->updated_at->toISOString(),
            ],
        ]);
    }

    /**
     * PATCH /api/admin/orders/{order}/status
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:pending,confirmed,processing,shipped,delivered,cancelled'],
        ]);

        $updated = $this->orderService->updateStatus($order, $request->status);

        return response()->json([
            'message' => 'Order status updated.',
            'status'  => $updated->status,
        ]);
    }
}
