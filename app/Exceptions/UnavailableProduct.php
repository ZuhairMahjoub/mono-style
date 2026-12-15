<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

final class UnavailableProduct extends RuntimeException
{
    public function __construct(private readonly ?int $stock = null)
    {
        parent::__construct($stock === null ? 'Product is not approved' : 'Quantity not available');
    }

    public function render(): JsonResponse
    {
        $data = ['message' => $this->getMessage()];
        if ($this->stock !== null) {
            $data['available_stock'] = $this->stock;
        }

        return response()->json($data, $this->stock === null ? 403 : 400);
    }
}
