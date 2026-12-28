<?php

namespace App\Http\Controllers\Api;

use App\Models\Evaluation;
use App\Models\EvaluationRanking;
use App\Models\EvaluationScore;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluationController extends ApiController
{
    protected string $modelClass = Evaluation::class;

    protected array $fillable = [
        'title', 'subject_type', 'subject_id', 'admin_weight', 'technical_weight', 'price_weight',
        'recommendation_notes',
    ];

    protected array $searchable = ['number', 'title'];

    protected string $label = 'evaluasi';

    protected array $with = ['committees.user', 'criteria', 'rankings.vendor'];

    protected function rules(?int $id = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subject_type' => ['required', 'in:TENDER,RFQ'],
            'subject_id' => ['required', 'integer'],
            'admin_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'technical_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'price_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'committees' => ['nullable', 'array'],
            'committees.*.user_id' => ['required', 'exists:users,id'],
            'committees.*.role' => ['nullable', 'in:chair,member,secretary'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $committees = $data['committees'] ?? [];
        unset($data['committees']);

        $evaluation = DB::transaction(function () use ($data, $committees, $request) {
            $data['number'] = NumberGenerator::next('EV');
            $data['created_by'] = $request->user()->id;
            $data['status'] = 'draft';
            $data['admin_weight'] = $data['admin_weight'] ?? 20;
            $data['technical_weight'] = $data['technical_weight'] ?? 40;
            $data['price_weight'] = $data['price_weight'] ?? 40;

            $evaluation = Evaluation::create($this->filterFillable($data));

            foreach ($committees as $member) {
                $evaluation->committees()->create($member);
            }

            $this->syncParticipants($evaluation);

            return $evaluation;
        });

        Audit::log('created', $evaluation);

        return response()->json($evaluation->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $evaluation = Evaluation::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $committees = $data['committees'] ?? null;
        unset($data['committees']);

        DB::transaction(function () use ($evaluation, $data, $committees) {
            $evaluation->update($this->filterFillable($data));

            if ($committees !== null) {
                $evaluation->committees()->delete();
                foreach ($committees as $member) {
                    $evaluation->committees()->create($member);
                }
            }
        });

        return response()->json($evaluation->fresh($this->with));
    }

    // ganti seluruh kriteria & bobot penilaian
    public function saveCriteria(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.name' => ['required', 'string', 'max:255'],
            'criteria.*.group' => ['required', 'in:admin,technical,price'],
            'criteria.*.weight' => ['required', 'numeric', 'min:0'],
            'criteria.*.max_score' => ['nullable', 'numeric', 'min:1'],
            'criteria.*.notes' => ['nullable', 'string'],
        ]);

        $evaluation = Evaluation::findOrFail($id);

        DB::transaction(function () use ($evaluation, $data) {
            $evaluation->criteria()->delete();

            foreach ($data['criteria'] as $i => $criterion) {
                $evaluation->criteria()->create(array_merge($criterion, ['order' => $i]));
            }
        });

        return response()->json($evaluation->fresh('criteria'));
    }

    // input skor peserta (admin / teknis / harga)
    public function saveScores(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.criterion_id' => ['required', 'exists:evaluation_criteria,id'],
            'scores.*.score' => ['required', 'numeric', 'min:0'],
            'scores.*.notes' => ['nullable', 'string'],
        ]);

        $evaluation = Evaluation::findOrFail($id);

        DB::transaction(function () use ($evaluation, $data, $request) {
            foreach ($data['scores'] as $score) {
                EvaluationScore::updateOrCreate(
                    [
                        'evaluation_id' => $evaluation->id,
                        'criterion_id' => $score['criterion_id'],
                        'vendor_id' => $data['vendor_id'],
                    ],
                    [
                        'score' => $score['score'],
                        'notes' => $score['notes'] ?? null,
                        'scored_by' => $request->user()->id,
                    ]
                );
            }

            if ($evaluation->status === 'draft') {
                $evaluation->update(['status' => 'ongoing', 'started_at' => $evaluation->started_at ?? now()]);
            }

            $evaluation->recalculateRankings();
        });

        Audit::log('scored', $evaluation, 'Skor peserta disimpan');

        return response()->json($evaluation->fresh(['rankings.vendor', 'criteria']));
    }

    public function recalculate(int $id): JsonResponse
    {
        $evaluation = Evaluation::findOrFail($id);
        $evaluation->recalculateRankings();

        return response()->json($evaluation->fresh(['rankings.vendor', 'criteria']));
    }

    public function recommend(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $evaluation = Evaluation::findOrFail($id);

        $evaluation->update([
            'recommended_vendor_id' => $data['vendor_id'],
            'recommendation_notes' => $data['notes'] ?? null,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        Audit::log('recommended', $evaluation, 'Rekomendasi pemenang disimpan');

        return response()->json($evaluation->fresh($this->with));
    }

    // approve hasil evaluasi, pemenangnya ditulis ke tender/RFQ asal
    public function approve(Request $request, int $id): JsonResponse
    {
        $evaluation = Evaluation::findOrFail($id);

        if (! $evaluation->recommended_vendor_id) {
            return response()->json(['message' => 'Belum ada rekomendasi pemenang.'], 422);
        }

        DB::transaction(function () use ($evaluation) {
            $evaluation->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $ranking = EvaluationRanking::where('evaluation_id', $evaluation->id)
                ->where('vendor_id', $evaluation->recommended_vendor_id)
                ->first();

            $ranking?->update(['is_winner' => true, 'result' => 'winner']);

            // tandai pemenang pada dokumen sumber
            if ($evaluation->subject_type === 'TENDER') {
                \App\Models\Tender::where('id', $evaluation->subject_id)->update([
                    'status' => 'awarded',
                    'awarded_vendor_id' => $evaluation->recommended_vendor_id,
                    'award_notes' => $evaluation->recommendation_notes,
                ]);
            } else {
                $quotation = \App\Models\Quotation::where('rfq_id', $evaluation->subject_id)
                    ->where('vendor_id', $evaluation->recommended_vendor_id)->first();

                \App\Models\Rfq::where('id', $evaluation->subject_id)->update([
                    'status' => 'awarded',
                    'awarded_vendor_id' => $evaluation->recommended_vendor_id,
                    'awarded_amount' => $quotation?->total_amount,
                    'award_notes' => $evaluation->recommendation_notes,
                ]);
            }
        });

        Audit::log('approved', $evaluation, 'Hasil evaluasi disetujui');

        return response()->json($evaluation->fresh($this->with));
    }

    // upload berita acara evaluasi
    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:10240']]);

        $evaluation = Evaluation::findOrFail($id);
        $path = DocumentUploader::upload($request->file('file'), 'evaluations');

        $evaluation->update(['document_path' => $path]);

        return response()->json($evaluation->fresh());
    }

    // peserta dari tender / RFQ asal
    public function participants(int $id): JsonResponse
    {
        $evaluation = Evaluation::with('rankings.vendor')->findOrFail($id);

        if ($evaluation->subject_type === 'TENDER') {
            $participants = \App\Models\Tender::with('participants.vendor')
                ->findOrFail($evaluation->subject_id)->participants;
        } else {
            $participants = \App\Models\Rfq::with('quotations.vendor')
                ->findOrFail($evaluation->subject_id)->quotations;
        }

        return response()->json([
            'evaluation' => $evaluation,
            'participants' => $participants,
        ]);
    }

    // isi tabel peringkat dari peserta tender/RFQ
    protected function syncParticipants(Evaluation $evaluation): void
    {
        $vendorIds = $evaluation->subject_type === 'TENDER'
            ? \App\Models\TenderParticipant::where('tender_id', $evaluation->subject_id)->pluck('vendor_id')
            : \App\Models\Quotation::where('rfq_id', $evaluation->subject_id)->pluck('vendor_id');

        foreach ($vendorIds as $vendorId) {
            EvaluationRanking::firstOrCreate([
                'evaluation_id' => $evaluation->id,
                'vendor_id' => $vendorId,
            ]);
        }
    }
}
