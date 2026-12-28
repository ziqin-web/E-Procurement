<?php

namespace App\Http\Controllers\Api;

use App\Models\Contract;
use App\Models\ContractAddendum;
use App\Models\ContractMilestone;
use App\Services\ApprovalService;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContractController extends ApiController
{
    protected string $modelClass = Contract::class;

    protected array $fillable = [
        'title', 'description', 'vendor_id', 'division_id', 'pr_id', 'rfq_id', 'tender_id',
        'contract_type', 'value', 'start_date', 'end_date', 'payment_terms', 'retention_rate',
        'pic_user_id', 'obligations', 'notes',
    ];

    protected array $searchable = ['number', 'title', 'description'];

    protected string $label = 'kontrak';

    protected array $with = ['vendor', 'division', 'milestones', 'addenda', 'creator'];

    protected function rules(?int $id = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'vendor_id' => ['required', 'exists:vendors,id'],
            'division_id' => ['required', 'exists:divisions,id'],
            'pr_id' => ['nullable', 'exists:purchase_requisitions,id'],
            'rfq_id' => ['nullable', 'exists:rfqs,id'],
            'tender_id' => ['nullable', 'exists:tenders,id'],
            'contract_type' => ['nullable', 'in:new,extension,addendum'],
            'value' => ['required', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'retention_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'obligations' => ['nullable', 'string'],
            'milestones' => ['nullable', 'array'],
            'milestones.*.name' => ['required', 'string', 'max:255'],
            'milestones.*.amount' => ['required', 'numeric', 'min:0'],
            'milestones.*.percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'milestones.*.due_date' => ['nullable', 'date'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $milestones = $data['milestones'] ?? [];
        unset($data['milestones']);

        $contract = DB::transaction(function () use ($data, $milestones, $request) {
            $data['number'] = NumberGenerator::next('KTR');
            $data['created_by'] = $request->user()->id;
            $data['status'] = 'draft';

            $contract = Contract::create($this->filterFillable($data));

            foreach ($milestones as $milestone) {
                $contract->milestones()->create($milestone);
            }

            return $contract;
        });

        Audit::log('created', $contract);

        return response()->json($contract->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $contract = Contract::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $milestones = $data['milestones'] ?? null;
        unset($data['milestones']);

        DB::transaction(function () use ($contract, $data, $milestones) {
            $contract->update($this->filterFillable($data));

            if ($milestones !== null) {
                $contract->milestones()->delete();
                foreach ($milestones as $milestone) {
                    $contract->milestones()->create($milestone);
                }
            }
        });

        Audit::log('updated', $contract);

        return response()->json($contract->fresh($this->with));
    }

    // ubah status kontrak: active / expired / terminated / extended / cancelled
    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,expired,terminated,extended,cancelled'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $contract = Contract::findOrFail($id);

        $contract->update([
            'status' => $data['status'],
            'activated_at' => $data['status'] === 'active' ? ($contract->activated_at ?? now()) : $contract->activated_at,
            'termination_reason' => $data['status'] === 'terminated' ? $data['reason'] : null,
        ]);

        Audit::log('status_changed', $contract, 'Status kontrak → '.$data['status']);

        return response()->json($contract->fresh($this->with));
    }

    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'title' => ['required', 'string', 'max:255'],
            'doc_type' => ['nullable', 'in:contract,addendum,amendment,other'],
        ]);

        $contract = Contract::findOrFail($id);

        $document = $contract->documents()->create([
            'title' => $data['title'],
            'doc_type' => $data['doc_type'] ?? 'contract',
            'file_path' => DocumentUploader::upload($request->file('file'), 'contracts/'.$contract->id),
            'uploaded_by' => $request->user()->id,
        ]);

        if (($data['doc_type'] ?? null) === 'contract') {
            $contract->update(['document_path' => $document->file_path]);
        }

        Audit::log('document_uploaded', $contract, $data['title']);

        return response()->json($document, 201);
    }

    // addendum

    public function addenda(int $id): JsonResponse
    {
        return response()->json(ContractAddendum::where('contract_id', $id)->orderByDesc('id')->get());
    }

    public function addAddendum(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'addendum_no' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'value_change' => ['nullable', 'numeric'],
            'date_change' => ['nullable', 'date'],
            'new_value' => ['nullable', 'numeric', 'min:0'],
            'new_end_date' => ['nullable', 'date'],
            'document' => ['nullable', 'file', 'max:10240'],
        ]);

        $contract = Contract::findOrFail($id);

        $path = $request->hasFile('document')
            ? DocumentUploader::upload($request->file('document'), 'contracts/'.$contract->id)
            : null;

        $addendum = $contract->addenda()->create(array_merge($data, [
            'document_path' => $path,
            'status' => 'draft',
        ]));

        Audit::log('addendum_created', $contract, 'Addendum '.$data['addendum_no']);

        return response()->json($addendum, 201);
    }

    public function approveAddendum(Request $request, int $id, int $addendumId): JsonResponse
    {
        $contract = Contract::findOrFail($id);
        $addendum = ContractAddendum::where('contract_id', $contract->id)->findOrFail($addendumId);

        DB::transaction(function () use ($contract, $addendum) {
            $addendum->update(['status' => 'active', 'approved_by' => auth()->id()]);

            $newValue = $addendum->new_value ?: ((float) $contract->value + (float) $addendum->value_change);
            $newEnd = $addendum->new_end_date ?: ($addendum->date_change ? $contract->end_date?->copy()->addDays($addendum->date_change->diffInDays($contract->start_date)) : $contract->end_date);

            $contract->update([
                'value' => $newValue,
                'end_date' => $newEnd ?: $contract->end_date,
                'status' => 'active',
            ]);
        });

        Audit::log('addendum_approved', $contract, 'Addendum '.$addendum->addendum_no.' disetujui');

        return response()->json($addendum->fresh());
    }

    // termin pembayaran & progres

    public function milestones(int $id): JsonResponse
    {
        return response()->json(ContractMilestone::where('contract_id', $id)->orderBy('due_date')->get());
    }

    public function payMilestone(Request $request, int $id, int $milestoneId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:ready,invoiced,paid,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contract = Contract::findOrFail($id);
        $milestone = ContractMilestone::where('contract_id', $contract->id)->findOrFail($milestoneId);

        $milestone->update([
            'status' => $data['status'],
            'paid_at' => $data['status'] === 'paid' ? now() : null,
        ]);

        if ($data['status'] === 'paid') {
            $contract->increment('used_value', (float) $milestone->amount);
        }

        return response()->json($milestone);
    }

    public function addProgress(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'progress' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);

        $contract = Contract::findOrFail($id);

        $path = $request->hasFile('attachment')
            ? DocumentUploader::upload($request->file('attachment'), 'contracts/'.$contract->id.'/progress')
            : null;

        $contract->progressLogs()->create([
            'progress' => $data['progress'],
            'notes' => $data['notes'] ?? null,
            'attachment_path' => $path,
            'reported_by' => $request->user()->id,
            'reported_at' => now(),
        ]);

        $contract->update(['progress' => $data['progress']]);

        return response()->json($contract->fresh('progressLogs'));
    }

    // kontrak aktif yang mau jatuh tempo (default 30 hari ke depan)
    public function expiring(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 30);

        return response()->json(
            Contract::with('vendor')
                ->where('status', 'active')
                ->whereBetween('end_date', [now()->toDateString(), now()->addDays($days)->toDateString()])
                ->orderBy('end_date')
                ->get()
        );
    }
}
