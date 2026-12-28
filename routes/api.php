<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BudgetSourceController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DivisionController;
use App\Http\Controllers\Api\EvaluationController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PerformanceController;
use App\Http\Controllers\Api\PlanningController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\PurchaseOrderController;
use App\Http\Controllers\Api\ReceiptController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RequisitionController;
use App\Http\Controllers\Api\RfqController;
use App\Http\Controllers\Api\TenderController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VendorController;
use Illuminate\Support\Facades\Route;

// autentikasi & registrasi vendor (publik)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [PortalController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Notifikasi aplikasi
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    // 01. Dashboard
    Route::get('/dashboard', DashboardController::class);

    // Master data (System Administration)
    Route::apiResource('divisions', DivisionController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('items', ItemController::class);
    Route::apiResource('budget-sources', BudgetSourceController::class);

    // User management
    Route::apiResource('users', UserController::class);
    Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);
    Route::post('/users/{id}/revoke-tokens', [AuthController::class, 'revokeOthers']);

    // 02. Procurement Planning
    Route::get('/plans/monitoring', [PlanningController::class, 'monitoring']);
    Route::apiResource('plans', PlanningController::class);

    // 03. Purchase Requisition
    Route::apiResource('requisitions', RequisitionController::class);
    Route::post('/requisitions/{id}/submit', [RequisitionController::class, 'submit']);
    Route::post('/requisitions/{id}/documents', [RequisitionController::class, 'uploadDocument']);
    Route::delete('/requisitions/{id}/documents/{documentId}', [RequisitionController::class, 'deleteDocument']);

    // 04. Approval Management
    Route::get('/approvals', [ApprovalController::class, 'index']);
    Route::get('/approvals/{id}', [ApprovalController::class, 'show']);
    Route::post('/approvals/{id}/decide', [ApprovalController::class, 'decide']);
    Route::get('/workflows', [ApprovalController::class, 'workflows']);
    Route::post('/workflows/{id?}', [ApprovalController::class, 'saveWorkflow']);
    Route::delete('/workflows/{id}', [ApprovalController::class, 'deleteWorkflow']);
    Route::get('/delegations', [ApprovalController::class, 'delegations']);
    Route::post('/delegations/{id?}', [ApprovalController::class, 'saveDelegation']);
    Route::delete('/delegations/{id}', [ApprovalController::class, 'deleteDelegation']);

    // 05. Vendor Management
    Route::get('/vendors/avl', [VendorController::class, 'avl']);
    Route::get('/vendors/expiring-documents', [VendorController::class, 'expiringDocuments']);
    Route::apiResource('vendors', VendorController::class);
    Route::post('/vendors/{id}/verify', [VendorController::class, 'verify']);
    Route::post('/vendors/{id}/blacklist', [VendorController::class, 'blacklist']);
    Route::get('/vendors/{id}/transactions', [VendorController::class, 'transactions']);
    Route::get('/vendors/{id}/documents', [VendorController::class, 'documents']);
    Route::post('/vendors/{id}/documents', [VendorController::class, 'uploadDocument']);
    Route::post('/vendors/{id}/documents/{documentId}/verify', [VendorController::class, 'verifyDocument']);
    Route::delete('/vendors/{id}/documents/{documentId}', [VendorController::class, 'deleteDocument']);

    // 07. E-Sourcing & RFQ
    Route::apiResource('rfqs', RfqController::class);
    Route::post('/rfqs/{id}/publish', [RfqController::class, 'publish']);
    Route::post('/rfqs/{id}/close', [RfqController::class, 'close']);
    Route::post('/rfqs/{id}/cancel', [RfqController::class, 'cancel']);
    Route::post('/rfqs/{id}/vendors', [RfqController::class, 'invite']);
    Route::delete('/rfqs/{id}/vendors/{vendorId}', [RfqController::class, 'uninvite']);
    Route::get('/rfqs/{id}/comparison', [RfqController::class, 'comparison']);
    Route::post('/rfqs/{id}/award', [RfqController::class, 'award']);
    Route::get('/rfqs/{id}/clarifications', [RfqController::class, 'clarifications']);
    Route::post('/rfqs/{id}/clarifications', [RfqController::class, 'ask']);
    Route::post('/rfqs/{id}/clarifications/{clarificationId}/answer', [RfqController::class, 'answer']);
    Route::get('/rfqs/{id}/my-quotation', [RfqController::class, 'myQuotation']);
    Route::post('/rfqs/{id}/quotations', [RfqController::class, 'submitQuotation']);

    // 08. E-Tendering
    Route::apiResource('tenders', TenderController::class);
    Route::post('/tenders/{id}/publish', [TenderController::class, 'publish']);
    Route::post('/tenders/{id}/cancel', [TenderController::class, 'cancel']);
    Route::post('/tenders/{id}/register', [TenderController::class, 'register']);
    Route::post('/tenders/{id}/invite', [TenderController::class, 'invite']);
    Route::post('/tenders/{id}/participants/{vendorId}/review', [TenderController::class, 'reviewParticipant']);
    Route::post('/tenders/{id}/bids', [TenderController::class, 'submitBid']);
    Route::post('/tenders/{id}/open-bids', [TenderController::class, 'openBids']);
    Route::get('/tenders/{id}/participants', [TenderController::class, 'participants']);
    Route::get('/tenders/{id}/events', [TenderController::class, 'events']);
    Route::post('/tenders/{id}/events', [TenderController::class, 'addEvent']);
    Route::post('/tenders/{id}/documents', [TenderController::class, 'uploadDocument']);
    Route::post('/tenders/{id}/award', [TenderController::class, 'award']);

    // 09. Bid Evaluation
    Route::apiResource('evaluations', EvaluationController::class);
    Route::get('/evaluations/{id}/participants', [EvaluationController::class, 'participants']);
    Route::post('/evaluations/{id}/criteria', [EvaluationController::class, 'saveCriteria']);
    Route::post('/evaluations/{id}/scores', [EvaluationController::class, 'saveScores']);
    Route::post('/evaluations/{id}/recalculate', [EvaluationController::class, 'recalculate']);
    Route::post('/evaluations/{id}/recommend', [EvaluationController::class, 'recommend']);
    Route::post('/evaluations/{id}/approve', [EvaluationController::class, 'approve']);
    Route::post('/evaluations/{id}/document', [EvaluationController::class, 'uploadDocument']);

    // 10. Purchase Order
    Route::post('/purchase-orders/convert', [PurchaseOrderController::class, 'convert']);
    Route::apiResource('purchase-orders', PurchaseOrderController::class);
    Route::post('/purchase-orders/{id}/submit', [PurchaseOrderController::class, 'submit']);
    Route::post('/purchase-orders/{id}/send', [PurchaseOrderController::class, 'send']);
    Route::post('/purchase-orders/{id}/revise', [PurchaseOrderController::class, 'revise']);
    Route::post('/purchase-orders/{id}/cancel', [PurchaseOrderController::class, 'cancel']);
    Route::get('/purchase-orders/{id}/pdf', [PurchaseOrderController::class, 'pdf']);

    // 11. Contract Management
    Route::get('/contracts/expiring', [ContractController::class, 'expiring']);
    Route::apiResource('contracts', ContractController::class);
    Route::post('/contracts/{id}/status', [ContractController::class, 'changeStatus']);
    Route::post('/contracts/{id}/documents', [ContractController::class, 'uploadDocument']);
    Route::get('/contracts/{id}/addenda', [ContractController::class, 'addenda']);
    Route::post('/contracts/{id}/addenda', [ContractController::class, 'addAddendum']);
    Route::post('/contracts/{id}/addenda/{addendumId}/approve', [ContractController::class, 'approveAddendum']);
    Route::get('/contracts/{id}/milestones', [ContractController::class, 'milestones']);
    Route::post('/contracts/{id}/milestones/{milestoneId}', [ContractController::class, 'payMilestone']);
    Route::post('/contracts/{id}/progress', [ContractController::class, 'addProgress']);

    // 12. Goods & Service Receipt
    Route::apiResource('receipts', ReceiptController::class);
    Route::post('/receipts/{id}/submit', [ReceiptController::class, 'submit']);
    Route::post('/receipts/{id}/verify', [ReceiptController::class, 'verify']);
    Route::post('/receipts/{id}/attachments', [ReceiptController::class, 'uploadAttachment']);
    Route::get('/receipts/{id}/discrepancies', [ReceiptController::class, 'discrepancies']);
    Route::post('/receipts/{id}/discrepancies', [ReceiptController::class, 'addDiscrepancy']);
    Route::post('/receipts/{id}/discrepancies/{discrepancyId}/resolve', [ReceiptController::class, 'resolveDiscrepancy']);

    // 13. Invoice Management
    Route::get('/invoices/due', [InvoiceController::class, 'due']);
    Route::apiResource('invoices', InvoiceController::class);
    Route::post('/invoices/{id}/verify', [InvoiceController::class, 'verify']);
    Route::post('/invoices/{id}/approve', [InvoiceController::class, 'approve']);
    Route::post('/invoices/{id}/reject', [InvoiceController::class, 'reject']);
    Route::post('/invoices/{id}/pay', [InvoiceController::class, 'pay']);
    Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf']);

    // 14. Vendor Performance
    Route::get('/performance/scorecard', [PerformanceController::class, 'scorecard']);
    Route::get('/performance/ranking', [PerformanceController::class, 'ranking']);
    Route::get('/performance/weights', [PerformanceController::class, 'weights']);
    Route::post('/performance/weights', [PerformanceController::class, 'saveWeights']);
    Route::apiResource('performance-assessments', PerformanceController::class);
    Route::post('/performance-assessments/{id}/recalculate', [PerformanceController::class, 'recalculate']);
    Route::post('/performance-assessments/{id}/approve', [PerformanceController::class, 'approve']);

    // 15. Reporting & Analytics
    Route::get('/reports/summary', [ReportController::class, 'summary']);
    Route::get('/reports/budget', [ReportController::class, 'budget']);
    Route::get('/reports/requisitions', [ReportController::class, 'requisitions']);
    Route::get('/reports/purchase-orders', [ReportController::class, 'purchaseOrders']);
    Route::get('/reports/tenders', [ReportController::class, 'tenders']);
    Route::get('/reports/contracts', [ReportController::class, 'contracts']);
    Route::get('/reports/invoices', [ReportController::class, 'invoices']);
    Route::get('/reports/vendors', [ReportController::class, 'vendors']);
    Route::get('/reports/efficiency', [ReportController::class, 'efficiency']);
    Route::get('/reports/vendor-performance', [ReportController::class, 'vendorPerformance']);
    Route::get('/reports/export', [ReportController::class, 'export']);

    // 16. System Administration
    Route::get('/admin/settings', [AdminController::class, 'settings']);
    Route::post('/admin/settings', [AdminController::class, 'saveSettings']);
    Route::get('/admin/roles', [AdminController::class, 'roles']);
    Route::post('/admin/roles/{name?}', [AdminController::class, 'saveRole']);
    Route::delete('/admin/roles/{name}', [AdminController::class, 'deleteRole']);
    Route::get('/admin/permissions', [AdminController::class, 'permissions']);
    Route::get('/admin/organization', [AdminController::class, 'organization']);
    Route::get('/admin/templates', [AdminController::class, 'templates']);
    Route::post('/admin/templates/{id?}', [AdminController::class, 'saveTemplate']);
    Route::get('/admin/audit-logs', [AdminController::class, 'auditLogs']);
    Route::get('/admin/activity', [AdminController::class, 'activityFeed']);
    Route::get('/admin/backup', [AdminController::class, 'backupStatus']);
    Route::post('/admin/backup', [AdminController::class, 'backup']);

    // 06. Vendor Portal
    Route::get('/portal/profile', [PortalController::class, 'profile']);
    Route::put('/portal/profile', [PortalController::class, 'updateProfile']);
    Route::post('/portal/documents', [PortalController::class, 'uploadDocument']);
    Route::get('/portal/opportunities', [PortalController::class, 'opportunities']);
    Route::get('/portal/rfqs/{id}', [PortalController::class, 'rfqDetail']);
    Route::get('/portal/tenders/{id}', [PortalController::class, 'tenderDetail']);
    Route::get('/portal/purchase-orders', [PortalController::class, 'purchaseOrders']);
    Route::get('/portal/contracts', [PortalController::class, 'contracts']);
    Route::get('/portal/invoices', [PortalController::class, 'invoices']);
    Route::post('/portal/invoices', [PortalController::class, 'submitInvoice']);
});
