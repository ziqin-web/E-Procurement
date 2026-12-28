<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends ApiController
{
    protected string $modelClass = Category::class;

    protected array $fillable = ['code', 'name', 'type', 'parent_id', 'is_active'];

    protected array $searchable = ['code', 'name'];

    protected string $label = 'kategori';

    protected array $with = ['parent', 'children'];

    protected function rules(?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'unique:categories,code'.($id ? ",{$id}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:goods,service'],
            'parent_id' => ['nullable', 'exists:categories,id'],
            'is_active' => ['boolean'],
        ];
    }
}
