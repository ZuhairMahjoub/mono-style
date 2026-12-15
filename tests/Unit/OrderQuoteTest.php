<?php

namespace Tests\Unit;

use App\Domain\Orders\OrderQuote;
use App\Exceptions\UnavailableProduct;
use App\Models\Product;
use PHPUnit\Framework\TestCase;

class OrderQuoteTest extends TestCase
{
    private function quote(int $quantity, string $status = 'approved'): OrderQuote
    {
        $shirt = (new Product)->setRawAttributes(['id' => 7, 'name' => 'Shirt', 'stock' => 3, 'price' => '10.10', 'status' => $status]);

        return OrderQuote::calculate(collect([7 => $shirt]), [
            ['id' => 7, 'quantity' => 1, 'price' => 0],
            ['id' => '7', 'quantity' => $quantity],
        ]);
    }

    public function test_uses_catalog_price_and_combines_stock_deductions(): void
    {
        $quote = $this->quote(2);
        self::assertSame(3030, $quote->totalCents);
        self::assertSame([7 => 3], $quote->quantities);
        self::assertSame('10.10', $quote->items[0]['price']);
    }

    public function test_duplicate_lines_cannot_exceed_stock(): void
    {
        $this->expectException(UnavailableProduct::class);
        $this->quote(3);
    }

    public function test_pending_product_cannot_be_ordered(): void
    {
        $this->expectException(UnavailableProduct::class);
        $this->quote(1, 'pending');
    }
}
