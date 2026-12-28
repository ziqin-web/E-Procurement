<?php

namespace App\Http\Controllers\Api;

use App\Models\Vendor;
use App\Models\VendorDocument;
use App\Services\DocumentUploader;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VendorController extends ApiController
{
    protected string $modelClass = Vendor::class;

    protected array $fillable = [
        'company_name', 'npwp', 'business_license_no', 'business_type', 'business_field',
        'classification', 'address', 'city', 'province', 'postal_code', 'phone', 'fax', 'email',
        'website', 'pic_name', 'pic_phone', 'pic_email', 'bank_name', 'bank_account_no',
        'bank_account_name', 'status',
    ];

    protected array $searchable = ['code', 'company_name', 'npwp', 'business_field', 'classification'];

    protected string $label = 'vendor';

    protected array $with = ['documents'];

    protected function rules(?int $id = null): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:30', 'unique:vendors,npwp'.($id ? ",{$id}" : '')],
            'business_license_no' => ['nullable', 'string', 'max:50'],
            'business_type' => ['nullable', 'in:individual,pt,cv,commanditaire,cooperative,other'],
            'business_field' => ['nullable', 'string', 'max:255'],
            'classification' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:60'],
            'province' => ['nullable', 'string', 'max:60'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'fax' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'string', 'max:255'],
            'pic_name' => ['nullable', 'string', 'max:255'],
            'pic_phone' => ['nullable', 'string', 'max:30'],
            'pic_email' => ['nullable', 'email', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'string', 'max:40'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:registered,pending_verification,approved,rejected,inactive'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());

        $data['code'] = 'VND-'.str_pad((string) (Vendor::max('id') + 1), 4, '0', STR_PAD_LEFT);
        $data['status'] = 'pending_verification';
        $data['created_by'] = $request->user()->id;

        $vendor = Vendor::create($this->filterFillable($data));
        Audit::log('created', $vendor, 'Vendor baru mendaftar');

        return response()->json($vendor->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $vendor = Vendor::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $vendor->update($this->filterFillable($data));
        Audit::log('updated', $vendor);

        return response()->json($vendor->fresh($this->with));
    }

    // verifikasi vendor; yang approved masuk AVL
    public function verify(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $vendor = Vendor::findOrFail($id);

        $vendor->update([
            'status' => $data['status'],
            'is_approved' => $data['status'] === 'approved',
            'rejection_reason' => $data['status'] === 'rejected' ? ($data['notes'] ?? null) : null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        Audit::log('verified', $vendor, 'Vendor diverifikasi: '.$data['status']);

        return response()->json($vendor->fresh($this->with));
    }

    public function blacklist(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'is_blacklisted' => ['required', 'boolean'],
            'reason' => ['required_if:is_blacklisted,true', 'nullable', 'string', 'max:1000'],
        ]);

        $vendor = Vendor::findOrFail($id);

        $vendor->update([
            'is_blacklisted' => $data['is_blacklisted'],
            'blacklist_reason' => $data['is_blacklisted'] ? $data['reason'] : null,
            'blacklisted_at' => $data['is_blacklisted'] ? now() : null,
        ]);

        Audit::log($data['is_blacklisted'] ? 'blacklisted' : 'unblacklisted', $vendor, $data['reason'] ?? null);

        return response()->json($vendor->fresh($this->with));
    }

    // daftar vendor approved (AVL)
    public function avl(Request $request): JsonResponse
    {
        $query = Vendor::where('is_approved', true)
            ->where('is_blacklisted', false)
            ->where('status', 'approved')
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = $request->string('q');
                $q->where(fn ($x) => $x->where('company_name', 'like', "%{$search}%")
                    ->orWhere('classification', 'like', "%{$search}%"));
            })
            ->when($request->filled('classification'), fn ($q) => $q->where('classification', $request->string('classification')));

        return response()->json($query->orderBy('company_name')->get());
    }

    // dokumen legalitas yang mau habis (default 30 hari ke depan) + yang sudah lewat
    public function expiringDocuments(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);

        $documents = VendorDocument::with('vendor')
            ->whereNotNull('valid_until')
            ->whereBetween('valid_until', [now()->toDateString(), now()->addDays($days)->toDateString()])
            ->orderBy('valid_until')
            ->get();

        $expired = VendorDocument::with('vendor')
            ->whereNotNull('valid_until')
            ->where('valid_until', '<', now()->toDateString())
            ->where('status', '!=', 'expired')
            ->get();

        return response()->json([
            'expiring' => $documents,
            'expired' => $expired,
            'days' => $days,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $vendor = Vendor::findOrFail($id);

        if ($vendor->purchaseOrders()->exists() || $vendor->contracts()->exists()) {
            return response()->json(['message' => 'Vendor memiliki transaksi dan tidak bisa dihapus.'], 422);
        }

        return parent::destroy($id);
    }

    // dokumen legalitas vendor

    public function documents(int $vendorId): JsonResponse
    {
        return response()->json(VendorDocument::where('vendor_id', $vendorId)->orderBy('doc_type')->get());
    }

    public function uploadDocument(Request $request, int $vendorId): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'doc_type' => ['required', 'string', 'max:50'],
            'doc_number' => ['nullable', 'string', 'max:100'],
            'issued_at' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
        ]);

        $vendor = Vendor::findOrFail($vendorId);
        $path = DocumentUploader::upload($request->file('file'), 'vendors/'.$vendor->id);

        $doc = VendorDocument::create([
            'vendor_id' => $vendor->id,
            'doc_type' => $data['doc_type'],
            'doc_number' => $data['doc_number'] ?? null,
            'issued_at' => $data['issued_at'] ?? null,
            'valid_until' => $data['valid_until'] ?? null,
            'file_path' => $path,
            'status' => 'pending',
        ]);

        Audit::log('document_uploaded', $vendor, 'Legalitas vendor: '.$doc->doc_type);

        return response()->json($doc, 201);
    }

    public function verifyDocument(Request $request, int $vendorId, int $documentId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $doc = VendorDocument::where('vendor_id', $vendorId)->findOrFail($documentId);

        DB::transaction(function () use ($doc, $data, $request) {
            $doc->update([
                'status' => $data['status'],
                'notes' => $data['notes'] ?? $doc->notes,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            // semua dokumen verified → vendor layak disetujui
            $vendor = $doc->vendor;

            if ($data['status'] === 'verified'
                && $vendor->documents()->where('status', '!=', 'verified')->doesntExist()
                && $vendor->status === 'pending_verification') {
                $vendor->update(['status' => 'approved', 'is_approved' => true, 'verified_by' => $request->user()->id, 'verified_at' => now()]);
            }
        });

        Audit::log('document_'.$data['status'], $doc->vendor, 'Dokumen '.$doc->doc_type.' '.$data['status']);

        return response()->json($doc->fresh());
    }

    public function deleteDocument(int $vendorId, int $documentId): JsonResponse
    {
        $doc = VendorDocument::where('vendor_id', $vendorId)->findOrFail($documentId);
        DocumentUploader::delete($doc->file_path);
        $doc->delete();

        return response()->json(['deleted' => true]);
    }

    public function transactions(int $id): JsonResponse
    {
        $vendor = Vendor::findOrFail($id);

        return response()->json([
            'purchase_orders' => $vendor->purchaseOrders()->latest()->limit(20)->get(),
            'contracts' => $vendor->contracts()->latest()->limit(20)->get(),
            'invoices' => $vendor->invoices()->latest()->limit(20)->get(),
            'assessments' => $vendor->performanceAssessments()->latest()->limit(10)->get(),
        ]);
    }
}
