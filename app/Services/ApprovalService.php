<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\ApprovalAction;
use App\Models\ApprovalWorkflow;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ApprovalNotification;

class ApprovalService
{
    // bikin approval baru, mulai dari level 1
    public function start(Model $subject, string $module, float $amount, ?int $divisionId = null, ?string $label = null): Approval
    {
        $workflow = ApprovalWorkflow::matchFor($module, $amount, $divisionId);

        $levels = $workflow?->levels;

        return DB::transaction(function () use ($subject, $module, $amount, $divisionId, $label, $workflow, $levels) {
            return Approval::updateOrCreate(
                ['subject_type' => $subject->getTable(), 'subject_id' => $subject->getKey()],
                [
                    'subject_label' => $label ?? self::defaultLabel($subject),
                    'workflow_id' => $workflow?->id,
                    'current_level' => 1,
                    'total_level' => max(1, $levels?->count() ?? 1),
                    'amount' => $amount,
                    'status' => 'pending',
                    'requested_by' => auth()->id(),
                    'requested_at' => now(),
                    'completed_at' => null,
                ]
            );
        });
    }

    // approve / reject / revise
    public function decide(Approval $approval, string $action, ?string $comment, ?int $actorId = null): Approval
    {
        $actorId = $actorId ?? auth()->id();

        if ($approval->status !== 'pending') {
            throw new \RuntimeException('Dokumen ini sudah tidak dalam proses persetujuan.');
        }

        $actor = User::findOrFail($actorId);

        if (! $approval->currentApprovers()->contains('id', $actor->id)) {
            throw new \RuntimeException('Anda tidak berwenang menyetujui level ini.');
        }

        return DB::transaction(function () use ($approval, $action, $comment, $actor) {
            ApprovalAction::create([
                'approval_id' => $approval->id,
                'level' => $approval->current_level,
                'action' => $action,
                'comment' => $comment,
                'actor_id' => $actor->id,
                'acted_at' => now(),
            ]);

            if ($action === 'approve') {
                if ($approval->current_level >= $approval->total_level) {
                    $approval->update(['status' => 'approved', 'completed_at' => now()]);
                } else {
                    $approval->increment('current_level');
                }
            } elseif ($action === 'reject') {
                $approval->update(['status' => 'rejected', 'completed_at' => now()]);
            } else { // revise
                $approval->update(['status' => 'revision', 'completed_at' => now()]);
            }

            // status dokumen asal ikut menyesuaikan keputusan
            $this->transitionSubject($approval, $action);

            // notifikasi ke pemohon & approver berikutnya
            $this->notify($approval, $actor);

            Audit::log('approval_'.$action, $approval, "Level {$approval->current_level}: {$comment}", [
                'subject' => $approval->subject_label,
            ]);

            return $approval->refresh();
        });
    }

    // sinkron status dokumen asal (PR/PO/Invoice) sama keputusan akhir
    // subject_type isinya nama tabel, mis. purchase_requisitions
    protected function transitionSubject(Approval $approval, string $action): void
    {
        $map = [
            'purchase_requisitions' => [
                'class' => PurchaseRequisition::class,
                'approve' => 'approved', 'reject' => 'rejected', 'revise' => 'revision',
            ],
            'purchase_orders' => [
                'class' => PurchaseOrder::class,
                'approve' => 'approved', 'reject' => 'draft', 'revise' => 'draft',
            ],
            'invoices' => [
                'class' => Invoice::class,
                'approve' => 'approved', 'reject' => 'rejected', 'revise' => 'document_check',
            ],
        ];

        $config = $map[$approval->subject_type] ?? null;

        if (! $config) {
            return;
        }

        // approve hanya final bila level tercapai
        if ($action === 'approve' && $approval->status !== 'approved') {
            return;
        }

        $subject = $config['class']::find($approval->subject_id);

        if (! $subject) {
            return;
        }

        $status = $config[$action === 'revise' ? 'revise' : $action] ?? null;

        $payload = ['status' => $status];

        if ($action === 'approve' && $subject->isFillable('approved_at')) {
            $payload['approved_at'] = now();
        }

        $subject->update($payload);
    }

    protected function notify(Approval $approval, User $actor): void
    {
        $requester = $approval->requester;

        if ($requester && $requester->id !== $actor->id) {
            Notification::send($requester, new ApprovalNotification($approval, $actor));
        }

        if ($approval->status === 'pending') {
            foreach ($approval->currentApprovers() as $approver) {
                if ($approver->id !== $actor->id) {
                    Notification::send($approver, new ApprovalNotification($approval, $actor));
                }
            }
        }
    }

    protected static function defaultLabel(Model $subject): ?string
    {
        foreach (['number', 'code', 'title', 'name'] as $field) {
            if (isset($subject->{$field}) && $subject->{$field}) {
                return (string) $subject->{$field};
            }
        }

        return null;
    }
}
