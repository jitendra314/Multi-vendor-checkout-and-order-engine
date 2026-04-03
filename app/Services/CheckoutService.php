<?php

namespace App\Services;

use App\Events\OrderPlaced;
use App\Events\PaymentSucceeded;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * Execute the full checkout flow:
     *  1. Validate stock for every cart item (with row-level locks)
     *  2. Split items by vendor
     *  3. Create one Order + OrderItems per vendor
     *  4. Deduct stock (atomic conditional decrement)
     *  5. Create a simulated Payment (marked paid immediately)
     *  6. Clear the cart
     *  7. Dispatch events
     *
     * Returns the collection of created Orders.
     *
     * @throws ValidationException if any item is out of stock
     */
    public function process(User $user): Collection
    {
        $cart = Cart::where('user_id', $user->id)
            ->with('items.product.vendor')
            ->firstOrFail();

        if ($cart->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty.',
            ]);
        }

        $orders = DB::transaction(function () use ($cart, $user): Collection {
            // ── 1. Lock all products for update to avoid race conditions ──────
            $productIds = $cart->items->pluck('product_id')->unique();

            $products = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // ── 2. Validate stock ─────────────────────────────────────────────
            $errors = [];
            foreach ($cart->items as $item) {
                $product = $products->get($item->product_id);

                if (! $product || ! $product->is_active) {
                    $errors["product_{$item->product_id}"] =
                        "Product \"{$item->product->name}\" is no longer available.";
                    continue;
                }

                if ($product->stock < $item->quantity) {
                    $errors["product_{$item->product_id}"] =
                        "Only {$product->stock} unit(s) of \"{$product->name}\" are available " .
                        "(you requested {$item->quantity}).";
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            // ── 3. Group items by vendor and create orders ────────────────────
            $vendorGroups = $cart->items->groupBy(fn (CartItem $item) => $item->product->vendor_id);
            $createdOrders = new Collection();

            foreach ($vendorGroups as $vendorId => $items) {
                $order = $this->createVendorOrder($user, $vendorId, $items, $products);
                $createdOrders->push($order);
            }

            // ── 4. Clear cart ─────────────────────────────────────────────────
            $cart->items()->delete();

            return $createdOrders;
        });

        // ── 5. Dispatch events outside transaction (no DB dependency) ─────────
        foreach ($orders as $order) {
            event(new OrderPlaced($order));
            event(new PaymentSucceeded($order->payment));
        }

        return $orders;
    }

    // ─── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Create one Order with its items, decrement stock, and create a Payment.
     */
    private function createVendorOrder(
        User       $user,
        int        $vendorId,
        Collection $items,
        Collection $products
    ): Order {
        $subtotal = $items->sum(fn (CartItem $item) => $item->product->price * $item->quantity);

        // Create the order
        $order = Order::create([
            'user_id'   => $user->id,
            'vendor_id' => $vendorId,
            'status'    => 'confirmed',
            'subtotal'  => $subtotal,
            'total'     => $subtotal, // extend here for tax/shipping in future
        ]);

        // Create order items & decrement stock
        foreach ($items as $item) {
            $product = $products->get($item->product_id);

            $order->items()->create([
                'product_id'   => $product->id,
                'product_name' => $product->name,  // snapshot
                'unit_price'   => $product->price, // snapshot
                'quantity'     => $item->quantity,
                'subtotal'     => $product->price * $item->quantity,
            ]);

            // Atomic conditional decrement (race-condition safe)
            $decremented = Product::where('id', $product->id)
                ->where('stock', '>=', $item->quantity)
                ->decrement('stock', $item->quantity);

            // This should never fire due to earlier lock, but guards against bugs
            if (! $decremented) {
                throw ValidationException::withMessages([
                    "product_{$product->id}" => "Stock for \"{$product->name}\" changed during checkout. Please try again.",
                ]);
            }
        }

        // Simulate payment (marked paid immediately)
        $payment = Payment::create([
            'order_id'       => $order->id,
            'amount'         => $order->total,
            'status'         => 'paid',
            'payment_method' => 'simulated',
            'paid_at'        => now(),
            'metadata'       => [
                'simulated'  => true,
                'ip'         => request()->ip(),
                'user_agent' => request()->userAgent(),
            ],
        ]);

        // Update order status to processing now payment confirmed
        $order->update(['status' => 'processing']);

        $order->load(['items', 'payment', 'vendor', 'user']);

        return $order;
    }
}
