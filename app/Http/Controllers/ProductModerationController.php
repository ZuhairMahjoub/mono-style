<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Http\Requests\PageRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductModerationController extends Controller
{
    public function adminIndex(PageRequest $request)
    {
        $page = $request->pageOf(Product::with('category', 'user:id,name,email,role,created_at,updated_at,email_verified_at'));
        $products = $page->getCollection();

        return response()->json([
            'status' => 'success',
            'message' => 'All products retrieved successfully',
            'meta' => $request->metadata($page), 'data' => [
                'count' => $products->count(),
                'items' => ProductResource::collection($products),
            ],
        ]);
    }

    public function pending(PageRequest $request)
    {
        $page = $request->pageOf(Product::with('category', 'user:id,name,email,role,created_at,updated_at,email_verified_at')
            ->where('status', ProductStatus::Pending->value)
        );
        $products = $page->getCollection();

        return response()->json([
            'status' => 'success',
            'message' => 'Pending products retrieved',
            'meta' => $request->metadata($page), 'data' => ProductResource::collection($products),
        ]);
    }

    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->update([
            'status' => ProductStatus::Approved->value,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Product approved successfully',
            'product' => ProductResource::make($product),
        ]);
    }

    public function reject($id)
    {
        $product = Product::findOrFail($id);
        $product->update([
            'status' => ProductStatus::Rejected->value,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Product rejected',
        ]);
    }
}
