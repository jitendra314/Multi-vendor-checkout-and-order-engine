<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProductService
{
    /**
     * Return paginated active products with optional filters.
     */
    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = Product::with('vendor')
            ->where('is_active', true)
            ->where('stock', '>', 0);

        if (! empty($filters['vendor_id'])) {
            $query->where('vendor_id', (int) $filters['vendor_id']);
        }

        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        return $query->latest()->paginate(20);
    }

    /**
     * Find a single active product or throw 404.
     */
    public function findActive(int $id): Product
    {
        $product = Product::with('vendor')->findOrFail($id);

        if (! $product->is_active) {
            throw new ModelNotFoundException("Product not found.");
        }

        return $product;
    }

    /**
     * Return all active vendors with product count.
     */
    public function listVendors(): \Illuminate\Database\Eloquent\Collection
    {
        return Vendor::where('is_active', true)
            ->withCount('products')
            ->get();
    }

    /**
     * Return paginated products belonging to a specific active vendor.
     */
    public function listByVendor(int $vendorId): array
    {
        $vendor = Vendor::where('is_active', true)->findOrFail($vendorId);

        $products = $vendor->products()
            ->where('is_active', true)
            ->paginate(20);

        return [
            'vendor'   => $vendor,
            'products' => $products,
        ];
    }
}
