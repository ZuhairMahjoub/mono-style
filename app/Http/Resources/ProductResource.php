<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [...$this->resource->only(['id', 'name', 'description', 'stock', 'price', 'status', 'user_id', 'category_id', 'image', 'created_at', 'updated_at']), 'image_url' => $this->image ? asset('storage/'.$this->image) : null,
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'user' => UserResource::make($this->whenLoaded('user')), ];
    }
}
