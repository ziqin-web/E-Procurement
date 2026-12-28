<?php

namespace App\Http\Controllers\Api;

use App\Models\Division;
use Illuminate\Http\Request;

class DivisionController extends ApiController
{
    protected string $modelClass = Division::class;

    protected array $fillable = ['code', 'name', 'parent_id', 'head_id', 'budget_code', 'is_active'];

    protected array $searchable = ['code', 'name'];

    protected string $label = 'divisi';

    protected array $with = ['parent', 'head'];

    protected function rules(?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:20', 'unique:divisions,code'.($id ? ",{$id}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:divisions,id'],
            'head_id' => ['nullable', 'exists:users,id'],
            'budget_code' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ];
    }
}
