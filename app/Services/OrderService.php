<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class OrderService
{
    /**
     * Return paginated orders with optional filters.
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = Order::with(['user', 'vendor', 'payment'])
            ->withCount('items');

        if (! empty($filters['vendor_id'])) {
            $query->where('vendor_id', (int) $filters['vendor_id']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->latest()->paginate(25);
    }

    /**
     * Return paginated orders for a specific customer.
     */
    public function listForCustomer(int $userId): LengthAwarePaginator
    {
        return Order::with(['vendor', 'payment'])
            ->withCount('items')
            ->where('user_id', $userId)
            ->latest()
            ->paginate(15);
    }

    /**
     * Find a single order for a customer — ensures ownership.
     */
    public function findForCustomer(int $orderId, int $userId): Order
    {
        return Order::with(['vendor', 'items.product', 'payment'])
            ->where('user_id', $userId)
            ->findOrFail($orderId);
    }

    /**
     * Find a single order with full relationships loaded.
     */
    public function findWithDetails(int $id): Order
    {
        return Order::with(['user', 'vendor', 'items.product', 'payment'])
            ->findOrFail($id);
    }

    /**
     * Update the status of an order.
     */
    public function updateStatus(Order $order, string $status): Order
    {
        $data = ['status' => $status];

        if ($status === 'cancelled') {
            $data['cancelled_at'] = now();
        }

        $order->update($data);

        return $order->fresh();
    }

    /**
     * Return high-level dashboard statistics.
     */
    public function stats(): array
    {
        return [
            'total_orders'   => Order::count(),
            'total_revenue'  => Order::where('status', '!=', 'cancelled')->sum('total'),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'by_status'      => Order::selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status'),
            'by_vendor'      => Order::selectRaw('vendor_id, count(*) as count, sum(total) as revenue')
                ->with('vendor:id,name')
                ->groupBy('vendor_id')
                ->get()
                ->map(fn ($row) => [
                    'vendor_id'   => $row->vendor_id,
                    'vendor_name' => $row->vendor->name ?? 'Unknown',
                    'orders'      => $row->count,
                    'revenue'     => $row->revenue,
                ]),
        ];
    }
}
