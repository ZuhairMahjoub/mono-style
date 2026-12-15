<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Pagination\Paginator;

final class PageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => 'sometimes|integer|min:1|max:1000000',
            'per_page' => 'sometimes|integer|min:1|max:60',
            'q' => 'nullable|string|max:100',
        ];
    }

    public function pageOf(Builder $query, int $default = 20): Paginator
    {
        return $query->orderByDesc('id')->simplePaginate($this->integer('per_page', $default), ['*'], 'page', $this->integer('page', 1));
    }

    public function metadata(Paginator $page): array
    {
        return ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'has_more' => $page->hasMorePages()];
    }
}
