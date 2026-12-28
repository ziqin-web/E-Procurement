<?php

namespace App\Http\Controllers\Api;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Services\ApprovalService;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends ApiController
{
    protected string $modelClass = Invoice::class;

    protected array $fillable = [
        'vendor_invoice_no', 'vendor_id', 'po_id', 'contract_id', 'receipt_id', 'title',
        'invoice_date', 'due_date', 'subtotal', 'tax_rate', 'tax_amount', 'withholding',
        'total_amount', 'notes',
    ];

    protected array $searchable = ['number', 'vendor_invoice_no', 'title'];

    protected string $label = 'invoice';

    protected array $with = ['vendor', 'po', 'contract', 'receipt', 'items', 'payments'];

    protected function rules(?int $id = null): array
    {
        return [
            'vendor_invoice_no' => ['required', 'string', 'max:50'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'po_id' => ['nullable', 'exists:purchase_orders,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'receipt_id' => ['nullable', 'exists:receipts,id'],
            'title' => ['required', 'string', 'max:255'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'] ?? [];
        unset($data['items']);

        $invoice = DB::transaction(function () use ($data, $items, $request) {
            $data['number'] = NumberGenerator::next('INV');
            $data['tax_rate'] = $data['tax_rate'] ?? 11;
            $data['tax_amount'] = round(((float) $data['subtotal']) * ($data['tax_rate'] / 100), 2);
            $data['submitted_by'] = $request->user()->id;
            $data['status'] = 'submitted';

            $invoice = Invoice::create($this->filterFillable($data));

            foreach ($items as $item) {
                $invoice->items()->create($item);
            }

            return $invoice;
        });

        Audit::log('created', $invoice, 'Invoice diajukan');

        return response()->json($invoice->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        if (! in_array($invoice->status, ['submitted', 'document_check', 'rejected'], true)) {
            return response()->json(['message' => 'Invoice sudah diproses.'], 422);
        }

        $data = $request->validate($this->rules($id));
        $items = $data['items'] ?? null;
        unset($data['items']);

        DB::transaction(function () use ($invoice, $data, $items) {
            $invoice->update($this->filterFillable($data));

            if ($items !== null) {
                $invoice->items()->delete();
                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }
            }
        });

        return response()->json($invoice->fresh($this->with));
    }

    // verifikasi dokumen + three-way matching (PO, penerimaan, invoice)
    public function verify(Request $request, int $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        $result = $invoice->performThreeWayMatch();

        // catat hasil verifikasi di notes
        if ($request->hasFile('file')) {
            $invoice->update(['notes' => trim(($invoice->notes ? $invoice->notes."\n" : '')."Verifikasi: ".$result['notes'])]);
        }

        Audit::log('verified', $invoice, 'Three-way matching: '.json_encode($result));

        return response()->json([
            'invoice' => $invoice->fresh($this->with),
            'match' => $result,
        ]);
    }

    public function approve(Request $request, int $id, ApprovalService $approval): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        if ($invoice->status !== 'matched' && $invoice->status !== 'document_check') {
            return response()->json(['message' => 'Invoice harus diverifikasi dulu.'], 422);
        }

        if ($invoice->match_po === false || $invoice->match_price === false) {
            return response()->json([
                'message' => 'Three-way matching belum cocok. Periksa kembali PO & penerimaan.',
                'match' => [
                    'po' => $invoice->match_po,
                    'receipt' => $invoice->match_receipt,
                    'price' => $invoice->match_price,
                ],
            ], 422);
        }

        $record = $approval->start($invoice, 'INVOICE', (float) $invoice->total_amount, null, $invoice->number);

        $invoice->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approval_id' => $record->id,
        ]);

        // setujui otomatis bila workflow tanpa jenjang (single level)
        if ($record->total_level <= 1 && $record->status === 'pending') {
            $approval->decide($record, 'approve', 'Otomatis: tanpa jenjang approval', $request->user()->id);
        }

        Audit::log('approved', $invoice, 'Tagihan disetujui');

        return response()->json($invoice->fresh($this->with));
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $invoice = Invoice::findOrFail($id);
        $invoice->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'verified_by' => $request->user()->id,
        ]);

        Audit::log('rejected', $invoice, $data['reason']);

        return response()->json($invoice->fresh());
    }

    // catat pembayaran + upload bukti
    public function pay(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:transfer,giro,cash,virtual_account'],
            'reference' => ['nullable', 'string', 'max:100'],
            'proof' => ['nullable', 'file', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = Invoice::findOrFail($id);

        if (! in_array($invoice->status, ['approved', 'partially_paid'], true)) {
            return response()->json(['message' => 'Invoice harus disetujui terlebih dahulu.'], 422);
        }

        $proofPath = $request->hasFile('proof')
            ? DocumentUploader::upload($request->file('proof'), 'invoices/'.$invoice->id)
            : null;

        $payment = DB::transaction(function () use ($invoice, $data, $proofPath, $request) {
            $payment = InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'paid_at' => $data['paid_at'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'proof_path' => $proofPath,
                'recorded_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = (float) $invoice->paid_amount + (float) $data['amount'];
            $status = $paid + 0.01 >= (float) $invoice->total_amount ? 'paid' : 'partially_paid';

            $invoice->update([
                'paid_amount' => $paid,
                'status' => $status,
                'paid_at' => $status === 'paid' ? now()->toDateString() : null,
                'payment_method' => $data['method'],
                'payment_proof_path' => $proofPath ?: $invoice->payment_proof_path,
            ]);

            return $payment;
        });

        Audit::log('paid', $invoice, 'Pembayaran '.number_format($data['amount'], 2));

        return response()->json([
            'invoice' => $invoice->fresh($this->with),
            'payment' => $payment,
        ]);
    }

    // invoice jatuh tempo + yang akan jatuh tempo (default 30 hari)
    public function due(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);

        return response()->json([
            'overdue' => Invoice::with('vendor')
                ->where('due_date', '<', now()->toDateString())
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->orderBy('due_date')->get(),
            'upcoming' => Invoice::with('vendor')
                ->whereBetween('due_date', [now()->toDateString(), now()->addDays($days)->toDateString()])
                ->whereNotIn('status', ['paid', 'cancelled'])
                ->orderBy('due_date')->get(),
        ]);
    }

    public function pdf(int $id)
    {
        $invoice = Invoice::with(['vendor', 'po', 'items'])->findOrFail($id);

        Audit::log('exported', $invoice, 'Invoice dicetak PDF');

        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->download("INV-{$invoice->number}.pdf");
    }

    public function destroy(int $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        if (! in_array($invoice->status, ['submitted', 'rejected', 'document_check'], true)) {
            return response()->json(['message' => 'Invoice tidak bisa dihapus setelah diproses.'], 422);
        }

        return parent::destroy($id);
    }
}
