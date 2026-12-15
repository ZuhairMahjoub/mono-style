<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [...$this->resource->only(['id', 'user_id', 'role', 'customer_name', 'customer_email', 'status', 'total_price', 'created_at', 'updated_at', 'deleted_at']), 'items' => OrderItemResource::collection($this->whenLoaded('items'))];
    }
}
