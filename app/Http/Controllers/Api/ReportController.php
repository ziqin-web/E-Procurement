<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BudgetSource;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\ProcurementPlan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\Tender;
use App\Models\Vendor;
use App\Support\Audit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    // ringkasan pengadaan per tahun
    public function summary(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', now()->year);
        $divisionId = $request->integer('division_id') ?: null;

        $plans = ProcurementPlan::where('year', $year)
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId));

        $pos = PurchaseOrder::whereYear('created_at', $year)
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId));

        return response()->json([
            'year' => $year,
            'planned' => (clone $plans)->sum('estimated_amount'),
            'realized' => (clone $plans)->sum('realized_amount'),
            'requisitions' => (clone $plans)->count(),
            'po_count' => (clone $pos)->count(),
            'po_value' => (clone $pos)->sum('grand_total'),
            'rfq_count' => Rfq::whereYear('created_at', $year)->count(),
            'tender_count' => Tender::whereYear('created_at', $year)->count(),
            'contract_count' => Contract::whereYear('created_at', $year)->count(),
            'contract_value' => Contract::whereYear('created_at', $year)->sum('value'),
            'invoice_count' => Invoice::whereYear('created_at', $year)->count(),
            'invoice_value' => Invoice::whereYear('created_at', $year)->sum('total_amount'),
            'paid_value' => Invoice::whereYear('created_at', $year)->sum('paid_amount'),
            'vendor_count' => Vendor::count(),
            'approved_vendor_count' => Vendor::where('is_approved', true)->count(),
            'avg_award_ratio' => $this->awardRatio($year),
            'avg_evaluation_days' => $this->averageDays('tenders', $year),
            'pr_to_po_days' => $this->averageDays('purchase_requisitions', $year),
        ]);
    }

    // realisasi anggaran per sumber & per divisi
    public function budget(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', now()->year);

        $sources = BudgetSource::where('year', $year)->with('division')->get()->map(function ($source) {
            $source->remaining = (float) $source->total_amount - (float) $source->used_amount;
            $source->usage_pct = $source->total_amount > 0
                ? round($source->used_amount / $source->total_amount * 100, 2)
                : 0;

            return $source;
        });

        $byDivision = DB::table('procurement_plans')
            ->where('year', $year)
            ->join('divisions', 'divisions.id', '=', 'procurement_plans.division_id')
            ->selectRaw('divisions.name as division, sum(estimated_amount) as planned, sum(realized_amount) as realized')
            ->groupBy('divisions.name')
            ->get();

        return response()->json([
            'sources' => $sources,
            'by_division' => $byDivision,
            'total_planned' => $sources->sum('total_amount'),
            'total_used' => $sources->sum('used_amount'),
        ]);
    }

    public function requisitions(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            PurchaseRequisition::with(['division', 'requester'])
                ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            ['number' => 'Nomor', 'title' => 'Keperluan', 'division.name' => 'Divisi',
                'requester.name' => 'Pengaju', 'priority' => 'Prioritas',
                'estimated_total' => 'Estimasi', 'status' => 'Status', 'created_at' => 'Tanggal'],
            'purchase_requisitions'
        ));
    }

    public function purchaseOrders(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            PurchaseOrder::with(['vendor', 'division'])
                ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            ['number' => 'Nomor', 'subject' => 'Uraian', 'vendor.company_name' => 'Vendor',
                'division.name' => 'Divisi', 'grand_total' => 'Nilai', 'status' => 'Status',
                'issue_date' => 'Tanggal', 'delivery_date' => 'Kirim'],
            'purchase_orders'
        ));
    }

    public function tenders(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            Tender::with(['division', 'awardedVendor'])
                ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            ['number' => 'Nomor', 'title' => 'Paket Tender', 'tender_type' => 'Jenis',
                'division.name' => 'Divisi', 'estimated_budget' => 'Anggaran',
                'awardedVendor.company_name' => 'Pemenang', 'awarded_amount' => 'Nilai',
                'status' => 'Status', 'bid_close_at' => 'Batas Penawaran'],
            'tenders'
        ));
    }

    public function contracts(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            Contract::with(['vendor', 'division'])
                ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            ['number' => 'Nomor', 'title' => 'Judul', 'vendor.company_name' => 'Vendor',
                'division.name' => 'Divisi', 'value' => 'Nilai', 'start_date' => 'Mulai',
                'end_date' => 'Selesai', 'status' => 'Status', 'progress' => 'Progres'],
            'contracts'
        ));
    }

    public function invoices(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            Invoice::with(['vendor', 'po'])
                ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->get(),
            ['number' => 'Nomor', 'vendor_invoice_no' => 'No. Vendor',
                'vendor.company_name' => 'Vendor', 'po.number' => 'PO',
                'total_amount' => 'Total', 'paid_amount' => 'Dibayar',
                'due_date' => 'Jatuh Tempo', 'status' => 'Status'],
            'invoices'
        ));
    }

    public function vendors(Request $request): JsonResponse
    {
        return response()->json($this->collection(
            Vendor::with('documents')
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('blacklisted'), fn ($q) => $q->where('is_blacklisted', $request->boolean('blacklisted')))
                ->orderByDesc('score')->get(),
            ['code' => 'Kode', 'company_name' => 'Vendor', 'classification' => 'Klasifikasi',
                'business_field' => 'Bidang Usaha', 'status' => 'Status', 'score' => 'Skor',
                'is_blacklisted' => 'Blacklist'],
            'vendors'
        ));
    }

    // efisiensi pengadaan: selisih harga rencana vs realisasi
    public function efficiency(Request $request): JsonResponse
    {
        $year = (int) $request->input('year', now()->year);

        $rows = PurchaseOrder::with('items')
            ->whereYear('created_at', $year)
            ->get()
            ->map(function ($po) {
                $estimated = $po->pr?->estimated_total ?? $po->items->sum(fn ($i) => $i->quantity * $i->unit_price);
                $actual = (float) $po->grand_total;
                $diff = $estimated - $actual;

                return [
                    'number' => $po->number,
                    'subject' => $po->subject,
                    'estimated' => $estimated,
                    'actual' => $actual,
                    'saving' => $diff,
                    'saving_pct' => $estimated > 0 ? round($diff / $estimated * 100, 2) : 0,
                ];
            });

        return response()->json([
            'rows' => $rows,
            'total_estimated' => $rows->sum('estimated'),
            'total_actual' => $rows->sum('actual'),
            'total_saving' => $rows->sum('saving'),
            'avg_saving_pct' => $rows->count() ? round($rows->avg('saving_pct'), 2) : 0,
        ]);
    }

    public function vendorPerformance(Request $request): JsonResponse
    {
        $vendors = Vendor::where('is_approved', true)
            ->withCount(['purchaseOrders', 'contracts'])
            ->withSum('purchaseOrders as po_total', 'grand_total')
            ->orderByDesc('score')
            ->get();

        return response()->json($vendors->map(fn ($vendor) => [
            'id' => $vendor->id,
            'company_name' => $vendor->company_name,
            'classification' => $vendor->classification,
            'score' => (float) $vendor->score,
            'po_count' => $vendor->purchase_orders_count,
            'contract_count' => $vendor->contracts_count,
            'po_total' => (float) $vendor->po_total,
        ]));
    }

    // ekspor laporan ke Excel / PDF, parameter: ?type=...&format=xlsx|csv|pdf
    public function export(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:requisitions,purchase-orders,tenders,contracts,invoices,vendors,summary,budget'],
            'format' => ['nullable', 'in:xlsx,csv,pdf'],
        ]);

        $format = $data['format'] ?? 'xlsx';
        $type = $data['type'];

        $titles = [
            'requisitions' => 'Laporan Purchase Requisition',
            'purchase-orders' => 'Laporan Purchase Order',
            'tenders' => 'Laporan Tender',
            'contracts' => 'Laporan Kontrak',
            'invoices' => 'Laporan Invoice',
            'vendors' => 'Laporan Vendor',
            'summary' => 'Laporan Ringkasan Pengadaan',
            'budget' => 'Laporan Realisasi Anggaran',
        ];

        [$rows, $headers] = $this->exportData($request, $type);

        Audit::log('exported', null, "Ekspor {$type} ({$format})");

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.report', [
                'title' => $titles[$type],
                'headers' => $headers,
                'rows' => $rows,
                'generatedAt' => now()->format('d/m/Y H:i'),
            ]);

            return $pdf->download("laporan-{$type}-".now()->format('Ymd').'.pdf');
        }

        $filename = 'laporan-'.$type.'-'.now()->format('Ymd').'.csv';

        $callback = function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM untuk Excel
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array{0: Collection, 1: array} */
    protected function collection($models, array $columns, string $type): array
    {
        return [$this->formatRows($models, $columns), array_values($columns)];
    }

    protected function formatRows(iterable $models, array $columns): Collection
    {
        return collect($models)->map(function ($model) use ($columns) {
            $row = [];

            foreach ($columns as $key => $label) {
                $value = $model;

                foreach (explode('.', $key) as $segment) {
                    $value = is_array($value) ? ($value[$segment] ?? null) : ($value->{$segment} ?? null);
                }

                $row[$label] = is_bool($value) ? ($value ? 'Ya' : 'Tidak') : $value;
            }

            return $row;
        });
    }

    /** @return array{0: Collection, 1: array} */
    protected function exportData(Request $request, string $type): array
    {
        return match ($type) {
            'requisitions' => $this->collection(
                PurchaseRequisition::with(['division', 'requester'])
                    ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                    ->get(),
                ['number' => 'Nomor', 'title' => 'Keperluan', 'division.name' => 'Divisi',
                    'requester.name' => 'Pengaju', 'priority' => 'Prioritas',
                    'estimated_total' => 'Estimasi', 'status' => 'Status', 'created_at' => 'Tanggal'],
                $type
            ),
            'purchase-orders' => $this->collection(
                PurchaseOrder::with(['vendor', 'division'])
                    ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                    ->get(),
                ['number' => 'Nomor', 'subject' => 'Uraian', 'vendor.company_name' => 'Vendor',
                    'division.name' => 'Divisi', 'grand_total' => 'Nilai', 'status' => 'Status',
                    'issue_date' => 'Tanggal'],
                $type
            ),
            'tenders' => $this->collection(
                Tender::with(['division', 'awardedVendor'])
                    ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                    ->get(),
                ['number' => 'Nomor', 'title' => 'Paket', 'division.name' => 'Divisi',
                    'estimated_budget' => 'Anggaran', 'awardedVendor.company_name' => 'Pemenang',
                    'awarded_amount' => 'Nilai', 'status' => 'Status'],
                $type
            ),
            'contracts' => $this->collection(
                Contract::with(['vendor', 'division'])
                    ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                    ->get(),
                ['number' => 'Nomor', 'title' => 'Judul', 'vendor.company_name' => 'Vendor',
                    'value' => 'Nilai', 'start_date' => 'Mulai', 'end_date' => 'Selesai', 'status' => 'Status'],
                $type
            ),
            'invoices' => $this->collection(
                Invoice::with(['vendor', 'po'])
                    ->when($request->filled('year'), fn ($q) => $q->whereYear('created_at', $request->integer('year')))
                    ->get(),
                ['number' => 'Nomor', 'vendor_invoice_no' => 'No. Vendor', 'vendor.company_name' => 'Vendor',
                    'total_amount' => 'Total', 'paid_amount' => 'Dibayar', 'due_date' => 'Jatuh Tempo',
                    'status' => 'Status'],
                $type
            ),
            'vendors' => $this->collection(
                Vendor::all(),
                ['code' => 'Kode', 'company_name' => 'Vendor', 'classification' => 'Klasifikasi',
                    'business_field' => 'Bidang', 'status' => 'Status', 'score' => 'Skor'],
                $type
            ),
            default => $this->collection(
                ProcurementPlan::with(['division', 'category'])->whereYear('created_at', $request->input('year', now()->year))->get(),
                ['code' => 'Kode', 'title' => 'Program', 'division.name' => 'Divisi',
                    'estimated_amount' => 'Rencana', 'realized_amount' => 'Realisasi', 'status' => 'Status'],
                $type
            ),
        };
    }

    protected function awardRatio(int $year): float
    {
        $budget = (float) Tender::whereYear('created_at', $year)->sum('estimated_budget');
        $awarded = (float) Tender::whereYear('created_at', $year)->whereNotNull('awarded_amount')->sum('awarded_amount');

        return $budget > 0 ? round($awarded / $budget * 100, 2) : 0;
    }

    protected function averageDays(string $table, int $year): float
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn($table, 'approved_at')) {
            return 0;
        }

        $days = DB::table($table)
            ->whereYear('created_at', $year)
            ->whereNotNull('approved_at')
            ->selectRaw('avg(datediff(approved_at, created_at)) as days')
            ->value('days');

        return $days !== null ? round((float) $days, 1) : 0;
    }
}
