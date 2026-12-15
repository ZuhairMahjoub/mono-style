<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductModerationController extends Controller
{
    public function adminIndex()
    {
        $products = Product::with('category', 'user')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'All products retrieved successfully',
            'data' => [
                'count' => $products->count(),
                'items' => ProductResource::collection($products),
            ],
        ]);
    }

    public function pending()
    {
        $products = Product::with('category', 'user')
            ->where('status', ProductStatus::Pending->value)
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Pending products retrieved',
            'data' => ProductResource::collection($products),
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
