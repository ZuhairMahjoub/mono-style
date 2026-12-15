<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly ProductService $service) {}

    public function store(ProductStoreRequest $request)
    {
        $product = $this->service->create($request->user(), $request->validated());

        return response()->json(['message' => 'Product created', 'product' => ProductResource::make($product->load('category', 'categories'))], 201);
    }

    public function delete($product_id)
    {
        $product = Product::findOrFail($product_id);
        $this->authorize('delete', $product);
        $this->service->delete($product);

        return response()->json(['message' => 'Product deleted successfully']);
    }

    public function update(ProductUpdateRequest $request, $product_id)
    {
        $product = Product::findOrFail($product_id);
        $this->authorize('update', $product);
        $product = $this->service->update($product, $request->validated());

        return response()->json(['message' => 'Product updated successfully', 'product' => ProductResource::make($product->load('categories'))]);
    }
}
