<?php

namespace App\Domain\Orders;

use App\Enums\ProductStatus;
use App\Exceptions\UnavailableProduct;
use App\Models\Product;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final readonly class OrderQuote
{
    private function __construct(public array $items, public array $quantities, public int $totalCents) {}

    /** @param Collection<int, Product> $products Products indexed by ID. */
    public static function calculate(Collection $products, array $lines): self
    {
        $items = $quantities = [];
        $cents = 0;
        foreach ($lines as $line) {
            $id = (int) $line['id'];
            $product = $products->get($id);
            if (! $product) {
                throw (new ModelNotFoundException)->setModel(Product::class, [$id]);
            }
            if ($product->status !== ProductStatus::Approved->value) {
                throw new UnavailableProduct;
            }
            $quantity = (int) $line['quantity'];
            $reserved = $quantities[$id] ?? 0;
            if ($quantity > $product->stock - $reserved) {
                throw new UnavailableProduct($product->stock - $reserved);
            }
            $quantities[$id] = $reserved + $quantity;
            $cents += (int) round($product->price * 100) * $quantity;
            // orders.total_price is DECIMAL(10, 2).
            if ($cents > 9999999999) {
                throw ValidationException::withMessages(['products' => 'Order exceeds the maximum total.']);
            }
            $items[] = ['product_id' => $id, 'name' => $product->name, 'price' => $product->price, 'quantity' => $quantity];
        }

        return new self($items, $quantities, $cents);
    }
}
