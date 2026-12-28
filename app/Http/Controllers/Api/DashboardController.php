<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PerformanceAssessment;
use App\Models\ProcurementPlan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Rfq;
use App\Models\Tender;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $year = (int) $request->input('year', now()->year);

        $plans = ProcurementPlan::where('year', $year);

        $totalProcurement = (clone $plans)->sum('estimated_amount');
        $realized = (clone $plans)->sum('realized_amount');

        $pendingApprovals = $user->pendingApprovals()->count();

        $statusCounts = fn ($model) => (clone $model)->whereYear('created_at', $year)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // grafik bulanan: nilai PR & PO per bulan
        $monthly = DB::table('purchase_orders')
            ->whereYear('created_at', $year)
            ->whereNull('deleted_at')
            ->selectRaw('month(created_at) as m, sum(grand_total) as total, count(*) as count')
            ->groupBy('m')
            ->orderBy('m')
            ->pluck('total', 'm');

        $monthlyPr = DB::table('purchase_requisitions')
            ->whereYear('created_at', $year)
            ->whereNull('deleted_at')
            ->selectRaw('month(created_at) as m, sum(estimated_total) as total, count(*) as count')
            ->groupBy('m')
            ->orderBy('m')
            ->pluck('total', 'm');

        return response()->json([
            'summary' => [
                'total_procurement' => (float) $totalProcurement,
                'realized_budget' => (float) $realized,
                'budget_remaining' => (float) $totalProcurement - (float) $realized,
                'budget_usage_pct' => $totalProcurement > 0 ? round($realized / $totalProcurement * 100, 2) : 0,
                'pending_approvals' => $pendingApprovals,
                'active_tenders' => Tender::whereIn('status', ['published', 'registration', 'aanwijzing', 'bidding', 'opening', 'evaluation'])->count(),
                'open_rfqs' => Rfq::whereIn('status', ['published', 'closed', 'under_evaluation'])->count(),
                'purchase_orders' => PurchaseOrder::whereYear('created_at', $year)->count(),
                'po_value' => (float) PurchaseOrder::whereYear('created_at', $year)->sum('grand_total'),
                'active_contracts' => Contract::where('status', 'active')->count(),
                'expiring_contracts' => Contract::where('status', 'active')
                    ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                    ->count(),
                'total_vendors' => Vendor::count(),
                'approved_vendors' => Vendor::where('is_approved', true)->where('is_blacklisted', false)->count(),
                'blacklisted_vendors' => Vendor::where('is_blacklisted', true)->count(),
                'pending_vendors' => Vendor::whereIn('status', ['registered', 'pending_verification'])->count(),
                'pending_requisitions' => PurchaseRequisition::whereIn('status', ['draft', 'pending_approval'])->count(),
                'pending_invoices' => Invoice::whereIn('status', ['submitted', 'document_check', 'matched', 'approved'])->count(),
                'invoice_value' => (float) Invoice::whereYear('created_at', $year)->sum('total_amount'),
                'paid_value' => (float) Invoice::whereYear('created_at', $year)->sum('paid_amount'),
                'overdue_invoices' => Invoice::where('due_date', '<', now()->toDateString())
                    ->whereNotIn('status', ['paid', 'cancelled', 'partially_paid'])
                    ->count(),
                'active_users' => User::where('is_active', true)->count(),
                'avg_vendor_score' => round((float) Vendor::avg('score'), 2),
            ],
            'status' => [
                'requisition' => $statusCounts(PurchaseRequisition::query()),
                'rfq' => $statusCounts(Rfq::query()),
                'tender' => $statusCounts(Tender::query()),
                'purchase_order' => $statusCounts(PurchaseOrder::query()),
                'invoice' => $statusCounts(Invoice::query()),
                'contract' => $statusCounts(Contract::query()),
            ],
            'chart' => [
                'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                'po' => collect(range(1, 12))->map(fn ($m) => (float) ($monthly[$m] ?? 0)),
                'pr' => collect(range(1, 12))->map(fn ($m) => (float) ($monthlyPr[$m] ?? 0)),
            ],
            'top_vendors' => Vendor::where('is_approved', true)->orderByDesc('score')->limit(5)
                ->get(['id', 'company_name', 'score', 'classification']),
            'recent_activities' => ActivityLog::with('user')->latest('created_at')->limit(10)->get(),
            'contracts_expiring' => Contract::where('status', 'active')
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->with('vendor')->orderBy('end_date')->limit(5)->get(),
            'performance_summary' => PerformanceAssessment::selectRaw('grade, count(*) as total')->groupBy('grade')->pluck('total', 'grade'),
            'plans' => (clone $plans)->orderByDesc('estimated_amount')->limit(5)
                ->get(['id', 'code', 'title', 'estimated_amount', 'realized_amount', 'status']),
        ]);
    }
}
