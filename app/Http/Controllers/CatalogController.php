<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Http\Requests\PageRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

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

    public function index(PageRequest $request, ?string $category_id = null)
    {
        $query = $this->approved();
        if ($category_id !== null) {
            $query->where('category_id', $category_id);
        }
        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->input('q').'%');
        }

        $page = $request->pageOf($query, 12);
        $products = $page->getCollection();
        $meta = $request->metadata($page) + ['api_version' => '1.0', 'timestamp' => now()->toIso8601String()];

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
