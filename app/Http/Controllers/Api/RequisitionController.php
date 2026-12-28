<?php

namespace App\Http\Controllers\Api;

use App\Models\PrDocument;
use App\Models\PrItem;
use App\Models\PurchaseRequisition;
use App\Services\ApprovalService;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequisitionController extends ApiController
{
    protected string $modelClass = PurchaseRequisition::class;

    protected array $searchable = ['number', 'title', 'description'];

    protected string $label = 'purchase requisition';

    protected array $with = ['division', 'requester', 'plan', 'items', 'documents', 'approval'];

    protected function baseQuery(Request $request)
    {
        $query = PurchaseRequisition::query()->with($this->with);

        // PR internal, vendor gak boleh lihat sama sekali
        if ($request->user()->isVendor()) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    protected function rules(?int $id = null): array
    {
        return [
            'division_id' => ['required', 'exists:divisions,id'],
            'plan_id' => ['nullable', 'exists:procurement_plans,id'],
            'budget_source_id' => ['nullable', 'exists:budget_sources,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'needed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.specification' => ['nullable', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.estimated_price' => ['required', 'numeric', 'min:0'],
            'items.*.item_id' => ['nullable', 'exists:items,id'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'];
        unset($data['items']);

        $pr = DB::transaction(function () use ($data, $items, $request) {
            $data['number'] = NumberGenerator::next('PR');
            $data['requester_id'] = $request->user()->id;
            $data['status'] = 'draft';
            $data['estimated_total'] = collect($items)->sum(fn ($i) => $i['quantity'] * $i['estimated_price']);

            $pr = PurchaseRequisition::create($data);

            foreach ($items as $item) {
                PrItem::create(array_merge($item, ['pr_id' => $pr->id]));
            }

            return $pr;
        });

        Audit::log('created', $pr, 'PR dibuat');

        return response()->json($pr->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pr = PurchaseRequisition::findOrFail($id);

        if (! in_array($pr->status, ['draft', 'revision'], true)) {
            return response()->json(['message' => 'PR sudah diproses dan tidak bisa diubah.'], 422);
        }

        $data = $request->validate($this->rules($id));
        $items = $data['items'];
        unset($data['items']);

        DB::transaction(function () use ($pr, $data, $items) {
            $data['estimated_total'] = collect($items)->sum(fn ($i) => $i['quantity'] * $i['estimated_price']);
            $pr->update($data);
            $pr->items()->delete();

            foreach ($items as $item) {
                PrItem::create(array_merge($item, ['pr_id' => $pr->id]));
            }
        });

        Audit::log('updated', $pr);

        return response()->json($pr->fresh($this->with));
    }

    // ajukan PR ke approval berjenjang
    public function submit(Request $request, int $id, ApprovalService $approval): JsonResponse
    {
        $pr = PurchaseRequisition::findOrFail($id);

        if (! in_array($pr->status, ['draft', 'revision'], true)) {
            return response()->json(['message' => 'Status PR tidak bisa diajukan.'], 422);
        }

        $approvalRecord = $approval->start($pr, 'PR', (float) $pr->estimated_total, $pr->division_id, $pr->number);

        $pr->update([
            'status' => 'pending_approval',
            'approval_id' => $approvalRecord->id,
            'submitted_at' => now(),
        ]);

        Audit::log('submitted', $pr, 'PR diajukan untuk persetujuan');

        return response()->json($pr->fresh($this->with));
    }

    public function destroy(int $id): JsonResponse
    {
        $pr = PurchaseRequisition::findOrFail($id);

        if (! in_array($pr->status, ['draft', 'rejected', 'cancelled'], true)) {
            return response()->json(['message' => 'Hanya PR draft/batal yang bisa dihapus.'], 422);
        }

        return parent::destroy($id);
    }

    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $pr = PurchaseRequisition::findOrFail($id);
        $path = DocumentUploader::upload($request->file('file'), 'pr');

        $doc = PrDocument::create([
            'pr_id' => $pr->id,
            'title' => $request->input('title', $request->file('file')->getClientOriginalName()),
            'file_path' => $path,
            'original_name' => $request->file('file')->getClientOriginalName(),
            'uploaded_by' => $request->user()->id,
        ]);

        Audit::log('document_uploaded', $pr, 'Dokumen pendukung PR: '.$doc->title);

        return response()->json($doc, 201);
    }

    public function deleteDocument(int $id, int $documentId): JsonResponse
    {
        $pr = PurchaseRequisition::findOrFail($id);
        $doc = PrDocument::where('pr_id', $pr->id)->findOrFail($documentId);
        DocumentUploader::delete($doc->file_path);
        $doc->delete();

        return response()->json(['deleted' => true]);
    }
}
