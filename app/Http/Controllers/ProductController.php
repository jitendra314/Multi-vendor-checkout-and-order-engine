<?php

namespace App\Http\Controllers;

use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    /**
     * GET /api/products
     */
    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->list($request->only('vendor_id', 'search'));

        return response()->json($products);
    }

    /**
     * GET /api/products/{id}
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productService->findActive($id);

        return response()->json(['product' => $product]);
    }

    /**
     * GET /api/vendors
     */
    public function vendors(): JsonResponse
    {
        $vendors = $this->productService->listVendors();

        return response()->json(['vendors' => $vendors]);
    }

    /**
     * GET /api/vendors/{vendorId}/products
     */
    public function byVendor(int $vendorId): JsonResponse
    {
        $data = $this->productService->listByVendor($vendorId);

        return response()->json([
            'vendor'   => $data['vendor']->only('id', 'name', 'description'),
            'products' => $data['products'],
        ]);
    }
}
