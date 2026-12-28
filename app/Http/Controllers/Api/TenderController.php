<?php

namespace App\Http\Controllers\Api;

use App\Models\Tender;
use App\Models\TenderDocument;
use App\Models\TenderEvent;
use App\Models\TenderParticipant;
use App\Models\TenderSubmission;
use App\Services\DocumentUploader;
use App\Support\Audit;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenderController extends ApiController
{
    protected string $modelClass = Tender::class;

    protected array $fillable = [
        'title', 'description', 'division_id', 'category_id', 'plan_id', 'pr_id', 'tender_type',
        'estimated_budget', 'location', 'publish_at', 'registration_close_at', 'aanwijzing_at',
        'bid_close_at', 'bid_open_at', 'notes',
    ];

    protected array $searchable = ['number', 'title', 'description'];

    protected string $label = 'tender';

    protected array $with = ['division', 'category', 'items', 'documents', 'awardedVendor', 'creator'];

    protected function rules(?int $id = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'division_id' => ['required', 'exists:divisions,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'plan_id' => ['nullable', 'exists:procurement_plans,id'],
            'pr_id' => ['nullable', 'exists:purchase_requisitions,id'],
            'tender_type' => ['nullable', 'in:open,limited'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'publish_at' => ['nullable', 'date'],
            'registration_close_at' => ['nullable', 'date'],
            'aanwijzing_at' => ['nullable', 'date'],
            'bid_close_at' => ['nullable', 'date', 'after:now'],
            'bid_open_at' => ['nullable', 'date'],
            'items' => ['nullable', 'array'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules());
        $items = $data['items'] ?? [];
        unset($data['items']);

        $tender = DB::transaction(function () use ($data, $items, $request) {
            $data['number'] = NumberGenerator::next('TND');
            $data['created_by'] = $request->user()->id;
            $data['status'] = 'draft';

            $tender = Tender::create($this->filterFillable($data));

            foreach ($items as $item) {
                $tender->items()->create($item);
            }

            return $tender;
        });

        Audit::log('created', $tender);

        return response()->json($tender->fresh($this->with), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $tender = Tender::findOrFail($id);

        if (! in_array($tender->status, ['draft', 'published'], true)) {
            return response()->json(['message' => 'Tender sudah berjalan.'], 422);
        }

        $data = $request->validate($this->rules($id));
        $items = $data['items'] ?? null;
        unset($data['items']);

        DB::transaction(function () use ($tender, $data, $items) {
            $tender->update($this->filterFillable($data));

            if ($items !== null) {
                $tender->items()->delete();
                foreach ($items as $item) {
                    $tender->items()->create($item);
                }
            }
        });

        Audit::log('updated', $tender);

        return response()->json($tender->fresh($this->with));
    }

    // publikasi tender + isi jadwalnya
    public function publish(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'publish_at' => ['nullable', 'date'],
            'registration_close_at' => ['nullable', 'date', 'after:now'],
            'aanwijzing_at' => ['nullable', 'date'],
            'bid_close_at' => ['required', 'date', 'after:now'],
            'bid_open_at' => ['nullable', 'date'],
        ]);

        $tender = Tender::findOrFail($id);

        $tender->update(array_merge($data, [
            'publish_at' => $data['publish_at'] ?? now(),
            'status' => 'published',
        ]));

        $tender->events()->create([
            'event_type' => 'publication',
            'held_at' => now(),
            'notes' => 'Tender dipublikasikan',
            'conducted_by' => $request->user()->id,
        ]);

        // notifikasi ke semua vendor AVL
        if ($tender->tender_type === 'open') {
            $vendors = \App\Models\Vendor::where('is_approved', true)
                ->where('is_blacklisted', false)
                ->where('status', 'approved')
                ->get();

            foreach ($vendors as $vendor) {
                foreach ($vendor->users as $vendorUser) {
                    $vendorUser->notify(new \App\Notifications\GenericNotification(
                        'Tender Baru',
                        "Tender terbuka: {$tender->number} - {$tender->title}",
                        "/portal/tenders/{$tender->id}"
                    ));
                }
            }
        }

        Audit::log('published', $tender, 'Tender dipublikasikan');

        return response()->json($tender->fresh($this->with));
    }

    public function register(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(['message' => 'Hanya vendor yang bisa mendaftar.'], 403);
        }

        $tender = Tender::findOrFail($id);

        if ($tender->tender_type === 'limited') {
            return response()->json(['message' => 'Tender terbatas — hanya vendor terundang.'], 403);
        }

        if ($tender->registration_close_at && $tender->registration_close_at->isPast()) {
            return response()->json(['message' => 'Pendaftaran sudah ditutup.'], 422);
        }

        $participant = TenderParticipant::firstOrCreate(
            ['tender_id' => $tender->id, 'vendor_id' => $user->vendor_id],
            ['registered_at' => now(), 'status' => 'registered']
        );

        Audit::log('registered', $tender, 'Vendor #'.$user->vendor_id.' mendaftar tender');

        return response()->json($participant, 201);
    }

    // undang vendor buat tender terbatas (atau daftarkan langsung)
    public function invite(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_ids' => ['required', 'array', 'min:1'],
            'vendor_ids.*' => ['exists:vendors,id'],
        ]);

        $tender = Tender::findOrFail($id);

        foreach ($data['vendor_ids'] as $vendorId) {
            TenderParticipant::firstOrCreate(
                ['tender_id' => $tender->id, 'vendor_id' => $vendorId],
                ['registered_at' => now(), 'status' => 'approved']
            );
        }

        Audit::log('invited', $tender, 'Vendor diundang tender');

        return response()->json($tender->fresh('participants.vendor'));
    }

    public function reviewParticipant(Request $request, int $id, int $vendorId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,disqualified'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $participant = TenderParticipant::where('tender_id', $id)
            ->where('vendor_id', $vendorId)
            ->firstOrFail();

        $participant->update([
            'status' => $data['status'],
            'disqualify_reason' => $data['status'] === 'disqualified' ? ($data['reason'] ?? null) : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($data['status'] === 'disqualified') {
            TenderSubmission::where('tender_id', $id)->where('vendor_id', $vendorId)
                ->update(['status' => 'invalid']);
        }

        Audit::log('participant_'.$data['status'], $participant->tender, 'Vendor #'.$vendorId.' '.$data['status']);

        return response()->json($participant->fresh());
    }

    // penawaran tetap tersegel sampai bid_close_at lewat
    public function submitBid(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $user->vendor_id) {
            return response()->json(['message' => 'Hanya vendor yang bisa mengirim penawaran.'], 403);
        }

        $tender = Tender::findOrFail($id);

        if ($tender->biddingClosed()) {
            return response()->json(['message' => 'Batas waktu penawaran sudah lewat.'], 422);
        }

        $participant = TenderParticipant::where('tender_id', $tender->id)
            ->where('vendor_id', $user->vendor_id)->first();

        if (! $participant || $participant->status === 'disqualified') {
            return response()->json(['message' => 'Anda bukan peserta aktif tender ini.'], 403);
        }

        $data = $request->validate([
            'bid_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'technical_doc' => ['nullable', 'file', 'max:10240'],
            'commercial_doc' => ['nullable', 'file', 'max:10240'],
        ]);

        $technicalPath = $request->hasFile('technical_doc')
            ? DocumentUploader::upload($request->file('technical_doc'), 'tenders/'.$tender->id.'/bids')
            : null;
        $commercialPath = $request->hasFile('commercial_doc')
            ? DocumentUploader::upload($request->file('commercial_doc'), 'tenders/'.$tender->id.'/bids')
            : null;

        $submission = DB::transaction(function () use ($tender, $user, $data, $technicalPath, $commercialPath) {
            $submission = TenderSubmission::updateOrCreate(
                ['tender_id' => $tender->id, 'vendor_id' => $user->vendor_id],
                [
                    'bid_amount' => $data['bid_amount'],
                    'notes' => $data['notes'] ?? null,
                    'technical_doc_path' => $technicalPath,
                    'commercial_doc_path' => $commercialPath,
                    'is_locked' => true,
                    'is_sealed' => true,
                    'status' => 'submitted',
                    'submitted_at' => now(),
                    'locked_at' => now(),
                ]
            );

            return $submission;
        });

        Audit::log('bid_submitted', $tender, 'Penawaran tersegel dikirim vendor #'.$user->vendor_id);

        return response()->json($submission->fresh(), 201);
    }

    public function openBids(int $id): JsonResponse
    {
        $tender = Tender::with('submissions')->findOrFail($id);

        if ($tender->bid_close_at && $tender->bid_close_at->isFuture()) {
            return response()->json([
                'message' => 'Pembukaan hanya bisa dilakukan setelah batas waktu penawaran.',
                'locked' => true,
            ], 423);
        }

        DB::transaction(function () use ($tender) {
            $tender->submissions()->where('is_locked', true)->update([
                'is_locked' => false,
                'opened_at' => now(),
                'status' => 'opened',
            ]);

            $tender->update(['status' => 'opening', 'bid_open_at' => $tender->bid_open_at ?? now()]);

            $tender->events()->create([
                'event_type' => 'opening',
                'held_at' => now(),
                'notes' => 'Pembukaan penawaran serentak',
                'conducted_by' => auth()->id(),
            ]);
        });

        Audit::log('bids_opened', $tender, 'Penawaran dibuka');

        return response()->json($tender->fresh('submissions.vendor'));
    }

    // peserta + status penawaran, nilai baru kelihatan setelah dibuka
    public function participants(int $id): JsonResponse
    {
        $tender = Tender::with(['participants.vendor', 'submissions'])->findOrFail($id);

        $bidsOpen = ! $tender->biddingClosed() ? false : ($tender->status === 'opening' || $tender->status === 'evaluation' || $tender->status === 'awarded');

        $submissions = $tender->submissions->map(function ($submission) use ($bidsOpen) {
            if (! $bidsOpen || $submission->is_locked) {
                $submission->makeHidden(['bid_amount', 'technical_doc_path', 'commercial_doc_path']);
                $submission->sealed = true;
            } else {
                $submission->sealed = false;
            }

            return $submission;
        });

        return response()->json([
            'tender' => $tender->only(['id', 'number', 'title', 'status', 'bid_close_at', 'bid_open_at', 'estimated_budget']),
            'participants' => $tender->participants,
            'submissions' => $submissions,
            'bids_open' => $bidsOpen,
        ]);
    }

    public function events(int $id): JsonResponse
    {
        return response()->json(
            TenderEvent::with('conductor')->where('tender_id', $id)->orderBy('held_at')->get()
        );
    }

    public function addEvent(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'event_type' => ['required', 'in:publication,registration,aanwijzing,clarification,opening,award,other'],
            'held_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'minutes' => ['nullable', 'file', 'max:10240'],
        ]);

        $tender = Tender::findOrFail($id);
        $path = $request->hasFile('minutes')
            ? DocumentUploader::upload($request->file('minutes'), 'tenders/'.$tender->id.'/minutes')
            : null;

        $event = $tender->events()->create([
            'event_type' => $data['event_type'],
            'held_at' => $data['held_at'] ?? now(),
            'notes' => $data['notes'] ?? null,
            'minutes_path' => $path,
            'conducted_by' => $request->user()->id,
        ]);

        Audit::log('event_added', $tender, 'Acara tender: '.$data['event_type']);

        return response()->json($event, 201);
    }

    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'title' => ['required', 'string', 'max:255'],
            'doc_type' => ['nullable', 'in:rks,hps,contract,other'],
            'is_published' => ['boolean'],
        ]);

        $tender = Tender::findOrFail($id);

        $document = TenderDocument::create([
            'tender_id' => $tender->id,
            'title' => $data['title'],
            'doc_type' => $data['doc_type'] ?? 'other',
            'file_path' => DocumentUploader::upload($request->file('file'), 'tenders/'.$tender->id),
            'is_published' => $data['is_published'] ?? true,
        ]);

        return response()->json($document, 201);
    }

    public function award(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'vendor_id' => ['required', 'exists:vendors,id'],
            'bid_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $tender = Tender::findOrFail($id);

        DB::transaction(function () use ($tender, $data, $request) {
            $tender->update([
                'status' => 'awarded',
                'awarded_vendor_id' => $data['vendor_id'],
                'awarded_amount' => $data['bid_amount'] ?? $tender->submissions()->where('vendor_id', $data['vendor_id'])->value('bid_amount'),
                'award_notes' => $data['notes'] ?? null,
            ]);

            $tender->events()->create([
                'event_type' => 'award',
                'held_at' => now(),
                'notes' => 'Pemenang ditetapkan: vendor #'.$data['vendor_id'],
                'conducted_by' => $request->user()->id,
            ]);

            $winner = \App\Models\Vendor::find($data['vendor_id']);

            foreach ($winner->users as $vendorUser) {
                $vendorUser->notify(new \App\Notifications\GenericNotification(
                    'Selamat! Anda Pemenang Tender',
                    "Tender {$tender->number} - {$tender->title} dimenangkan oleh perusahaan Anda.",
                    "/portal/tenders/{$tender->id}"
                ));
            }
        });

        Audit::log('awarded', $tender, 'Pemenang tender ditetapkan');

        return response()->json($tender->fresh($this->with));
    }

    public function cancel(int $id): JsonResponse
    {
        $tender = Tender::findOrFail($id);
        $tender->update(['status' => 'cancelled']);
        Audit::log('cancelled', $tender);

        return response()->json($tender->fresh());
    }
}
