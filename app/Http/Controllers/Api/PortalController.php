<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\Tender;
use App\Models\User;
use App\Models\Vendor;
use App\Services\DocumentUploader;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Vendor Portal — registrasi mandiri, profil, peluang pengadaan,
 * penawaran, PO/kontrak, invoice & notifikasi.
 */
class PortalController extends Controller
{
    // registrasi vendor mandiri, endpoint publik
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'npwp' => ['nullable', 'string', 'max:30', 'unique:vendors,npwp'],
            'business_field' => ['nullable', 'string', 'max:255'],
            'classification' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:60'],
            'pic_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $vendor = DB::transaction(function () use ($data, $request) {
            $vendor = Vendor::create([
                'code' => 'VND-'.str_pad((string) (Vendor::max('id') + 1), 4, '0', STR_PAD_LEFT),
                'company_name' => $data['company_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'npwp' => $data['npwp'] ?? null,
                'business_field' => $data['business_field'] ?? null,
                'classification' => $data['classification'] ?? null,
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'pic_name' => $data['pic_name'],
                'pic_email' => $data['email'],
                'pic_phone' => $data['phone'] ?? null,
                'status' => 'pending_verification',
            ]);

            $user = User::create([
                'name' => $data['pic_name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'vendor_id' => $vendor->id,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
            ]);

            $user->assignRole('vendor');

            return $vendor;
        });

        Audit::log('registered', $vendor, 'Vendor baru mendaftar: '.$vendor->company_name);

        return response()->json([
            'message' => 'Registrasi berhasil. Menunggu verifikasi dokumen oleh administrator.',
            'vendor' => $vendor,
        ], 201);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(['message' => 'Bukan akun vendor.'], 403);
        }

        $vendor = Vendor::with('documents')->findOrFail($user->vendor_id);

        return response()->json([
            'vendor' => $vendor,
            'user' => $user->only(['id', 'name', 'email', 'phone', 'position']),
            'documents' => $vendor->documents,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(['message' => 'Bukan akun vendor.'], 403);
        }

        $data = $request->validate([
            'company_name' => ['sometimes', 'string', 'max:255'],
            'npwp' => ['sometimes', 'string', 'max:30'],
            'business_field' => ['sometimes', 'string', 'max:255'],
            'classification' => ['sometimes', 'string', 'max:100'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string', 'max:60'],
            'province' => ['sometimes', 'string', 'max:60'],
            'postal_code' => ['sometimes', 'string', 'max:10'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'website' => ['sometimes', 'string', 'max:255'],
            'pic_name' => ['sometimes', 'string', 'max:255'],
            'pic_phone' => ['sometimes', 'string', 'max:30'],
            'bank_name' => ['sometimes', 'string', 'max:100'],
            'bank_account_no' => ['sometimes', 'string', 'max:40'],
            'bank_account_name' => ['sometimes', 'string', 'max:255'],
            'user_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $vendor = Vendor::findOrFail($user->vendor_id);
        $userData = [];

        if (isset($data['user_name'])) {
            $userData['name'] = $data['user_name'];
            unset($data['user_name']);
        }

        $vendor->update($data);

        if ($userData) {
            $user->update($userData);
        }

        Audit::log('updated', $vendor, 'Profil vendor diperbarui');

        return response()->json($vendor->fresh());
    }

    public function uploadDocument(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'doc_type' => ['required', 'string', 'max:50'],
            'doc_number' => ['nullable', 'string', 'max:100'],
            'valid_until' => ['nullable', 'date'],
        ]);

        $vendor = Vendor::findOrFail($user->vendor_id);

        $doc = $vendor->documents()->create([
            'doc_type' => $data['doc_type'],
            'doc_number' => $data['doc_number'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'file_path' => DocumentUploader::upload($request->file('file'), 'vendors/'.$vendor->id),
            'status' => 'pending',
        ]);

        if ($vendor->status === 'registered') {
            $vendor->update(['status' => 'pending_verification']);
        }

        Audit::log('document_uploaded', $vendor, 'Legalitas diunggah: '.$doc->doc_type);

        return response()->json($doc, 201);
    }

    // RFQ & tender yang masih terbuka
    public function opportunities(Request $request): JsonResponse
    {
        $rfqs = Rfq::with(['division', 'items', 'invitations'])
            ->where('status', 'published')
            ->where('close_at', '>', now())
            ->latest('publish_at')
            ->get()
            ->map(function ($rfq) use ($request) {
                $invited = $rfq->invitations->contains('vendor_id', $request->user()->vendor_id);
                $rfq->invited = $invited;
                $rfq->makeHidden('invitations');

                return $rfq;
            });

        $tenders = Tender::with(['division', 'items'])
            ->whereIn('status', ['published', 'registration', 'aanwijzing', 'bidding'])
            ->latest('publish_at')
            ->get()
            ->map(function ($tender) use ($request) {
                $tender->registered = $tender->participants->contains('vendor_id', $request->user()->vendor_id);

                return $tender;
            });

        return response()->json([
            'rfqs' => $rfqs,
            'tenders' => $tenders,
        ]);
    }

    public function rfqDetail(Request $request, int $id): JsonResponse
    {
        $rfq = Rfq::with(['division', 'items', 'invitations', 'clarifications'])->findOrFail($id);
        $myQuotation = $rfq->quotations()
            ->with('items')
            ->where('vendor_id', $request->user()->vendor_id)
            ->first();

        return response()->json([
            'rfq' => $rfq,
            'invited' => $rfq->invitations->contains('vendor_id', $request->user()->vendor_id),
            'my_quotation' => $myQuotation,
            'can_submit' => $rfq->status === 'published'
                && $rfq->close_at
                && $rfq->close_at->isFuture()
                && $rfq->invitations->contains('vendor_id', $request->user()->vendor_id),
        ]);
    }

    public function tenderDetail(Request $request, int $id): JsonResponse
    {
        $tender = Tender::with(['division', 'items', 'documents', 'participants', 'events'])->findOrFail($id);
        $mySubmission = $tender->submissions()
            ->where('vendor_id', $request->user()->vendor_id)
            ->first();
        $myParticipant = $tender->participants->firstWhere('vendor_id', $request->user()->vendor_id);

        // penawaran sendiri selalu terlihat oleh pemiliknya
        if ($mySubmission && ! $mySubmission->is_locked) {
            $mySubmission->makeVisible(['bid_amount', 'technical_doc_path', 'commercial_doc_path']);
        }

        return response()->json([
            'tender' => $tender,
            'registered' => $tender->participants->contains('vendor_id', $request->user()->vendor_id),
            'my_submission' => $mySubmission,
            'bidding_closed' => $tender->biddingClosed(),
            'can_register' => $tender->tender_type === 'open'
                && in_array($tender->status, ['published', 'registration'], true)
                && (! $tender->registration_close_at || $tender->registration_close_at->isFuture()),
            'can_submit_bid' => ! $tender->biddingClosed()
                && $myParticipant !== null
                && $myParticipant->status !== 'disqualified'
                && ! in_array($tender->status, ['awarded', 'cancelled'], true),
        ]);
    }

    public function purchaseOrders(Request $request): JsonResponse
    {
        return response()->json(
            PurchaseOrder::with('items')
                ->where('vendor_id', $request->user()->vendor_id)
                ->latest()->paginate(15)
        );
    }

    public function contracts(Request $request): JsonResponse
    {
        return response()->json(
            Contract::with(['milestones', 'addenda'])
                ->where('vendor_id', $request->user()->vendor_id)
                ->latest()->paginate(15)
        );
    }

    public function invoices(Request $request): JsonResponse
    {
        return response()->json(
            Invoice::with(['po', 'payments'])
                ->where('vendor_id', $request->user()->vendor_id)
                ->latest()->paginate(15)
        );
    }

    public function submitInvoice(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'vendor_invoice_no' => ['required', 'string', 'max:50'],
            'po_id' => ['nullable', 'exists:purchase_orders,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'title' => ['required', 'string', 'max:255'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $invoice = Invoice::create(array_merge($data, [
            'number' => \App\Support\NumberGenerator::next('INV'),
            'vendor_id' => $user->vendor_id,
            'tax_rate' => 11,
            'tax_amount' => round($data['subtotal'] * 0.11, 2),
            'submitted_by' => $user->id,
            'status' => 'submitted',
        ]));

        Audit::log('created', $invoice, 'Invoice diajukan vendor');

        return response()->json($invoice, 201);
    }
}
