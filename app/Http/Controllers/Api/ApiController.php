<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CRUD dasar untuk seluruh modul. Controller turunan cukup
 * menentukan $modelClass, $fillable, $searchable dan rules().
 */
abstract class ApiController extends Controller
{
    protected string $modelClass;

    protected array $fillable = [];

    protected array $with = [];

    protected array $searchable = [];

    protected string $label = 'data';

    protected bool $auditTrail = true;

    // bisa dioverride buat filter tambahan (mis. divisi / role)
    protected function baseQuery(Request $request)
    {
        return $this->modelClass::query()->with($this->with);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->baseQuery($request);

        if ($search = $request->string('q')->toString()) {
            $query->where(function ($q) use ($search) {
                foreach ($this->searchable as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        foreach ($request->only(['status', 'division_id', 'vendor_id', 'category_id', 'year']) as $key => $value) {
            if ($value !== null && $value !== '') {
                $query->where($key, $value);
            }
        }

        if ($request->filled('sort')) {
            $direction = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
            $query->orderBy($request->string('sort')->toString(), $direction);
        } else {
            $query->latest('id');
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

        return response()->json($query->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $model = $this->modelClass::with($this->with)->findOrFail($id);

        return response()->json($model);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $model = $this->modelClass::create($this->filterFillable($data));

        if ($this->auditTrail) {
            Audit::log('created', $model);
        }

        return response()->json($model->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $model = $this->modelClass::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $model->update($this->filterFillable($data));

        if ($this->auditTrail) {
            Audit::log('updated', $model, null, $request->only(array_keys($this->fillable)));
        }

        return response()->json($model->fresh($this->with));
    }

    public function destroy(int $id): JsonResponse
    {
        $model = $this->modelClass::findOrFail($id);
        $model->delete();

        if ($this->auditTrail) {
            Audit::log('deleted', $model);
        }

        return response()->json(['deleted' => true]);
    }

    protected function rules(?int $id = null): array
    {
        $rules = [];

        foreach ($this->fillable as $field) {
            $rules[$field] = 'nullable';
        }

        return $rules;
    }

    protected function filterFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
