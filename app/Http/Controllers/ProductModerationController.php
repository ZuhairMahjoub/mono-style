<?php

namespace App\Http\Controllers;

use App\Models\Product;

class ProductModerationController extends Controller
{
    public function adminIndex()
    {
        $products = Product::with('category', 'user')->get();
        $products->transform(function ($product) {
            $product->image_url = $product->image ? asset('storage/'.$product->image) : null;

            return $product;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'All products retrieved successfully',
            'data' => [
                'count' => $products->count(),
                'items' => $products,
            ],
        ]);
    }

    public function pending()
    {
        $products = Product::with('category', 'user')
            ->where('status', 'pending')
            ->get();
        $products->transform(function ($product) {
            $product->image_url = $product->image ? asset('storage/'.$product->image) : null;

            return $product;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Pending products retrieved',
            'data' => $products,
        ]);
    }

    public function approve($id)
    {
        $product = Product::findOrFail($id);
        $product->update([
            'status' => 'approved',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Product approved successfully',
            'product' => $product,
        ]);
    }

    public function reject($id)
    {
        $product = Product::findOrFail($id);
        $product->update([
            'status' => 'rejected',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Product rejected',
        ]);
    }
}
