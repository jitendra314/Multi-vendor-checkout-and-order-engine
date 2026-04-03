<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    /**
     * GET /api/cart
     * View the cart grouped by vendor.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $this->cartService->viewCart($request->user());

        return response()->json([
            'cart'    => [
                'id'    => $data['cart']->id,
                'total' => $data['total'],
            ],
            'vendors' => $data['grouped']->map(fn ($group) => [
                'vendor'   => [
                    'id'   => $group['vendor']->id,
                    'name' => $group['vendor']->name,
                    'slug' => $group['vendor']->slug,
                ],
                'items'    => $group['items']->map(fn ($item) => [
                    'id'       => $item->id,
                    'product'  => [
                        'id'    => $item->product->id,
                        'name'  => $item->product->name,
                        'price' => $item->product->price,
                        'stock' => $item->product->stock,
                    ],
                    'quantity' => $item->quantity,
                    'subtotal' => $item->subtotal,
                ]),
                'subtotal' => $group['subtotal'],
            ]),
        ]);
    }

    /**
     * POST /api/cart/items
     * Add a product to the cart.
     */
    public function store(AddToCartRequest $request): JsonResponse
    {
        $item = $this->cartService->addItem(
            $request->user(),
            $request->integer('product_id'),
            $request->integer('quantity'),
        );

        $item->load('product.vendor');

        return response()->json([
            'message' => 'Item added to cart.',
            'item'    => [
                'id'       => $item->id,
                'product'  => $item->product->only('id', 'name', 'price', 'stock'),
                'vendor'   => $item->product->vendor->only('id', 'name'),
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ],
        ], 201);
    }

    /**
     * PUT /api/cart/items/{cartItem}
     * Update quantity of a cart item.
     */
    public function update(UpdateCartItemRequest $request, int $cartItemId): JsonResponse
    {
        $item = $this->cartService->updateItem(
            $request->user(),
            $cartItemId,
            $request->integer('quantity'),
        );

        return response()->json([
            'message'  => 'Cart item updated.',
            'quantity' => $item->quantity,
            'subtotal' => $item->subtotal,
        ]);
    }

    /**
     * DELETE /api/cart/items/{cartItem}
     * Remove a single item from the cart.
     */
    public function destroy(Request $request, int $cartItemId): JsonResponse
    {
        $this->cartService->removeItem($request->user(), $cartItemId);

        return response()->json(['message' => 'Item removed from cart.']);
    }

    /**
     * DELETE /api/cart
     * Clear the entire cart.
     */
    public function clear(Request $request): JsonResponse
    {
        $this->cartService->clearCart($request->user());

        return response()->json(['message' => 'Cart cleared.']);
    }
}
