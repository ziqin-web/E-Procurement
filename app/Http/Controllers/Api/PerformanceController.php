<?php

namespace App\Http\Controllers\Api;

use App\Models\PerformanceAssessment;
use App\Models\PerformanceScore;
use App\Models\PerformanceSetting;
use App\Models\Vendor;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerformanceController extends ApiController
{
    protected string $modelClass = PerformanceAssessment::class;

    protected array $fillable = ['vendor_id', 'period', 'notes'];

    protected array $searchable = ['number', 'period'];

    protected string $label = 'penilaian vendor';

    protected array $with = ['vendor', 'scores', 'assessor'];

    protected function rules(?int $id = null): array
    {
        return [
            'vendor_id' => ['required', 'exists:vendors,id'],
            'period' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            'scores' => ['nullable', 'array'],
            'scores.*.aspect' => ['required', 'string', 'max:50'],
            'scores.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
            'scores.*.notes' => ['nullable', 'string'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $scores = $data['scores'] ?? [];
        unset($data['scores']);

        $assessment = DB::transaction(function () use ($data, $scores, $request) {
            $data['number'] = NumberGenerator::next('VPA');
            $data['assessor_id'] = $request->user()->id;
            $data['status'] = 'draft';
            $data['assessed_at'] = now();

            $assessment = PerformanceAssessment::create($data);

            $this->syncScores($assessment, $scores);
            $assessment->recalculate();

            return $assessment;
        });

        Audit::log('created', $assessment, 'Penilaian vendor dibuat');

        return response()->json($assessment->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $assessment = PerformanceAssessment::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $scores = $data['scores'] ?? null;
        unset($data['scores']);

        DB::transaction(function () use ($assessment, $data, $scores) {
            $assessment->update($data);

            if ($scores !== null) {
                $this->syncScores($assessment, $scores);
                $assessment->recalculate();
            }
        });

        return response()->json($assessment->fresh($this->with));
    }

    public function recalculate(int $id): JsonResponse
    {
        $assessment = PerformanceAssessment::findOrFail($id);
        $assessment->recalculate();

        return response()->json($assessment->fresh($this->with));
    }

    public function approve(int $id): JsonResponse
    {
        $assessment = PerformanceAssessment::findOrFail($id);
        $assessment->update(['status' => 'approved', 'approved_by' => auth()->id()]);

        Audit::log('approved', $assessment, 'Penilaian vendor disetujui');

        return response()->json($assessment->fresh($this->with));
    }

    // scorecard vendor + peringkat kinerja
    public function scorecard(Request $request): JsonResponse
    {
        $period = $request->input('period');

        $assessments = PerformanceAssessment::with('vendor')
            ->when($period, fn ($q) => $q->where('period', $period))
            ->orderByDesc('total_score')
            ->get();

        $rank = 0;

        $scorecard = $assessments->map(function ($assessment) use (&$rank) {
            $rank++;

            return [
                'rank' => $rank,
                'vendor_id' => $assessment->vendor_id,
                'vendor' => $assessment->vendor?->company_name,
                'classification' => $assessment->vendor?->classification,
                'total_score' => (float) $assessment->total_score,
                'grade' => $assessment->grade,
                'recommendation' => $assessment->recommendation,
                'period' => $assessment->period,
                'aspects' => $assessment->scores->mapWithKeys(fn ($s) => [
                    $s->aspect => ['score' => (float) $s->score, 'weight' => (float) $s->weight, 'weighted' => (float) $s->weighted_score],
                ]),
            ];
        });

        return response()->json([
            'scorecard' => $scorecard,
            'weights' => PerformanceSetting::where('is_active', true)->orderBy('order')->get(),
        ]);
    }

    public function weights(Request $request): JsonResponse
    {
        return response()->json(PerformanceSetting::orderBy('order')->get());
    }

    public function saveWeights(Request $request): JsonResponse
    {
        $data = $request->validate([
            'weights' => ['required', 'array', 'min:1'],
            'weights.*.aspect' => ['required', 'string', 'max:50'],
            'weights.*.label' => ['required', 'string', 'max:100'],
            'weights.*.weight' => ['required', 'numeric', 'min:0', 'max:100'],
            'weights.*.is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['weights'] as $i => $weight) {
                PerformanceSetting::updateOrCreate(
                    ['aspect' => $weight['aspect']],
                    [
                        'label' => $weight['label'],
                        'weight' => $weight['weight'],
                        'is_active' => $weight['is_active'] ?? true,
                        'order' => $i,
                    ]
                );
            }
        });

        Audit::log('updated', null, 'Bobot penilaian vendor diubah');

        return response()->json(PerformanceSetting::orderBy('order')->get());
    }

    public function ranking(): JsonResponse
    {
        $vendors = Vendor::where('is_approved', true)
            ->orderByDesc('score')
            ->get(['id', 'company_name', 'classification', 'score']);

        return response()->json($vendors->values());
    }

    protected function syncScores(PerformanceAssessment $assessment, array $scores): void
    {
        $defaults = PerformanceSetting::where('is_active', true)->get()->keyBy('aspect');

        foreach ($scores as $score) {
            $setting = $defaults->get($score['aspect']);

            PerformanceScore::updateOrCreate(
                ['assessment_id' => $assessment->id, 'aspect' => $score['aspect']],
                [
                    'weight' => $score['weight'] ?? $setting?->weight ?? 20,
                    'score' => $score['score'],
                    'notes' => $score['notes'] ?? null,
                ]
            );
        }
    }
}
