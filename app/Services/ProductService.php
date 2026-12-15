<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ProductService
{
    public function create(User $owner, array $data): Product
    {
        return $this->save(new Product(['user_id' => $owner->id, 'status' => ProductStatus::Pending->value]), $data);
    }

    public function update(Product $product, array $data): Product
    {
        return $this->save($product, $data);
    }

    private function editable(Product $product): Product
    {
        $product = Product::lockForUpdate()->findOrFail($product->id);
        if ($product->status !== ProductStatus::Approved->value) {
            throw new AuthorizationException('Only approved products can be changed.');
        }

        return $product;
    }

    private function save(Product $product, array $data): Product
    {
        $categories = $data['extra_categories'] ?? null;
        $image = $data['image'] ?? null;
        unset($data['extra_categories'], $data['image']);
        $path = $image?->store('products', 'public');
        if ($path === false) {
            throw new \RuntimeException('Image upload failed');
        }
        try {
            return DB::transaction(function () use ($product, $data, $categories, $path) {
                if ($product->exists) {
                    $product = $this->editable($product);
                }
                $old = $product->image;
                $product->fill($data);
                if ($path) {
                    $product->image = $path;
                }
                $product->save();
                if ($categories !== null) {
                    $product->categories()->sync($categories);
                }
                if ($path && $old) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($old));
                }

                return $product;
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $locked = $this->editable($product);
            $locked->delete();
            if ($locked->image) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($locked->image));
            }
        });
    }
}
