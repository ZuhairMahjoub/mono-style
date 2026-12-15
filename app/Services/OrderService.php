<?php

namespace App\Services;

use App\Domain\Orders\OrderQuote;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OrderService
{
    public function create(array $data, ?User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $order = new Order($user
                ? ['role' => 'user', 'user_id' => $user->id]
                : ['role' => 'guest', 'customer_name' => $data['customer_name'], 'customer_email' => $data['customer_email']]);

            return $this->reserve($order, $data['products']);
        }, 3);
    }

    public function update(Order $order, array $products): Order
    {
        return DB::transaction(function () use ($order, $products) {
            return $this->reserve($this->release($order), $products);
        }, 3);
    }

    public function delete(Order $order): void
    {
        DB::transaction(fn () => $this->release($order)->delete(), 3);
    }

    private function release(Order $order): Order
    {
        // Re-read after acquiring the lock so concurrent requests cannot restore stock twice.
        $locked = Order::lockForUpdate()->findOrFail($order->id);
        foreach ($locked->items()->orderBy('product_id')->get() as $item) {
            if ($item->product_id !== null) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }
        }
        $locked->items()->delete();

        return $locked;
    }

    private function reserve(Order $order, array $lines): Order
    {
        $products = Product::whereKey(array_column($lines, 'id'))->orderBy('id')
            ->lockForUpdate()->get()->keyBy('id');
        $quote = OrderQuote::calculate($products, $lines);
        foreach ($quote->quantities as $id => $quantity) {
            $products->get($id)->decrement('stock', $quantity);
        }

        $order->total_price = $quote->totalCents / 100;
        $order->save();
        $order->items()->createMany($quote->items);

        return $order->load('items');
    }
}
