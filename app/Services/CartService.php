<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Retrieve or create a cart for the given user.
     */
    public function getOrCreate(User $user): Cart
    {
        return Cart::firstOrCreate(['user_id' => $user->id]);
    }

    /**
     * Add a product to the user's cart.
     * If item exists, increment quantity.
     *
     * @throws ValidationException
     */
    public function addItem(User $user, int $productId, int $quantity): CartItem
    {
        $product = Product::where('id', $productId)
            ->where('is_active', true)
            ->firstOrFail();

        $cart = $this->getOrCreate($user);

        // Load existing item if any
        $existing = $cart->items()->where('product_id', $productId)->first();
        $newQty   = ($existing?->quantity ?? 0) + $quantity;

        $this->assertStockAvailable($product, $newQty);

        if ($existing) {
            $existing->update(['quantity' => $newQty]);
            return $existing->fresh();
        }

        return $cart->items()->create([
            'product_id' => $productId,
            'quantity'   => $quantity,
        ]);
    }

    /**
     * Update the quantity of a cart item.
     *
     * @throws ValidationException
     */
    public function updateItem(User $user, int $cartItemId, int $quantity): CartItem
    {
        $cart = $this->getOrCreate($user);
        $item = $this->findCartItem($cart, $cartItemId);
        $this->assertStockAvailable($item->product, $quantity);

        $item->update(['quantity' => $quantity]);
        return $item->fresh();
    }

    /**
     * Remove a single item from the cart.
     */
    public function removeItem(User $user, int $cartItemId): void
    {
        $cart = $this->getOrCreate($user);
        $item = $this->findCartItem($cart, $cartItemId);
        $item->delete();
    }

    /**
     * Clear all items from the cart.
     */
    public function clearCart(User $user): void
    {
        $cart = $this->getOrCreate($user);
        $cart->items()->delete();
    }

    /**
     * Return the full cart with items grouped by vendor.
     *
     * @return array{cart: Cart, grouped: Collection, total: float}
     */
    public function viewCart(User $user): array
    {
        $cart = $this->getOrCreate($user);
        $cart->load('items.product.vendor');

        $grouped = $cart->items
            ->groupBy(fn (CartItem $item) => $item->product->vendor_id)
            ->map(function (Collection $items) {
                $vendor = $items->first()->product->vendor;

                return [
                    'vendor'    => $vendor,
                    'items'     => $items,
                    'subtotal'  => $items->sum(fn (CartItem $i) => $i->subtotal),
                ];
            })
            ->values();

        return [
            'cart'    => $cart,
            'grouped' => $grouped,
            'total'   => $cart->total,
        ];
    }

    // ─── Private Helpers ───────────────────────────────────────────────────────

    /**
     * @throws ValidationException
     */
    private function assertStockAvailable(Product $product, int $quantity): void
    {
        if (! $product->hasStock($quantity)) {
            throw ValidationException::withMessages([
                'quantity' => "Only {$product->stock} unit(s) of \"{$product->name}\" are available.",
            ]);
        }
    }

    private function findCartItem(Cart $cart, int $cartItemId): CartItem
    {
        $item = $cart->items()
            ->with('product')
            ->where('id', $cartItemId)
            ->first();

        if (! $item) {
            throw (new ModelNotFoundException())->setModel(CartItem::class, $cartItemId);
        }

        return $item;
    }
}
