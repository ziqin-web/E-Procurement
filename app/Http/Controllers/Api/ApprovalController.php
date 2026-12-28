<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\ApprovalWorkflow;
use App\Models\Delegation;
use App\Services\ApprovalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    // default: yang menunggu persetujuan saya
    public function index(Request $request): JsonResponse
    {
        $scope = $request->input('scope', 'mine');

        if ($scope === 'all') {
            $query = Approval::with(['workflow.levels', 'requester', 'actions.actor']);
        } elseif ($scope === 'requested') {
            $query = Approval::with(['workflow.levels', 'requester', 'actions.actor'])
                ->where('requested_by', $request->user()->id);
        } else {
            $ids = $request->user()->pendingApprovals()->pluck('id');
            $query = Approval::with(['workflow.levels', 'requester', 'actions.actor'])
                ->whereIn('id', $ids);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(fn ($q) => $q->where('subject_label', 'like', "%{$search}%")
                ->orWhere('subject_type', 'like', "%{$search}%"));
        }

        return response()->json(
            $query->latest('id')->paginate(min((int) $request->input('per_page', 15), 100))
        );
    }

    public function show(int $id): JsonResponse
    {
        $approval = Approval::with(['workflow.levels', 'requester', 'actions.actor'])
            ->findOrFail($id);

        return response()->json($approval->load([
            'currentLevel' => fn ($q) => $q->where('level', $approval->current_level),
        ]) + ['current_approvers' => $approval->currentApprovers()->get(['id', 'name', 'email'])]);
    }

    public function decide(Request $request, int $id, ApprovalService $service): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,revise'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $approval = Approval::findOrFail($id);

        try {
            $service->decide($approval, $data['action'], $data['comment'] ?? null, $request->user()->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($approval->fresh(['workflow.levels', 'actions.actor', 'requester']));
    }

    // konfigurasi workflow approval

    public function workflows(Request $request): JsonResponse
    {
        return response()->json(
            ApprovalWorkflow::with('levels')
                ->when($request->filled('module'), fn ($q) => $q->where('module', $request->string('module')))
                ->orderBy('module')->orderByDesc('priority')->get()
        );
    }

    public function saveWorkflow(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'module' => ['required', 'string', 'max:50'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'min_amount' => ['required', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:min_amount'],
            'is_active' => ['boolean'],
            'priority' => ['nullable', 'integer', 'min:0'],
            'levels' => ['required', 'array', 'min:1'],
            'levels.*.name' => ['required', 'string', 'max:100'],
            'levels.*.role' => ['nullable', 'string', 'max:100'],
            'levels.*.user_id' => ['nullable', 'exists:users,id'],
            'levels.*.division_id' => ['nullable', 'exists:divisions,id'],
            'levels.*.can_delegate' => ['boolean'],
        ]);

        $levels = $data['levels'];
        unset($data['levels']);

        $workflow = $id
            ? ApprovalWorkflow::findOrFail($id)->tap(fn ($w) => $w->update($data))
            : ApprovalWorkflow::create($data);

        $workflow->levels()->delete();

        foreach ($levels as $i => $level) {
            $workflow->levels()->create(array_merge($level, ['level' => $i + 1]));
        }

        return response()->json($workflow->fresh('levels'), 201);
    }

    public function deleteWorkflow(int $id): JsonResponse
    {
        ApprovalWorkflow::findOrFail($id)->delete();

        return response()->json(['deleted' => true]);
    }

    // delegasi persetujuan antar user

    public function delegations(Request $request): JsonResponse
    {
        $query = Delegation::with(['fromUser', 'toUser'])->latest();

        if ($request->user()->cannot('manage-delegations')) {
            $query->where(fn ($q) => $q->where('from_user_id', $request->user()->id)
                ->orWhere('to_user_id', $request->user()->id));
        }

        return response()->json($query->get());
    }

    public function saveDelegation(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'from_user_id' => ['required', 'exists:users,id'],
            'to_user_id' => ['required', 'exists:users,id', 'different:from_user_id'],
            'module' => ['nullable', 'string', 'max:50'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($id) {
            $delegation = Delegation::findOrFail($id);
            $delegation->update($data);
        } else {
            $delegation = Delegation::create($data);
        }

        return response()->json($delegation->load(['fromUser', 'toUser']), 201);
    }

    public function deleteDelegation(int $id): JsonResponse
    {
        Delegation::findOrFail($id)->delete();

        return response()->json(['deleted' => true]);
    }
}
