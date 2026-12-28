<?php

namespace App\Http\Controllers\Api;

use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends ApiController
{
    protected string $modelClass = Item::class;

    protected array $fillable = ['sku', 'name', 'specification', 'unit', 'category_id', 'estimated_price', 'is_active'];

    protected array $searchable = ['sku', 'name', 'specification'];

    protected string $label = 'master barang';

    protected array $with = ['category'];

    protected function rules(?int $id = null): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', 'unique:items,sku'.($id ? ",{$id}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'specification' => ['nullable', 'string'],
            'unit' => ['required', 'string', 'max:30'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }
}
