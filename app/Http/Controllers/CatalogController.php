<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class CatalogController extends Controller
{
    private function approved(): Builder
    {
        return Product::with('category')->where('status', ProductStatus::Approved->value);
    }

    private function present(Product $product): array
    {
        return [...ProductResource::make($product)->resolve(), 'image' => $product->image ? asset('storage/'.$product->image) : null];
    }

    public function index(Request $request, ?string $category_id = null)
    {
        $request->validate([
            'page' => 'sometimes|integer|min:1|max:1000000',
            'per_page' => 'sometimes|integer|min:1|max:60',
            'q' => 'nullable|string|max:100',
        ]);
        $query = $this->approved()->orderByDesc('id');
        if ($category_id !== null) {
            $query->where('category_id', $category_id);
        }
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->input('q').'%');
        }

        $meta = ['api_version' => '1.0', 'timestamp' => now()->toIso8601String()];
        if ($request->hasAny(['page', 'per_page'])) {
            $page = $query->simplePaginate($request->integer('per_page', 12));
            $products = $page->getCollection();
            $meta += ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()];
        } else {
            $products = $query->get();
        }

        return response()->json([
            'status' => 'success', 'code' => 200, 'message' => 'products retrieved successfully',
            'data' => ['count' => $products->count(), 'items' => $products->map($this->present(...))],
            'meta' => $meta,
        ]);
    }

    public function showProduct(string $product_id)
    {
        return response()->json([
            'status' => 'success', 'code' => 200, 'message' => 'product retrieved successfully',
            'product' => $this->present($this->approved()->findOrFail($product_id)),
        ]);
    }
}
