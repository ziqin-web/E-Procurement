<?php

namespace App\Http\Controllers\Api;

use App\Models\ProcurementPlan;
use App\Models\PlanItem;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanningController extends ApiController
{
    protected string $modelClass = ProcurementPlan::class;

    protected array $fillable = [
        'code', 'year', 'division_id', 'category_id', 'budget_source_id', 'title', 'description',
        'estimated_amount', 'schedule_date', 'schedule_end', 'procurement_method', 'status', 'notes',
    ];

    protected array $searchable = ['code', 'title', 'description'];

    protected string $label = 'rencana pengadaan';

    protected array $with = ['division', 'category', 'budgetSource', 'items', 'creator'];

    protected function rules(?int $id = null): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30', 'unique:procurement_plans,code'.($id ? ",{$id}" : '')],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'division_id' => ['required', 'exists:divisions,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'budget_source_id' => ['nullable', 'exists:budget_sources,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'estimated_amount' => ['required', 'numeric', 'min:0'],
            'schedule_date' => ['nullable', 'date'],
            'schedule_end' => ['nullable', 'date', 'after_or_equal:schedule_date'],
            'procurement_method' => ['nullable', 'in:rfq,tender,direct'],
            'status' => ['nullable', 'in:draft,active,in_progress,completed,closed,cancelled'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'] ?? [];
        unset($data['items']);

        if (empty($data['code'])) {
            $data['code'] = 'PLAN-'.now()->format('Y').'-'.str_pad((string) (ProcurementPlan::max('id') + 1), 4, '0', STR_PAD_LEFT);
        }

        $plan = DB::transaction(function () use ($data, $items, $request) {
            $data['created_by'] = $request->user()->id;
            $plan = ProcurementPlan::create($this->filterFillable($data));
            $this->syncItems($plan, $items);

            return $plan;
        });

        Audit::log('created', $plan);

        return response()->json($plan->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $plan = ProcurementPlan::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $items = $data['items'] ?? null;
        unset($data['items']);

        DB::transaction(function () use ($plan, $data, $items) {
            $plan->update($this->filterFillable($data));

            if ($items !== null) {
                $this->syncItems($plan, $items);
            }
        });

        Audit::log('updated', $plan);

        return response()->json($plan->fresh($this->with));
    }

    // realisasi anggaran per rencana
    public function monitoring(Request $request): JsonResponse
    {
        $query = ProcurementPlan::with(['division', 'category', 'budgetSource'])
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('division_id'), fn ($q) => $q->where('division_id', $request->integer('division_id')));

        $plans = $query->latest('id')->get()->map(function ($plan) {
            $plan->remaining = (float) $plan->estimated_amount - (float) $plan->realized_amount;
            $plan->usage_pct = $plan->estimated_amount > 0
                ? round($plan->realized_amount / $plan->estimated_amount * 100, 2)
                : 0;

            return $plan;
        });

        return response()->json([
            'data' => $plans,
            'total_estimated' => $plans->sum('estimated_amount'),
            'total_realized' => $plans->sum('realized_amount'),
            'total_remaining' => $plans->sum('estimated_amount') - $plans->sum('realized_amount'),
        ]);
    }

    protected function syncItems(ProcurementPlan $plan, array $items): void
    {
        $plan->items()->delete();

        foreach ($items as $item) {
            PlanItem::create(array_merge($item, ['plan_id' => $plan->id]));
        }

        $plan->update(['estimated_amount' => $plan->items()->sum('estimated_total') ?: $plan->estimated_amount]);
    }
}
