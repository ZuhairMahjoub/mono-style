<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OrderStoreRequest extends FormRequest
{
    public function authorize(): bool
    {

        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'products.*.id' => ['required', 'integer', 'exists:products,id'],
            'products.*.quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],

        ];

    }

    public function messages(): array
    {
        return [
            'products.required' => 'يجب اختيار منتج واحد على الأقل',
        ];
    }
}
