<?php

namespace App\Support;

use App\Models\DocumentCounter;
use Illuminate\Support\Facades\DB;

class NumberGenerator
{
    // penomoran urut per tahun: PR-2026-0001, PO-2026-0001, dst.
    // docType: PR, PO, RFQ, TND, INV, BAST, KTR, EV, VPA, PLAN (prefix default = docType)
    public static function next(string $docType, ?string $prefix = null, ?int $year = null): string
    {
        $year = $year ?? (int) now()->year;
        $prefix = $prefix ?? $docType;

        return DB::transaction(function () use ($docType, $prefix, $year) {
            $counter = DocumentCounter::query()
                ->where('doc_type', $docType)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                $counter = DocumentCounter::create([
                    'doc_type' => $docType,
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $counter->increment('last_number');

            return sprintf('%s-%d-%04d', $prefix, $year, $counter->last_number);
        });
    }
}
