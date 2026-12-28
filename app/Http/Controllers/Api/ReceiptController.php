<?php

namespace App\Http\Controllers\Api;

use App\Models\Receipt;
use App\Models\ReceiptDiscrepancy;
use App\Models\ReceiptItem;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReceiptController extends ApiController
{
    protected string $modelClass = Receipt::class;

    protected array $fillable = [
        'po_id', 'contract_id', 'title', 'receipt_type', 'receipt_mode', 'received_at', 'notes',
        'discrepancy_notes',
    ];

    protected array $searchable = ['number', 'title', 'notes'];

    protected string $label = 'penerimaan';

    protected array $with = ['po.vendor', 'contract', 'items', 'discrepancies', 'receiver', 'verifier'];

    protected function rules(?int $id = null): array
    {
        return [
            'po_id' => ['nullable', 'exists:purchase_orders,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'title' => ['required', 'string', 'max:255'],
            'receipt_type' => ['nullable', 'in:goods,service'],
            'receipt_mode' => ['nullable', 'in:partial,full'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discrepancy_notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.po_item_id' => ['nullable', 'exists:po_items,id'],
            'items.*.ordered_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.received_qty' => ['required', 'numeric', 'min:0'],
            'items.*.accepted_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.rejected_qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.condition' => ['nullable', 'in:good,damaged,incomplete,not_applicable'],
            'items.*.notes' => ['nullable', 'string'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'];
        unset($data['items']);

        $receipt = DB::transaction(function () use ($data, $items, $request) {
            $data['number'] = NumberGenerator::next('BAST');
            $data['created_by'] = $request->user()->id;
            $data['received_by'] = $request->user()->id;
            $data['received_at'] = $data['received_at'] ?? now()->toDateString();
            $data['status'] = 'draft';

            $receipt = Receipt::create($this->filterFillable($data));

            foreach ($items as $item) {
                ReceiptItem::create(array_merge($item, [
                    'receipt_id' => $receipt->id,
                    'accepted_qty' => $item['accepted_qty'] ?? $item['received_qty'],
                    'rejected_qty' => $item['rejected_qty'] ?? 0,
                ]));
            }

            // update jumlah diterima pada PO
            if ($receipt->po_id) {
                foreach ($items as $item) {
                    if (! empty($item['po_item_id'])) {
                        DB::table('po_items')
                            ->where('id', $item['po_item_id'])
                            ->increment('received_qty', (float) $item['received_qty']);
                    }
                }

                $po = $receipt->po;
                $allReceived = $po->items->every(fn ($i) => $i->received_qty >= $i->quantity);

                $po->update(['status' => $allReceived ? 'received' : 'partially_received']);
            }

            return $receipt;
        });

        Audit::log('created', $receipt, 'Penerimaan barang/jasa dicatat');

        return response()->json($receipt->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $receipt = Receipt::findOrFail($id);

        if (! in_array($receipt->status, ['draft', 'rejected'], true)) {
            return response()->json(['message' => 'Penerimaan sudah diproses.'], 422);
        }

        $data = $request->validate($this->rules($id));
        $items = $data['items'] ?? null;
        unset($data['items']);

        DB::transaction(function () use ($receipt, $data, $items) {
            $receipt->update($this->filterFillable($data));

            if ($items !== null) {
                $receipt->items()->delete();
                foreach ($items as $item) {
                    ReceiptItem::create(array_merge($item, ['receipt_id' => $receipt->id]));
                }
            }
        });

        return response()->json($receipt->fresh($this->with));
    }

    // ajukan BAST ke verifikasi
    public function submit(Request $request, int $id): JsonResponse
    {
        $receipt = Receipt::findOrFail($id);

        $data = $request->validate([
            'bast' => ['nullable', 'file', 'max:10240'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('bast')) {
            $receipt->update(['bast_path' => DocumentUploader::upload($request->file('bast'), 'receipts')]);
        }

        $receipt->update([
            'status' => 'submitted',
            'notes' => $data['notes'] ?? $receipt->notes,
        ]);

        Audit::log('submitted', $receipt, 'BAST diajukan');

        return response()->json($receipt->fresh($this->with));
    }

    // verifikasi oleh procurement / pengguna berwenang
    public function verify(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $receipt = Receipt::findOrFail($id);

        $receipt->update([
            'status' => $data['status'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'notes' => $data['notes'] ?? $receipt->notes,
            'rejection_reason' => $data['status'] === 'rejected' ? ($data['notes'] ?? null) : null,
        ]);

        if ($data['status'] === 'verified' && $receipt->receipt_mode === 'full') {
            $receipt->update(['status' => 'completed']);
        }

        Audit::log('verified', $receipt, 'Penerimaan '.$data['status']);

        return response()->json($receipt->fresh($this->with));
    }

    public function uploadAttachment(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $receipt = Receipt::findOrFail($id);

        $attachment = $receipt->attachments()->create([
            'title' => $request->input('title', $request->file('file')->getClientOriginalName()),
            'file_path' => DocumentUploader::upload($request->file('file'), 'receipts'),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($attachment, 201);
    }

    // ketidaksesuaian & retur

    public function discrepancies(int $id): JsonResponse
    {
        return response()->json(ReceiptDiscrepancy::where('receipt_id', $id)->latest()->get());
    }

    public function addDiscrepancy(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:shortage,damage,quality,wrong_item,late'],
            'description' => ['required', 'string', 'max:2000'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'action' => ['nullable', 'in:none,return,replacement,discount,reject'],
        ]);

        $receipt = Receipt::findOrFail($id);

        $discrepancy = $receipt->discrepancies()->create(array_merge($data, [
            'action' => $data['action'] ?? 'none',
            'status' => 'open',
        ]));

        $receipt->update(['discrepancy_notes' => trim(($receipt->discrepancy_notes ? $receipt->discrepancy_notes.'; ' : '').$data['description'])]);

        Audit::log('discrepancy_added', $receipt, $data['description']);

        return response()->json($discrepancy, 201);
    }

    public function resolveDiscrepancy(Request $request, int $id, int $discrepancyId): JsonResponse
    {
        $data = $request->validate([
            'resolution' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', 'in:resolved,cancelled'],
        ]);

        $receipt = Receipt::findOrFail($id);
        $discrepancy = ReceiptDiscrepancy::where('receipt_id', $receipt->id)->findOrFail($discrepancyId);

        $discrepancy->update([
            'resolution' => $data['resolution'],
            'status' => $data['status'] ?? 'resolved',
            'resolved_at' => now(),
        ]);

        return response()->json($discrepancy->fresh());
    }
}
