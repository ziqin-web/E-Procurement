<?php

namespace App\Http\Controllers\Api;

use App\Models\Clarification;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Rfq;
use App\Models\RfqVendor;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RfqController extends ApiController
{
    protected string $modelClass = Rfq::class;

    protected array $fillable = [
        'title', 'description', 'division_id', 'category_id', 'plan_id', 'pr_id', 'budget_amount',
        'location', 'publish_at', 'close_at', 'clarification_open_at', 'selection_method', 'notes',
    ];

    protected array $searchable = ['number', 'title', 'description'];

    protected string $label = 'RFQ';

    protected array $with = ['division', 'category', 'items', 'invitations.vendor', 'awardedVendor', 'creator'];

    protected function rules(?int $id = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'division_id' => ['required', 'exists:divisions,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'plan_id' => ['nullable', 'exists:procurement_plans,id'],
            'pr_id' => ['nullable', 'exists:purchase_requisitions,id'],
            'budget_amount' => ['nullable', 'numeric', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'publish_at' => ['nullable', 'date'],
            'close_at' => ['nullable', 'date', 'after:publish_at'],
            'clarification_open_at' => ['nullable', 'date'],
            'selection_method' => ['nullable', 'in:lowest_price,best_value,evaluation'],
            'items' => ['nullable', 'array'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'] ?? [];
        unset($data['items']);

        $rfq = DB::transaction(function () use ($data, $items, $request) {
            $data['number'] = \App\Support\NumberGenerator::next('RFQ');
            $data['created_by'] = $request->user()->id;
            $data['status'] = 'draft';

            $rfq = Rfq::create($this->filterFillable($data));

            foreach ($items as $item) {
                $rfq->items()->create($item);
            }

            return $rfq;
        });

        Audit::log('created', $rfq);

        return response()->json($rfq->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $rfq = Rfq::findOrFail($id);

        if (! in_array($rfq->status, ['draft', 'published'], true)) {
            return response()->json(['message' => 'RFQ sudah diproses.'], 422);
        }

        $data = $request->validate($this->rules($id));
        $items = $data['items'] ?? null;
        unset($data['items']);

        DB::transaction(function () use ($rfq, $data, $items) {
            $rfq->update($this->filterFillable($data));

            if ($items !== null) {
                $rfq->items()->delete();
                foreach ($items as $item) {
                    $rfq->items()->create($item);
                }
            }
        });

        Audit::log('updated', $rfq);

        return response()->json($rfq->fresh($this->with));
    }

    // publikasi RFQ + undang vendor
    public function publish(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'publish_at' => ['nullable', 'date'],
            'close_at' => ['required', 'date', 'after:now'],
            'vendor_ids' => ['array'],
            'vendor_ids.*' => ['exists:vendors,id'],
        ]);

        $rfq = Rfq::findOrFail($id);

        DB::transaction(function () use ($rfq, $data, $request) {
            $rfq->update([
                'status' => 'published',
                'publish_at' => $data['publish_at'] ?? now(),
                'close_at' => $data['close_at'],
            ]);

            foreach ($data['vendor_ids'] ?? [] as $vendorId) {
                RfqVendor::firstOrCreate(
                    ['rfq_id' => $rfq->id, 'vendor_id' => $vendorId],
                    ['invited_at' => now(), 'access_token' => bin2hex(random_bytes(32))]
                );
            }

            // notifikasi ke vendor
            foreach ($rfq->invitations()->with('vendor')->get() as $invitation) {
                foreach ($invitation->vendor->users as $vendorUser) {
                    $vendorUser->notify(new \App\Notifications\GenericNotification(
                        'Undangan RFQ',
                        "Anda diundang mengikuti RFQ {$rfq->number} - {$rfq->title}",
                        "/portal/rfqs/{$rfq->id}"
                    ));
                }
            }
        });

        Audit::log('published', $rfq, 'RFQ dipublikasikan');

        return response()->json($rfq->fresh($this->with));
    }

    // tutup RFQ, sekalian buka semua penawaran yang terkunci
    public function close(int $id): JsonResponse
    {
        $rfq = Rfq::findOrFail($id);

        DB::transaction(function () use ($rfq) {
            $rfq->update(['status' => 'closed', 'close_at' => $rfq->close_at ?? now()]);

            foreach ($rfq->quotations as $quotation) {
                $quotation->update(['is_locked' => false, 'opened_at' => $quotation->opened_at ?? now()]);
            }

            $rfq->invitations()->where('status', 'invited')->update(['status' => 'no_bid']);
        });

        Audit::log('closed', $rfq, 'RFQ ditutup, penawaran dibuka');

        return response()->json($rfq->fresh($this->with));
    }

    public function cancel(int $id): JsonResponse
    {
        $rfq = Rfq::findOrFail($id);
        $rfq->update(['status' => 'cancelled']);
        Audit::log('cancelled', $rfq);

        return response()->json($rfq->fresh());
    }

    // tambah undangan vendor
    public function invite(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_ids' => ['required', 'array', 'min:1'],
            'vendor_ids.*' => ['exists:vendors,id'],
        ]);

        $rfq = Rfq::findOrFail($id);

        foreach ($data['vendor_ids'] as $vendorId) {
            RfqVendor::firstOrCreate(
                ['rfq_id' => $rfq->id, 'vendor_id' => $vendorId],
                ['invited_at' => now(), 'access_token' => bin2hex(random_bytes(32))]
            );
        }

        Audit::log('invited', $rfq, 'Vendor diundang: '.implode(',', $data['vendor_ids']));

        return response()->json($rfq->fresh('invitations.vendor'));
    }

    public function uninvite(int $id, int $vendorId): JsonResponse
    {
        $rfq = Rfq::findOrFail($id);
        RfqVendor::where('rfq_id', $rfq->id)->where('vendor_id', $vendorId)->delete();

        return response()->json($rfq->fresh('invitations.vendor'));
    }

    // perbandingan harga seluruh penawaran, cuma bisa dibuka setelah RFQ ditutup
    public function comparison(int $id): JsonResponse
    {
        $rfq = Rfq::with(['quotations.vendor', 'quotations.items', 'items'])->findOrFail($id);

        if (! $rfq->isClosed() && $rfq->status !== 'closed') {
            return response()->json([
                'message' => 'Perbandingan harga hanya tersedia setelah batas waktu penawaran.',
                'locked' => true,
            ], 423);
        }

        // buka penawaran yang masih terkunci (otomatis saat deadline lewat)
        $rfq->quotations->each(fn ($q) => $q->openIfDue());

        $quotations = $rfq->quotations()->with('vendor')->get()->map(function ($quotation) {
            $quotation->makeHidden($quotation->is_locked ? ['total_amount', 'discount'] : []);

            return $quotation;
        });

        $sorted = $quotations->where('is_locked', false)->sortBy('total_amount')->values();

        return response()->json([
            'rfq' => $rfq->only(['id', 'number', 'title', 'close_at', 'status', 'selection_method']),
            'locked' => false,
            'quotations' => $sorted->values(),
            'all_quotations' => $quotations,
            'lowest' => $sorted->first(),
            'count' => $sorted->count(),
        ]);
    }

    public function award(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $rfq = Rfq::findOrFail($id);

        if ($rfq->status === 'cancelled') {
            return response()->json(['message' => 'RFQ dibatalkan.'], 422);
        }

        DB::transaction(function () use ($rfq, $data) {
            $quotation = Quotation::where('rfq_id', $rfq->id)->where('vendor_id', $data['vendor_id'])->first();

            $rfq->update([
                'status' => 'awarded',
                'awarded_vendor_id' => $data['vendor_id'],
                'awarded_amount' => $quotation?->total_amount,
                'award_notes' => $data['notes'] ?? null,
            ]);

            $rfq->quotations()->update(['status' => 'lost']);
            $quotation?->update(['status' => 'winner']);
        });

        Audit::log('awarded', $rfq, 'Pemenang RFQ ditetapkan');

        return response()->json($rfq->fresh($this->with));
    }

    // klarifikasi & negosiasi

    public function clarifications(int $id): JsonResponse
    {
        return response()->json(
            Clarification::with(['vendor', 'asker', 'answerer'])
                ->where('subject_type', 'RFQ')
                ->where('subject_id', $id)
                ->latest()->get()
        );
    }

    public function ask(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['question' => ['required', 'string', 'max:2000']]);

        $clarification = Clarification::create([
            'subject_type' => 'RFQ',
            'subject_id' => $id,
            'vendor_id' => $request->user()->vendor_id,
            'question' => $data['question'],
            'asked_by' => $request->user()->id,
        ]);

        return response()->json($clarification, 201);
    }

    public function answer(Request $request, int $id, int $clarificationId): JsonResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'max:4000']]);

        $clarification = Clarification::where('subject_type', 'RFQ')
            ->where('subject_id', $id)
            ->findOrFail($clarificationId);

        $clarification->update([
            'answer' => $data['answer'],
            'answered_by' => $request->user()->id,
            'answered_at' => now(),
        ]);

        return response()->json($clarification->fresh());
    }

    // penawaran (dipakai vendor portal)

    public function submitQuotation(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(['message' => 'Hanya vendor yang bisa mengirim penawaran.'], 403);
        }

        $rfq = Rfq::findOrFail($id);

        if ($rfq->status !== 'published') {
            return response()->json(['message' => 'RFQ tidak sedang dibuka.'], 422);
        }

        if ($rfq->close_at && $rfq->close_at->isPast()) {
            return response()->json(['message' => 'Batas waktu penawaran sudah lewat.'], 422);
        }

        $invitation = RfqVendor::where('rfq_id', $rfq->id)->where('vendor_id', $user->vendor_id)->first();

        if (! $invitation) {
            return response()->json(['message' => 'Anda tidak diundang pada RFQ ini.'], 403);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.rfq_item_id' => ['nullable', 'exists:rfq_items,id'],
        ]);

        $items = $data['items'];
        unset($data['items']);

        $quotation = DB::transaction(function () use ($rfq, $user, $data, $items) {
            $total = collect($items)->sum(fn ($i) => $i['quantity'] * $i['unit_price']);

            $quotation = Quotation::updateOrCreate(
                ['rfq_id' => $rfq->id, 'vendor_id' => $user->vendor_id],
                array_merge($data, [
                    'total_amount' => $total,
                    'status' => 'submitted',
                    'is_locked' => true,
                    'submitted_at' => now(),
                ])
            );

            $quotation->items()->delete();

            foreach ($items as $item) {
                $quotation->items()->create($item);
            }

            $invitation = RfqVendor::where('rfq_id', $rfq->id)->where('vendor_id', $user->vendor_id)->first();
            $invitation?->update(['status' => 'submitted']);

            return $quotation;
        });

        Audit::log('quotation_submitted', $rfq, 'Penawaran dikirim oleh vendor #'.$user->vendor_id);

        return response()->json($quotation->fresh('items'), 201);
    }

    public function myQuotation(int $id, Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(null);
        }

        $quotation = Quotation::with('items')
            ->where('rfq_id', $id)
            ->where('vendor_id', $user->vendor_id)
            ->first();

        // penawaran terkunci disembunyikan nilainya dari pihak lain,
        // pemilik tetap boleh melihat miliknya
        return response()->json($quotation);
    }
}
