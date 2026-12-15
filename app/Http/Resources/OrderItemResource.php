<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [...$this->resource->only(['id', 'order_id', 'product_id', 'price', 'quantity', 'name', 'created_at', 'updated_at', 'deleted_at']), 'product' => ProductResource::make($this->whenLoaded('product'))];
    }
}
