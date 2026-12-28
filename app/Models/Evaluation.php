<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    protected $table = 'evaluations';

    protected $fillable = [
        'number', 'subject_type', 'subject_id', 'title', 'status',
        'admin_weight', 'technical_weight', 'price_weight',
        'recommended_vendor_id', 'recommendation_notes', 'document_path',
        'approved_by', 'approved_at', 'created_by', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'admin_weight' => 'decimal:2',
        'technical_weight' => 'decimal:2',
        'price_weight' => 'decimal:2',
        'approved_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function committees(): HasMany
    {
        return $this->hasMany(EvaluationCommittee::class, 'evaluation_id');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(EvaluationCriterion::class, 'evaluation_id')->orderBy('group')->orderBy('order');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class, 'evaluation_id');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(EvaluationRanking::class, 'evaluation_id');
    }

    public function recommendedVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'recommended_vendor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Hitung ulang skor total & peringkat seluruh peserta. */
    public function recalculateRankings(): void
    {
        $criteria = $this->criteria()->get()->groupBy('group');

        $weights = [
            'admin' => (float) $this->admin_weight,
            'technical' => (float) $this->technical_weight,
            'price' => (float) $this->price_weight,
        ];

        $vendorIds = $this->scores()->distinct()->pluck('vendor_id');

        foreach ($vendorIds as $vendorId) {
            $groupScores = [];

            foreach ($weights as $group => $weight) {
                $groupCriteria = $criteria->get($group, collect());

                if ($groupCriteria->isEmpty()) {
                    $groupScores[$group] = 0;

                    continue;
                }

                $totalWeight = $groupCriteria->sum('weight') ?: 1;
                $sum = 0;

                foreach ($groupCriteria as $criterion) {
                    $score = $this->scores()
                        ->where('criterion_id', $criterion->id)
                        ->where('vendor_id', $vendorId)
                        ->value('score') ?: 0;

                    $sum += $score * ((float) $criterion->weight / $totalWeight);
                }

                $groupScores[$group] = round($sum, 2);
            }

            $total = 0;

            foreach ($groupScores as $group => $score) {
                $total += $score * ($weights[$group] / 100);
            }

            EvaluationRanking::updateOrCreate(
                ['evaluation_id' => $this->id, 'vendor_id' => $vendorId],
                [
                    'admin_score' => $groupScores['admin'],
                    'technical_score' => $groupScores['technical'],
                    'price_score' => $groupScores['price'],
                    'total_score' => round($total, 2),
                ]
            );
        }

        $rank = 1;

        $this->rankings()->orderByDesc('total_score')->get()->each(function ($ranking) use (&$rank) {
            $ranking->update(['rank' => $rank++, 'is_winner' => false]);
        });
    }
}
